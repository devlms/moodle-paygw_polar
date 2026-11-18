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
 * Polar refused a request or could not be reached.
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_exception extends \moodle_exception {
    /**
     * Constructor.
     *
     * @param string $message Already a readable string.
     * @param int $status HTTP status Polar answered with, 0 when there was no answer.
     */
    public function __construct(
        string $message,
        /** @var int HTTP status Polar answered with, 0 when there was no answer. */
        public readonly int $status = 0
    ) {
        parent::__construct('error:generic', 'paygw_polar', '', $message);
    }
}
