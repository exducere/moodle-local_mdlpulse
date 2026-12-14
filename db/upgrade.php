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

/**
 * Upgrade steps.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_mdlpulse_upgrade($oldversion) {
    if ($oldversion < 2026121300) {
        // The API address is no longer an admin setting: drop any stored value so the fixed address is used.
        unset_config('endpoint', 'local_mdlpulse');
        // Empty or zero values were saved by mistake on some sites: put the defaults back.
        foreach (['horizondays' => 14, 'backfilldays' => 30] as $name => $default) {
            if ((int)get_config('local_mdlpulse', $name) <= 0) {
                set_config($name, $default, 'local_mdlpulse');
            }
        }
        upgrade_plugin_savepoint(true, 2026121300, 'local', 'mdlpulse');
    }
    return true;
}
