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

namespace local_mdlpulse;

use local_mdlpulse\local\client;
use local_mdlpulse\local\reporter;
use local_mdlpulse\local\state;
use local_mdlpulse\local\collector\activity;
use local_mdlpulse\local\collector\agenda;
use local_mdlpulse\local\collector\base;
use local_mdlpulse\local\collector\inventory;

#[\PHPUnit\Framework\Attributes\CoversClass(reporter::class)]
/**
 * Tests of the MDL Pulse agent.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_mdlpulse\local\reporter
 */
final class agent_test extends \advanced_testcase {
    /** @var array requests captured by the fake transport */
    protected $requests = [];

    /**
     * Fake platform: answers enrol and heartbeat, records what it received.
     *
     * @param int $status status for heartbeat
     * @param array $answer body for heartbeat
     */
    protected function fake_platform(int $status = 202, array $answer = ['accepted' => true]): void {
        $this->requests = [];
        client::set_transport(function (string $url, array $headers, string $body) use ($status, $answer) {
            $this->requests[] = ['url' => $url, 'headers' => $headers, 'body' => $body];
            if (substr($url, -7) === '/enroll') {
                return ['status' => 201, 'body' => json_encode(['agent_id' => 'agt_1', 'agent_secret' => 'sec_1',
                    'monitor_id' => 'mon_1'])];
            }
            return ['status' => $status, 'body' => json_encode($answer)];
        });
    }

    protected function tearDown(): void {
        client::set_transport(null);
        parent::tearDown();
    }

    public function test_signature_is_stable(): void {
        $sig = client::sign('secret', 1700000000, 'abc', 'post', '/api/v1/agents/heartbeat', '{}');
        $canonical = "v1\n1700000000\nabc\nPOST\n/api/v1/agents/heartbeat\n" . hash('sha256', '{}');
        $this->assertSame(hash_hmac('sha256', $canonical, 'secret'), $sig);
    }

    public function test_enrol_then_send_signed_report(): void {
        $this->resetAfterTest();
        set_config('endpoint', 'https://pulse.example.com/', 'local_mdlpulse');
        set_config('enrolmenttoken', 'mdlp_enr_x', 'local_mdlpulse');
        $this->fake_platform();

        $result = reporter::send('heartbeat');
        $this->assertTrue($result['ok']);
        $this->assertSame('agt_1', state::get('agentid'));
        $this->assertSame('', state::get('enrolmenttoken'));
        $this->assertCount(2, $this->requests);
        $this->assertContains('Authorization: Bearer mdlp_enr_x', $this->requests[0]['headers']);

        // The report is signed with the secret received at enrolment.
        $report = $this->requests[1];
        $this->assertSame('https://pulse.example.com/api/v1/agents/heartbeat', $report['url']);
        $h = [];
        foreach ($report['headers'] as $line) {
            [$name, $value] = explode(': ', $line, 2);
            $h[$name] = $value;
        }
        $expected = client::sign(
            'sec_1',
            (int)$h['X-MDLPulse-Timestamp'],
            $h['X-MDLPulse-Nonce'],
            'POST',
            '/api/v1/agents/heartbeat',
            $report['body']
        );
        $this->assertSame('v1=' . $expected, $h['X-MDLPulse-Signature']);
        $payload = json_decode($report['body'], true);
        $this->assertSame(1, $payload['schema_version']);
        $this->assertSame('heartbeat', $payload['kind']);
        $this->assertSame($payload['report_id'], $h['Idempotency-Key']);
        $this->assertArrayHasKey('online_5m', $payload['data']['users']);
    }

