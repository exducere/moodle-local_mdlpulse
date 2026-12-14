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

namespace local_mdlpulse\local;

/**
 * Builds the report envelope, sends it and applies the platform's answer.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reporter {
    /** Contract version of the payload. */
    public const SCHEMA_VERSION = 1;

    /** Report kinds and the collector class of each. */
    public const KINDS = [
        'heartbeat' => collector\heartbeat::class,
        'activity' => collector\activity::class,
        'agenda' => collector\agenda::class,
        'inventory' => collector\inventory::class,
    ];

    /**
     * Collect one kind of report (no network).
     *
     * @param string $kind
     * @return array ['payload' => array, 'commit' => array of config values to store once accepted]
     */
    public static function build(string $kind): array {
        global $CFG;
        if (!isset(self::KINDS[$kind])) {
            throw new \coding_exception('Unknown report kind ' . $kind);
        }
        $class = self::KINDS[$kind];
        $started = microtime(true);
        $result = $class::collect();
        $payload = [
            'schema_version' => self::SCHEMA_VERSION,
            'kind' => $kind,
            'report_id' => \core\uuid::generate(),
            'generated_at' => self::iso(time()),
            'agent' => [
                'plugin_release' => client::plugin_release(),
                'plugin_version' => (int)get_config(state::COMPONENT, 'version'),
                'collect_ms' => (int)round((microtime(true) - $started) * 1000),
            ],
            'site' => [
                'url' => $CFG->wwwroot,
                'installation_id' => state::installation_id(),
            ],
            'data' => $result['data'],
        ];
        return ['payload' => $payload, 'commit' => $result['commit'] ?? []];
    }

    /**
     * Collect and send one kind of report.
     *
     * @param string $kind
     * @return array ['ok' => bool, 'error' => ?string, 'status' => int]
     */
    public static function send(string $kind): array {
        if (!state::is_enabled()) {
            return ['ok' => false, 'error' => 'disabled', 'status' => 0];
        }
        if (state::endpoint() === '') {
            return ['ok' => false, 'error' => 'endpoint_not_configured', 'status' => 0];
        }
        $backoff = (int)state::get('backoffuntil', 0);
        if ($backoff > time() && $kind !== 'inventory') {
            return ['ok' => false, 'error' => 'backoff', 'status' => 0];
        }
        if (!state::is_enrolled()) {
            $enrol = enrolment::enrol_pending();
            if (!$enrol['ok']) {
                state::record_attempt($kind, false, $enrol['error']);
                return ['ok' => false, 'error' => $enrol['error'], 'status' => $enrol['status'] ?? 0];
            }
        }

        $built = self::build($kind);
        $response = self::post($built['payload']);
        if (!$response['ok'] && $response['status'] === 401 && state::get('enrolmenttoken', '') !== '') {
            // The credential was revoked but the admin pasted a new token: enrol again and retry once.
            state::set('agentid', null);
            state::set('agentsecret', null);
            $enrol = enrolment::enrol_pending();
            if ($enrol['ok']) {
                $response = self::post($built['payload']);
            }
        }

        if ($response['ok'] || $response['status'] === 409) {
            foreach ($built['commit'] as $name => $value) {
                state::set($name, $value);
            }
            self::apply_answer($response['data'] ?? []);
            state::set('backoffuntil', null);
            if (
                $kind === 'agenda' && isset($built['payload']['data']['quiz_history']['complete'])
                    && !$built['payload']['data']['quiz_history']['complete']
            ) {
                // Quiz history is still catching up (first connection): send the next week at the next cron run.
                \local_mdlpulse\task\send_now::queue('agenda');
            }
            state::record_attempt($kind, true);
            return ['ok' => true, 'error' => null, 'status' => $response['status']];
        }

        if ($response['status'] === 401 || $response['status'] === 403) {
            state::set('status', state::STATUS_UNAUTHORIZED);
        } else {
            state::set('status', state::STATUS_ERROR);
        }
        if (in_array($response['status'], [429, 503], true)) {
            $wait = max(60, min(3600, (int)($response['retryafter'] ?? 300)));
            state::set('backoffuntil', time() + $wait);
        }
        state::record_attempt($kind, false, $response['error']);
        return ['ok' => false, 'error' => $response['error'], 'status' => $response['status']];
    }

    /**
     * Signed POST of a payload.
     *
     * @param array $payload
     * @return array client result
     */
    protected static function post(array $payload): array {
        return client::post('heartbeat', $payload, [
            'agent' => state::get('agentid'),
            'secret' => state::get('agentsecret'),
        ]);
    }

    /**
     * Apply what the platform asks for in its answer.
     *
     * @param array $data decoded JSON body
     */
    public static function apply_answer(array $data): void {
        if (!empty($data['credentials']['agent_secret'])) {
            // Rotation: the platform accepts the old secret for an overlap period.
            state::set('agentsecret', clean_param($data['credentials']['agent_secret'], PARAM_RAW_TRIMMED));
            state::set('secretrotated', time());
        }
        if (isset($data['features']['gzip'])) {
            state::set('gzip', $data['features']['gzip'] ? 1 : 0);
        }
        if (!empty($data['request']['inventory'])) {
            \local_mdlpulse\task\send_now::queue('inventory');
        }
    }

    /**
     * ISO 8601 UTC timestamp.
     *
     * @param int|null $time
     * @return string|null
     */
    public static function iso(?int $time): ?string {
        if (empty($time)) {
            return null;
        }
        return gmdate('Y-m-d\TH:i:s\Z', $time);
    }
}
