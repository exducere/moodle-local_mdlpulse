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
 * Strings for local_mdlpulse, language es.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agentid'] = 'ID del agente';
$string['backfilldays'] = 'Histórico de cuestionarios a cargar la primera vez (días)';
$string['backfilldays_desc'] = 'Al conectar el sitio se envían, hora a hora, los intentos terminados en estos días anteriores, para las gráficas del histórico. Con 0 solo se envían los intentos nuevos.';
$string['datahdr'] = 'Datos que se envían';
$string['datahdr_desc'] = 'Solo se envían conteos y agregados. Nunca nombres, correos, direcciones IP de usuarios, respuestas ni notas individuales, rutas del servidor, nombres de host ni secretos. Puede ver exactamente lo que se envía con «Vista previa» en la página de estado.';
$string['disabled_notice'] = 'El envío está desactivado en los ajustes.';
$string['disconnect'] = 'Desconectar de MDL Pulse';
$string['disconnected'] = 'Este sitio ya no guarda la credencial de MDL Pulse. Revóquela también en MDL Pulse.';
$string['enabled'] = 'Enviar datos a MDL Pulse';
$string['enabled_desc'] = 'Si está desactivado, las tareas programadas se ejecutan pero no envían nada. MDL Pulse mostrará el sitio sin envíos.';
$string['endpoint'] = 'Dirección de MDL Pulse';
$string['endpoint_desc'] = 'Dirección base de la API de MDL Pulse. Deje el valor por defecto (https://api.mdlpulse.app) salvo que MDL Pulse le indique otra. Debe usar HTTPS.';
$string['enrolledat'] = 'Conectado el';
$string['enrolmenttoken'] = 'Token de enrolamiento';
$string['enrolmenttoken_desc'] = 'Pegue el token de un solo uso (mdlp_enr_…) que muestra MDL Pulse y guarde. El sitio se conecta en el momento; después el token se borra y se reemplaza por una credencial que nunca se muestra.';
$string['horizondays'] = 'Horizonte de la agenda (días)';
$string['horizondays_desc'] = 'Se envían los cuestionarios, tareas y sesiones en vivo que abren o cierran dentro de estos días, para prever la carga.';
$string['lastaccepted'] = 'Último aceptado';
$string['lastattempt'] = 'Último intento';
$string['lasterror'] = 'Último error';
$string['notconnected_notice'] = 'Este sitio aún no está conectado. Pegue el token de enrolamiento en los <a href="{$a}">ajustes</a>.';
$string['peakthreshold'] = 'Umbral de pico (intentos de cuestionario)';
$string['peakthreshold_desc'] = 'Mientras haya más intentos de cuestionario activos que este número, la agenda horaria omite sus consultas más pesadas para no sumar carga durante un pico. Con 0 nunca se omiten.';
$string['pluginname'] = 'MDL Pulse';
$string['preview'] = 'Vista previa';
$string['preview_desc'] = 'Este es exactamente el JSON que se enviaría ahora. No se ha enviado nada.';
$string['preview_heading'] = 'Vista previa: {$a}';
$string['privacy:metadata'] = 'El plugin MDL Pulse no guarda datos personales. Envía a MDL Pulse solo conteos agregados del sitio (usuarios en línea, inicios de sesión, intentos de cuestionario, próximas actividades con su número esperado de participantes), nunca datos que identifiquen a un usuario.';
$string['report'] = 'Informe';
$string['report_activity'] = 'Actividad';
$string['report_activity_desc'] = 'Cada 5 minutos: inicios de sesión y fallidos, intentos de cuestionario y entregas de tareas, usuarios activos.';
$string['report_agenda'] = 'Agenda';
$string['report_agenda_desc'] = 'Cada hora: próximos cuestionarios, tareas y sesiones en vivo con los participantes esperados, cuestionarios por día, resumen de los cuestionarios cerrados e histórico por hora de los intentos terminados.';
$string['report_heartbeat'] = 'Latido';
$string['report_heartbeat_desc'] = 'Cada minuto: usuarios en línea, intentos de cuestionario en curso, cron, cola ad hoc, tareas fallidas y de larga ejecución, carga del servidor.';
$string['report_inventory'] = 'Inventario';
$string['report_inventory_desc'] = 'Cada día y tras cada actualización: versión de Moodle, actualizaciones, estado del sistema, comprobaciones de seguridad y rendimiento, entorno, ajustes de PHP permitidos, base de datos y plugins.';
$string['reports'] = 'Informes';
$string['sendnames'] = 'Enviar nombres de cursos y actividades';
$string['sendnames_desc'] = 'Hace que las alertas de previsión sean accionables («Examen final, MAT101»). Si se desactiva, solo se envían identificadores.';
$string['sendnow'] = 'Enviar ahora';
$string['sent_error'] = 'No se envió el informe {$a->kind}: {$a->error}';
$string['sent_ok'] = 'MDL Pulse aceptó el informe {$a}.';
$string['settings'] = 'Ajustes';
$string['settings_intro'] = 'MDL Pulse monitorea este Moodle y prevé los picos de carga antes de que ocurran. La conexión, los últimos envíos y una vista previa de lo que se envía están en la <a href="{$a}">página de estado</a>. El cron de Moodle debe ejecutarse cada minuto.';
$string['status_connected'] = 'Conectado';
$string['status_error'] = 'Problema de conexión';
$string['status_notconnected'] = 'No conectado';
$string['status_unauthorized'] = 'Credencial rechazada: pegue un token nuevo';
$string['statuspage'] = 'Estado de MDL Pulse';
$string['task_activity'] = 'MDL Pulse: enviar actividad';
$string['task_agenda'] = 'MDL Pulse: enviar agenda e histórico de cuestionarios';
$string['task_heartbeat'] = 'MDL Pulse: enviar latido';
$string['task_inventory'] = 'MDL Pulse: enviar inventario';
