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

namespace paygw_polar\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/form/password.php');

/**
 * A password field that never sends its saved value back to the browser.
 *
 * The field is always shown empty. Left empty, it keeps the saved value; typed in, it replaces it.
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class secret_element extends \MoodleQuickForm_password {
    /** @var string The saved value, from the form's defaults. */
    private string $saved = '';

    /**
     * Keep the saved value aside and show the field empty.
     *
     * @param string $event
     * @param mixed $arg
     * @param object $caller
     * @return bool
     */
    public function onQuickFormEvent($event, $arg, &$caller) { // phpcs:ignore moodle.NamingConventions.ValidFunctionName
        $result = parent::onQuickFormEvent($event, $arg, $caller);
        if ($event === 'updateValue') {
            $default = $this->_findValue($caller->_defaultValues);
            if ($default !== null) {
                $this->saved = (string) $default;
            }
            $this->setValue('');
        }
        return $result;
    }

    /**
     * The typed value, or the saved one when nothing was typed.
     *
     * @param array $submitvalues
     * @param bool $assoc
     * @return mixed
     */
    public function exportValue(&$submitvalues, $assoc = false) { // phpcs:ignore moodle.NamingConventions.ValidFunctionName
        $value = $this->_findValue($submitvalues);
        if ($value === null || trim((string) $value) === '') {
            $value = $this->saved;
        }
        return $this->_prepareValue($value, $assoc);
    }
}
