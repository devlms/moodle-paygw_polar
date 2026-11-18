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

use paygw_polar\api\api_exception;
use paygw_polar\api\client;

#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\local\checkout_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\local\webhook::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\api\client::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\api\api_exception::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\gateway::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\form\secret_element::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\event\payment_received::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_polar\event\payment_failed::class)]
/**
 * Polar checkouts from start to delivery, with Polar's answers mocked.
 *
 * @package    paygw_polar
 * @category   test
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_polar\local\checkout_manager
 * @covers     \paygw_polar\local\webhook
 * @covers     \paygw_polar\api\client
 * @covers     \paygw_polar\api\api_exception
 * @covers     \paygw_polar\gateway
 * @covers     \paygw_polar\form\secret_element
 * @covers     \paygw_polar\event\payment_received
 * @covers     \paygw_polar\event\payment_failed
 */
final class checkout_manager_test extends \advanced_testcase {
    /** @var string Webhook secret made before September 2026: the whole string is the key. */
    private const SECRET = 'whsec_legacy_secret_value';
    /** @var string Our checkout at Polar. */
    private const CHECKOUT = '11111111-1111-4111-8111-111111111111';
    /** @var string Its order. */
    private const ORDER = '22222222-2222-4222-8222-222222222222';
    /** @var string The product made for the course. */
    private const PRODUCT = '33333333-3333-4333-8333-333333333333';
    /** @var string Checkout URL. */
    private const URL = 'https://sandbox.polar.sh/checkout/polar_c_abc';
    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $student;
    /** @var int enrol_fee instance id */
    private int $instanceid;
    /** @var int payment account id */
    private int $accountid;

    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->libdir . '/filelib.php');
        set_config('enrol_plugins_enabled', 'manual,fee');
        \core\plugininfo\paygw::enable_plugin('polar', 1);
        $gen = $this->getDataGenerator();
        $account = $gen->get_plugin_generator('core_payment')->create_payment_account();
        $this->accountid = (int) $account->get('id');
        $this->configure(['environment' => 'sandbox', 'accesstoken' => 'polar_oat_test', 'webhooksecret' => self::SECRET]);
        $this->course = $gen->create_course(['fullname' => 'Physics']);
        $this->instanceid = (int) enrol_get_plugin('fee')->add_instance($this->course, [
            'cost' => 49, 'currency' => 'USD', 'customint1' => $this->accountid,
            'roleid' => $DB->get_field('role', 'id', ['shortname' => 'student']),
        ]);
        $this->student = $gen->create_user();
        $this->setUser($this->student);
        checkout_manager::$curl = null;
    }

    protected function tearDown(): void {
        checkout_manager::$curl = null;
        parent::tearDown();
    }

    /**
     * Save the Polar settings of the account.
     *
     * @param array $config
     */
    private function configure(array $config): void {
        \core_payment\helper::save_payment_gateway((object) ['accountid' => $this->accountid, 'gateway' => 'polar',
            'enabled' => 1, 'config' => json_encode($config)]);
    }

    /**
     * Queue Polar's answers.
     *
     * @param array ...$answers Decoded JSON answers, in the order the requests are made.
     */
    private function answers(array ...$answers): void {
        // Moodle's mock is a stack (array_pop): push the last answer first so they come back in order.
        foreach (array_reverse($answers) as $answer) {
            \curl::mock_response(json_encode($answer));
        }
    }

    /**
     * A checkout as Polar returns it.
     *
     * @param string $status
     * @param int $amount
     * @param string $currency
     * @param string $id
     * @return array
     */
    private static function checkout(
        string $status = 'open',
        int $amount = 4900,
        string $currency = 'usd',
        string $id = self::CHECKOUT
    ): array {
        $price = ['id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', 'source' => 'ad_hoc', 'amount_type' => 'fixed',
            'price_amount' => $amount, 'price_currency' => $currency, 'product_id' => self::PRODUCT];
        return ['id' => $id, 'url' => self::URL, 'status' => $status, 'amount' => $amount, 'currency' => $currency,
            'total_amount' => $amount, 'product_id' => self::PRODUCT, 'product_price' => $price,
            'prices' => [self::PRODUCT => [$price]]];
    }

    /**
     * The order list Polar returns for a checkout.
     *
     * @param string $status
     * @param int $total
     * @param string $currency
     * @param string $checkout
     * @return array
     */
    private static function orders(
        string $status = 'paid',
        int $total = 4900,
        string $currency = 'usd',
        string $checkout = self::CHECKOUT
    ): array {
        $order = ['id' => self::ORDER, 'status' => $status, 'paid' => in_array($status, ['paid', 'refunded'], true),
            'subtotal_amount' => 4900, 'discount_amount' => 0, 'net_amount' => 4900, 'tax_amount' => $total - 4900,
            'total_amount' => $total, 'currency' => $currency, 'checkout_id' => $checkout, 'product_id' => self::PRODUCT];
        return ['items' => [$order], 'pagination' => ['total_count' => 1, 'max_page' => 1]];
    }

    /**
     * No order yet.
     *
     * @return array
     */
    private static function no_orders(): array {
        return ['items' => [], 'pagination' => ['total_count' => 0, 'max_page' => 1]];
    }

    /**
     * Start a checkout (the course's product is already known) and return its row.
     *
     * @return \stdClass
     */
    private function started(): \stdClass {
        global $DB;
        $this->answers(['id' => self::PRODUCT], self::checkout());
        $url = checkout_manager::start('enrol_fee', 'fee', $this->instanceid, (int) $this->student->id, 'Physics');
        $this->assertSame(self::URL, $url);
        return $DB->get_record('paygw_polar', ['checkoutid' => self::CHECKOUT], '*', MUST_EXIST);
    }

    /**
     * Signed webhook headers.
     *
     * @param string $body
     * @param string $key HMAC key.
     * @param int $time
     * @param string $id
     * @return array
     */
    private static function signed(string $body, string $key, int $time, string $id = 'msg_1'): array {
        return ['webhook-id' => $id, 'webhook-timestamp' => (string) $time,
            'webhook-signature' => 'v1,' . base64_encode(hash_hmac('sha256', "$id.$time.$body", $key, true))];
    }

    /**
     * An order.paid webhook body.
     *
     * @param string $checkout
     * @return string
     */
    private static function order_paid(string $checkout = self::CHECKOUT): string {
        return json_encode(['type' => 'order.paid', 'timestamp' => '2026-11-18T10:00:00Z', 'api_version' => '2026-10',
            'data' => ['id' => self::ORDER, 'status' => 'paid', 'paid' => true, 'checkout_id' => $checkout]]);
    }

    /**
     * The payment_received events in a sink.
     *
     * @param \phpunit_event_sink $sink
     * @return array
     */
    private static function received(\phpunit_event_sink $sink): array {
        return array_filter($sink->get_events(), fn($e) => $e instanceof \paygw_polar\event\payment_received);
    }

    public function test_start_makes_one_product_per_item_and_a_checkout_at_the_moodle_price(): void {
        global $DB;
        $row = $this->started();
        $this->assertEquals(49, $row->amount);
        $this->assertSame('USD', $row->currency);
        $this->assertSame(checkout_manager::PENDING, $row->status);
        $key = checkout_manager::product_key(checkout_manager::account_config($this->accountid), $row);
        $this->assertSame(self::PRODUCT, get_config('paygw_polar', $key));
        $this->assertStringNotContainsString('polar_oat_test', $key, 'The token is never part of a config name.');
        // A second checkout for the same course reuses the product: only the checkout answer is queued.
        $this->answers(self::checkout('open', 4900, 'usd', '44444444-4444-4444-8444-444444444444'));
        checkout_manager::start('enrol_fee', 'fee', $this->instanceid, (int) $this->student->id, 'Physics');
        $this->assertSame(2, $DB->count_records('paygw_polar'));
    }

    public function test_a_product_set_in_the_account_is_used_for_every_item(): void {
        $this->configure(['environment' => 'sandbox', 'accesstoken' => 'polar_oat_test', 'webhooksecret' => self::SECRET,
            'productid' => '55555555-5555-4555-8555-555555555555']);
        $this->answers(self::checkout());
        $this->assertSame(self::URL, checkout_manager::start(
            'enrol_fee',
            'fee',
            $this->instanceid,
            (int) $this->student->id,
            'Physics'
        ));
    }

    public function test_a_checkout_polar_priced_differently_is_not_sent_to_the_payer(): void {
        $this->answers(['id' => self::PRODUCT], self::checkout('open', 100));
        $this->expectException(api_exception::class);
        checkout_manager::start('enrol_fee', 'fee', $this->instanceid, (int) $this->student->id, 'Physics');
    }

    public function test_a_paid_order_enrols_once_and_fires_an_event(): void {
        global $DB;
        $row = $this->started();
        $this->answers(self::orders('paid'));
        $sink = $this->redirectEvents();
        $after = checkout_manager::sync((int) $row->id);
        $this->assertCount(1, self::received($sink));
        $sink->close();
        $this->assertSame(checkout_manager::PAID, $after->status);
        $this->assertSame(self::ORDER, $DB->get_field('paygw_polar', 'polarorderid', ['id' => $row->id]));
        $this->assertTrue(is_enrolled(\context_course::instance($this->course->id), $this->student));
        $payment = $DB->get_record('payments', ['id' => $after->paymentid]);
        $this->assertSame('USD', $payment->currency);
        $this->assertSame('polar', $payment->gateway);
        // Settled: no further call to Polar (nothing is queued) and no second payment.
        checkout_manager::sync((int) $row->id);
        $this->assertSame(1, $DB->count_records('payments'));
    }

    public function test_tax_added_on_top_is_still_a_full_payment(): void {
        $row = $this->started();
        $this->answers(self::orders('paid', 5880));
        $this->assertSame(checkout_manager::PAID, checkout_manager::sync((int) $row->id)->status);
    }

    public function test_no_order_yet_stays_pending_and_an_expired_checkout_is_canceled(): void {
        $row = $this->started();
        $this->answers(self::no_orders(), self::checkout('open'));
        $this->assertSame(checkout_manager::PENDING, checkout_manager::sync((int) $row->id)->status);
        $this->answers(self::no_orders(), self::checkout('failed'));
        $after = checkout_manager::sync((int) $row->id);
        $this->assertSame(checkout_manager::PENDING, $after->status, 'A failed try can be retried.');
        $this->answers(self::no_orders(), self::checkout('expired'));
        $sink = $this->redirectEvents();
        $this->assertSame(checkout_manager::CANCELED, checkout_manager::sync((int) $row->id)->status);
        $failed = array_filter($sink->get_events(), fn($e) => $e instanceof \paygw_polar\event\payment_failed);
        $this->assertCount(1, $failed);
        $sink->close();
    }

    public function test_tax_taken_out_of_the_checkout_amount_still_matches_the_price(): void {
        // With inclusive tax Polar may report the checkout amount without tax; the price definition is what counts.
        $checkout = self::checkout();
        $checkout['amount'] = 4083;
        $this->answers(['id' => self::PRODUCT], $checkout);
        $this->assertSame(self::URL, checkout_manager::start(
            'enrol_fee',
            'fee',
            $this->instanceid,
            (int) $this->student->id,
            'Physics'
        ));
        $this->assertFalse(client::has_price(self::checkout('open', 4900, 'eur'), self::PRODUCT, 4900, 'USD'));
        $this->assertFalse(client::has_price(['prices' => []], self::PRODUCT, 4900, 'USD'));
    }

    public function test_another_validation_error_does_not_make_a_new_product(): void {
        $this->started();
        $calls = [];
        checkout_manager::$curl = $this->fake_curl([
            [422, ['detail' => [['loc' => ['body', 'currency'], 'msg' => 'Input should be a valid currency']]]],
        ], $calls);
        try {
            checkout_manager::start('enrol_fee', 'fee', $this->instanceid, (int) $this->student->id, 'Physics');
            $this->fail('A refused checkout throws.');
        } catch (api_exception $e) {
            $this->assertSame(422, $e->status);
            $this->assertStringContainsString('body.currency', $e->getMessage());
        }
        $this->assertCount(1, $calls);
    }

    public function test_an_order_of_another_checkout_is_ignored(): void {
        $row = $this->started();
        $this->answers(self::orders('paid', 4900, 'usd', '99999999-9999-4999-8999-999999999999'), self::checkout('open'));
        $this->assertSame(checkout_manager::PENDING, checkout_manager::sync((int) $row->id)->status);
        $this->assertFalse(is_enrolled(\context_course::instance($this->course->id), $this->student));
    }

    public function test_less_than_the_price_is_refused(): void {
        $row = $this->started();
        $this->answers(self::orders('paid', 100));
        $after = checkout_manager::sync((int) $row->id);
        $this->assertDebuggingCalled();
        $this->assertSame(checkout_manager::FAILED, $after->status);
        $this->assertFalse(is_enrolled(\context_course::instance($this->course->id), $this->student));
    }

    public function test_another_currency_is_refused(): void {
        global $DB;
        $row = $this->started();
        $this->answers(self::orders('paid', 4900, 'eur'));
        $after = checkout_manager::sync((int) $row->id);
        $this->assertDebuggingCalled();
        $this->assertSame(checkout_manager::FAILED, $after->status);
        $this->assertSame(0, $DB->count_records('payments'));
    }

    public function test_a_refunded_or_unpaid_order(): void {
        $row = $this->started();
        $this->answers(self::orders('pending'));
        $this->assertSame(checkout_manager::PENDING, checkout_manager::sync((int) $row->id)->status);
        $this->answers(self::orders('refunded'));
        $this->assertSame(checkout_manager::FAILED, checkout_manager::sync((int) $row->id)->status);
    }

    public function test_webhook_signatures(): void {
        $this->started();
        $body = self::order_paid();
        $now = 1800000000;
        $this->assertSame(400, webhook::handle('not json', self::signed('x', self::SECRET, $now), $now));
        $this->assertSame(403, webhook::handle($body, self::signed($body, 'whsec_wrong', $now), $now), 'Wrong secret.');
        $this->assertSame(
            403,
            webhook::handle($body, self::signed($body, self::SECRET, $now - 3600), $now),
            'An old timestamp is refused.'
        );
        $tampered = str_replace(self::ORDER, '00000000-0000-4000-8000-000000000000', $body);
        $this->assertSame(403, webhook::handle($tampered, self::signed($body, self::SECRET, $now), $now), 'Body changed.');
        $this->assertSame(200, webhook::handle(
            json_encode(['type' => 'customer.created', 'data' => []]),
            ['webhook-signature' => 'v1,x'],
            $now
        ), 'Other events are acknowledged.');
        $other = self::order_paid('88888888-8888-4888-8888-888888888888');
        $this->assertSame(200, webhook::handle($other, self::signed($other, 'x', $now), $now), 'Unknown checkouts too.');
        $this->assertSame(checkout_manager::PENDING, checkout_manager::find(self::CHECKOUT)->status);
        $this->answers(self::orders('paid'));
        $headers = self::signed($body, self::SECRET, $now);
        $headers['webhook-signature'] = 'v1,b2xk ' . $headers['webhook-signature'];
        $this->assertSame(200, webhook::handle($body, $headers, $now), 'Any one valid signature in the header is enough.');
        $this->assertSame(checkout_manager::PAID, checkout_manager::find(self::CHECKOUT)->status);
    }

    public function test_standard_webhooks_secrets_sign_with_the_decoded_key(): void {
        $key = random_bytes(24);
        $this->configure(['environment' => 'sandbox', 'accesstoken' => 'polar_oat_test',
            'webhooksecret' => 'whsec_' . base64_encode($key)]);
        $this->started();
        $body = json_encode(['type' => 'checkout.updated', 'data' => ['id' => self::CHECKOUT, 'status' => 'succeeded']]);
        $now = time();
        $this->answers(self::orders('paid'));
        $this->assertSame(200, webhook::handle($body, self::signed($body, $key, $now)));
        $this->assertSame(checkout_manager::PAID, checkout_manager::find(self::CHECKOUT)->status);
    }

    public function test_a_replayed_webhook_delivers_once(): void {
        global $DB;
        $this->started();
        $body = self::order_paid();
        $now = 1800000000;
        $headers = self::signed($body, self::SECRET, $now);
        $sink = $this->redirectEvents();
        $this->answers(self::orders('paid'));
        $this->assertSame(200, webhook::handle($body, $headers, $now));
        // The same delivery again, and again a minute later: nothing is queued, so a call to Polar would fail.
        $this->assertSame(200, webhook::handle($body, $headers, $now));
        $this->assertSame(200, webhook::handle($body, $headers, $now + 60));
        $this->assertCount(1, self::received($sink));
        $sink->close();
        $this->assertSame(1, $DB->count_records('payments'));
        $this->assertSame(1, $DB->count_records('user_enrolments', ['userid' => $this->student->id]));
    }

    public function test_webhook_asks_for_a_retry_when_polar_cannot_be_read(): void {
        $this->started();
        $body = self::order_paid();
        $now = 1800000000;
        checkout_manager::$curl = $this->fake_curl([[502, ['detail' => 'Bad gateway']]]);
        $this->assertSame(503, webhook::handle($body, self::signed($body, self::SECRET, $now), $now));
        $this->assertSame(checkout_manager::PENDING, checkout_manager::find(self::CHECKOUT)->status);
    }

    public function test_a_deleted_product_is_made_again_once(): void {
        $row = $this->started();
        $calls = [];
        checkout_manager::$curl = $this->fake_curl([
            [422, ['detail' => [['loc' => ['body', 'products', 0], 'msg' => 'Product does not exist.']]]],
            [201, ['id' => '66666666-6666-4666-8666-666666666666']],
            [201, self::checkout('open', 4900, 'usd', '77777777-7777-4777-8777-777777777777')],
        ], $calls);
        $this->assertSame(self::URL, checkout_manager::start(
            'enrol_fee',
            'fee',
            $this->instanceid,
            (int) $this->student->id,
            'Physics'
        ));
        $this->assertSame(
            '66666666-6666-4666-8666-666666666666',
            get_config('paygw_polar', checkout_manager::product_key(checkout_manager::account_config($this->accountid), $row))
        );
        $this->assertCount(3, $calls);
        $this->assertStringEndsWith('/v1/products/', $calls[1]['url']);
        $sent = json_decode($calls[2]['body'], true);
        $this->assertSame(['66666666-6666-4666-8666-666666666666'], $sent['products']);
    }

    public function test_what_is_sent_to_polar(): void {
        $row = $this->started();
        $calls = [];
        checkout_manager::$curl = $this->fake_curl([[200, self::orders('paid')]], $calls);
        checkout_manager::sync((int) $row->id);
        $this->assertStringStartsWith(client::SANDBOX_URL . '/orders/', $calls[0]['url']);
        $this->assertStringContainsString('checkout_id=' . self::CHECKOUT, $calls[0]['url']);
        $this->assertContains('Authorization: Bearer polar_oat_test', $calls[0]['headers']);

        $body = client::checkout_body(self::PRODUCT, 4950, 'EUR', 'https://m.example/r', 'https://m.example/b', ['k' => '1'], 'fr');
        $this->assertSame([self::PRODUCT], $body['products']);
        $this->assertSame(
            [self::PRODUCT => [['amount_type' => 'fixed', 'price_amount' => 4950, 'price_currency' => 'eur']]],
            $body['prices']
        );
        $this->assertSame('eur', $body['currency']);
        $this->assertFalse($body['allow_discount_codes']);
        $this->assertSame('https://m.example/r', $body['success_url']);
        $this->assertSame(['k' => '1'], $body['metadata']);
        $product = client::product_body(str_repeat('a', 80), 4950, 'EUR');
        $this->assertSame('private', $product['visibility']);
        $this->assertNull($product['recurring_interval']);
        $this->assertSame(64, \core_text::strlen($product['name']), 'Polar caps product names at 64.');
        $this->assertSame('eur', $product['prices'][0]['price_currency']);
        $this->assertSame(4950, client::cents(49.5));
        $this->assertSame(1999, client::cents(19.99));
    }

    public function test_client_errors_and_currencies(): void {
        $this->assertContains('USD', \paygw_polar\gateway::get_supported_currencies());
        $currencies = \paygw_polar\gateway::get_supported_currencies();
        $this->assertNotContains('JPY', $currencies, 'Zero-decimal currencies are not offered.');
        $this->assertFalse(client::valid_signature('{}', 'a', 'notanumber', 'v1,x', self::SECRET));
        $this->assertFalse(client::valid_signature('{}', 'a', '1', 'v1,x', ''));
        $calls = [];
        $client = new client('polar_oat_test', 'live', $this->fake_curl([[404, ['error' => 'ResourceNotFound',
            'detail' => 'Not found']]], $calls));
        try {
            $client->get_checkout(self::CHECKOUT);
            $this->fail('A 404 throws.');
        } catch (api_exception $e) {
            $this->assertSame(404, $e->status);
            $this->assertStringContainsString('Not found', $e->getMessage());
            $this->assertStringStartsWith(client::LIVE_URL . '/checkouts/', $calls[0]['url']);
        }
        $this->expectException(api_exception::class);
        $client->find_order('not an id');
    }

    public function test_the_secrets_never_reach_the_browser_and_are_kept_when_left_empty(): void {
        $this->setAdminUser();
        $gateway = (new \core_payment\account($this->accountid))->get_gateways(false)['polar'];
        $form = new \core_payment\form\account_gateway(null, ['persistent' => $gateway]);
        $html = $form->render();
        $this->assertStringContainsString('name="accesstoken"', $html);
        $this->assertStringNotContainsString('polar_oat_test', $html);
        $this->assertStringNotContainsString(self::SECRET, $html);

        // Moodle checks the session key of a submitted form in the request, not in the data handed to the form.
        $_POST['sesskey'] = sesskey();
        $submit = fn(array $fields) => (new \core_payment\form\account_gateway(
            null,
            ['persistent' => $gateway],
            'post',
            '',
            null,
            true,
            $fields + ['id' => $gateway->get('id'), 'accountid' => $this->accountid, 'gateway' => 'polar',
            'enabled' => 1, 'environment' => 'sandbox', 'productid' => '', 'sesskey' => sesskey(),
            '_qf__core_payment_form_account_gateway' => 1]
        ))->get_data();
        $kept = json_decode($submit(['accesstoken' => '', 'webhooksecret' => ''])->config, true);
        $this->assertSame('polar_oat_test', $kept['accesstoken']);
        $this->assertSame(self::SECRET, $kept['webhooksecret']);
        $changed = json_decode($submit(['accesstoken' => 'polar_oat_new', 'webhooksecret' => ''])->config, true);
        $this->assertSame('polar_oat_new', $changed['accesstoken']);
        $this->assertSame(self::SECRET, $changed['webhooksecret']);
        $this->assertNull($submit(['accesstoken' => '', 'webhooksecret' => '', 'productid' => 'prod_1']), 'Not a product id.');
        unset($_POST['sesskey']);
    }

    public function test_through_the_hub(): void {
        global $DB;
        if (!class_exists(\paygw_payhub\hub::class)) {
            $this->markTestSkipped('The payment hub is not installed.');
        }
        \core\plugininfo\paygw::enable_plugin('payhub', 1);
        \core_payment\helper::save_payment_gateway((object) ['accountid' => $this->accountid, 'gateway' => 'payhub',
            'enabled' => 1, 'config' => json_encode(['use_polar' => 1])]);
        $this->answers(['id' => self::PRODUCT], self::checkout());
        $url = \paygw_payhub\hub::start(
            'enrol_fee',
            'fee',
            $this->instanceid,
            (int) $this->student->id,
            'polar',
            'polar',
            'Physics'
        );
        $this->assertSame(self::URL, $url);
        $row = checkout_manager::find(self::CHECKOUT);
        $this->assertSame('paygw_payhub', $row->owner);
        $body = self::order_paid();
        $now = 1800000000;
        $this->answers(self::orders('paid'));
        $this->assertSame(200, webhook::handle($body, self::signed($body, self::SECRET, $now), $now));
        $after = checkout_manager::find(self::CHECKOUT);
        $this->assertSame(checkout_manager::PAID, $after->status);
        $this->assertTrue(is_enrolled(\context_course::instance($this->course->id), $this->student));
        $hubrow = $DB->get_record('paygw_payhub', ['reference' => $row->reference]);
        $this->assertSame('paid', $hubrow->status);
        $this->assertEquals($after->paymentid, $hubrow->paymentid);
        $this->assertSame('polar', $DB->get_field('payments', 'gateway', ['id' => $after->paymentid]));
    }

    /**
     * A curl that answers from a list with an HTTP status, and records each request.
     *
     * @param array $answers [status, decoded body] per request, in order.
     * @param array|null $calls Filled with url, body and headers of each request.
     * @return \curl
     */
    private function fake_curl(array $answers, ?array &$calls = null): \curl {
        $calls = [];
        $curl = new class extends \curl {
            /** @var array */
            public array $queue = [];
            /** @var array|null */
            public ?array $log = null;
            /** @var array */
            private array $sent = [];
            /** @var int */
            private int $status = 0;

            /**
             * Record headers.
             *
             * @param mixed $header
             */
            public function setHeader($header) { // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
                $this->sent = (array) $header;
            }

            /**
             * Answer a post.
             *
             * @param string $url
             * @param array|string $params
             * @param array $options
             * @return string
             */
            public function post($url, $params = '', $options = []) {
                return $this->answer($url, (string) $params);
            }

            /**
             * Answer a get.
             *
             * @param string $url
             * @param array $params
             * @param array $options
             * @return string
             */
            public function get($url, $params = [], $options = []) {
                return $this->answer($url . ($params ? '?' . http_build_query($params) : ''), '');
            }

            /**
             * Next answer.
             *
             * @param string $url
             * @param string $body
             * @return string
             */
            private function answer(string $url, string $body): string {
                $this->log[] = ['url' => $url, 'body' => $body, 'headers' => $this->sent];
                [$this->status, $answer] = array_shift($this->queue);
                return json_encode($answer);
            }

            /**
             * Status of the last answer.
             *
             * @param mixed $opt
             * @return array
             */
            public function get_info($opt = null) {
                return ['http_code' => $this->status];
            }

            /**
             * No transport errors.
             *
             * @return int
             */
            public function get_errno() {
                return 0;
            }
        };
        $curl->queue = $answers;
        $curl->log = &$calls;
        return $curl;
    }
}
