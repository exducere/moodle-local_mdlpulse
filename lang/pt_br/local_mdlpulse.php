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
 * Strings for local_mdlpulse, language pt_br.
 *
 * @package    local_mdlpulse
 * @copyright  2026 MDL Pulse
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agentid'] = 'ID do agente';
$string['backfilldays'] = 'Histórico de questionários a carregar na primeira vez (dias)';
$string['backfilldays_desc'] = 'Ao conectar o site, as tentativas concluídas nesses dias anteriores são enviadas, hora a hora, para os gráficos do histórico. Com 0, apenas as novas tentativas são enviadas.';
$string['datahdr'] = 'Dados enviados';
$string['datahdr_desc'] = 'Somente contagens e agregados são enviados. Nunca nomes, e-mails, endereços IP de usuários, respostas ou notas individuais, caminhos do servidor, nomes de host ou segredos. Você pode ver exatamente o que é enviado com «Pré-visualizar» na página de status.';
$string['disabled_notice'] = 'O envio está desativado nas configurações.';
$string['disconnect'] = 'Desconectar do MDL Pulse';
$string['disconnected'] = 'Este site não guarda mais a credencial do MDL Pulse. Revogue-a também no MDL Pulse.';
$string['enabled'] = 'Enviar dados ao MDL Pulse';
$string['enabled_desc'] = 'Quando desativado, as tarefas agendadas são executadas, mas não enviam nada. O MDL Pulse mostrará o site sem envios.';
$string['endpoint'] = 'Endereço do MDL Pulse';
$string['endpoint_desc'] = 'Endereço base da API do MDL Pulse. Mantenha o padrão (https://api.mdlpulse.app), a menos que o MDL Pulse indique outro. Deve usar HTTPS.';
$string['enrolledat'] = 'Conectado em';
$string['enrolmenttoken'] = 'Token de registro';
$string['enrolmenttoken_desc'] = 'Cole o token de uso único (mdlp_enr_…) exibido pelo MDL Pulse e salve. O site se conecta na hora; depois o token é apagado e substituído por uma credencial que nunca é exibida.';
$string['horizondays'] = 'Horizonte da agenda (dias)';
$string['horizondays_desc'] = 'Questionários, tarefas e sessões ao vivo que abrem ou fecham dentro desses dias são enviados para prever a carga.';
$string['lastaccepted'] = 'Último aceito';
$string['lastattempt'] = 'Última tentativa';
$string['lasterror'] = 'Último erro';
$string['notconnected_notice'] = 'Este site ainda não está conectado. Cole o token de registro nas <a href="{$a}">configurações</a>.';
$string['peakthreshold'] = 'Limite de pico (tentativas de questionário)';
$string['peakthreshold_desc'] = 'Enquanto houver mais tentativas de questionário ativas do que este número, a agenda horária pula suas consultas mais pesadas para não somar carga durante um pico. Com 0 nunca pula.';
$string['pluginname'] = 'MDL Pulse';
$string['preview'] = 'Pré-visualizar';
$string['preview_desc'] = 'Este é exatamente o JSON que seria enviado agora. Nada foi enviado.';
$string['preview_heading'] = 'Pré-visualização: {$a}';
$string['privacy:metadata'] = 'O plugin MDL Pulse não armazena dados pessoais. Ele envia ao MDL Pulse apenas contagens agregadas do site (usuários on-line, logins, tentativas de questionário, próximas atividades com o número esperado de participantes), nunca dados que identifiquem um usuário.';
$string['report'] = 'Relatório';
$string['report_activity'] = 'Atividade';
$string['report_activity_desc'] = 'A cada 5 minutos: logins e falhas de login, tentativas de questionário e envios de tarefas, usuários ativos.';
$string['report_agenda'] = 'Agenda';
$string['report_agenda_desc'] = 'A cada hora: próximos questionários, tarefas e sessões ao vivo com os participantes esperados, questionários por dia, resumo dos questionários encerrados e histórico por hora das tentativas concluídas.';
$string['report_heartbeat'] = 'Pulsação';
$string['report_heartbeat_desc'] = 'A cada minuto: usuários on-line, tentativas de questionário em andamento, cron, fila ad hoc, tarefas com falha e de longa execução, carga do servidor.';
$string['report_inventory'] = 'Inventário';
$string['report_inventory_desc'] = 'Todos os dias e após cada atualização: versão do Moodle, atualizações, status do sistema, verificações de segurança e desempenho, ambiente, configurações de PHP permitidas, banco de dados e plugins.';
$string['reports'] = 'Relatórios';
$string['sendnames'] = 'Enviar nomes de cursos e atividades';
$string['sendnames_desc'] = 'Torna os alertas de previsão acionáveis («Prova final, MAT101»). Se desativado, apenas identificadores são enviados.';
$string['sendnow'] = 'Enviar agora';
$string['sent_error'] = 'O relatório {$a->kind} não foi enviado: {$a->error}';
$string['sent_ok'] = 'O MDL Pulse aceitou o relatório {$a}.';
$string['settings'] = 'Configurações';
$string['settings_intro'] = 'O MDL Pulse monitora este Moodle e prevê os picos de carga antes que aconteçam. A conexão, os últimos envios e uma pré-visualização do que é enviado estão na <a href="{$a}">página de status</a>. O cron do Moodle deve ser executado a cada minuto.';
$string['status_connected'] = 'Conectado';
$string['status_error'] = 'Problema de conexão';
$string['status_notconnected'] = 'Não conectado';
$string['status_unauthorized'] = 'Credencial rejeitada: cole um novo token';
$string['statuspage'] = 'Status do MDL Pulse';
$string['task_activity'] = 'MDL Pulse: enviar atividade';
$string['task_agenda'] = 'MDL Pulse: enviar agenda e histórico de questionários';
$string['task_heartbeat'] = 'MDL Pulse: enviar pulsação';
$string['task_inventory'] = 'MDL Pulse: enviar inventário';
