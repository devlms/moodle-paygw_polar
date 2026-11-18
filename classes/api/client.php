<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace paygw_polar\api;

/**
 * Polar API: create a product and a checkout, find the order of a checkout, check a webhook signature.
 *
 * Every call goes through Moodle's curl, so the site's proxy and blocked hosts apply and PHPUnit can mock the
 * responses. Amounts are sent and read in minor units (cents), as Polar expects.
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string Live API. */
    public const LIVE_URL = 'https://api.polar.sh/v1';
    /** @var string Sandbox API. */
    public const SANDBOX_URL = 'https://sandbox-api.polar.sh/v1';
    /** @var int Seconds a webhook timestamp may be off. */
    public const TOLERANCE = 300;
    /** @var string Polar ids are UUIDs. */
    public const ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    /** @var string */
    private string $base;

    /**
     * Constructor.
     *
     * @param string $token Organization access token.
     * @param string $environment sandbox or live
     * @param \curl|null $curl For tests.
     */
    public function __construct(
        /** @var string The organization access token. */
        private readonly string $token,
        string $environment,
        /** @var \curl|null Curl to use, for tests. */
        private readonly ?\curl $curl = null
    ) {
        if ($token === '') {
            throw new api_exception(get_string('error:required', 'paygw_polar'));
        }
        $this->base = $environment === 'live' ? self::LIVE_URL : self::SANDBOX_URL;
    }

    /**
     * An amount in Polar's minor units. Only two-decimal currencies are offered, so this is always cents.
     *
     * @param float $amount Major units.
     * @return int
     */
    public static function cents(float $amount): int {
        return (int) round($amount * 100);
    }

    /**
     * Whether a string is a Polar id.
     *
     * @param string $id
     * @return bool
     */
    public static function is_id(string $id): bool {
        return (bool) preg_match(self::ID_PATTERN, $id);
    }

    /**
     * The request body for the private product that Moodle checkouts are sold under.
     *
     * Polar wants at least one catalog price on a product. Each checkout replaces it with its own ad-hoc price.
     *
     * @param string $name
     * @param int $cents A first catalog price, in minor units.
     * @param string $currency ISO code.
     * @return array
     */
    public static function product_body(string $name, int $cents, string $currency): array {
        return [
            'name' => \core_text::substr($name, 0, 64),
            'visibility' => 'private',
            'recurring_interval' => null,
            'prices' => [['amount_type' => 'fixed', 'price_amount' => $cents, 'price_currency' => strtolower($currency)]],
            'metadata' => ['source' => 'moodle'],
        ];
    }

    /**
     * The request body for a one-time checkout at a price set here, not in Polar's catalog.
     *
     * @param string $productid The Moodle product.
     * @param int $cents Price in minor units.
     * @param string $currency ISO code.
     * @param string $successurl Where Polar sends the payer once paid.
     * @param string $returnurl Where Polar's back button goes.
     * @param array $metadata Kept on the checkout, to find it again.
     * @param string $locale Language of the payer, such as fr.
     * @return array
     */
    public static function checkout_body(
        string $productid,
        int $cents,
        string $currency,
        string $successurl,
        string $returnurl,
        array $metadata,
        string $locale
    ): array {
        $currency = strtolower($currency);
        return [
            'products' => [$productid],
            'prices' => [$productid => [['amount_type' => 'fixed', 'price_amount' => $cents, 'price_currency' => $currency]]],
            'currency' => $currency,
            // A discount code would make the order cost less than the course, and such orders are refused.
            'allow_discount_codes' => false,
            'success_url' => $successurl,
            'return_url' => $returnurl,
            'metadata' => $metadata,
            'locale' => $locale,
        ];
    }

    /**
     * Create the private product that Moodle checkouts are sold under.
     *
     * @param string $name
     * @param int $cents
     * @param string $currency
     * @return string Product id.
     */
    public function create_product(string $name, int $cents, string $currency): string {
        $product = $this->request('post', '/products/', self::product_body($name, $cents, $currency));
        if (!self::is_id((string) ($product['id'] ?? ''))) {
            throw new api_exception(get_string('error:api', 'paygw_polar', 'no product id'));
        }
        return (string) $product['id'];
    }

    /**
     * Create a checkout and check that Polar kept our price and currency.
     *
     * @param string $productid
     * @param int $cents
     * @param string $currency
     * @param string $successurl
     * @param string $returnurl
     * @param array $metadata
     * @param string $locale
     * @return array The checkout, with id and url.
     */
    public function create_checkout(
        string $productid,
        int $cents,
        string $currency,
        string $successurl,
        string $returnurl,
        array $metadata,
        string $locale
    ): array {
        $checkout = $this->request(
            'post',
            '/checkouts/',
            self::checkout_body($productid, $cents, $currency, $successurl, $returnurl, $metadata, $locale)
        );
        $url = (string) ($checkout['url'] ?? '');
        if (!self::is_id((string) ($checkout['id'] ?? '')) || !str_starts_with($url, 'https://')) {
            throw new api_exception(get_string('error:api', 'paygw_polar', 'no checkout url'));
        }
        $samecurrency = strtolower((string) ($checkout['currency'] ?? '')) === strtolower($currency);
        if (!$samecurrency || !self::has_price($checkout, $productid, $cents, $currency)) {
            throw new api_exception(get_string('error:api', 'paygw_polar', 'the checkout does not have the price asked'));
        }
        return $checkout;
    }

    /**
     * Whether a checkout carries our fixed price for the product.
     *
     * The checkout's own amount may already have tax taken out (inclusive pricing), so the price definition is
     * what is compared.
     *
     * @param array $checkout
     * @param string $productid
     * @param int $cents
     * @param string $currency
     * @return bool
     */
    public static function has_price(array $checkout, string $productid, int $cents, string $currency): bool {
        $prices = $checkout['prices'][$productid] ?? [];
        $prices = is_array($prices) ? $prices : [];
        if (is_array($checkout['product_price'] ?? null)) {
            $prices[] = $checkout['product_price'];
        }
        foreach ($prices as $price) {
            if (
                is_array($price) && ($price['amount_type'] ?? '') === 'fixed' && (int) ($price['price_amount'] ?? -1) === $cents
                && strtolower((string) ($price['price_currency'] ?? '')) === strtolower($currency)
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Read a checkout.
     *
     * @param string $id
     * @return array
     */
    public function get_checkout(string $id): array {
        if (!self::is_id($id)) {
            throw new api_exception(get_string('error:api', 'paygw_polar', 'bad checkout id'));
        }
        return $this->request('get', '/checkouts/' . $id);
    }

    /**
     * The order made from a checkout, if there is one yet: the only source of truth for a payment.
     *
     * @param string $checkoutid
     * @return array|null
     */
    public function find_order(string $checkoutid): ?array {
        if (!self::is_id($checkoutid)) {
            throw new api_exception(get_string('error:api', 'paygw_polar', 'bad checkout id'));
        }
        $list = $this->request('get', '/orders/', ['checkout_id' => $checkoutid, 'limit' => 10]);
        $found = null;
        foreach ($list['items'] ?? [] as $order) {
            if (!is_array($order) || (string) ($order['checkout_id'] ?? '') !== $checkoutid) {
                continue;
            }
            // One checkout makes one order; if there were more, a paid one is the one that counts.
            if ($found === null || ($order['status'] ?? '') === 'paid') {
                $found = $order;
            }
        }
        return $found;
    }

    /**
     * Whether a webhook was signed with this secret (Standard Webhooks: HMAC-SHA256 over id.timestamp.body).
     *
     * Polar secrets made before 8 September 2026 use the whole secret string as the key; newer ones follow Standard
     * Webhooks, where the key is the base64 part after whsec_. Both are tried.
     *
     * @param string $body Raw body.
     * @param string $id webhook-id header.
     * @param string $timestamp webhook-timestamp header.
     * @param string $signatures webhook-signature header: one or more "v1,<base64>" separated by spaces.
     * @param string $secret The secret, exactly as Polar shows it.
     * @param int|null $now For tests.
     * @return bool
     */
    public static function valid_signature(
        string $body,
        string $id,
        string $timestamp,
        string $signatures,
        string $secret,
        ?int $now = null
    ): bool {
        $late = abs(($now ?? time()) - (int) $timestamp) > self::TOLERANCE;
        if ($id === '' || !ctype_digit($timestamp) || $secret === '' || $late) {
            return false;
        }
        $keys = [$secret];
        if (str_starts_with($secret, 'whsec_')) {
            $decoded = base64_decode(substr($secret, 6), true);
            if ($decoded !== false && $decoded !== '') {
                $keys[] = $decoded;
            }
        }
        foreach ($keys as $key) {
            $expected = base64_encode(hash_hmac('sha256', "$id.$timestamp.$body", $key, true));
            foreach (preg_split('/\s+/', trim($signatures)) as $candidate) {
                [$version, $sig] = array_pad(explode(',', $candidate, 2), 2, '');
                if ($version === 'v1' && hash_equals($expected, $sig)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * One API call.
     *
     * @param string $verb get or post
     * @param string $path
     * @param array $data Sent as JSON for post, as the query string for get.
     * @return array
     */
    private function request(string $verb, string $path, array $data = []): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = $this->curl ?? new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $this->token,
            'Accept: application/json',
            'Content-Type: application/json',
        ]);
        // Polar gives a webhook 10 seconds: stay well under it.
        $options = ['CURLOPT_TIMEOUT' => 8, 'CURLOPT_CONNECTTIMEOUT' => 4];
        $raw = $verb === 'post'
            ? $curl->post($this->base . $path, json_encode($data), $options)
            : $curl->get($this->base . $path, $data, $options);
        if ($curl->get_errno()) {
            throw new api_exception(get_string('error:api', 'paygw_polar', $curl->error));
        }
        $status = (int) ($curl->get_info()['http_code'] ?? 0);
        $answer = json_decode((string) $raw, true);
        if ($status >= 400 || !is_array($answer)) {
            $why = shorten_text(self::why($answer, $status), 200);
            throw new api_exception(get_string('error:api', 'paygw_polar', $why), $status);
        }
        return $answer;
    }

    /**
     * A readable reason from a Polar error: detail is a string, or a list of validation errors.
     *
     * @param mixed $answer
     * @param int $status
     * @return string
     */
    private static function why($answer, int $status): string {
        $detail = is_array($answer) ? ($answer['detail'] ?? null) : null;
        if (is_string($detail) && $detail !== '') {
            return $detail;
        }
        if (is_array($detail)) {
            $parts = [];
            foreach ($detail as $error) {
                $where = is_array($error['loc'] ?? null) ? implode('.', $error['loc']) : '';
                $parts[] = trim($where . ' ' . (string) ($error['msg'] ?? ''));
            }
            if (array_filter($parts)) {
                return implode('; ', array_filter($parts));
            }
        }
        return "HTTP $status";
    }
}
