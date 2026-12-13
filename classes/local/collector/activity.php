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

namespace local_mdlpulse\local\collector;

use local_mdlpulse\local\state;

/**
 * Every 5 minutes: access pattern and activity since the last accepted report.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity extends base {
    /**
     * Collect the report.
     *
     * @return array
     */
    public static function collect(): array {
        global $DB;
        $now = time();
        $since = (int)state::get('activity_since', $now - 300);
        $since = max($since, $now - DAYSECS); // A long outage is reported as one capped window.
        $commit = ['activity_since' => $now];

        $events = self::safe('events', function () {
            return self::log_window('cursor_activity', [self::EVENT_LOGIN, self::EVENT_LOGIN_FAILED,
                self::EVENT_QUIZ_STARTED, self::EVENT_QUIZ_SUBMITTED, self::EVENT_ASSIGN_SUBMITTED]);
        });
        if ($events) {
            $commit += $events['commit'];
        }
        $ev = fn(string $name, string $field) => $events['events'][$name][$field] ?? 0;

        $data = [
            'window' => ['from' => self::iso($since), 'to' => self::iso($now)],
            'source' => $events ? 'logstore_standard' : 'user_table',
            'logins' => $events ? [
                'window_from_id' => $events['from_id'],
                'window_to_id' => $events['to_id'],
                'first_run' => $events['first_run'],
                'success' => $ev(self::EVENT_LOGIN, 'count'),
                'success_users' => $ev(self::EVENT_LOGIN, 'users'),
                'failed' => $ev(self::EVENT_LOGIN_FAILED, 'count'),
            ] : [
                // Without the log store only users whose current session started in the window can be counted.
                'success' => null,
                'success_users' => self::safe('logins_fallback', fn() => $DB->count_records_select(
                    'user',
                    'currentlogin >= :since AND deleted = 0',
                    ['since' => $since]
                )),
                'failed' => null,
            ],
            'quiz' => [
                'attempts_started' => $events ? $ev(self::EVENT_QUIZ_STARTED, 'count') : null,
                'attempts_submitted' => $events ? $ev(self::EVENT_QUIZ_SUBMITTED, 'count') : null,
            ],
            'assign' => [
                'submissions' => $events ? $ev(self::EVENT_ASSIGN_SUBMITTED, 'count') : null,
            ],
            'users' => self::safe('users', fn() => self::users($now, $since)),
            'enrolments_new' => self::safe('enrolments_new', fn() => $DB->count_records_select(
                'user_enrolments',
                'timecreated >= :since',
                ['since' => $since]
            )),
        ];
        $data['errors'] = self::take_errors();
        return ['data' => $data, 'commit' => $commit];
    }

    /**
     * User counts. lastaccess is indexed; the totals are small table scans of user.
     *
     * @param int $now
     * @param int $since
     * @return array
     */
    protected static function users(int $now, int $since): array {
        global $DB, $CFG;
        $real = 'deleted = 0 AND id <> :guest';
        $p = ['guest' => (int)$CFG->siteguest];
        return [
            'total' => $DB->count_records_select('user', $real, $p),
            'suspended' => $DB->count_records_select('user', "$real AND suspended = 1", $p),
            'new' => $DB->count_records_select('user', "$real AND timecreated >= :since", $p + ['since' => $since]),
            'online_5m' => $DB->count_records_select('user', "$real AND lastaccess >= :t", $p + ['t' => $now - 300]),
            'active_24h' => $DB->count_records_select('user', "$real AND lastaccess >= :t", $p + ['t' => $now - DAYSECS]),
            'active_7d' => $DB->count_records_select('user', "$real AND lastaccess >= :t", $p + ['t' => $now - WEEKSECS]),
            'active_30d' => $DB->count_records_select('user', "$real AND lastaccess >= :t", $p + ['t' => $now - 30 * DAYSECS]),
        ];
    }
}
