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
 * Helpers shared by the collectors.
 *
 * Every helper is defensive: a failing metric becomes null, never an exception that would stop the report.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /** Login events read from the standard log store. */
    public const EVENT_LOGIN = '\\core\\event\\user_loggedin';
    /** Failed login event. */
    public const EVENT_LOGIN_FAILED = '\\core\\event\\user_login_failed';
    /** Quiz attempt submitted. */
    public const EVENT_QUIZ_SUBMITTED = '\\mod_quiz\\event\\attempt_submitted';
    /** Quiz attempt started. */
    public const EVENT_QUIZ_STARTED = '\\mod_quiz\\event\\attempt_started';
    /** Assignment submitted for grading. */
    public const EVENT_ASSIGN_SUBMITTED = '\\mod_assign\\event\\assessable_submitted';

    /** @var array errors of the current collection, by metric */
    protected static $errors = [];

    /**
     * Collect the report.
     *
     * @return array ['data' => array, 'commit' => array]
     */
    abstract public static function collect(): array;

    /**
     * Run a metric and swallow its failure.
     *
     * @param string $name metric name, used in the errors list
     * @param callable $fn
     * @return mixed|null
     */
    protected static function safe(string $name, callable $fn) {
        try {
            return $fn();
        } catch (\Throwable $e) {
            // Only the exception class travels: messages may contain paths or SQL.
            static::$errors[$name] = (new \ReflectionClass($e))->getShortName();
            return null;
        }
    }

    /**
     * Errors gathered so far, and reset the list.
     *
     * @return array|null
     */
    protected static function take_errors(): ?array {
        $errors = static::$errors;
        static::$errors = [];
        return $errors ?: null;
    }

    /**
     * Whether the standard log store is enabled (events are then readable).
     *
     * @return bool
     */
    public static function logstore_enabled(): bool {
        $stores = explode(',', (string)get_config('tool_log', 'enabled_stores'));
        return in_array('logstore_standard', $stores, true);
    }

    /**
     * Count some events in the standard log after an id cursor.
     *
     * Reading by id keeps the query on the primary key, whatever the size of the log.
     *
     * @param string $cursorname config key that keeps the last id read
     * @param array $events event names
     * @return array ['from_id' => int, 'to_id' => int, 'events' => [name => ['count' => int, 'users' => int]],
     *                'commit' => [cursorname => to_id]] or null when the store is off
     */
    protected static function log_window(string $cursorname, array $events): ?array {
        global $DB;
        if (!self::logstore_enabled()) {
            return null;
        }
        $maxid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {logstore_standard_log}');
        $cursor = state::get($cursorname, null);
        if ($cursor === null || (int)$cursor > $maxid) {
            // First run (or log purged): start from now, no backfill of the log.
            return ['from_id' => $maxid, 'to_id' => $maxid, 'first_run' => true, 'events' => [],
                'commit' => [$cursorname => $maxid]];
        }
        $cursor = (int)$cursor;
        // Skip gaps in the ids (log purged, or an empty log when the cursor was set) so the cap below
        // counts real rows.
        $nextid = (int)$DB->get_field_sql('SELECT MIN(id) FROM {logstore_standard_log} WHERE id > :cursor',
            ['cursor' => $cursor]);
        if ($nextid > $cursor + 1) {
            $cursor = $nextid - 1;
        }
        // Never read more than 500k ids in one go; the rest is read next time.
        $toid = min($maxid, $cursor + 500000);
        $out = [];
        foreach ($events as $event) {
            $out[$event] = ['count' => 0, 'users' => 0];
        }
        if ($toid > $cursor) {
            [$insql, $params] = $DB->get_in_or_equal($events, SQL_PARAMS_NAMED, 'ev');
            $params['fromid'] = $cursor;
            $params['toid'] = $toid;
            $rows = $DB->get_records_sql("SELECT eventname, COUNT(1) AS total, COUNT(DISTINCT userid) AS users
                                            FROM {logstore_standard_log}
                                           WHERE id > :fromid AND id <= :toid AND eventname $insql
                                        GROUP BY eventname", $params);
            foreach ($rows as $row) {
                $out[$row->eventname] = ['count' => (int)$row->total, 'users' => (int)$row->users];
            }
        }
        return ['from_id' => $cursor, 'to_id' => $toid, 'first_run' => false, 'events' => $out,
            'commit' => [$cursorname => $toid]];
    }

    /**
     * Results of a Check API family: only reference and status (summaries may contain server paths).
     *
     * @param string $type status, security or performance
     * @return array list of ['ref' => string, 'status' => string]
     */
    protected static function checks(string $type): array {
        $out = [];
        foreach (\core\check\manager::get_checks($type) as $check) {
            $ref = $check->get_ref();
            $status = self::safe('check_' . $ref, function () use ($check) {
                return $check->get_result()->get_status();
            });
            $out[] = ['ref' => $ref, 'status' => $status ?? 'unknown'];
        }
        return $out;
    }

    /**
     * Module id by name, or null when the module is missing or disabled.
     *
     * @param string $name
     * @return int|null
     */
    protected static function module_id(string $name): ?int {
        global $DB;
        $id = $DB->get_field('modules', 'id', ['name' => $name, 'visible' => 1]);
        return $id ? (int)$id : null;
    }

    /**
     * Whether course and activity names may be sent.
     *
     * @return bool
     */
    protected static function send_names(): bool {
        return (bool)state::get('sendnames', 1);
    }

    /**
     * ISO 8601 UTC, or null.
     *
     * @param int|null $time
     * @return string|null
     */
    protected static function iso(?int $time): ?string {
        return \local_mdlpulse\local\reporter::iso($time);
    }
}
