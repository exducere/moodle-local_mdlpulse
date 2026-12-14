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

namespace local_mdlpulse\task;

use local_mdlpulse\local\reporter;

/**
 * Base of the scheduled tasks: each one sends one kind of report.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class send_report extends \core\task\scheduled_task {
    /** @var string report kind */
    protected const KIND = '';

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_' . static::KIND, 'local_mdlpulse');
    }

    /**
     * Send the report. Failures are logged and retried at the next run; the task never throws for a
     * network problem, so Moodle does not apply its fail delay to the agent.
     */
    public function execute() {
        $result = reporter::send(static::KIND);
        if ($result['ok']) {
            mtrace('MDL Pulse: ' . static::KIND . ' report accepted.');
        } else {
            mtrace('MDL Pulse: ' . static::KIND . ' report not sent (' . $result['error'] . ').');
        }
    }
}
