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

/**
 * Strings for paygw_polar.
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesstoken'] = 'Organization access token';
$string['accesstoken_help'] = 'In the Polar dashboard, Settings > Access Tokens, create a token with the scopes products:write, checkouts:write and orders:read. Sandbox and live have separate tokens. Once saved, the token is never shown again: leave the field empty to keep it.';
$string['back'] = 'Back';
$string['canceled'] = 'The checkout expired. Nothing was charged.';
$string['checkagain'] = 'Check again';
$string['continue'] = 'Continue to payment';
$string['environment'] = 'Environment';
$string['environment:live'] = 'Live';
$string['environment:sandbox'] = 'Sandbox (test)';
$string['environment_help'] = 'Sandbox uses Polar\'s test environment at sandbox.polar.sh, where no money moves and the test card 4242 4242 4242 4242 works. Switch to Live with a live token and webhook secret.';
$string['error:api'] = 'Polar: {$a}';
$string['error:busy'] = 'This payment is being checked right now. Try again in a moment.';
$string['error:currency'] = 'Polar cannot take payments in this currency.';
$string['error:generic'] = '{$a}';
$string['error:owner'] = 'The payment went through, but {$a} could not record it. Contact the site administrator.';
$string['error:productid'] = 'A Polar product ID looks like 1dbfc517-0bbf-4301-9ba8-555ca42b9737. Leave it empty to let the plugin create products.';
$string['error:required'] = 'Required to enable Polar.';
$string['event:paymentfailed'] = 'Polar payment failed';
$string['event:paymentreceived'] = 'Polar payment received';
$string['failed'] = 'The payment did not go through. You can try again.';
$string['gatewaydescription'] = 'Cards, Apple Pay, Google Pay and more, through Polar.';
$string['gatewayname'] = 'Card or wallet (Polar)';
$string['method:polar'] = 'Card, Apple Pay or Google Pay';
$string['paid'] = 'Payment received. Thank you.';
$string['paywith'] = 'Pay with Polar';
$string['pluginname'] = 'Polar';
$string['pluginname_desc'] = 'Take course payments from buyers anywhere through Polar, which acts as merchant of record.';
$string['privacy:metadata:paygw_polar'] = 'Polar checkouts started on this site.';
$string['privacy:metadata:paygw_polar:amount'] = 'The amount asked.';
$string['privacy:metadata:paygw_polar:checkoutid'] = 'The checkout id at Polar.';
$string['privacy:metadata:paygw_polar:status'] = 'Whether the checkout is pending, paid, failed or canceled.';
$string['privacy:metadata:paygw_polar:timecreated'] = 'When the checkout was started.';
$string['privacy:metadata:paygw_polar:userid'] = 'The person paying.';
$string['privacy:metadata:polar'] = 'To take a payment, the amount, the currency, the name of what is paid for, the payer\'s language and a reference are sent to Polar. The payer enters their email and payment details on Polar\'s page, not in Moodle.';
$string['privacy:metadata:polar:amount'] = 'The amount to pay.';
$string['privacy:metadata:polar:description'] = 'What is paid for.';
$string['privacy:metadata:polar:locale'] = 'The payer\'s language, so Polar\'s page uses it.';
$string['privacy:metadata:polar:metadata'] = 'A reference to this payment in Moodle.';
$string['productid'] = 'Product ID (optional)';
$string['productid_help'] = 'Leave empty: the plugin creates a private Polar product for each course or item on its first payment, named after it, and charges the Moodle price on each checkout. To sell everything under one product you made in Polar, paste its ID here.';
$string['productname'] = 'Moodle course';
$string['redirectnote'] = 'You pay on Polar\'s secure page, then come back here.';
$string['secretsaved'] = 'Saved. Leave empty to keep it.';
$string['waiting'] = 'Polar has not confirmed a payment for this checkout yet. If you have paid, this usually takes a few seconds.';
$string['webhooksecret'] = 'Webhook secret';
$string['webhooksecret_help'] = 'In the Polar dashboard, Settings > Webhooks, add an endpoint for the address below in the Raw format with the order and checkout events, then paste its secret (whsec_...). Once saved, the secret is never shown again: leave the field empty to keep it.';
$string['webhookurl'] = 'Webhook URL';
$string['webhookurl_help'] = 'Add this address as a webhook endpoint in the Polar dashboard (Settings > Webhooks), format Raw, with the events order.paid, order.updated, order.refunded, checkout.updated and checkout.expired.';
