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
 * Exchanges the one-time enrolment token for the agent credential.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrolment {
    /**
     * Enrol with the token stored in settings, if any.
     *
     * @return array ['ok' => bool, 'error' => ?string, 'status' => int]
     */
    public static function enrol_pending(): array {
        global $CFG;
        $token = trim((string)state::get('enrolmenttoken', ''));
        if ($token === '') {
            return ['ok' => false, 'error' => 'not_enrolled', 'status' => 0];
        }
        $payload = [
            'schema_version' => reporter::SCHEMA_VERSION,
            'site' => [
                'url' => $CFG->wwwroot,
                'name' => format_string(get_site()->fullname, true, ['context' => \context_system::instance()]),
                'installation_id' => state::installation_id(),
                'moodle_release' => $CFG->release,
                'moodle_version' => (string)$CFG->version,
            ],
            'agent' => [
                'plugin_release' => client::plugin_release(),
                'plugin_version' => (int)get_config(state::COMPONENT, 'version'),
                'reports' => array_keys(reporter::KINDS),
            ],
        ];
        $response = client::post('enroll', $payload, ['bearer' => $token]);
        if (!$response['ok'] || empty($response['data']['agent_id']) || empty($response['data']['agent_secret'])) {
            $error = $response['ok'] ? 'invalid_enrol_response' : $response['error'];
            state::set('status', $response['status'] === 401 || $response['status'] === 410
                ? state::STATUS_UNAUTHORIZED : state::STATUS_ERROR);
            state::record_attempt('enroll', false, $error);
            return ['ok' => false, 'error' => $error, 'status' => $response['status']];
        }
        state::set('agentid', clean_param($response['data']['agent_id'], PARAM_ALPHANUMEXT));
        state::set('agentsecret', clean_param($response['data']['agent_secret'], PARAM_RAW_TRIMMED));
        state::set('monitorid', clean_param($response['data']['monitor_id'] ?? '', PARAM_ALPHANUMEXT));
        state::set('enrolledat', time());
        state::set('enrolmenttoken', ''); // One-time token: never keep it once used.
        reporter::apply_answer($response['data']);
        state::record_attempt('enroll', true);
        // Send the full picture straight away instead of waiting for the daily run.
        \local_mdlpulse\task\send_now::queue('inventory');
        return ['ok' => true, 'error' => null, 'status' => $response['status']];
    }

    /**
     * Forget the credential (the platform side should be revoked from MDL Pulse).
     */
    public static function disconnect(): void {
        foreach (['agentid', 'agentsecret', 'monitorid', 'enrolledat', 'secretrotated', 'backoffuntil', 'gzip'] as $name) {
            state::set($name, null);
        }
        state::set('status', state::STATUS_NOT_CONNECTED);
    }
}
