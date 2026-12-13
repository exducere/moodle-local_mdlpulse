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
 * Admin settings.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category(
        'local_mdlpulse_category',
        get_string('pluginname', 'local_mdlpulse')
    ));

    $settings = new admin_settingpage('local_mdlpulse', get_string('settings', 'local_mdlpulse'));
    if ($ADMIN->fulltree) {
        $statusurl = new moodle_url('/local/mdlpulse/status.php');
        $settings->add(new admin_setting_heading(
            'local_mdlpulse/intro',
            '',
            get_string('settings_intro', 'local_mdlpulse', $statusurl->out())
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_mdlpulse/enabled',
            get_string('enabled', 'local_mdlpulse'),
            get_string('enabled_desc', 'local_mdlpulse'),
            1
        ));

        // The endpoint must come before the token: the token callback uses it right away.
        $settings->add(new admin_setting_configtext(
            'local_mdlpulse/endpoint',
            get_string('endpoint', 'local_mdlpulse'),
            get_string('endpoint_desc', 'local_mdlpulse'),
            \local_mdlpulse\local\state::DEFAULT_ENDPOINT,
            PARAM_URL,
            60
        ));

        $token = new admin_setting_configtext(
            'local_mdlpulse/enrolmenttoken',
            get_string('enrolmenttoken', 'local_mdlpulse'),
            get_string('enrolmenttoken_desc', 'local_mdlpulse'),
            '',
            PARAM_ALPHANUMEXT,
            60
        );
        $token->set_updatedcallback('local_mdlpulse_enrolment_token_updated');
        $settings->add($token);

        $settings->add(new admin_setting_heading(
            'local_mdlpulse/datahdr',
            get_string('datahdr', 'local_mdlpulse'),
            get_string('datahdr_desc', 'local_mdlpulse')
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_mdlpulse/sendnames',
            get_string('sendnames', 'local_mdlpulse'),
            get_string('sendnames_desc', 'local_mdlpulse'),
            1
        ));

        $settings->add(new admin_setting_configtext(
            'local_mdlpulse/horizondays',
            get_string('horizondays', 'local_mdlpulse'),
            get_string('horizondays_desc', 'local_mdlpulse'),
            14,
            PARAM_INT,
            4
        ));

        $settings->add(new admin_setting_configtext(
            'local_mdlpulse/backfilldays',
            get_string('backfilldays', 'local_mdlpulse'),
            get_string('backfilldays_desc', 'local_mdlpulse'),
            30,
            PARAM_INT,
            4
        ));

        $settings->add(new admin_setting_configtext(
            'local_mdlpulse/peakthreshold',
            get_string('peakthreshold', 'local_mdlpulse'),
            get_string('peakthreshold_desc', 'local_mdlpulse'),
            300,
            PARAM_INT,
            6
        ));
    }
    $ADMIN->add('local_mdlpulse_category', $settings);
    $ADMIN->add('local_mdlpulse_category', new admin_externalpage(
        'local_mdlpulse_status',
        get_string('statuspage', 'local_mdlpulse'),
        new moodle_url('/local/mdlpulse/status.php')
    ));
}
