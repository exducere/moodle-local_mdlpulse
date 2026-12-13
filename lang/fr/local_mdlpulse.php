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
 * Strings for local_mdlpulse, language fr.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agentid'] = 'ID de l\'agent';
$string['backfilldays'] = 'Historique des tests à charger la première fois (jours)';
$string['backfilldays_desc'] = 'Lors de la connexion du site, les tentatives terminées pendant ces derniers jours sont envoyées, heure par heure, pour les graphiques d\'historique. Avec 0, seules les nouvelles tentatives sont envoyées.';
$string['datahdr'] = 'Données envoyées';
$string['datahdr_desc'] = 'Seuls des comptages et des agrégats sont envoyés. Jamais de noms, d\'adresses de courriel, d\'adresses IP d\'utilisateurs, de réponses ou de notes individuelles, de chemins du serveur, de noms d\'hôte ni de secrets. Vous pouvez voir exactement ce qui est envoyé avec « Aperçu » sur la page d\'état.';
$string['disabled_notice'] = 'L\'envoi est désactivé dans les paramètres.';
$string['disconnect'] = 'Déconnecter de MDL Pulse';
$string['disconnected'] = 'Ce site ne conserve plus l\'identifiant MDL Pulse. Révoquez-le aussi dans MDL Pulse.';
$string['enabled'] = 'Envoyer les données à MDL Pulse';
$string['enabled_desc'] = 'Si désactivé, les tâches planifiées s\'exécutent mais n\'envoient rien. MDL Pulse indiquera alors que le site n\'envoie plus rien.';
$string['endpoint'] = 'Adresse de MDL Pulse';
$string['endpoint_desc'] = 'Adresse de base de l\'API MDL Pulse. Gardez la valeur par défaut (https://api.mdlpulse.app) sauf si MDL Pulse vous en indique une autre. Elle doit utiliser HTTPS.';
$string['enrolledat'] = 'Connecté le';
$string['enrolmenttoken'] = 'Jeton d\'enregistrement';
$string['enrolmenttoken_desc'] = 'Collez le jeton à usage unique (mdlp_enr_…) affiché par MDL Pulse et enregistrez. Le site se connecte immédiatement ; le jeton est ensuite supprimé et remplacé par un identifiant qui n\'est jamais affiché.';
$string['horizondays'] = 'Horizon de l\'agenda (jours)';
$string['horizondays_desc'] = 'Les tests, devoirs et sessions en direct qui ouvrent ou ferment pendant ces jours sont envoyés pour prévoir la charge.';
$string['lastaccepted'] = 'Dernier accepté';
$string['lastattempt'] = 'Dernier essai';
$string['lasterror'] = 'Dernière erreur';
$string['notconnected_notice'] = 'Ce site n\'est pas encore connecté. Collez le jeton d\'enregistrement dans les <a href="{$a}">paramètres</a>.';
$string['peakthreshold'] = 'Seuil de pic (tentatives de test)';
$string['peakthreshold_desc'] = 'Tant que plus de tentatives de test que ce nombre sont actives, l\'agenda horaire saute ses requêtes les plus lourdes pour ne pas ajouter de charge pendant un pic. Avec 0, rien n\'est sauté.';
$string['pluginname'] = 'MDL Pulse';
$string['preview'] = 'Aperçu';
$string['preview_desc'] = 'Voici exactement le JSON qui serait envoyé maintenant. Rien n\'a été envoyé.';
$string['preview_heading'] = 'Aperçu : {$a}';
$string['privacy:metadata'] = 'Le plugin MDL Pulse ne stocke aucune donnée personnelle. Il envoie à MDL Pulse uniquement des comptages agrégés du site (utilisateurs en ligne, connexions, tentatives de test, activités à venir avec leur nombre prévu de participants), jamais de données identifiant un utilisateur.';
$string['report'] = 'Rapport';
$string['report_activity'] = 'Activité';
$string['report_activity_desc'] = 'Toutes les 5 minutes : connexions et échecs de connexion, tentatives de test et remises de devoirs, utilisateurs actifs.';
$string['report_agenda'] = 'Agenda';
$string['report_agenda_desc'] = 'Toutes les heures : tests, devoirs et sessions en direct à venir avec les participants attendus, tests par jour, résumé des tests fermés et historique horaire des tentatives terminées.';
$string['report_heartbeat'] = 'Pulsation';
$string['report_heartbeat_desc'] = 'Chaque minute : utilisateurs en ligne, tentatives de test en cours, cron, file ad hoc, tâches en échec et de longue durée, charge du serveur.';
$string['report_inventory'] = 'Inventaire';
$string['report_inventory_desc'] = 'Chaque jour et après chaque mise à jour : version de Moodle, mises à jour, état du système, contrôles de sécurité et de performance, environnement, paramètres PHP autorisés, base de données et plugins.';
$string['reports'] = 'Rapports';
$string['sendnames'] = 'Envoyer les noms des cours et des activités';
$string['sendnames_desc'] = 'Rend les alertes de prévision exploitables (« Examen final, MATH101 »). Si désactivé, seuls des identifiants sont envoyés.';
$string['sendnow'] = 'Envoyer maintenant';
$string['sent_error'] = 'Le rapport {$a->kind} n\'a pas été envoyé : {$a->error}';
$string['sent_ok'] = 'MDL Pulse a accepté le rapport {$a}.';
$string['settings'] = 'Paramètres';
$string['settings_intro'] = 'MDL Pulse surveille ce Moodle et prévoit les pics de charge avant qu\'ils ne surviennent. La connexion, les derniers envois et un aperçu de ce qui est envoyé se trouvent sur la <a href="{$a}">page d\'état</a>. Le cron de Moodle doit s\'exécuter chaque minute.';
$string['status_connected'] = 'Connecté';
$string['status_error'] = 'Problème de connexion';
$string['status_notconnected'] = 'Non connecté';
$string['status_unauthorized'] = 'Identifiant refusé : collez un nouveau jeton';
$string['statuspage'] = 'État de MDL Pulse';
$string['task_activity'] = 'MDL Pulse : envoyer l\'activité';
$string['task_agenda'] = 'MDL Pulse : envoyer l\'agenda et l\'historique des tests';
$string['task_heartbeat'] = 'MDL Pulse : envoyer la pulsation';
$string['task_inventory'] = 'MDL Pulse : envoyer l\'inventaire';