    public function test_cursor_only_advances_when_accepted(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('endpoint', 'https://pulse.example.com', 'local_mdlpulse');
        set_config('agentid', 'agt_1', 'local_mdlpulse');
        set_config('agentsecret', 'sec_1', 'local_mdlpulse');
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        $this->preventResetByRollback();
        get_log_manager(true);

        $this->fake_platform();
        reporter::send('activity'); // First run sets the cursor.
        $cursor = (int)state::get('cursor_activity');

        $user = $this->getDataGenerator()->create_user();
        \core\event\user_loggedin::create(['userid' => $user->id, 'objectid' => $user->id,
            'other' => ['username' => $user->username]])->trigger();

        $this->fake_platform(503, ['error' => ['code' => 'maintenance']]);
        $this->assertFalse(reporter::send('activity')['ok']);
        $this->assertSame($cursor, (int)state::get('cursor_activity'));
        $this->assertGreaterThan(time(), (int)state::get('backoffuntil'));

        set_config('backoffuntil', 0, 'local_mdlpulse');
        $this->fake_platform();
        $this->assertTrue(reporter::send('activity')['ok']);
        $payload = json_decode(end($this->requests)['body'], true);
        $this->assertSame(1, $payload['data']['logins']['success']);
        $this->assertGreaterThan($cursor, (int)state::get('cursor_activity'));
    }

    public function test_secret_rotation(): void {
        $this->resetAfterTest();
        set_config('endpoint', 'https://pulse.example.com', 'local_mdlpulse');
        set_config('agentid', 'agt_1', 'local_mdlpulse');
        set_config('agentsecret', 'sec_1', 'local_mdlpulse');
        $this->fake_platform(202, ['accepted' => true, 'credentials' => ['agent_secret' => 'sec_2'],
            'features' => ['gzip' => true]]);
        $this->assertTrue(reporter::send('heartbeat')['ok']);
        $this->assertSame('sec_2', state::get('agentsecret'));
        $this->assertEquals(1, state::get('gzip'));
    }

    public function test_fixed_endpoint_and_developer_override(): void {
        global $CFG;
        $this->resetAfterTest();
        unset_config('endpoint', 'local_mdlpulse');
        $this->assertSame('https://api.mdlpulse.app', state::endpoint());
        // Only config.php can change it.
        $CFG->forced_plugin_settings['local_mdlpulse']['endpoint'] = 'https://staging.mdlpulse.app/';
        $this->assertSame('https://staging.mdlpulse.app', state::endpoint());
        unset($CFG->forced_plugin_settings['local_mdlpulse']);
    }

    public function test_empty_or_zero_days_use_defaults(): void {
        $this->resetAfterTest();
        set_config('horizondays', 0, 'local_mdlpulse');
        set_config('backfilldays', '', 'local_mdlpulse');
        set_config('peakthreshold', 0, 'local_mdlpulse');
        $this->assertSame(14, state::int('horizondays', 14, 1, 60));
        $this->assertSame(30, state::int('backfilldays', 30, 1, 365));
        $this->assertSame(0, state::int('peakthreshold', 300, 0, 1000000)); // 0 is valid here: never skip.
        set_config('horizondays', 500, 'local_mdlpulse');
        $this->assertSame(60, state::int('horizondays', 14, 1, 60));
    }

    public function test_http_endpoint_refused(): void {
        $this->resetAfterTest();
        set_config('endpoint', 'http://pulse.example.com', 'local_mdlpulse');
        set_config('agentid', 'agt_1', 'local_mdlpulse');
        set_config('agentsecret', 'sec_1', 'local_mdlpulse');
        $this->fake_platform();
        $this->assertSame('endpoint_must_use_https', reporter::send('heartbeat')['error']);
        $this->assertCount(0, $this->requests);
    }

    public function test_agenda_forecast_and_summary(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['shortname' => 'MAT101']);
        for ($i = 0; $i < 5; $i++) {
            $gen->enrol_user($gen->create_user()->id, $course->id, 'student');
        }
        $teacher = $gen->create_user();
        $gen->enrol_user($teacher->id, $course->id, 'editingteacher');
        $now = time();
        $gen->create_module('quiz', ['course' => $course->id, 'name' => 'Final', 'timeopen' => $now + DAYSECS,
            'timeclose' => $now + DAYSECS + 2 * HOURSECS, 'timelimit' => HOURSECS]);

        $data = agenda::collect()['data'];
        $this->assertCount(1, $data['quizzes']);
        $quiz = $data['quizzes'][0];
        $this->assertSame('synchronous', $quiz['kind']);
        $this->assertSame(5, $quiz['expected_participants']); // Teachers cannot attempt.
        $this->assertSame('Final', $quiz['name']);
        $this->assertSame(5, $data['daily'][0]['quiz_participants']);

