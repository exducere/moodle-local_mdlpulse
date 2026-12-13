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
 * Library callbacks.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Called when the enrolment token setting is saved: enrol straight away.
 *
 * The current credential is only replaced when the new token is accepted. If the platform cannot be
 * reached, the token stays and the next heartbeat retries.
 */
function local_mdlpulse_enrolment_token_updated(): void {
    if (trim((string)get_config('local_mdlpulse', 'enrolmenttoken')) === '') {
        return;
    }
    \local_mdlpulse\local\enrolment::enrol_pending();
}
