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
 * Small wrapper over the plugin configuration, so that keys live in one place.
 *
 * Administrator settings and agent state are both stored in config_plugins.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class state {
    /** Plugin component name. */
    public const COMPONENT = 'local_mdlpulse';

    /**
     * Address of the MDL Pulse API. It is not an admin setting: only a developer can override it with
     * $CFG->forced_plugin_settings['local_mdlpulse']['endpoint'] in config.php.
     */
    public const DEFAULT_ENDPOINT = 'https://api.mdlpulse.app';

    /** Agent states shown on the status page. */
    public const STATUS_NOT_CONNECTED = 'notconnected';
    /** Enrolled and last report accepted. */
    public const STATUS_CONNECTED = 'connected';
    /** Platform rejected the credential (revoked or rotated away). */
    public const STATUS_UNAUTHORIZED = 'unauthorized';
    /** Last attempt failed for a network or server reason. */
    public const STATUS_ERROR = 'error';

    /**
     * Read one value.
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $name, $default = null) {
        $value = get_config(self::COMPONENT, $name);
        return ($value === false || $value === null) ? $default : $value;
    }

    /**
     * Store one value (null removes it).
     *
     * @param string $name
     * @param mixed $value
     */
    public static function set(string $name, $value): void {
        if ($value === null) {
            unset_config($name, self::COMPONENT);
            return;
        }
        set_config($name, (string)$value, self::COMPONENT);
    }

    /**
     * Platform base URL without trailing slash (the default one when the setting is empty).
     *
     * @return string
     */
    public static function endpoint(): string {
        $endpoint = trim((string)self::get('endpoint', ''));
        return rtrim($endpoint === '' ? self::DEFAULT_ENDPOINT : $endpoint, '/');
    }

    /**
     * Whether the agent holds a credential.
     *
     * @return bool
     */
    public static function is_enrolled(): bool {
        return self::get('agentid', '') !== '' && self::get('agentsecret', '') !== '';
    }

    /**
     * Whether sending is switched on.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return (bool)self::get('enabled', 1);
    }

    /**
     * Stable, non reversible identifier of this installation.
     *
     * A copy of the site (for example a staging clone) keeps the same identifier, which lets the
     * platform warn about two installations reporting with one credential.
     *
     * @return string
     */
    public static function installation_id(): string {
        global $CFG;
        return hash('sha256', 'mdlpulse|' . ($CFG->siteidentifier ?? ''));
    }

    /**
     * Integer setting clamped to a range. An empty value, or 0 when zero is not allowed, gives the default.
     *
     * @param string $name
     * @param int $default
     * @param int $min
     * @param int $max
     * @return int
     */
    public static function int(string $name, int $default, int $min, int $max): int {
        $raw = trim((string)self::get($name, ''));
        if ($raw === '' || !is_numeric($raw) || ((int)$raw === 0 && $min > 0)) {
            return $default;
        }
        return max($min, min($max, (int)$raw));
    }

    /**
     * Record the result of one attempt to report.
     *
     * @param string $kind report kind
     * @param bool $ok
     * @param string|null $error short error code, never a secret
     */
    public static function record_attempt(string $kind, bool $ok, ?string $error = null): void {
        $now = time();
        self::set('lastattempt_' . $kind, $now);
        if ($ok) {
            self::set('lastok_' . $kind, $now);
            self::set('status', self::STATUS_CONNECTED);
            self::set('lasterror', null);
            self::set('lasterrortime', null);
        } else {
            self::set('lasterror', $kind . ': ' . substr((string)$error, 0, 250));
            self::set('lasterrortime', $now);
        }
    }
}
