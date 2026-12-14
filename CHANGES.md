# Changelog

## 0.2.1 (2026-12-14)
- Supports Moodle 4.1 LTS to 5.3 and PHP 7.4 onward. On Moodle 4.1 to 4.3 the web PHP settings are captured through the legacy `before_http_headers` callback.
- English only in the package. Translations are contributed through AMOS.
- Tested on PostgreSQL and MariaDB.
- CI: PostgreSQL 17 (required by Moodle 5.3) and coverage tags readable by older Moodle code checkers.

## 0.2.0 (2026-12-13)
- Deleted users, usage time per day, attempts and submissions per activity every 5 minutes.
- File storage totals (growth, by type, component and course), operating system distribution, text of status and security checks with paths redacted, plugins with updates, web PHP settings.

## 0.1.2 (2026-12-13)
- The API address is fixed and is no longer a setting.

## 0.1.1 (2026-12-12)
- First release.
