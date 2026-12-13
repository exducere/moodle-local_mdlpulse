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
 * Strings for local_mdlpulse, language de.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agentid'] = 'Agent-ID';
$string['backfilldays'] = 'Beim ersten Mal zu ladender Testverlauf (Tage)';
$string['backfilldays_desc'] = 'Beim Verbinden der Website werden die in diesen vergangenen Tagen beendeten Versuche Stunde für Stunde für die Verlaufsdiagramme gesendet. Bei 0 werden nur neue Versuche gesendet.';
$string['datahdr'] = 'Gesendete Daten';
$string['datahdr_desc'] = 'Es werden nur Zählungen und Aggregate gesendet. Niemals Namen, E-Mail-Adressen, IP-Adressen von Nutzer/innen, Antworten oder einzelne Bewertungen, Serverpfade, Hostnamen oder Geheimnisse. Mit „Vorschau“ auf der Statusseite sehen Sie genau, was gesendet wird.';
$string['disabled_notice'] = 'Das Senden ist in den Einstellungen ausgeschaltet.';
$string['disconnect'] = 'Von MDL Pulse trennen';
$string['disconnected'] = 'Diese Website speichert die MDL-Pulse-Zugangsdaten nicht mehr. Widerrufen Sie sie auch in MDL Pulse.';
$string['enabled'] = 'Daten an MDL Pulse senden';
$string['enabled_desc'] = 'Wenn ausgeschaltet, laufen die geplanten Aufgaben, senden aber nichts. MDL Pulse zeigt die Website dann als stumm an.';
$string['endpoint'] = 'MDL-Pulse-Adresse';
$string['endpoint_desc'] = 'Basisadresse der MDL-Pulse-API. Behalten Sie den Standardwert (https://api.mdlpulse.app), sofern MDL Pulse Ihnen keine andere Adresse nennt. Sie muss HTTPS verwenden.';
$string['enrolledat'] = 'Verbunden am';
$string['enrolmenttoken'] = 'Registrierungstoken';
$string['enrolmenttoken_desc'] = 'Fügen Sie das einmalige Token (mdlp_enr_…) aus MDL Pulse ein und speichern Sie. Die Website verbindet sich sofort; danach wird das Token gelöscht und durch Zugangsdaten ersetzt, die nie angezeigt werden.';
$string['horizondays'] = 'Zeitraum der Agenda (Tage)';
$string['horizondays_desc'] = 'Tests, Aufgaben und Live-Sitzungen, die innerhalb dieser Tage öffnen oder schließen, werden zur Lastprognose gesendet.';
$string['lastaccepted'] = 'Zuletzt angenommen';
$string['lastattempt'] = 'Letzter Versuch';
$string['lasterror'] = 'Letzter Fehler';
$string['notconnected_notice'] = 'Diese Website ist noch nicht verbunden. Fügen Sie das Registrierungstoken in den <a href="{$a}">Einstellungen</a> ein.';
$string['peakthreshold'] = 'Spitzenlast-Schwelle (Testversuche)';
$string['peakthreshold_desc'] = 'Solange mehr Testversuche als diese Zahl aktiv sind, überspringt die stündliche Agenda ihre aufwendigeren Abfragen, um während einer Spitzenlast keine zusätzliche Last zu erzeugen. Bei 0 wird nie übersprungen.';
$string['pluginname'] = 'MDL Pulse';
$string['preview'] = 'Vorschau';
$string['preview_desc'] = 'Dies ist genau das JSON, das jetzt gesendet würde. Es wurde nichts gesendet.';
$string['preview_heading'] = 'Vorschau: {$a}';
$string['privacy:metadata'] = 'Das Plugin MDL Pulse speichert keine personenbezogenen Daten. Es sendet an MDL Pulse nur aggregierte Zählungen der Website (Nutzer/innen online, Anmeldungen, Testversuche, anstehende Aktivitäten mit erwarteter Teilnehmerzahl), niemals Daten, die eine Person identifizieren.';
$string['report'] = 'Bericht';
$string['report_activity'] = 'Aktivität';
$string['report_activity_desc'] = 'Alle 5 Minuten: Anmeldungen und fehlgeschlagene Anmeldungen, Testversuche und Aufgabenabgaben, aktive Nutzer/innen.';
$string['report_agenda'] = 'Agenda';
$string['report_agenda_desc'] = 'Stündlich: anstehende Tests, Aufgaben und Live-Sitzungen mit erwarteten Teilnehmenden, Tests pro Tag, Zusammenfassung geschlossener Tests und stündlicher Verlauf beendeter Versuche.';
$string['report_heartbeat'] = 'Herzschlag';
$string['report_heartbeat_desc'] = 'Jede Minute: Nutzer/innen online, laufende Testversuche, Cron, Ad-hoc-Warteschlange, fehlgeschlagene und lang laufende Aufgaben, Serverlast.';
$string['report_inventory'] = 'Inventar';
$string['report_inventory_desc'] = 'Täglich und nach jedem Update: Moodle-Version, Updates, Systemstatus, Sicherheits- und Leistungsprüfungen, Umgebung, erlaubte PHP-Einstellungen, Datenbank und Plugins.';
$string['reports'] = 'Berichte';
$string['sendnames'] = 'Kurs- und Aktivitätsnamen senden';
$string['sendnames_desc'] = 'Macht Prognosewarnungen umsetzbar („Abschlussprüfung, MATH101“). Wenn ausgeschaltet, werden nur Kennungen gesendet.';
$string['sendnow'] = 'Jetzt senden';
$string['sent_error'] = 'Der Bericht {$a->kind} wurde nicht gesendet: {$a->error}';
$string['sent_ok'] = 'MDL Pulse hat den Bericht {$a} angenommen.';
$string['settings'] = 'Einstellungen';
$string['settings_intro'] = 'MDL Pulse überwacht dieses Moodle und sagt Lastspitzen voraus, bevor sie eintreten. Verbindung, letzte Berichte und eine Vorschau der gesendeten Daten finden Sie auf der <a href="{$a}">Statusseite</a>. Der Moodle-Cron muss jede Minute laufen.';
$string['status_connected'] = 'Verbunden';
$string['status_error'] = 'Verbindungsproblem';
$string['status_notconnected'] = 'Nicht verbunden';
$string['status_unauthorized'] = 'Zugangsdaten abgelehnt: neues Token einfügen';
$string['statuspage'] = 'MDL-Pulse-Status';
$string['task_activity'] = 'MDL Pulse: Aktivität senden';
$string['task_agenda'] = 'MDL Pulse: Agenda und Testverlauf senden';
$string['task_heartbeat'] = 'MDL Pulse: Herzschlag senden';
$string['task_inventory'] = 'MDL Pulse: Inventar senden';
