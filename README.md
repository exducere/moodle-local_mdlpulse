# MDL Pulse agent for Moodle (`local_mdlpulse`)

MDL Pulse monitors a Moodle site and forecasts load peaks before the site fails. This local plugin is the agent: it sends **aggregated** data about the site to the MDL Pulse service. That data covers upcoming quizzes and assignments with their expected participants, live activity, usage time, file storage, and server and Moodle health. MDL Pulse turns it into dashboards, history reports and alerts.

## Requirements

- Moodle 4.1 LTS to 5.3. Tested on 4.1.22 with PHP 7.4, 4.4.12 with PHP 8.3 and 5.3.2 with PHP 8.4, on PostgreSQL 17 and MariaDB 10.11.
- The Moodle cron running every minute.
- Outbound HTTPS from the Moodle server to `https://api.mdlpulse.app`.
- **An account on the external MDL Pulse service** (<https://mdlpulse.app>). Without it the plugin sends nothing. See the site for plans. A one-time enrolment token is created in MDL Pulse when you add a Moodle site.

The plugin has no dependencies on other plugins and creates no database tables. Its state is kept in `config_plugins`.

## Installation

1. Install the ZIP from *Site administration > Plugins > Install plugins*, or copy the folder to `local/mdlpulse`. On Moodle 5.1 and later, copy it to `public/local/mdlpulse`.
2. In MDL Pulse, add the site and copy the enrolment token (`mdlp_enr_…`).
3. In *Site administration > Plugins > Local plugins > MDL Pulse > Settings*, paste the token and save. The site connects at once and the token is then deleted.
4. *MDL Pulse status* should now show "Connected". That page also shows a preview of the exact JSON each report would send.

## What is sent

| Report | Scheduled task | Default frequency | Content |
|---|---|---|---|
| Heartbeat | `send_heartbeat` | 1 min | Users online, quiz attempts in progress, logins and failed logins, cron, ad hoc queue, failed and long running tasks, maintenance mode, server load, memory, disk and database connections |
| Activity | `send_activity` | 5 min | Logins, quiz attempts and assignment submissions in the window (also per activity), active users over 24 h, 7 days and 30 days, new and deleted users, new enrolments |
| Agenda | `send_agenda` | 1 h | Quizzes, assignments and BigBlueButton sessions of the next 14 days with expected participants, quizzes per day, summary of each closed quiz, hourly history of finished attempts, usage time per day, system status checks |
| Inventory | `send_inventory` | Daily and after each upgrade | Moodle version and available updates (also for plugins), status, security and performance checks, environment checks, an allowed list of PHP settings (cron and web), operating system distribution, database version, caches, file storage totals and additional plugins |

**Never sent:** names, email addresses or IP addresses of users, answers, individual grades, file names, phpinfo, server paths, host names, environment variables or secrets. In the text of the status checks, server paths are replaced with `[dataroot]`, `[dirroot]` and similar. Course and activity names can be switched off in the settings.

The web PHP settings are read during a normal page request, at most every 6 hours. File storage and the heavier agenda queries are skipped while many quiz attempts are active (see the peak threshold setting).

## Settings

| Setting | Default | Purpose |
|---|---|---|
| Send data to MDL Pulse | Yes | Main switch |
| Enrolment token | (empty) | One-time token from MDL Pulse |
| Send course and activity names | Yes | Readable alerts. When off, only ids are sent |
| Agenda horizon (days) | 14 | How far ahead the agenda looks |
| Quiz history to load the first time (days) | 30 | Initial history for charts |
| Peak threshold (quiz attempts) | 300 | Above this, heavy queries are skipped |

## Command line

```bash
php local/mdlpulse/cli/report.php --kind=agenda --preview   # print the JSON without sending it
php local/mdlpulse/cli/report.php --kind=all --send
```

The API address is fixed. For development only, it can be changed in `config.php`:

```php
$CFG->forced_plugin_settings['local_mdlpulse']['endpoint'] = 'https://staging.example.com';
```

## Privacy

The plugin stores no personal data and implements the Privacy API as a null provider. Everything sent to MDL Pulse is aggregated, and you can check it with the preview on the status page.

## Support

- Documentation: <https://docs.mdlpulse.app/moodle/>
- Issues: <https://github.com/exducere/moodle-local_mdlpulse/issues>
- Source: <https://github.com/exducere/moodle-local_mdlpulse>

## License

2026 Exducere Online <https://mdlpulse.app>

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with this program. If not, see <https://www.gnu.org/licenses/>.
