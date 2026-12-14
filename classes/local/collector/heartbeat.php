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
 * Every minute: live load and health. Only cheap, indexed counts.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class heartbeat extends base {
    /**
     * Collect the report.
     *
     * @return array
     */
    public static function collect(): array {
        global $CFG;
        $now = time();
        $commit = [];

        $logins = self::safe('logins', function () {
            return self::log_window('cursor_heartbeat', [self::EVENT_LOGIN, self::EVENT_LOGIN_FAILED]);
        });
        if ($logins) {
            $commit += $logins['commit'];
        }

        // Moodle was upgraded since the last inventory: send it now instead of waiting a day.
        if ((string)state::get('inventory_version', '') !== (string)$CFG->version) {
            self::safe('inventory_trigger', function () {
                \local_mdlpulse\task\send_now::queue('inventory');
            });
        }

        $data = [
            'users' => [
                'online_5m' => self::safe('online_5m', fn() => self::online($now - 300)),
                'online_15m' => self::safe('online_15m', fn() => self::online($now - 900)),
            ],
            'logins' => $logins ? [
                'window_from_id' => $logins['from_id'],
                'window_to_id' => $logins['to_id'],
                'first_run' => $logins['first_run'],
                'success' => $logins['events'][self::EVENT_LOGIN]['count'] ?? 0,
                'success_users' => $logins['events'][self::EVENT_LOGIN]['users'] ?? 0,
                'failed' => $logins['events'][self::EVENT_LOGIN_FAILED]['count'] ?? 0,
            ] : null,
            'quiz' => self::safe('quiz', fn() => self::quiz($now)),
            'cron' => self::safe('cron', fn() => self::cron($now)),
            'tasks' => self::safe('tasks', fn() => self::tasks($now)),
            'site' => [
                'maintenance' => !empty($CFG->maintenance_enabled),
                'cli_maintenance' => file_exists($CFG->dataroot . '/climaintenance.html'),
                'upgrade_pending' => self::safe('upgrade_pending', fn() => (bool)moodle_needs_upgrading()),
            ],
            'system' => self::system(),
            'database' => self::safe('database', fn() => self::database()),
        ];
        $data['errors'] = self::take_errors();
        return ['data' => $data, 'commit' => $commit];
    }

    /**
     * Users with activity since a time (same rule as the online users block).
     *
     * @param int $since
     * @return int
     */
    protected static function online(int $since): int {
        global $DB;
        return $DB->count_records_select('user', 'lastaccess >= :since AND deleted = 0', ['since' => $since]);
    }

    /**
     * Quiz attempts happening now (no preview attempts).
     *
     * @param int $now
     * @return array
     */
    protected static function quiz(int $now): array {
        global $DB;
        $base = "state = 'inprogress' AND preview = 0";
        return [
            'attempts_in_progress' => $DB->count_records_select(
                'quiz_attempts',
                "$base AND timestart >= :since",
                ['since' => $now - DAYSECS]
            ),
            'attempts_active_30m' => $DB->count_records_select(
                'quiz_attempts',
                "$base AND timemodified >= :since",
                ['since' => $now - 1800]
            ),
            'attempts_started_5m' => $DB->count_records_select(
                'quiz_attempts',
                "$base AND timestart >= :since",
                ['since' => $now - 300]
            ),
            'quizzes_with_attempts' => (int)$DB->get_field_sql("SELECT COUNT(DISTINCT quiz) FROM {quiz_attempts}
                WHERE $base AND timemodified >= :since", ['since' => $now - 1800]),
        ];
    }

    /**
     * Cron state, as report/status reads it.
     *
     * @param int $now
     * @return array
     */
    protected static function cron(int $now): array {
        $last = (int)get_config('tool_task', 'lastcronstart');
        return [
            'last_start' => self::iso($last ?: null),
            'seconds_since_last' => $last ? max(0, $now - $last) : null,
            'last_interval_s' => ($interval = get_config('tool_task', 'lastcroninterval')) !== false ? (int)$interval : null,
        ];
    }

    /**
     * Scheduled and ad hoc tasks.
     *
     * @param int $now
     * @return array
     */
    protected static function tasks(int $now): array {
        global $CFG, $DB;
        $longthreshold = (int)($CFG->taskruntimewarn ?? 12 * HOURSECS);
        $running = \core\task\manager::get_running_tasks();
        $long = 0;
        $longest = 0;
        foreach ($running as $task) {
            $age = $now - (int)$task->timestarted;
            $longest = max($longest, $age);
            if ($age >= HOURSECS) {
                $long++;
            }
        }
        $oldestdue = $DB->get_field_sql(
            'SELECT MIN(nextruntime) FROM {task_adhoc} WHERE nextruntime <= :now',
            ['now' => $now]
        );
        return [
            'adhoc_queued' => $DB->count_records('task_adhoc'),
            'adhoc_due' => $DB->count_records_select('task_adhoc', 'nextruntime <= :now', ['now' => $now]),
            'adhoc_oldest_due_age_s' => $oldestdue ? max(0, $now - (int)$oldestdue) : 0,
            'adhoc_failing' => $DB->count_records_select('task_adhoc', 'faildelay > 0'),
            'scheduled_failing' => $DB->count_records_select('task_scheduled', 'faildelay > 0 AND disabled = 0'),
            'running' => count($running),
            'running_over_1h' => $long,
            'running_over_warn' => count(array_filter(
                $running,
                fn($t) => ($now - (int)$t->timestarted) >= $longthreshold
            )),
            'longest_running_s' => $longest,
        ];
    }

    /**
     * Host load, memory and disk. Values the PHP process cannot read stay null; no path is sent.
     *
     * @return array
     */
    protected static function system(): array {
        global $CFG;
        $load = self::safe('loadavg', fn() => function_exists('sys_getloadavg') ? sys_getloadavg() : null);
        $cpus = self::safe('cpus', function () {
            $info = @is_readable('/proc/cpuinfo') ? @file_get_contents('/proc/cpuinfo') : false;
            return $info ? substr_count($info, "\nprocessor") + (strpos($info, 'processor') === 0 ? 1 : 0) : null;
        });
        $mem = self::safe('memory', function () {
            $raw = @is_readable('/proc/meminfo') ? @file_get_contents('/proc/meminfo') : false;
            if (!$raw) {
                return null;
            }
            $out = [];
            foreach (
                ['MemTotal' => 'total_bytes', 'MemAvailable' => 'available_bytes', 'SwapTotal' => 'swap_total_bytes',
                    'SwapFree' => 'swap_free_bytes'] as $key => $name
            ) {
                if (preg_match('/^' . $key . ':\s+(\d+)\s+kB/m', $raw, $m)) {
                    $out[$name] = (int)$m[1] * 1024;
                }
            }
            return $out ?: null;
        });
        $disk = self::safe('disk', function () use ($CFG) {
            $free = @disk_free_space($CFG->dataroot);
            $total = @disk_total_space($CFG->dataroot);
            return ($free === false || $total === false) ? null
                : ['dataroot_free_bytes' => (int)$free, 'dataroot_total_bytes' => (int)$total];
        });
        return [
            'load_1m' => isset($load[0]) ? round($load[0], 2) : null,
            'load_5m' => isset($load[1]) ? round($load[1], 2) : null,
            'load_15m' => isset($load[2]) ? round($load[2], 2) : null,
            'cpus' => $cpus,
            'memory' => $mem,
            'disk' => $disk,
        ];
    }

    /**
     * Database connections in use and the server limit (PostgreSQL and MySQL/MariaDB).
     *
     * @return array|null
     */
    protected static function database(): ?array {
        global $DB;
        $family = $DB->get_dbfamily();
        if ($family === 'postgres') {
            $used = (int)$DB->get_field_sql('SELECT COUNT(1) FROM pg_stat_activity WHERE datname = current_database()');
            $max = (int)$DB->get_field_sql("SELECT setting FROM pg_settings WHERE name = 'max_connections'");
            $total = (int)$DB->get_field_sql('SELECT COUNT(1) FROM pg_stat_activity');
            return ['connections_db' => $used, 'connections_total' => $total, 'max_connections' => $max];
        }
        if ($family === 'mysql') {
            $used = $DB->get_record_sql("SHOW GLOBAL STATUS LIKE 'Threads_connected'");
            $max = $DB->get_record_sql("SHOW VARIABLES LIKE 'max_connections'");
            return [
                'connections_db' => null,
                'connections_total' => $used ? (int)$used->value : null,
                'max_connections' => $max ? (int)$max->value : null,
            ];
        }
        return null;
    }
}
