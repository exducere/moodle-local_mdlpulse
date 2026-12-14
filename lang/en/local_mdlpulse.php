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
 * Strings for local_mdlpulse, language en.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agentid'] = 'Agent ID';
$string['backfilldays'] = 'Quiz history to load the first time (days)';
$string['backfilldays_desc'] = 'When the site is connected, attempts finished during these past days are sent, hour by hour, for the history charts. Empty or 0 means the default, 30 days.';
$string['datahdr'] = 'Data sent';
$string['datahdr_desc'] = 'Only counts and aggregates are sent. Never names, email addresses, IP addresses of users, answers or grades of individual users, server paths, host names or secrets. You can see exactly what is sent with Preview on the status page.';
$string['disabled_notice'] = 'Sending is switched off in the settings.';
$string['disconnect'] = 'Disconnect from MDL Pulse';
$string['disconnected'] = 'This site no longer holds the MDL Pulse credential. Revoke it in MDL Pulse too.';
$string['enabled'] = 'Send data to MDL Pulse';
$string['enabled_desc'] = 'When off, the scheduled tasks run but send nothing. MDL Pulse will then report the site as silent.';
$string['endpoint'] = 'MDL Pulse address';
$string['enrolledat'] = 'Connected on';
$string['enrolmenttoken'] = 'Enrolment token';
$string['enrolmenttoken_desc'] = 'Paste the one-time token (mdlp_enr_…) shown by MDL Pulse and save. The site connects at once; the token is then deleted and replaced by a credential that is never shown.';
$string['horizondays'] = 'Agenda horizon (days)';
$string['horizondays_desc'] = 'Quizzes, assignments and live sessions that open or close within these days are sent to forecast the load. Empty or 0 means the default, 14 days.';
$string['lastaccepted'] = 'Last accepted';
$string['lastattempt'] = 'Last attempt';
$string['lasterror'] = 'Last error';
$string['notconnected_notice'] = 'This site is not connected yet. Paste the enrolment token in the <a href="{$a}">settings</a>.';
$string['peakthreshold'] = 'Peak threshold (quiz attempts)';
$string['peakthreshold_desc'] = 'While more quiz attempts than this are active, the hourly agenda skips its heavier queries so as not to add load during a peak. 0 never skips.';
$string['pluginname'] = 'MDL Pulse';
$string['preview'] = 'Preview';
$string['preview_desc'] = 'This is exactly the JSON that would be sent now. Nothing was sent.';
$string['preview_heading'] = 'Preview: {$a}';
$string['privacy:metadata'] = 'The MDL Pulse plugin stores no personal data. It sends the external MDL Pulse service (https://mdlpulse.app) only aggregated data about the site: counts of users, logins, quiz attempts and submissions, upcoming activities with their expected number of participants, usage time and file storage totals, and server and Moodle health information. No data that identifies a user is sent.';
$string['report'] = 'Report';
$string['report_activity'] = 'Activity';
$string['report_activity_desc'] = 'Every 5 minutes: logins and failed logins, quiz attempts and assignment submissions (also per activity), active and deleted users.';
$string['report_agenda'] = 'Agenda';
$string['report_agenda_desc'] = 'Every hour: upcoming quizzes, assignments and live sessions with expected participants, quizzes per day, summary of closed quizzes and hourly history of finished attempts.';
$string['report_heartbeat'] = 'Heartbeat';
$string['report_heartbeat_desc'] = 'Every minute: users online, quiz attempts in progress, cron, ad hoc queue, failed and long running tasks, server load.';
$string['report_inventory'] = 'Inventory';
$string['report_inventory_desc'] = 'Every day and after each upgrade: Moodle version, updates of Moodle and plugins, system status, security and performance checks, environment, allowed PHP settings of cron and web, operating system, database, file storage and plugins.';
$string['reports'] = 'Reports';
$string['sendnames'] = 'Send course and activity names';
$string['sendnames_desc'] = 'Makes forecast alerts actionable ("Final exam, MATH101"). When off, only identifiers are sent.';
$string['sendnow'] = 'Send now';
$string['sent_error'] = 'The {$a->kind} report was not sent: {$a->error}';
$string['sent_ok'] = 'MDL Pulse accepted the {$a} report.';
$string['settings'] = 'Settings';
$string['settings_intro'] = 'MDL Pulse monitors this Moodle and forecasts load peaks before they happen. The connection, the last reports and a preview of what is sent are on the <a href="{$a}">status page</a>. The Moodle cron must run every minute.';
$string['status_connected'] = 'Connected';
$string['status_error'] = 'Connection problem';
$string['status_notconnected'] = 'Not connected';
$string['status_unauthorized'] = 'Credential rejected: paste a new token';
$string['statuspage'] = 'MDL Pulse status';
$string['task_activity'] = 'MDL Pulse: send activity';
$string['task_agenda'] = 'MDL Pulse: send agenda and quiz history';
$string['task_heartbeat'] = 'MDL Pulse: send heartbeat';
$string['task_inventory'] = 'MDL Pulse: send inventory';
