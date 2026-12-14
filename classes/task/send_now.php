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
 * Ad hoc task: send one report at the next cron run (inventory after enrolment or an upgrade, or the
 * agenda again while the quiz history is still catching up).
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_now extends \core\task\adhoc_task {
    /**
     * Queue a report, once.
     *
     * @param string $kind
     */
    public static function queue(string $kind): void {
        global $DB;
        $task = new self();
        $task->set_custom_data(['kind' => $kind]);
        // A task that is running right now still has its row: only a waiting one counts as a duplicate.
        $waiting = $DB->record_exists_select(
            'task_adhoc',
            'classname = :classname AND ' . $DB->sql_compare_text('customdata') . ' = ' .
                $DB->sql_compare_text(':customdata') . ' AND timestarted IS NULL',
            ['classname' => '\\' . self::class, 'customdata' => $task->get_custom_data_as_string()]
        );
        if (!$waiting) {
            \core\task\manager::queue_adhoc_task($task);
        }
    }

    /**
     * Send the report.
     */
    public function execute() {
        $kind = (string)($this->get_custom_data()->kind ?? '');
        if (!isset(reporter::KINDS[$kind])) {
            return;
        }
        $result = reporter::send($kind);
        mtrace('MDL Pulse: ' . $kind . ' report ' . ($result['ok'] ? 'accepted.' : 'not sent (' . $result['error'] . ').'));
    }
}
