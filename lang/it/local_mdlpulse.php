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
 * Strings for local_mdlpulse, language it.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agentid'] = 'ID dell\'agente';
$string['backfilldays'] = 'Storico dei quiz da caricare la prima volta (giorni)';
$string['backfilldays_desc'] = 'Quando il sito viene collegato, i tentativi terminati negli ultimi giorni vengono inviati, ora per ora, per i grafici dello storico. Con 0 vengono inviati solo i nuovi tentativi.';
$string['datahdr'] = 'Dati inviati';
$string['datahdr_desc'] = 'Vengono inviati solo conteggi e aggregati. Mai nomi, indirizzi email, indirizzi IP degli utenti, risposte o voti individuali, percorsi del server, nomi host o segreti. Con «Anteprima» nella pagina di stato puoi vedere esattamente cosa viene inviato.';
$string['disabled_notice'] = 'L\'invio è disattivato nelle impostazioni.';
$string['disconnect'] = 'Disconnetti da MDL Pulse';
$string['disconnected'] = 'Questo sito non conserva più la credenziale di MDL Pulse. Revocala anche in MDL Pulse.';
$string['enabled'] = 'Invia dati a MDL Pulse';
$string['enabled_desc'] = 'Se disattivato, le attività pianificate vengono eseguite ma non inviano nulla. MDL Pulse mostrerà il sito come silenzioso.';
$string['endpoint'] = 'Indirizzo di MDL Pulse';
$string['endpoint_desc'] = 'Indirizzo base dell\'API di MDL Pulse. Lascia il valore predefinito (https://api.mdlpulse.app) a meno che MDL Pulse non te ne indichi un altro. Deve usare HTTPS.';
$string['enrolledat'] = 'Collegato il';
$string['enrolmenttoken'] = 'Token di registrazione';
$string['enrolmenttoken_desc'] = 'Incolla il token monouso (mdlp_enr_…) mostrato da MDL Pulse e salva. Il sito si collega subito; poi il token viene eliminato e sostituito da una credenziale che non viene mai mostrata.';
$string['horizondays'] = 'Orizzonte dell\'agenda (giorni)';
$string['horizondays_desc'] = 'Quiz, compiti e sessioni dal vivo che aprono o chiudono entro questi giorni vengono inviati per prevedere il carico.';
$string['lastaccepted'] = 'Ultimo accettato';
$string['lastattempt'] = 'Ultimo tentativo';
$string['lasterror'] = 'Ultimo errore';
$string['notconnected_notice'] = 'Questo sito non è ancora collegato. Incolla il token di registrazione nelle <a href="{$a}">impostazioni</a>.';
$string['peakthreshold'] = 'Soglia di picco (tentativi di quiz)';
$string['peakthreshold_desc'] = 'Finché sono attivi più tentativi di quiz di questo numero, l\'agenda oraria salta le query più pesanti per non aggiungere carico durante un picco. Con 0 non salta mai.';
$string['pluginname'] = 'MDL Pulse';
$string['preview'] = 'Anteprima';
$string['preview_desc'] = 'Questo è esattamente il JSON che verrebbe inviato ora. Non è stato inviato nulla.';
$string['preview_heading'] = 'Anteprima: {$a}';
$string['privacy:metadata'] = 'Il plugin MDL Pulse non memorizza dati personali. Invia a MDL Pulse solo conteggi aggregati del sito (utenti online, accessi, tentativi di quiz, prossime attività con il numero previsto di partecipanti), mai dati che identificano un utente.';
$string['report'] = 'Rapporto';
$string['report_activity'] = 'Attività';
$string['report_activity_desc'] = 'Ogni 5 minuti: accessi e accessi falliti, tentativi di quiz e consegne di compiti, utenti attivi.';
$string['report_agenda'] = 'Agenda';
$string['report_agenda_desc'] = 'Ogni ora: prossimi quiz, compiti e sessioni dal vivo con i partecipanti previsti, quiz per giorno, riepilogo dei quiz chiusi e storico orario dei tentativi terminati.';
$string['report_heartbeat'] = 'Battito';
$string['report_heartbeat_desc'] = 'Ogni minuto: utenti online, tentativi di quiz in corso, cron, coda ad hoc, attività fallite e di lunga durata, carico del server.';
$string['report_inventory'] = 'Inventario';
$string['report_inventory_desc'] = 'Ogni giorno e dopo ogni aggiornamento: versione di Moodle, aggiornamenti, stato del sistema, controlli di sicurezza e prestazioni, ambiente, impostazioni PHP consentite, database e plugin.';
$string['reports'] = 'Rapporti';
$string['sendnames'] = 'Invia i nomi di corsi e attività';
$string['sendnames_desc'] = 'Rende gli avvisi di previsione utilizzabili («Esame finale, MAT101»). Se disattivato, vengono inviati solo identificativi.';
$string['sendnow'] = 'Invia ora';
$string['sent_error'] = 'Il rapporto {$a->kind} non è stato inviato: {$a->error}';
$string['sent_ok'] = 'MDL Pulse ha accettato il rapporto {$a}.';
$string['settings'] = 'Impostazioni';
$string['settings_intro'] = 'MDL Pulse monitora questo Moodle e prevede i picchi di carico prima che si verifichino. La connessione, gli ultimi invii e un\'anteprima di ciò che viene inviato sono nella <a href="{$a}">pagina di stato</a>. Il cron di Moodle deve essere eseguito ogni minuto.';
$string['status_connected'] = 'Collegato';
$string['status_error'] = 'Problema di connessione';
$string['status_notconnected'] = 'Non collegato';
$string['status_unauthorized'] = 'Credenziale rifiutata: incolla un nuovo token';
$string['statuspage'] = 'Stato di MDL Pulse';
$string['task_activity'] = 'MDL Pulse: invia attività';
$string['task_agenda'] = 'MDL Pulse: invia agenda e storico dei quiz';
$string['task_heartbeat'] = 'MDL Pulse: invia battito';
$string['task_inventory'] = 'MDL Pulse: invia inventario';
