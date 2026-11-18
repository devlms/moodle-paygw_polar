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

namespace paygw_polar\local;

use core_payment\helper;
use paygw_polar\api\api_exception;
use paygw_polar\api\client;
use stdClass;

/**
 * The life of a checkout: created as pending, then paid, failed or canceled, and never back.
 *
 * Every change of status happens here, under a lock per checkout, and only after reading the order from
 * Polar's API: a webhook or a redirect only says "look again", never "it is paid". A paid checkout is delivered
 * once, whichever of the webhook and the return page arrives first.
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checkout_manager {
    /** @var string Waiting for the payer. */
    public const PENDING = 'pending';
    /** @var string Paid and delivered. */
    public const PAID = 'paid';
    /** @var string The payment failed. */
    public const FAILED = 'failed';
    /** @var string The payer canceled, or the checkout expired. */
    public const CANCELED = 'canceled';

    /** @var string This gateway, when it delivers the order itself. */
    public const SELF = 'paygw_polar';

    /** @var \curl|null For tests. */
    public static ?\curl $curl = null;

    /**
     * Start paying for an item: create the checkout and return the URL to send the payer to.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param int $userid
     * @param string $description
     * @param string $owner Component that delivers the order when paid (a hub), or this gateway.
     * @param string|null $reference The owner's own reference.
     * @param float|null $amount Amount to charge, for an owner that priced the item itself.
     * @param string|null $currency Currency of $amount.
     * @return string Polar's checkout URL.
     */
    public static function start(
        string $component,
        string $paymentarea,
        int $itemid,
        int $userid,
        string $description,
        string $owner = self::SELF,
        ?string $reference = null,
        ?float $amount = null,
        ?string $currency = null
    ): string {
        global $DB;
        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, 'polar');
        if ($amount === null) {
            $currency = $payable->get_currency();
            $amount = helper::get_rounded_cost($payable->get_amount(), $currency, helper::get_gateway_surcharge('polar'));
        }
        if (!in_array($currency, \paygw_polar\gateway::get_supported_currencies(), true)) {
            throw new \moodle_exception('error:currency', 'paygw_polar');
        }
        $now = time();
        $row = (object) [
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => $userid,
            'amount' => round($amount, 2),
            'currency' => $currency,
            'status' => self::PENDING,
            'owner' => $owner,
            'reference' => $reference,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = $DB->insert_record('paygw_polar', $row);
        $client = self::client($config);
        $cents = client::cents((float) $row->amount);
        $name = shorten_text(format_string($description, true, ['escape' => false]), 60);
        $back = (new \moodle_url('/payment/gateway/polar/return.php', ['id' => $row->id]))->out(false);
        $create = fn(string $productid) => $client->create_checkout(
            $productid,
            $cents,
            $currency,
            $back,
            $back,
            ['moodle_checkout' => (string) $row->id],
            str_replace('_', '-', current_language())
        );
        $productid = self::product($client, $config, $row, $name, $cents);
        try {
            $checkout = $create($productid);
        } catch (api_exception $e) {
            // A product made here and since deleted in Polar is made again, once.
            // Polar names the faulty field: body.products for a product it no longer knows.
            $aboutproduct = $e->status === 404 || ($e->status === 422 && stripos($e->getMessage(), 'products') !== false);
            if (!empty($config['productid']) || !$aboutproduct) {
                throw $e;
            }
            unset_config(self::product_key($config, $row), 'paygw_polar');
            $checkout = $create(self::product($client, $config, $row, $name, $cents));
        }
        $DB->update_record('paygw_polar', (object) ['id' => $row->id, 'checkoutid' => (string) $checkout['id'],
            'timemodified' => time()]);
        return (string) $checkout['url'];
    }

    /**
     * The private Polar product a checkout is sold under: the one set in the account, or one per item paid for,
     * made on its first checkout and remembered, so the payer and the receipt see what they paid for.
     *
     * @param client $client
     * @param array $config
     * @param stdClass $row The checkout.
     * @param string $name What is paid for.
     * @param int $cents Price of the first checkout, used as the product's catalog price.
     * @return string Product id.
     */
    private static function product(client $client, array $config, stdClass $row, string $name, int $cents): string {
        if (!empty($config['productid'])) {
            return (string) $config['productid'];
        }
        $key = self::product_key($config, $row);
        $productid = (string) get_config('paygw_polar', $key);
        if ($productid === '') {
            $name = \core_text::strlen($name) >= 3 ? $name : get_string('productname', 'paygw_polar');
            $productid = $client->create_product($name, $cents, (string) $row->currency);
            set_config($key, $productid, 'paygw_polar');
        }
        return $productid;
    }

    /**
     * Where the product of an item is remembered: one per environment, organization token and item.
     *
     * Named by a short hash, never the token itself.
     *
     * @param array $config
     * @param stdClass $row The checkout.
     * @return string
     */
    public static function product_key(array $config, stdClass $row): string {
        $environment = ($config['environment'] ?? 'sandbox') === 'live' ? 'live' : 'sandbox';
        $parts = [$environment, (string) ($config['accesstoken'] ?? ''), $row->component, $row->paymentarea, (int) $row->itemid];
        return 'product_' . substr(hash('sha256', implode('|', $parts)), 0, 20);
    }

    /**
     * Read the checkout's order from Polar and move our checkout on: deliver it if paid, close it if it failed.
     *
     * Webhooks and the return page only call this; nothing they carry is trusted.
     *
     * @param int $id Our checkout row.
     * @return stdClass The row after the update.
     */
    public static function sync(int $id): stdClass {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('paygw_polar')->get_lock('checkout_' . $id, 5);
        if (!$lock) {
            throw new \moodle_exception('error:busy', 'paygw_polar');
        }
        try {
            $row = $DB->get_record('paygw_polar', ['id' => $id], '*', MUST_EXIST);
            if ($row->status !== self::PENDING || empty($row->checkoutid)) {
                return $row;
            }
            $client = self::client(self::account_config((int) $row->accountid));
            $order = $client->find_order((string) $row->checkoutid);
            if ($order === null) {
                // No order yet: the payer is still paying, or gave up.
                $checkout = $client->get_checkout((string) $row->checkoutid);
                $state = (string) ($checkout['status'] ?? '');
                // A failed attempt can be retried on the same checkout, so only expiry closes it.
                if ($state === 'expired') {
                    self::move($row, self::CANCELED);
                }
                return $row;
            }
            $orderid = (string) ($order['id'] ?? '');
            if ($orderid !== '' && $orderid !== (string) $row->polarorderid) {
                $row->polarorderid = $orderid;
                $DB->set_field('paygw_polar', 'polarorderid', $orderid, ['id' => $row->id]);
            }
            $status = (string) ($order['status'] ?? '');
            if ($status === 'paid' && ($order['paid'] ?? false) === true) {
                // The total includes any tax Polar adds, so it is at least the price whatever the tax setting.
                $total = (int) ($order['total_amount'] ?? -1);
                $samecurrency = strtolower((string) ($order['currency'] ?? '')) === strtolower((string) $row->currency);
                if ($total < client::cents((float) $row->amount) || !$samecurrency) {
                    self::move($row, self::FAILED);
                    debugging("Polar order {$orderid}: amount or currency does not match", DEBUG_NORMAL);
                    return $row;
                }
                // Saving the payment, delivering the order and marking the checkout paid succeed or fail together,
                // so a retry never records the payment twice.
                $transaction = $DB->start_delegated_transaction();
                try {
                    $row->paymentid = self::deliver($row);
                    self::move($row, self::PAID);
                    $transaction->allow_commit();
                } catch (\Throwable $e) {
                    $row->status = self::PENDING;
                    $transaction->rollback($e);
                }
            } else if (in_array($status, ['void', 'refunded', 'partially_refunded'], true)) {
                self::move($row, self::FAILED);
            }
            return $row;
        } finally {
            $lock->release();
        }
    }

    /**
     * Hand the paid order over: save the payment and deliver it here, or let the owner (a hub) do it.
     *
     * @param stdClass $row
     * @return int core payments id
     */
    private static function deliver(stdClass $row): int {
        if ($row->owner !== self::SELF) {
            $paymentid = component_class_callback(
                '\\' . $row->owner . '\\hub',
                'complete',
                [(string) $row->reference, 'polar', (float) $row->amount, (string) $row->currency],
                null
            );
            if (!$paymentid) {
                throw new \moodle_exception('error:owner', 'paygw_polar', '', $row->owner);
            }
            return (int) $paymentid;
        }
        $paymentid = helper::save_payment(
            (int) $row->accountid,
            $row->component,
            $row->paymentarea,
            (int) $row->itemid,
            (int) $row->userid,
            (float) $row->amount,
            (string) $row->currency,
            'polar'
        );
        helper::deliver_order($row->component, $row->paymentarea, (int) $row->itemid, $paymentid, (int) $row->userid);
        return $paymentid;
    }

    /**
     * Record a new status. Only pending checkouts change.
     *
     * @param stdClass $row
     * @param string $status
     */
    private static function move(stdClass $row, string $status): void {
        global $DB;
        $row->status = $status;
        $row->timemodified = time();
        $DB->update_record('paygw_polar', (object) ['id' => $row->id, 'status' => $status,
            'paymentid' => $row->paymentid ?? null, 'timemodified' => $row->timemodified]);
        $event = $status === self::PAID ? \paygw_polar\event\payment_received::class
            : \paygw_polar\event\payment_failed::class;
        $event::create([
            'context' => \context_system::instance(),
            'objectid' => $row->id,
            'relateduserid' => $row->userid,
            'other' => ['component' => $row->component, 'paymentarea' => $row->paymentarea, 'itemid' => (int) $row->itemid,
                'amount' => (float) $row->amount, 'currency' => $row->currency, 'gateway' => 'polar'],
        ])->trigger();
    }

    /**
     * The checkout row for a Polar checkout id.
     *
     * @param string $checkoutid
     * @return stdClass|null
     */
    public static function find(string $checkoutid): ?stdClass {
        global $DB;
        return $DB->get_record('paygw_polar', ['checkoutid' => $checkoutid]) ?: null;
    }

    /**
     * The Polar settings of a payment account.
     *
     * @param int $accountid
     * @return array
     */
    public static function account_config(int $accountid): array {
        // All gateways, not only enabled ones: a checkout started before the gateway was switched off must still settle.
        $gateways = (new \core_payment\account($accountid))->get_gateways(false);
        return isset($gateways['polar']) ? $gateways['polar']->get_configuration() : [];
    }

    /**
     * An API client for some settings.
     *
     * @param array $config
     * @return client
     */
    private static function client(array $config): client {
        return new client((string) ($config['accesstoken'] ?? ''), (string) ($config['environment'] ?? 'sandbox'), self::$curl);
    }
}
