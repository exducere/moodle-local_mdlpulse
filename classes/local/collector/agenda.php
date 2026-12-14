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
 * Every hour: what is coming (quizzes, assignments, live sessions) and what already happened (quiz history).
 *
 * This is the input of the load forecast. The heavy part is skipped while a peak is running.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class agenda extends base {
    /** Most activities of one type sent per report. */
    public const MAX_ITEMS = 500;
    /** Most hours of quiz history sent per report (the rest goes in the next ones). */
    public const MAX_HISTORY_HOURS = 168;
    /** Most points of a concurrency curve. */
    public const MAX_CURVE_POINTS = 720;

    /** @var array participants cache for the current run, by course and capability */
    protected static $participants = [];

    /**
     * Collect the report.
     *
     * @return array
     */
    public static function collect(): array {
        global $DB;
        $now = time();
        self::$participants = [];
        $commit = [];
        $active = (int)self::safe('active', fn() => $DB->count_records_select(
            'quiz_attempts',
            "state = 'inprogress' AND preview = 0 AND timemodified >= :since",
            ['since' => $now - 1800]
        ));
        $threshold = state::int('peakthreshold', 300, 0, 1000000);

        $data = [
            'timezone' => \core_date::get_server_timezone(),
            'horizon_days' => state::int('horizondays', 14, 1, 60),
            'names_included' => self::send_names(),
            'status_checks' => self::safe('status_checks', fn() => self::checks('status')),
        ];
        if ($threshold > 0 && $active > $threshold) {
            // A peak is running: do not add load. The platform keeps the previous agenda.
            $data['skipped'] = ['reason' => 'peak', 'attempts_active' => $active, 'threshold' => $threshold];
            $data['errors'] = self::take_errors();
            return ['data' => $data, 'commit' => []];
        }

        $until = $now + $data['horizon_days'] * DAYSECS;
        $data['open_now'] = self::safe('open_now', fn() => self::open_now($now));
        $data['quizzes'] = self::safe('quizzes', fn() => self::quizzes($now, $until)) ?? [];
        $data['assignments'] = self::safe('assignments', fn() => self::assignments($now, $until)) ?? [];
        $data['live_sessions'] = self::safe('live_sessions', fn() => self::live_sessions($now, $until)) ?? [];
        $data['daily'] = self::safe('daily', fn() => self::daily(
            $data['quizzes'],
            $data['assignments'],
            $data['live_sessions']
        )) ?? [];
        $data['quiz_summaries'] = self::safe('quiz_summaries', fn() => self::quiz_summaries($now)) ?? [];
        $usage = self::safe('usage_time', fn() => self::usage_time($now));
        if ($usage) {
            $data['usage_time'] = $usage['data'];
            $commit += $usage['commit'];
        }
        $history = self::safe('quiz_history', fn() => self::quiz_history($now));
        if ($history) {
            $data['quiz_history'] = $history['data'];
            $commit += $history['commit'];
        }
        $data['errors'] = self::take_errors();
        return ['data' => $data, 'commit' => $commit];
    }

    /**
     * Count of quizzes and assignments open right now, in visible courses.
     *
     * @param int $now
     * @return array
     */
    protected static function open_now(int $now): array {
        global $DB;
        $out = ['quizzes' => null, 'assignments' => null];
        if ($mod = self::module_id('quiz')) {
            $out['quizzes'] = (int)$DB->get_field_sql(
                "SELECT COUNT(1)
                  FROM {quiz} q
                  JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = :mod
                  JOIN {course} c ON c.id = q.course
                 WHERE cm.visible = 1 AND cm.deletioninprogress = 0 AND c.visible = 1
                   AND q.timeopen <= :now1 AND (q.timeclose = 0 OR q.timeclose > :now2)
                   AND (q.timeopen > 0 OR q.timeclose > 0)",
                ['mod' => $mod, 'now1' => $now, 'now2' => $now]
            );
        }
        if ($mod = self::module_id('assign')) {
            $out['assignments'] = (int)$DB->get_field_sql(
                "SELECT COUNT(1)
                  FROM {assign} a
                  JOIN {course_modules} cm ON cm.instance = a.id AND cm.module = :mod
                  JOIN {course} c ON c.id = a.course
                 WHERE cm.visible = 1 AND cm.deletioninprogress = 0 AND c.visible = 1
                   AND a.allowsubmissionsfromdate <= :now1
                   AND (a.duedate > :now2 OR a.cutoffdate > :now3)",
                ['mod' => $mod, 'now1' => $now, 'now2' => $now, 'now3' => $now]
            );
        }
        return $out;
    }

    /**
     * Quizzes that open or close within the horizon.
     *
     * @param int $now
     * @param int $until
     * @return array
     */
    protected static function quizzes(int $now, int $until): array {
        global $DB;
        if (!$mod = self::module_id('quiz')) {
            return [];
        }
        $rows = $DB->get_records_sql(
            "SELECT q.id, q.name, q.course, q.timeopen, q.timeclose, q.timelimit, q.attempts,
                       cm.id AS cmid, cm.groupmode, c.shortname
                  FROM {quiz} q
                  JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = :mod
                  JOIN {course} c ON c.id = q.course
                 WHERE cm.visible = 1 AND cm.deletioninprogress = 0 AND c.visible = 1
                   AND ((q.timeclose > :now1 AND q.timeclose <= :until1)
                        OR (q.timeopen >= :now2 AND q.timeopen <= :until2))
              ORDER BY q.timeopen ASC, q.id ASC",
            ['mod' => $mod, 'now1' => $now, 'until1' => $until, 'now2' => $now, 'until2' => $until],
            0,
            self::MAX_ITEMS
        );
        $overrides = self::overrides('quiz_overrides', 'quiz', array_keys($rows), 'timeopen', 'timeclose');
        $out = [];
        foreach ($rows as $q) {
            $expected = self::participants((int)$q->course, 'mod/quiz:attempt');
            $item = [
                'quiz_id' => (int)$q->id,
                'cm_id' => (int)$q->cmid,
                'course_id' => (int)$q->course,
                'opens_at' => self::iso((int)$q->timeopen ?: null),
                'closes_at' => self::iso((int)$q->timeclose ?: null),
                'time_limit_s' => (int)$q->timelimit ?: null,
                'attempts_allowed' => (int)$q->attempts ?: null,
                'kind' => self::quiz_kind((int)$q->timeopen, (int)$q->timeclose, (int)$q->timelimit),
                'expected_participants' => $expected,
                'group_mode' => (int)$q->groupmode,
                'overrides' => $overrides[$q->id] ?? null,
            ];
            if (self::send_names()) {
                $item['name'] = format_string($q->name, true, ['context' => \context_course::instance($q->course)]);
                $item['course_shortname'] = format_string(
                    $q->shortname,
                    true,
                    ['context' => \context_course::instance($q->course)]
                );
            }
            $out[] = $item;
        }
        return $out;
    }

    /**
     * Synchronous exam (short window: almost everybody starts together) or open window.
     *
     * @param int $open
     * @param int $close
     * @param int $limit
     * @return string synchronous|open_window|unknown
     */
    public static function quiz_kind(int $open, int $close, int $limit): string {
        if (!$open || !$close) {
            return $close ? 'open_window' : 'unknown';
        }
        $window = $close - $open;
        $short = max(3 * HOURSECS, 3 * $limit);
        return $window <= $short ? 'synchronous' : 'open_window';
    }

    /**
     * Overrides (group or user dates) per activity: how many and the extreme dates. Never who.
     *
     * @param string $table
     * @param string $field activity field
     * @param array $ids
     * @param string $openfield
     * @param string $closefield
     * @return array by activity id
     */
    protected static function overrides(
        string $table,
        string $field,
        array $ids,
        string $openfield,
        string $closefield
    ): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $rows = $DB->get_records_sql("SELECT $field AS activity, COUNT(1) AS total,
                       SUM(CASE WHEN groupid IS NOT NULL THEN 1 ELSE 0 END) AS groups,
                       MIN($openfield) AS minopen, MAX($closefield) AS maxclose
                  FROM {{$table}} WHERE $field $insql GROUP BY $field", $params);
        $out = [];
        foreach ($rows as $row) {
            $out[$row->activity] = [
                'total' => (int)$row->total,
                'group_overrides' => (int)$row->groups,
                'earliest_open_at' => self::iso((int)$row->minopen ?: null),
                'latest_close_at' => self::iso((int)$row->maxclose ?: null),
            ];
        }
        return $out;
    }

    /**
     * Active enrolled users of a course that hold the capability. A ceiling: groups and access
     * restrictions are not evaluated. Cached per course within the run.
     *
     * @param int $courseid
     * @param string $capability
     * @return int|null
     */
    protected static function participants(int $courseid, string $capability): ?int {
        $key = $courseid . '|' . $capability;
        if (!array_key_exists($key, self::$participants)) {
            self::$participants[$key] = self::safe('participants', function () use ($courseid, $capability) {
                return (int)count_enrolled_users(\context_course::instance($courseid), $capability, 0, true);
            });
        }
        return self::$participants[$key];
    }

    /**
     * Assignments due (or cut off) within the horizon.
     *
     * @param int $now
     * @param int $until
     * @return array
     */
    protected static function assignments(int $now, int $until): array {
        global $DB;
        if (!$mod = self::module_id('assign')) {
            return [];
        }
        $rows = $DB->get_records_sql(
            "SELECT a.id, a.name, a.course, a.allowsubmissionsfromdate, a.duedate,
                       a.cutoffdate, a.teamsubmission, cm.id AS cmid, c.shortname
                  FROM {assign} a
                  JOIN {course_modules} cm ON cm.instance = a.id AND cm.module = :mod
                  JOIN {course} c ON c.id = a.course
                 WHERE cm.visible = 1 AND cm.deletioninprogress = 0 AND c.visible = 1
                   AND ((a.duedate > :now1 AND a.duedate <= :until1)
                        OR (a.duedate = 0 AND a.cutoffdate > :now2 AND a.cutoffdate <= :until2))
              ORDER BY a.duedate ASC, a.id ASC",
            ['mod' => $mod, 'now1' => $now, 'until1' => $until, 'now2' => $now, 'until2' => $until],
            0,
            self::MAX_ITEMS
        );
        if (!$rows) {
            return [];
        }
        $ids = array_keys($rows);
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $submitted = $DB->get_records_sql_menu("SELECT assignment, COUNT(1)
                  FROM {assign_submission}
                 WHERE assignment $insql AND status = 'submitted' AND latest = 1
              GROUP BY assignment", $params);
        $filesizes = $DB->get_records_sql_menu("SELECT assignment, value
                  FROM {assign_plugin_config}
                 WHERE assignment $insql AND plugin = 'file' AND subtype = 'assignsubmission'
                   AND name = 'maxsubmissionsizebytes'", $params);
        $fileenabled = $DB->get_records_sql_menu("SELECT assignment, value
                  FROM {assign_plugin_config}
                 WHERE assignment $insql AND plugin = 'file' AND subtype = 'assignsubmission'
                   AND name = 'enabled'", $params);
        $overrides = self::overrides('assign_overrides', 'assignid', $ids, 'allowsubmissionsfromdate', 'duedate');
        $out = [];
        foreach ($rows as $a) {
            $expected = self::participants((int)$a->course, 'mod/assign:submit');
            $done = (int)($submitted[$a->id] ?? 0);
            $item = [
                'assign_id' => (int)$a->id,
                'cm_id' => (int)$a->cmid,
                'course_id' => (int)$a->course,
                'opens_at' => self::iso((int)$a->allowsubmissionsfromdate ?: null),
                'due_at' => self::iso((int)$a->duedate ?: null),
                'cutoff_at' => self::iso((int)$a->cutoffdate ?: null),
                'team_submission' => (bool)$a->teamsubmission,
                'expected_participants' => $expected,
                'submitted' => $done,
                'pending' => $expected === null ? null : max(0, $expected - $done),
                'file_submissions' => !empty($fileenabled[$a->id]),
                'max_file_bytes' => isset($filesizes[$a->id]) ? (int)$filesizes[$a->id] : null,
                'overrides' => $overrides[$a->id] ?? null,
            ];
            if (self::send_names()) {
                $ctx = \context_course::instance($a->course);
                $item['name'] = format_string($a->name, true, ['context' => $ctx]);
                $item['course_shortname'] = format_string($a->shortname, true, ['context' => $ctx]);
            }
            $out[] = $item;
        }
        return $out;
    }

    /**
     * BigBlueButton sessions starting within the horizon (only when the module is installed and enabled).
     *
     * @param int $now
     * @param int $until
     * @return array
     */
    protected static function live_sessions(int $now, int $until): array {
        global $DB;
        if (!($mod = self::module_id('bigbluebuttonbn')) || !$DB->get_manager()->table_exists('bigbluebuttonbn')) {
            return [];
        }
        $rows = $DB->get_records_sql(
            "SELECT b.id, b.name, b.course, b.openingtime, b.closingtime, cm.id AS cmid,
                       c.shortname
                  FROM {bigbluebuttonbn} b
                  JOIN {course_modules} cm ON cm.instance = b.id AND cm.module = :mod
                  JOIN {course} c ON c.id = b.course
                 WHERE cm.visible = 1 AND cm.deletioninprogress = 0 AND c.visible = 1
                   AND b.openingtime >= :now AND b.openingtime <= :until
              ORDER BY b.openingtime ASC",
            ['mod' => $mod, 'now' => $now, 'until' => $until],
            0,
            self::MAX_ITEMS
        );
        $out = [];
        foreach ($rows as $b) {
            $item = [
                'type' => 'bigbluebuttonbn',
                'instance_id' => (int)$b->id,
                'cm_id' => (int)$b->cmid,
                'course_id' => (int)$b->course,
                'starts_at' => self::iso((int)$b->openingtime),
                'ends_at' => self::iso((int)$b->closingtime ?: null),
                'expected_participants' => self::participants((int)$b->course, 'mod/bigbluebuttonbn:join'),
            ];
            if (self::send_names()) {
                $ctx = \context_course::instance($b->course);
                $item['name'] = format_string($b->name, true, ['context' => $ctx]);
                $item['course_shortname'] = format_string($b->shortname, true, ['context' => $ctx]);
            }
            $out[] = $item;
        }
        return $out;
    }

    /**
     * Per day (site timezone): how many quizzes must be taken and by how many users, and assignments due.
     *
     * A synchronous quiz counts on the day it opens; an open window quiz on the day it closes.
     *
     * @param array $quizzes
     * @param array $assignments
     * @param array $live
     * @return array
     */
    protected static function daily(array $quizzes, array $assignments, array $live): array {
        $tz = \core_date::get_server_timezone_object();
        $day = function (?string $iso) use ($tz): ?string {
            if (!$iso) {
                return null;
            }
            return (new \DateTime($iso))->setTimezone($tz)->format('Y-m-d');
        };
        $days = [];
        $init = fn() => ['quizzes' => 0, 'quiz_participants' => 0, 'synchronous_quizzes' => 0,
            'assignments_due' => 0, 'assign_pending' => 0, 'live_sessions' => 0, 'live_participants' => 0];
        foreach ($quizzes as $q) {
            $d = $q['kind'] === 'synchronous' ? $day($q['opens_at']) : ($day($q['closes_at']) ?? $day($q['opens_at']));
            if (!$d) {
                continue;
            }
            $days[$d] = $days[$d] ?? $init();
            $days[$d]['quizzes']++;
            $days[$d]['quiz_participants'] += (int)$q['expected_participants'];
            $days[$d]['synchronous_quizzes'] += $q['kind'] === 'synchronous' ? 1 : 0;
        }
        foreach ($assignments as $a) {
            if (!$d = $day($a['due_at'] ?? $a['cutoff_at'])) {
                continue;
            }
            $days[$d] = $days[$d] ?? $init();
            $days[$d]['assignments_due']++;
            $days[$d]['assign_pending'] += (int)$a['pending'];
        }
        foreach ($live as $l) {
            if (!$d = $day($l['starts_at'])) {
                continue;
            }
            $days[$d] = $days[$d] ?? $init();
            $days[$d]['live_sessions']++;
            $days[$d]['live_participants'] += (int)$l['expected_participants'];
        }
        ksort($days);
        $out = [];
        foreach ($days as $date => $values) {
            $out[] = ['date' => $date] + $values;
        }
        return $out;
    }

    /**
     * Summary of each quiz that closed in the last 26 hours (sent again every hour, so overdue
     * attempts finalised later are included; the platform upserts by quiz id).
     *
     * @param int $now
     * @return array
     */
    protected static function quiz_summaries(int $now): array {
        global $DB;
        if (!$mod = self::module_id('quiz')) {
            return [];
        }
        $quizzes = $DB->get_records_sql(
            "SELECT q.id, q.name, q.course, q.timeopen, q.timeclose, q.timelimit,
                       cm.id AS cmid, c.shortname
                  FROM {quiz} q
                  JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = :mod
                  JOIN {course} c ON c.id = q.course
                 WHERE cm.deletioninprogress = 0 AND q.timeclose > :from AND q.timeclose <= :now
              ORDER BY q.timeclose ASC",
            ['mod' => $mod, 'from' => $now - 26 * HOURSECS, 'now' => $now],
            0,
            200
        );
        $out = [];
        foreach ($quizzes as $q) {
            $attempts = $DB->get_records(
                'quiz_attempts',
                ['quiz' => $q->id, 'preview' => 0],
                '',
                'id, userid, state, timestart, timefinish, timemodified'
            );
            $summary = self::summarise_attempts($attempts, $now);
            $item = [
                'quiz_id' => (int)$q->id,
                'cm_id' => (int)$q->cmid,
                'course_id' => (int)$q->course,
                'opens_at' => self::iso((int)$q->timeopen ?: null),
                'closes_at' => self::iso((int)$q->timeclose),
                'time_limit_s' => (int)$q->timelimit ?: null,
                'kind' => self::quiz_kind((int)$q->timeopen, (int)$q->timeclose, (int)$q->timelimit),
                'expected_participants' => self::participants((int)$q->course, 'mod/quiz:attempt'),
                'final' => ($now - (int)$q->timeclose) >= DAYSECS,
            ] + $summary;
            if (self::send_names()) {
                $ctx = \context_course::instance($q->course);
                $item['name'] = format_string($q->name, true, ['context' => $ctx]);
                $item['course_shortname'] = format_string($q->shortname, true, ['context' => $ctx]);
            }
            $out[] = $item;
        }
        return $out;
    }

    /**
     * Aggregate a quiz's attempts: counts by state, durations and the concurrency peak and curve.
     * Public for unit tests.
     *
     * @param array $attempts records with userid, state, timestart, timefinish, timemodified
     * @param int $now
     * @return array
     */
    public static function summarise_attempts(array $attempts, int $now): array {
        $states = ['finished' => 0, 'inprogress' => 0, 'overdue' => 0, 'abandoned' => 0];
        $users = [];
        $durations = [];
        $delta = []; // Minute => change in concurrent attempts.
        foreach ($attempts as $a) {
            $states[$a->state] = ($states[$a->state] ?? 0) + 1;
            $users[$a->userid] = true;
            $start = (int)$a->timestart;
            $end = (int)$a->timefinish ?: min($now, max($start, (int)$a->timemodified));
            if ($a->state === 'finished' && (int)$a->timefinish >= $start) {
                $durations[] = (int)$a->timefinish - $start;
            }
            if ($start <= 0) {
                continue;
            }
            $from = intdiv($start, 60);
            $to = intdiv(max($end, $start), 60) + 1;
            $delta[$from] = ($delta[$from] ?? 0) + 1;
            $delta[$to] = ($delta[$to] ?? 0) - 1;
        }
        sort($durations);
        $n = count($durations);
        $peak = 0;
        $peakminute = null;
        $curve = [];
        if ($delta) {
            ksort($delta);
            $first = array_key_first($delta);
            $last = array_key_last($delta);
            $step = max(1, (int)ceil(($last - $first + 1) / self::MAX_CURVE_POINTS));
            $current = 0;
            $bucketmax = 0;
            $bucketstart = $first;
            for ($m = $first; $m <= $last; $m++) {
                $current += $delta[$m] ?? 0;
                if ($current > $peak) {
                    $peak = $current;
                    $peakminute = $m;
                }
                $bucketmax = max($bucketmax, $current);
                if (($m - $first + 1) % $step === 0 || $m === $last) {
                    $curve[] = [self::iso($bucketstart * 60), $bucketmax];
                    $bucketmax = 0;
                    $bucketstart = $m + 1;
                }
            }
            // Trim leading and trailing zeros.
            while ($curve && end($curve)[1] === 0) {
                array_pop($curve);
            }
        }
        return [
            'participants' => count($users),
            'attempts' => count($attempts),
            'attempts_finished' => $states['finished'],
            'attempts_in_progress' => $states['inprogress'],
            'attempts_overdue' => $states['overdue'],
            'attempts_abandoned' => $states['abandoned'],
            'duration_mean_s' => $n ? (int)round(array_sum($durations) / $n) : null,
            'duration_median_s' => $n ? (int)($n % 2 ? $durations[intdiv($n, 2)]
                : round(($durations[$n / 2 - 1] + $durations[$n / 2]) / 2)) : null,
            'peak_concurrent' => $peak,
            'peak_at' => $peakminute === null ? null : self::iso($peakminute * 60),
            'curve_step_minutes' => isset($step) ? $step : null,
            'curve' => $curve,
        ];
    }

    /**
     * Time spent on the site per completed day (site timezone), estimated from the standard log: the
     * events of each user are joined into sessions, and a pause of more than 30 minutes closes one.
     * Reads the day in timecreated order (indexed) with one row per event and keeps only a running
     * total per user in memory. At most two pending days per report.
     *
     * @param int $now
     * @return array|null ['data' => list, 'commit' => array]
     */
    protected static function usage_time(int $now): ?array {
        global $DB, $CFG;
        if (!self::logstore_enabled()) {
            return null;
        }
        $tz = \core_date::get_server_timezone_object();
        $today = (new \DateTime('@' . $now))->setTimezone($tz)->setTime(0, 0);
        $yesterday = (clone $today)->modify('-1 day')->format('Y-m-d');
        $last = (string)state::get('usage_day', '');
        $next = $last === '' ? $yesterday : (new \DateTime($last, $tz))->modify('+1 day')->format('Y-m-d');
        $out = [];
        $done = $last;
        for ($i = 0; $i < 2 && $next <= $yesterday; $i++) {
            $start = new \DateTime($next, $tz);
            $end = (clone $start)->modify('+1 day');
            $out[] = ['date' => $next] + self::usage_for_day(
                $start->getTimestamp(),
                $end->getTimestamp(),
                (int)$CFG->siteguest
            );
            $done = $next;
            $next = $end->format('Y-m-d');
        }
        if (!$out) {
            return null;
        }
        return ['data' => $out, 'commit' => ['usage_day' => $done]];
    }

    /**
     * Sessions and time of use for one day. Public for unit tests.
     *
     * @param int $from
     * @param int $to
     * @param int $guestid
     * @return array
     */
    public static function usage_for_day(int $from, int $to, int $guestid): array {
        global $DB;
        $gap = 30 * MINSECS;
        $maxrows = 3000000;
        $users = []; // Userid => [session start, last event, total seconds, sessions].
        $rows = 0;
        $rs = $DB->get_recordset_select(
            'logstore_standard_log',
            'timecreated >= :from AND timecreated < :to AND userid > 0 AND userid <> :guest AND anonymous = 0',
            ['from' => $from, 'to' => $to, 'guest' => $guestid],
            'timecreated ASC',
            'id, userid, timecreated'
        );
        foreach ($rs as $row) {
            if (++$rows > $maxrows) {
                break;
            }
            $t = (int)$row->timecreated;
            $u = (int)$row->userid;
            if (!isset($users[$u])) {
                $users[$u] = [$t, $t, 0, 1];
            } else if ($t - $users[$u][1] > $gap) {
                $users[$u][2] += $users[$u][1] - $users[$u][0];
                $users[$u] = [$t, $t, $users[$u][2], $users[$u][3] + 1];
            } else {
                $users[$u][1] = $t;
            }
        }
        $rs->close();
        $totals = [];
        $sessions = 0;
        foreach ($users as $u) {
            $totals[] = $u[2] + ($u[1] - $u[0]);
            $sessions += $u[3];
        }
        sort($totals);
        $n = count($totals);
        return [
            'active_users' => $n,
            'sessions' => $sessions,
            'total_s' => array_sum($totals),
            'mean_s_per_user' => $n ? (int)round(array_sum($totals) / $n) : 0,
            'median_s_per_user' => $n ? (int)($n % 2 ? $totals[intdiv($n, 2)]
                : round(($totals[$n / 2 - 1] + $totals[$n / 2]) / 2)) : 0,
            'events' => min($rows, $maxrows),
            'truncated' => $rows > $maxrows,
        ];
    }

    /**
     * Quiz attempts per completed hour (UTC), totals and per quiz: the base of history charts.
     *
     * Resumes from a watermark, so nothing is lost when a report fails; the first run goes back
     * "backfilldays" days, at most a week per report.
     *
     * @param int $now
     * @return array|null ['data' => array, 'commit' => array]
     */
    protected static function quiz_history(int $now): ?array {
        global $DB;
        $currenthour = $now - ($now % HOURSECS);
        $from = (int)state::get('quiz_history_watermark', 0);
        if (!$from) {
            $from = $currenthour - state::int('backfilldays', 30, 1, 365) * DAYSECS;
        }
        $to = min($currenthour, $from + self::MAX_HISTORY_HOURS * HOURSECS);
        if ($to <= $from) {
            return null;
        }
        $hours = [];
        $perquiz = [];
        $bucket = fn(int $t) => $t - ($t % HOURSECS);
        $init = fn() => ['started' => 0, 'finished' => 0, 'users' => [], 'durations' => 0, 'quizzes' => []];

        $rs = $DB->get_recordset_select(
            'quiz_attempts',
            'preview = 0 AND timestart >= :from AND timestart < :to',
            ['from' => $from, 'to' => $to],
            '',
            'id, timestart'
        );
        foreach ($rs as $a) {
            $h = $bucket((int)$a->timestart);
            $hours[$h] = $hours[$h] ?? $init();
            $hours[$h]['started']++;
        }
        $rs->close();

        $rs = $DB->get_recordset_select(
            'quiz_attempts',
            "preview = 0 AND state = 'finished' AND timefinish >= :from AND timefinish < :to",
            ['from' => $from, 'to' => $to],
            '',
            'id, quiz, userid, timestart, timefinish'
        );
        foreach ($rs as $a) {
            $h = $bucket((int)$a->timefinish);
            $hours[$h] = $hours[$h] ?? $init();
            $hours[$h]['finished']++;
            $hours[$h]['users'][$a->userid] = true;
            $hours[$h]['durations'] += max(0, (int)$a->timefinish - (int)$a->timestart);
            $key = $h . '|' . $a->quiz;
            $perquiz[$key] = $perquiz[$key] ?? ['finished' => 0, 'users' => [], 'durations' => 0];
            $perquiz[$key]['finished']++;
            $perquiz[$key]['users'][$a->userid] = true;
            $perquiz[$key]['durations'] += max(0, (int)$a->timefinish - (int)$a->timestart);
        }
        $rs->close();

        ksort($hours);
        $buckets = [];
        foreach ($hours as $h => $v) {
            $buckets[] = [
                'hour' => self::iso($h),
                'attempts_started' => $v['started'],
                'attempts_finished' => $v['finished'],
                'users_finished' => count($v['users']),
                'duration_mean_s' => $v['finished'] ? (int)round($v['durations'] / $v['finished']) : null,
            ];
        }
        ksort($perquiz);
        $quizzes = [];
        foreach ($perquiz as $key => $v) {
            [$h, $quiz] = explode('|', $key);
            $quizzes[] = [
                'hour' => self::iso((int)$h),
                'quiz_id' => (int)$quiz,
                'attempts_finished' => $v['finished'],
                'users_finished' => count($v['users']),
                'duration_mean_s' => (int)round($v['durations'] / $v['finished']),
            ];
        }
        return [
            'data' => [
                'from' => self::iso($from),
                'to' => self::iso($to),
                'complete' => $to >= $currenthour,
                'hours' => $buckets,
                'quizzes' => $quizzes,
            ],
            'commit' => ['quiz_history_watermark' => $to],
        ];
    }
}
