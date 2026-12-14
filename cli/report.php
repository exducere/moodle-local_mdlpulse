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
 * CLI: preview or send a report.
 *
 *   php local/mdlpulse/cli/report.php --kind=heartbeat --preview
 *   php local/mdlpulse/cli/report.php --kind=all --send
 *
 * @package    local_mdlpulse
 * @copyright  2026 Exducere Online <https://mdlpulse.app>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_mdlpulse\local\reporter;

[$options, $unrecognised] = cli_get_params(
    ['kind' => 'heartbeat', 'preview' => false, 'send' => false, 'help' => false],
    ['k' => 'kind', 'p' => 'preview', 's' => 'send', 'h' => 'help']
);

if ($options['help'] || (!$options['preview'] && !$options['send'])) {
    cli_writeln("Preview or send an MDL Pulse report.\n\n--kind=heartbeat|activity|agenda|inventory|all\n" .
        "--preview  print the JSON that would be sent\n--send     send it now");
    exit(0);
}
$kinds = $options['kind'] === 'all' ? array_keys(reporter::KINDS) : [$options['kind']];
foreach ($kinds as $kind) {
    if (!isset(reporter::KINDS[$kind])) {
        cli_error('Unknown kind ' . $kind);
    }
    if ($options['preview']) {
        cli_writeln(json_encode(reporter::build($kind)['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES |
            JSON_UNESCAPED_UNICODE));
    }
    if ($options['send']) {
        $result = reporter::send($kind);
        cli_writeln($kind . ': ' . ($result['ok'] ? 'accepted' : 'not sent (' . $result['error'] . ', HTTP ' .
            $result['status'] . ')'));
    }
}
