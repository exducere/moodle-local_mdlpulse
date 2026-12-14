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
 * HTTPS client for the MDL Pulse agent API, with request signing.
 *
 * Signature (v1): HMAC-SHA256, hex, keyed with the agent secret, over
 * "v1\n{timestamp}\n{nonce}\n{METHOD}\n{path}\n{sha256 hex of the exact body bytes}".
 * See contracts/agent-api-v1.md in the MDL Pulse repository.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** API prefix. */
    public const API = '/api/v1/agents';

    /** @var callable|null transport override for tests: fn(string $url, array $headers, string $body): array */
    protected static $transport = null;

    /**
     * Replace the HTTP transport (unit tests only).
     *
     * @param callable|null $transport
     */
    public static function set_transport(?callable $transport): void {
        self::$transport = $transport;
    }

    /**
     * Build the v1 signature.
     *
     * @param string $secret
     * @param int $timestamp unix seconds
     * @param string $nonce
     * @param string $method
     * @param string $path request path, without host or query string
     * @param string $body exact bytes sent
     * @return string hex digest
     */
    public static function sign(
        string $secret,
        int $timestamp,
        string $nonce,
        string $method,
        string $path,
        string $body
    ): string {
        $canonical = implode("\n", ['v1', $timestamp, $nonce, strtoupper($method), $path, hash('sha256', $body)]);
        return hash_hmac('sha256', $canonical, $secret);
    }

    /**
     * POST JSON to the platform.
     *
     * @param string $endpoint 'enroll' or 'heartbeat'
     * @param array $payload
     * @param array $auth ['bearer' => token] or ['agent' => id, 'secret' => secret]
     * @return array ['ok' => bool, 'status' => int, 'data' => ?array, 'error' => ?string, 'retryafter' => ?int]
     */
    public static function post(string $endpoint, array $payload, array $auth): array {
        $base = state::endpoint();
        if ($base === '') {
            return self::fail(0, 'endpoint_not_configured');
        }
        if (stripos($base, 'https://') !== 0 && !self::insecure_allowed()) {
            return self::fail(0, 'endpoint_must_use_https');
        }
        $path = self::API . '/' . $endpoint;
        $parsed = parse_url($base);
        $fullpath = rtrim($parsed['path'] ?? '', '/') . $path;

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: MDLPulse-Moodle/' . self::plugin_release(),
        ];
        if (!empty($payload['report_id'])) {
            $headers[] = 'Idempotency-Key: ' . $payload['report_id'];
        }
        if (state::get('gzip', 0) && function_exists('gzencode')) {
            $body = gzencode($body, 6);
            $headers[] = 'Content-Encoding: gzip';
        }
        if (isset($auth['bearer'])) {
            $headers[] = 'Authorization: Bearer ' . $auth['bearer'];
        } else {
            $ts = time();
            $nonce = bin2hex(random_bytes(16));
            $headers[] = 'X-MDLPulse-Agent: ' . $auth['agent'];
            $headers[] = 'X-MDLPulse-Timestamp: ' . $ts;
            $headers[] = 'X-MDLPulse-Nonce: ' . $nonce;
            $headers[] = 'X-MDLPulse-Signature: v1=' . self::sign($auth['secret'], $ts, $nonce, 'POST', $fullpath, $body);
        }

        $raw = self::$transport ? (self::$transport)($base . $path, $headers, $body) : self::curl($base . $path, $headers, $body);
        $status = (int)($raw['status'] ?? 0);
        $data = null;
        if (!empty($raw['body'])) {
            $decoded = json_decode($raw['body'], true);
            $data = is_array($decoded) ? $decoded : null;
        }
        if ($status >= 200 && $status < 300) {
            return ['ok' => true, 'status' => $status, 'data' => $data, 'error' => null, 'retryafter' => null];
        }
        $code = $data['error']['code'] ?? ($raw['error'] ?? ('http_' . $status));
        $result = self::fail($status, (string)$code);
        $result['data'] = $data;
        $result['retryafter'] = isset($raw['retryafter']) ? (int)$raw['retryafter'] : null;
        return $result;
    }

    /**
     * Failure result.
     *
     * @param int $status
     * @param string $error
     * @return array
     */
    protected static function fail(int $status, string $error): array {
        return ['ok' => false, 'status' => $status, 'data' => null, 'error' => $error, 'retryafter' => null];
    }

    /**
     * Plain HTTP is only accepted when the site admin allows it in config.php (local testing).
     *
     * @return bool
     */
    protected static function insecure_allowed(): bool {
        global $CFG;
        return !empty($CFG->local_mdlpulse_allow_http);
    }

    /**
     * Plugin release string.
     *
     * @return string
     */
    public static function plugin_release(): string {
        $info = \core_plugin_manager::instance()->get_plugin_info(state::COMPONENT);
        return $info ? (string)$info->release : '0';
    }

    /**
     * Real transport through Moodle's curl wrapper (respects proxy and curl security settings).
     *
     * @param string $url
     * @param array $headers
     * @param string $body
     * @return array ['status' => int, 'body' => string, 'error' => ?string, 'retryafter' => ?int]
     */
    protected static function curl(string $url, array $headers, string $body): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl(['ignoresecurity' => false]);
        $curl->setHeader($headers);
        $response = $curl->post($url, $body, [
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_TIMEOUT' => 20,
            'CURLOPT_FOLLOWLOCATION' => false,
        ]);
        $info = $curl->get_info();
        $error = null;
        if ($curl->get_errno()) {
            $error = 'network_' . $curl->get_errno();
        } else if ($curl->error) {
            $error = 'blocked_by_curl_security';
        }
        $retryafter = null;
        foreach ((array)$curl->getResponse() as $name => $value) {
            if (strtolower((string)$name) === 'retry-after' && is_numeric(trim((string)$value))) {
                $retryafter = (int)trim((string)$value);
            }
        }
        return [
            'status' => (int)($info['http_code'] ?? 0),
            'body' => is_string($response) ? $response : '',
            'error' => $error,
            'retryafter' => $retryafter,
        ];
    }
}
