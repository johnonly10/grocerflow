# Environment configuration

| Setting | Development value | Notes |
| --- | --- | --- |
| `APP_URL` | `http://grocerflow.test` | Used in emailed links |
| `APP_TIMEZONE` | `Asia/Manila` | Dates are stored in this timezone. Do not change it once there are sales |
| `DB_DATABASE` | `grocerflow_app` | See [database setup](database-setup.md) |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` | Tables are in the migrations |
| `SESSION_ENCRYPT` | `true` | |
| `MAIL_MAILER` | `log` | Emails, including reset links, are written to `storage/logs/laravel.log`. Use `smtp` in production |
| `MYSQLDUMP_PATH` | Full path to `mysqldump.exe` | Needed for backups. `mysqldump` is enough if it is on the path |

The store name, address, tax number, tax rate and receipt text are on the Settings page of Super Admin, not in `.env`.

Nothing uses the queue yet. When something does, run `php artisan queue:work`.

The currency is the Philippine peso. It is set in `AppServiceProvider` and `resources/js/shared/format.js`.
## Scheduled work

A backup runs daily at 1:00 AM, and health checks every five minutes, but only while the scheduler runs. On a server, run `php artisan schedule:run` every minute. On your own computer, keep `php artisan schedule:work` open. `php artisan grocerflow:backup` makes a backup at once.

The newest 14 backups are in `storage/app/private/backups`, on the same disk as the database. Copy them elsewhere, and try restoring one before you depend on them. They do not include uploaded images.