        set_config('sendnames', 0, 'local_mdlpulse');
        $data = agenda::collect()['data'];
        $this->assertArrayNotHasKey('name', $data['quizzes'][0]);
    }

    public function test_summarise_attempts(): void {
        $t = 1800000000 - (1800000000 % 60);
        $attempts = [
            (object)['userid' => 1, 'state' => 'finished', 'timestart' => $t, 'timefinish' => $t + 600, 'timemodified' => 0],
            (object)['userid' => 2, 'state' => 'finished', 'timestart' => $t + 60, 'timefinish' => $t + 1260,
                'timemodified' => 0],
            (object)['userid' => 3, 'state' => 'abandoned', 'timestart' => $t + 1800, 'timefinish' => 0,
                'timemodified' => $t + 1900],
        ];
        $s = agenda::summarise_attempts($attempts, $t + 7200);
        $this->assertSame(3, $s['participants']);
        $this->assertSame(2, $s['attempts_finished']);
        $this->assertSame(1, $s['attempts_abandoned']);
        $this->assertSame(900, $s['duration_mean_s']);
        $this->assertSame(2, $s['peak_concurrent']);
        $this->assertSame(gmdate('Y-m-d\TH:i:s\Z', $t + 60), $s['peak_at']);
    }

    public function test_quiz_kind_and_versions(): void {
        $this->assertSame('synchronous', agenda::quiz_kind(1000, 1000 + 2 * HOURSECS, HOURSECS));
        $this->assertSame('open_window', agenda::quiz_kind(1000, 1000 + 3 * DAYSECS, HOURSECS));
        $this->assertSame('open_window', agenda::quiz_kind(0, 5000, 0));
        $this->assertSame('17.12', inventory::short_version('17.12 (Debian 17.12-1.pgdg13+1)', 'database'));
        $this->assertSame('8.0.36', inventory::short_version('8.0.36-0ubuntu0.22.04.1', 'database'));
    }

    public function test_inventory_sends_no_paths(): void {
        global $CFG;
        $this->resetAfterTest();
        $json = json_encode(inventory::collect()['data'], JSON_UNESCAPED_SLASHES);
        $this->assertStringNotContainsString($CFG->dataroot, $json);
        $this->assertStringNotContainsString($CFG->dirroot, $json);
        $this->assertStringNotContainsString(php_uname('n'), $json);
    }

    public function test_plain_text_hides_paths(): void {
        global $CFG;
        $html = '<p>Folder <b>' . $CFG->dataroot . '/zz1</b> &amp; code ' . $CFG->dirroot . '/zz2</p>';
        $text = base::plain($html, 500);
        $this->assertStringNotContainsString($CFG->dataroot, $text);
        $this->assertStringNotContainsString($CFG->dirroot, $text);
        $this->assertStringContainsString('[dataroot]/zz1 & code [dirroot]/zz2', $text);
        $this->assertStringNotContainsString('<', $text);
        $this->assertSame(10, \core_text::strlen(base::plain(str_repeat('a', 50), 10)));
    }

    public function test_usage_sessions_per_user(): void {
        global $DB;
        $this->resetAfterTest();
        $u1 = $this->getDataGenerator()->create_user();
        $u2 = $this->getDataGenerator()->create_user();
        $day = 1700000000;
        $row = fn($user, $t) => (object)['eventname' => '\core\event\course_viewed', 'component' => 'core',
            'action' => 'viewed', 'target' => 'course', 'crud' => 'r', 'edulevel' => 2, 'contextid' => 1,
            'contextlevel' => CONTEXT_SYSTEM, 'contextinstanceid' => 0, 'userid' => $user, 'anonymous' => 0,
            'timecreated' => $day + $t];
        // User 1: two sessions (10 min and 5 min). User 2: one session of 20 min.
        $events = [[$u1->id, 0], [$u1->id, 600], [$u1->id, 7200], [$u1->id, 7500], [$u2->id, 100], [$u2->id, 1300]];
        foreach ($events as [$u, $t]) {
            $DB->insert_record('logstore_standard_log', $row($u, $t));
        }
        $usage = agenda::usage_for_day($day, $day + DAYSECS, 1);
        $this->assertSame(2, $usage['active_users']);
        $this->assertSame(3, $usage['sessions']);
        $this->assertSame(2100, $usage['total_s']);
        $this->assertSame(1050, $usage['median_s_per_user']);
        $this->assertSame(6, $usage['events']);
        $this->assertFalse($usage['truncated']);
    }

    public function test_storage_counts_each_content_once(): void {
        $this->resetAfterTest();
        $this->assertSame('image', inventory::content_type('image/png'));
        $this->assertSame('backup', inventory::content_type('application/vnd.moodle.backup'));
        $this->assertSame('document', inventory::content_type('application/pdf'));
        $this->assertSame('other', inventory::content_type(''));
        $course = $this->getDataGenerator()->create_course();
        $fs = get_file_storage();
        $context = \context_course::instance($course->id);
        $record = ['contextid' => $context->id, 'component' => 'course', 'filearea' => 'overviewfiles',
            'itemid' => 0, 'filepath' => '/'];
        $content = str_repeat('x', 4096);
        $fs->create_file_from_string($record + ['filename' => 'a.txt'], $content);
        $fs->create_file_from_string($record + ['filename' => 'b.txt'], $content);
        $storage = inventory::storage();
        $this->assertArrayNotHasKey('skipped', $storage);
        $this->assertGreaterThanOrEqual(4096, $storage['unique_bytes']);
        $top = array_column($storage['top_courses'], null, 'course_id');
        // Same content twice in one course counts once.
        $this->assertSame(4096, $top[$course->id]['bytes']);
        $this->assertSame(1, $top[$course->id]['files']);
    }

    public function test_inventory_checks_os_and_updates(): void {
        $this->resetAfterTest();
        $data = inventory::collect()['data'];
        $this->assertArrayHasKey('os', $data);
        $this->assertSame(PHP_OS_FAMILY, $data['os']['family']);
        $this->assertArrayHasKey('updates', $data['plugins']);
        $this->assertArrayHasKey('storage', $data);
        foreach (['status', 'security'] as $type) {
            foreach ($data['checks'][$type] ?? [] as $check) {
                $this->assertArrayHasKey('name', $check);
                $this->assertArrayHasKey('summary', $check);
            }
        }
    }

    public function test_web_settings_are_safe(): void {
        $settings = hook_callbacks::web_settings();
        $this->assertSame(PHP_SAPI, $settings['sapi']);
        $this->assertSame(array_keys($settings['settings']), hook_callbacks::WEB_SETTINGS);
        $json = json_encode($settings);
        $this->assertStringNotContainsString(php_uname('n'), $json);
    }

    public function test_activity_per_quiz_and_deleted_users(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $deleted = $gen->create_user();
        delete_user($deleted);
        $u1 = $gen->create_user();
        $u2 = $gen->create_user();
        // Enabled only now, so the events above are not buffered by the log store; rows are inserted below.
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        $row = fn($event, $user, $cm) => (object)['eventname' => $event, 'component' => 'mod_quiz',
            'action' => 'x', 'target' => 'attempt', 'crud' => 'u', 'edulevel' => 2, 'contextid' => 1,
            'contextlevel' => CONTEXT_MODULE, 'contextinstanceid' => $cm, 'userid' => $user, 'anonymous' => 0,
            'timecreated' => time()];
        $DB->insert_record('logstore_standard_log', $row('\core\event\course_viewed', $u1->id, 1));
        state::set('cursor_activity', (int)$DB->get_field_sql('SELECT MAX(id) FROM {logstore_standard_log}'));
        foreach (
            [[base::EVENT_QUIZ_STARTED, $u1, 7], [base::EVENT_QUIZ_STARTED, $u2, 7],
                [base::EVENT_QUIZ_SUBMITTED, $u1, 7], [base::EVENT_QUIZ_SUBMITTED, $u1, 9]] as [$event, $user, $cm]
        ) {
            $DB->insert_record('logstore_standard_log', $row($event, $user->id, $cm));
        }
        $data = activity::collect()['data'];
        $this->assertSame(1, $data['users']['deleted']);
        $this->assertSame([
            ['cm_id' => 7, 'started' => 2, 'submitted' => 1, 'users_submitted' => 1],
            ['cm_id' => 9, 'started' => 0, 'submitted' => 1, 'users_submitted' => 1],
        ], $data['quizzes_5m']);
        $this->assertSame([], $data['assignments_5m']);
    }
}
