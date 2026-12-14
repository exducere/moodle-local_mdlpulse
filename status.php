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
 * Agent status page: connection, last reports, send now, preview what is sent, disconnect.
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_mdlpulse\local\state;
use local_mdlpulse\local\reporter;
use local_mdlpulse\local\enrolment;

admin_externalpage_setup('local_mdlpulse_status');

$action = optional_param('action', '', PARAM_ALPHA);
$kind = optional_param('kind', '', PARAM_ALPHA);
$pageurl = new moodle_url('/local/mdlpulse/status.php');
$preview = null;

if ($action !== '') {
    require_sesskey();
    if ($action === 'send' && isset(reporter::KINDS[$kind])) {
        $result = reporter::send($kind);
        $message = $result['ok'] ? get_string('sent_ok', 'local_mdlpulse', $kind)
            : get_string('sent_error', 'local_mdlpulse', (object)['kind' => $kind, 'error' => $result['error']]);
        redirect($pageurl, $message, null, $result['ok'] ? \core\output\notification::NOTIFY_SUCCESS
            : \core\output\notification::NOTIFY_ERROR);
    } else if ($action === 'preview' && isset(reporter::KINDS[$kind])) {
        $preview = reporter::build($kind)['payload'];
    } else if ($action === 'disconnect') {
        enrolment::disconnect();
        redirect($pageurl, get_string('disconnected', 'local_mdlpulse'));
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('statuspage', 'local_mdlpulse'));

$status = state::is_enrolled() ? state::get('status', state::STATUS_CONNECTED) : state::STATUS_NOT_CONNECTED;
$badge = [
    state::STATUS_CONNECTED => 'bg-success',
    state::STATUS_ERROR => 'bg-warning text-dark',
    state::STATUS_UNAUTHORIZED => 'bg-danger',
    state::STATUS_NOT_CONNECTED => 'bg-secondary',
][$status] ?? 'bg-secondary';

$fmt = fn($t) => $t ? userdate((int)$t, get_string('strftimedatetimeshort', 'langconfig')) : '-';
$rows = [
    [get_string('status'), html_writer::span(get_string('status_' . $status, 'local_mdlpulse'), 'badge ' . $badge)],
    [get_string('endpoint', 'local_mdlpulse'), s(state::endpoint() ?: '-')],
    [get_string('agentid', 'local_mdlpulse'), s(state::get('agentid', '-'))],
    [get_string('enrolledat', 'local_mdlpulse'), $fmt(state::get('enrolledat'))],
    [get_string('lasterror', 'local_mdlpulse'), s(state::get('lasterror', '-')) .
        (state::get('lasterrortime') ? ' (' . $fmt(state::get('lasterrortime')) . ')' : '')],
];
if (!state::is_enabled()) {
    echo $OUTPUT->notification(get_string('disabled_notice', 'local_mdlpulse'), 'warning');
}
if (!state::is_enrolled()) {
    $settingsurl = new moodle_url('/admin/settings.php', ['section' => 'local_mdlpulse']);
    echo $OUTPUT->notification(get_string('notconnected_notice', 'local_mdlpulse', $settingsurl->out()), 'info');
}
$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->data = $rows;
echo html_writer::table($table);

echo $OUTPUT->heading(get_string('reports', 'local_mdlpulse'), 3);
$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->head = [get_string('report', 'local_mdlpulse'), get_string('lastattempt', 'local_mdlpulse'),
    get_string('lastaccepted', 'local_mdlpulse'), get_string('actions')];
foreach (array_keys(reporter::KINDS) as $k) {
    $actions = [];
    if (state::is_enrolled()) {
        $actions[] = $OUTPUT->single_button(new moodle_url($pageurl, ['action' => 'send', 'kind' => $k,
            'sesskey' => sesskey()]), get_string('sendnow', 'local_mdlpulse'), 'post', ['primary' => false]);
    }
    $actions[] = $OUTPUT->single_button(new moodle_url($pageurl, ['action' => 'preview', 'kind' => $k,
        'sesskey' => sesskey()]), get_string('preview', 'local_mdlpulse'), 'post', ['primary' => false]);
    $table->data[] = [
        html_writer::tag('strong', get_string('report_' . $k, 'local_mdlpulse')) . html_writer::div(
            get_string('report_' . $k . '_desc', 'local_mdlpulse'),
            'small text-muted'
        ),
        $fmt(state::get('lastattempt_' . $k)),
        $fmt(state::get('lastok_' . $k)),
        html_writer::div(implode(' ', $actions), 'd-flex gap-2'),
    ];
}
echo html_writer::table($table);

if ($preview !== null) {
    echo $OUTPUT->heading(get_string('preview_heading', 'local_mdlpulse', $kind), 3);
    echo html_writer::tag('p', get_string('preview_desc', 'local_mdlpulse'));
    echo html_writer::tag(
        'pre',
        s(json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
        ['class' => 'bg-light p-3 border rounded', 'style' => 'max-height: 40rem; overflow: auto']
    );
}

if (state::is_enrolled()) {
    echo $OUTPUT->single_button(
        new moodle_url($pageurl, ['action' => 'disconnect', 'sesskey' => sesskey()]),
        get_string('disconnect', 'local_mdlpulse'),
        'post',
        ['primary' => false]
    );
}
echo $OUTPUT->footer();
