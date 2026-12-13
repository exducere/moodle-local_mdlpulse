# MDL Pulse para Moodle (`local_mdlpulse`)

Agente de MDL Pulse. Envía a la plataforma datos **agregados** de este Moodle para vigilarlo y, sobre todo, **prever la carga antes de que el sitio falle**: cuestionarios y entregas que vienen, con sus alumnos esperados, y el histórico de los cuestionarios rendidos para gráficas e informes.

- Moodle 4.4 a 5.3 (probado en 4.4.12 con PHP 8.3 y 5.3.2 con PHP 8.4, PostgreSQL 17). MySQL/MariaDB soportados por diseño, sin probar aún.
- Sin tablas propias: el estado vive en `config_plugins`.
- Descarga: <https://download.mdlpulse.app/moodle/local_mdlpulse/latest.zip> (versiones concretas en `…/local_mdlpulse/local_mdlpulse-<versión>.zip`).
- Documentación: <https://docs.mdlpulse.app/moodle/>.
- Contrato de la API: `contracts/agent-api-v1.md` del repositorio de MDL Pulse.

## Instalación

1. Copie la carpeta como `local/mdlpulse` (en Moodle 5.1 o posterior: `public/local/mdlpulse`), o descargue el zip de download.mdlpulse.app e instálelo desde *Administración del sitio › Extensiones › Instalar plugins*.
2. En *Extensiones › Locales › MDL Pulse › Ajustes* pegue el token de enrolamiento (`mdlp_enr_…`). Al guardar, el sitio se conecta y el token se borra.
3. Compruebe en *MDL Pulse › Estado de MDL Pulse* que aparece «Conectado». Ahí puede ver la vista previa exacta de cada envío.

El cron de Moodle debe ejecutarse cada minuto.

## Qué envía

| Informe | Tarea programada | Frecuencia | Contenido |
|---|---|---|---|
| Latido | `send_heartbeat` | 1 min | Usuarios en línea, intentos de cuestionario en curso, inicios de sesión y fallidos, cron, cola ad hoc, tareas fallidas y largas, mantenimiento, carga, memoria, disco y conexiones de base de datos |
| Actividad | `send_activity` | 5 min | Inicios de sesión, intentos y entregas en la ventana (también por cuestionario y por tarea), usuarios activos 24 h/7 d/30 d, altas, borrados y matrículas nuevas |
| Agenda | `send_agenda` | 1 h | Cuestionarios, tareas y sesiones de BigBlueButton de los próximos 14 días con alumnos esperados, cuestionarios por día, resumen de cada cuestionario cerrado (intentos, duración, pico de concurrencia y curva) e histórico por hora de intentos terminados. Tiempo de uso por día (sesiones, media y mediana por usuario). Estado del sistema (Check API) |
| Inventario | `send_inventory` | 24 h y tras actualizar | Versión, actualizaciones (también de plugins), comprobaciones de estado, seguridad y rendimiento con su texto, entorno de la versión actual y la siguiente, ajustes de PHP permitidos del cron y de la web, distribución del sistema, base de datos, cachés, almacenamiento de archivos (total, crecimiento, por tipo, componente y curso) y plugins adicionales |

Nunca envía nombres de usuarios, correos, IP, respuestas, notas individuales, nombres de archivos, phpinfo, rutas, nombre del host ni secretos. En el texto de las comprobaciones las rutas del servidor se sustituyen por `[dataroot]`, `[dirroot]`… Los nombres de cursos y actividades se pueden desactivar.

Los ajustes de PHP de la web se toman, como mucho cada 6 horas, durante una visita normal a una página, y viajan en el siguiente inventario. El cálculo del almacenamiento y la agenda pesada se saltan durante un pico de cuestionarios.

## Ajustes

| Ajuste | Defecto | Para qué |
|---|---|---|
| Enviar datos | Sí | Interruptor general |
| Token de enrolamiento | (vacío) | Un solo uso |
| Enviar nombres de cursos y actividades | Sí | Alertas legibles |
| Horizonte de la agenda | 14 días | Cuánto mirar hacia delante (vacío o 0: 14) |
| Histórico de cuestionarios la primera vez | 30 días | Carga inicial para gráficas (vacío o 0: 30) |
| Umbral de pico | 300 intentos | Con más intentos activos, la agenda no hace consultas pesadas |

## Línea de comandos

```bash
php local/mdlpulse/cli/report.php --kind=agenda --preview   # ver el JSON sin enviarlo
php local/mdlpulse/cli/report.php --kind=all --send
```

Pruebas: `vendor/bin/phpunit local/mdlpulse/tests/agent_test.php`.

La dirección de la API es fija (`https://api.mdlpulse.app`) y no aparece en los ajustes. Solo para desarrollo se puede cambiar en `config.php`:

```php
$CFG->forced_plugin_settings['local_mdlpulse']['endpoint'] = 'https://staging.mdlpulse.app';
$CFG->local_mdlpulse_allow_http = true; // solo si el servidor de pruebas no usa HTTPS
```

Si el servidor de pruebas está en una red privada, vacíe también `curlsecurityblockedhosts`.
