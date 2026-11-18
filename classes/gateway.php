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

namespace paygw_polar;

use paygw_polar\api\client;

/**
 * Polar: cards, Apple Pay, Google Pay and more from buyers anywhere, with Polar as merchant of record.
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gateway extends \core_payment\gateway {
    /** @var string[] Settings that are written once and never sent back to the browser. */
    public const SECRETS = ['accesstoken', 'webhooksecret'];

    /**
     * Currencies a course can be priced in: Polar takes many more, these are the ones with two decimals.
     *
     * @return string[]
     */
    public static function get_supported_currencies(): array {
        return ['AED', 'AUD', 'BRL', 'CAD', 'CHF', 'CZK', 'DKK', 'DZD', 'EGP', 'EUR', 'GBP', 'HKD', 'ILS', 'INR', 'MAD', 'MXN',
            'MYR', 'NOK', 'NZD', 'PHP', 'PLN', 'QAR', 'RON', 'SAR', 'SEK', 'SGD', 'THB', 'TRY', 'USD', 'ZAR'];
    }

    /**
     * Settings for a payment account.
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        \MoodleQuickForm::registerElementType(
            'paygw_polar_secret',
            __DIR__ . '/form/secret_element.php',
            form\secret_element::class
        );
        $saved = $form->get_gateway_persistent()->get_configuration();
        $mform = $form->get_mform();
        $mform->addElement('select', 'environment', get_string('environment', 'paygw_polar'), [
            'sandbox' => get_string('environment:sandbox', 'paygw_polar'),
            'live' => get_string('environment:live', 'paygw_polar'),
        ]);
        $mform->addHelpButton('environment', 'environment', 'paygw_polar');
        foreach (self::SECRETS as $name) {
            $attributes = !empty($saved[$name]) ? ['placeholder' => get_string('secretsaved', 'paygw_polar')] : [];
            $mform->addElement('paygw_polar_secret', $name, get_string($name, 'paygw_polar'), $attributes);
            $mform->setType($name, PARAM_RAW_TRIMMED);
            $mform->addHelpButton($name, $name, 'paygw_polar');
        }
        $mform->addElement('text', 'productid', get_string('productid', 'paygw_polar'), ['size' => 40]);
        $mform->setType('productid', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('productid', 'productid', 'paygw_polar');
        $mform->addElement(
            'static',
            'webhookurl',
            get_string('webhookurl', 'paygw_polar'),
            \html_writer::tag('code', (new \moodle_url('/payment/gateway/polar/webhook.php'))->out(false)) .
            \html_writer::div(get_string('webhookurl_help', 'paygw_polar'), 'form-text text-muted')
        );
    }

    /**
     * The token and the webhook secret are needed to enable it; a product id, when given, must look like one.
     *
     * @param \core_payment\form\account_gateway $form
     * @param \stdClass $data
     * @param array $files
     * @param array $errors
     */
    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        $productid = trim((string) ($data->productid ?? ''));
        if ($productid !== '' && !client::is_id($productid)) {
            $errors['productid'] = get_string('error:productid', 'paygw_polar');
        }
        if (empty($data->enabled)) {
            return;
        }
        foreach (self::SECRETS as $name) {
            if (trim((string) ($data->$name ?? '')) === '') {
                $errors[$name] = get_string('error:required', 'paygw_polar');
            }
        }
    }
}
