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

/**
 * Every day and after each upgrade: version, plugins, Check API, environment and an allowlist of
 * server settings. phpinfo is never sent: no host name, kernel, paths, environment or secrets.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class inventory extends base {
    /** PHP settings that are sent (by value). */
    public const PHP_SETTINGS = ['memory_limit', 'max_execution_time', 'max_input_vars', 'upload_max_filesize',
        'post_max_size', 'max_input_time', 'session.gc_maxlifetime', 'opcache.enable', 'opcache.memory_consumption',
        'opcache.max_accelerated_files', 'realpath_cache_size', 'display_errors', 'file_uploads'];

    /**
     * Collect the report.
     *
     * @return array
     */
    public static function collect(): array {
        global $CFG;
        $data = [
            'moodle' => self::moodle(),
            'checks' => [
                'status' => self::safe('checks_status', fn() => self::checks('status')),
                'security' => self::safe('checks_security', fn() => self::checks('security')),
                'performance' => self::safe('checks_performance', fn() => self::checks('performance')),
            ],
            'environment' => self::safe('environment', fn() => self::environment()),
            'php' => self::safe('php', fn() => self::php()),
            'database' => self::safe('database', fn() => self::database()),
            'os_family' => PHP_OS_FAMILY,
            'caches' => self::safe('caches', fn() => self::caches()),
            'plugins' => self::safe('plugins', fn() => self::plugins()),
            'site' => self::safe('site', fn() => self::site()),
        ];
        $data['errors'] = self::take_errors();
        return ['data' => $data, 'commit' => ['inventory_version' => (string)$CFG->version]];
    }

    /**
     * Moodle version and update information.
     *
     * @return array
     */
    protected static function moodle(): array {
        global $CFG;
        $build = preg_match('/Build:\s*(\d+)/', (string)$CFG->release, $m) ? $m[1] : null;
        $release = trim(preg_replace('/\s*\(.*$/', '', (string)$CFG->release));
        $update = self::safe('update_check', function () {
            $checker = \core\update\checker::instance();
            if (!$checker->enabled()) {
                return ['enabled' => false];
            }
            $core = $checker->get_update_info('core', ['minmaturity' => MATURITY_STABLE]);
            $latest = null;
            foreach ((array)$core as $info) {
                if ($latest === null || $info->version > $latest->version) {
                    $latest = $info;
                }
            }
            $plugins = 0;
            foreach (\core_plugin_manager::instance()->get_plugins() as $type => $list) {
                foreach ($list as $plugin) {
                    if (!$plugin->is_standard() && $plugin->available_updates()) {
                        $plugins++;
                    }
                }
            }
            return [
                'enabled' => true,
                'last_fetched' => self::iso($checker->get_last_timefetched() ?: null),
                'core_available' => $latest ? ['version' => (string)$latest->version,
                    'release' => (string)($latest->release ?? '')] : null,
                'plugins_with_updates' => $plugins,
            ];
        });
        return [
            'release' => $release,
            'release_full' => (string)$CFG->release,
            'build' => $build,
            'version' => (string)$CFG->version,
            'branch' => (string)($CFG->branch ?? ''),
            'upgrade_pending' => self::safe('upgrade_pending', fn() => (bool)moodle_needs_upgrading()),
            'timezone' => \core_date::get_server_timezone(),
            'lang' => (string)($CFG->lang ?? 'en'),
            'updates' => $update,
        ];
    }

    /**
     * Environment requirements of the installed version and of the next major version.
     *
     * @return array
     */
    protected static function environment(): array {
        global $CFG;
        require_once($CFG->libdir . '/environmentlib.php');
        $current = normalize_version($CFG->release);
        $out = ['current' => self::environment_for($current), 'next' => null];
        $versions = self::safe('environment_versions', function () {
            $contents = load_environment_xml();
            return is_array($contents) ? get_list_of_environment_versions($contents) : [];
        }) ?? [];
        $next = null;
        foreach ($versions as $version) {
            if (version_compare($version, $current, '>') && ($next === null || version_compare($version, $next, '<'))) {
                // Only major branches (x.y) are announced in environment.xml.
                $next = $version;
            }
        }
        if ($next) {
            $out['next'] = self::environment_for($next);
        }
        return $out;
    }

    /**
     * Environment results for one version.
     *
     * @param string $version
     * @return array
     */
    protected static function environment_for(string $version): array {
        [$ok, $results] = check_moodle_environment($version, ENV_SELECT_RELEASE);
        $items = [];
        foreach ($results as $r) {
            $part = (string)$r->getPart();
            if ($part === 'custom_check' && $r->getStatus() && $r->getLevel() === 'optional') {
                continue; // Passing optional custom checks add nothing.
            }
            $items[] = [
                'part' => $part,
                // The database line carries the server build string: keep the engine name only.
                'info' => $part === 'database' ? strtok((string)$r->getInfo(), ' ') : (string)$r->getInfo(),
                'plugin' => (string)$r->getPluginName() ?: null,
                'level' => (string)$r->getLevel(),
                'ok' => (bool)$r->getStatus(),
                'needed' => $r->getNeededVersion() ? (string)$r->getNeededVersion() : null,
                'current' => $r->getCurrentVersion() ? self::short_version((string)$r->getCurrentVersion(), $part) : null,
                'error_code' => $r->getErrorCode() ?: null,
            ];
        }
        return ['version' => $version, 'ok' => (bool)$ok, 'results' => $items];
    }

    /**
     * Version number without distribution or build details ("17.12 (Debian 17.12-1.pgdg13+1)" gives "17.12").
     * The Moodle line keeps its build, which is public information.
     *
     * @param string $version
     * @param string $part environment part
     * @return string
     */
    public static function short_version(string $version, string $part): string {
        if ($part === 'moodle') {
            return $version;
        }
        return preg_match('/^\s*(\d+(?:\.\d+)*)/', $version, $m) ? $m[1] : $version;
    }

    /**
     * Allowlisted PHP information.
     *
     * @return array
     */
    protected static function php(): array {
        $settings = [];
        foreach (self::PHP_SETTINGS as $name) {
            $value = ini_get($name);
            $settings[$name] = $value === false ? null : (string)$value;
        }
        $opcache = null;
        if (function_exists('opcache_get_status')) {
            $status = @opcache_get_status(false);
            if (is_array($status)) {
                $memory = $status['memory_usage'] ?? [];
                $stats = $status['opcache_statistics'] ?? [];
                $opcache = [
                    'enabled' => (bool)($status['opcache_enabled'] ?? false),
                    'used_bytes' => isset($memory['used_memory']) ? (int)$memory['used_memory'] : null,
                    'free_bytes' => isset($memory['free_memory']) ? (int)$memory['free_memory'] : null,
                    'hit_rate' => isset($stats['opcache_hit_rate']) ? round($stats['opcache_hit_rate'], 2) : null,
                    'cache_full' => (bool)($status['cache_full'] ?? false),
                ];
            } else {
                $opcache = ['enabled' => false];
            }
        }
        $extensions = get_loaded_extensions();
        sort($extensions);
        return [
            'version' => PHP_VERSION,
            'sapi' => PHP_SAPI, // From cron this is "cli"; the web SAPI is not visible to a scheduled task.
            'int_size' => PHP_INT_SIZE * 8,
            'settings' => $settings,
            'opcache_cli' => $opcache,
            'extensions' => array_values(array_map('strtolower', $extensions)),
        ];
    }

    /**
     * Database engine and size.
     *
     * @return array
     */
    protected static function database(): array {
        global $DB;
        $info = $DB->get_server_info();
        $size = self::safe('database_size', function () use ($DB) {
            if ($DB->get_dbfamily() === 'postgres') {
                return (int)$DB->get_field_sql('SELECT pg_database_size(current_database())');
            }
            if ($DB->get_dbfamily() === 'mysql') {
                return (int)$DB->get_field_sql('SELECT SUM(data_length + index_length) FROM information_schema.tables
                    WHERE table_schema = DATABASE()');
            }
            return null;
        });
        return [
            'family' => $DB->get_dbfamily(),
            'driver' => $DB->get_dbvendor(),
            'version' => self::short_version((string)($info['version'] ?? ''), 'database'),
            'size_bytes' => $size,
        ];
    }

    /**
     * Where sessions and caches live (class names only, no connection strings).
     *
     * @return array
     */
    protected static function caches(): array {
        global $CFG;
        $handler = $CFG->session_handler_class ?? '\core\session\file';
        $stores = [];
        $config = \cache_config::instance();
        foreach ($config->get_all_stores() as $store) {
            $stores[] = (string)($store['plugin'] ?? '');
        }
        return [
            'session_handler' => ltrim(substr((string)$handler, strrpos((string)$handler, '\\') ?: 0), '\\'),
            'cache_stores' => array_values(array_unique(array_filter($stores))),
        ];
    }

    /**
     * Additional plugins with their versions, and counts of standard ones.
     *
     * @return array
     */
    protected static function plugins(): array {
        $additional = [];
        $standard = 0;
        $disabled = 0;
        foreach (\core_plugin_manager::instance()->get_plugins() as $type => $list) {
            foreach ($list as $plugin) {
                if ($plugin->is_standard()) {
                    $standard++;
                    continue;
                }
                $enabled = $plugin->is_enabled();
                if ($enabled === false) {
                    $disabled++;
                }
                $additional[] = [
                    'component' => $plugin->component,
                    'version' => $plugin->versiondb ? (string)$plugin->versiondb : null,
                    'version_disk' => $plugin->versiondisk ? (string)$plugin->versiondisk : null,
                    'release' => $plugin->release ? (string)$plugin->release : null,
                    'enabled' => $enabled,
                ];
            }
        }
        return ['standard_count' => $standard, 'additional_count' => count($additional),
            'additional_disabled' => $disabled, 'additional' => $additional];
    }

    /**
     * Site size (counts only).
     *
     * @return array
     */
    protected static function site(): array {
        global $DB;
        return [
            'courses' => $DB->count_records_select('course', 'id <> :site', ['site' => SITEID]),
            'courses_visible' => $DB->count_records_select('course', 'id <> :site AND visible = 1', ['site' => SITEID]),
            'users' => $DB->count_records('user', ['deleted' => 0]),
            'enrolments_active' => (int)$DB->get_field_sql("SELECT COUNT(1) FROM {user_enrolments} ue
                JOIN {enrol} e ON e.id = ue.enrolid WHERE ue.status = 0 AND e.status = 0"),
            'activities' => array_map('intval', $DB->get_records_sql_menu("SELECT m.name, COUNT(cm.id)
                FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module
                WHERE cm.deletioninprogress = 0 GROUP BY m.name")),
        ];
    }
}
