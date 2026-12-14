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

use local_mdlpulse\local\state;

/**
 * Hook callbacks.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /** Web PHP settings that are captured (the inventory runs from cron and only sees the CLI values). */
    public const WEB_SETTINGS = ['memory_limit', 'max_execution_time', 'upload_max_filesize', 'post_max_size',
        'max_input_vars', 'opcache.enable'];

    /** Seconds between two captures. */
    public const WEB_SETTINGS_TTL = 6 * HOURSECS;

    /**
     * On a web page, every few hours, store the PHP settings the web server runs with.
     * Costs one cached config read per page; no request is made.
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        self::capture_web_settings();
    }

    /**
     * Store the web PHP settings if the stored copy is older than the TTL. Shared by the hook
     * (Moodle 4.4+) and the legacy lib.php callback (Moodle 4.1 to 4.3).
     */
    public static function capture_web_settings(): void {
        if (CLI_SCRIPT || during_initial_install() || !empty($GLOBALS['CFG']->upgraderunning)) {
            return;
        }
        try {
            if ((int)state::get('websettings_time', 0) > time() - self::WEB_SETTINGS_TTL) {
                return;
            }
            state::set('websettings', json_encode(self::web_settings()));
            state::set('websettings_time', time());
        } catch (\Throwable $e) {
            // Never break a page for monitoring.
            debugging('MDL Pulse could not store web settings: ' . get_class($e), DEBUG_DEVELOPER);
        }
    }

    /**
     * Current PHP settings and SAPI.
     *
     * @return array
     */
    public static function web_settings(): array {
        $settings = [];
        foreach (self::WEB_SETTINGS as $name) {
            $value = ini_get($name);
            $settings[$name] = $value === false ? null : (string)$value;
        }
        $opcache = null;
        if (function_exists('opcache_get_status')) {
            $status = @opcache_get_status(false);
            if (is_array($status)) {
                $memory = $status['memory_usage'] ?? [];
                $opcache = [
                    'enabled' => (bool)($status['opcache_enabled'] ?? false),
                    'used_bytes' => isset($memory['used_memory']) ? (int)$memory['used_memory'] : null,
                    'free_bytes' => isset($memory['free_memory']) ? (int)$memory['free_memory'] : null,
                    'hit_rate' => isset($status['opcache_statistics']['opcache_hit_rate'])
                        ? round($status['opcache_statistics']['opcache_hit_rate'], 2) : null,
                    'cache_full' => (bool)($status['cache_full'] ?? false),
                ];
            }
        }
        return ['sapi' => PHP_SAPI, 'version' => PHP_VERSION, 'settings' => $settings, 'opcache' => $opcache];
    }
}
