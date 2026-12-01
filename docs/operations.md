# Operating the tracker

## Local workspace

This is a synthetic local build. PostgreSQL must be running. `composer run dev` starts the web server, Vite, scheduler and queue worker; the configured worker has a 60-second timeout, four attempts and backoff. Do not start a second server on the same port. On Windows use `npm.cmd` when PowerShell blocks npm.ps1.

The current synthetic owner is `owner@example.test`. Its generated password and an unused one-use MFA recovery code are in `storage/app/private/demo-credentials.txt`. These are not production credentials. Sign in, use the recovery-code alternative, then open Settings > Two-factor authentication to scan the QR code and save replacement recovery codes. The browser review consumes a code and refreshes the private credential file.

For a fresh empty installation, provision the real owner interactively:

```sh
php artisan tracker:owner officer@example.com --name="Owner"
```

The command asks for a hidden strong password, rejects a second account and sends email verification. Configure a trusted mail provider first. For a completely separate empty local demo, `php artisan tracker:demo --no-interaction` creates synthetic fixtures; it refuses production and existing users. Do not run demo setup against an established account.

Useful checks:

```sh
php artisan migrate:status --no-interaction
php artisan schedule:list --no-interaction
php artisan tracker:health --no-interaction
php artisan tracker:reminders --no-interaction
php artisan queue:work --stop-when-empty --tries=4 --timeout=60 --no-interaction
php artisan test --compact
npm run check
npm run types:check
npm run build
```

`probation_test` is dedicated to tests. PHPUnit forces this database name and the pgsql connection. Never point production credentials at a test database. Existing SQLite data was not imported or deleted.

## Reminders and health

Configure offsets, quiet hours, preferred sending time and bounded snooze under Settings > Reminders. In-app delivery cannot be disabled. Email is off by default and requires the verified account address; changing the profile email disables it again. Local log mail is not proof of receipt. Test provider delivery with generic synthetic content before enabling real delivery.

The scheduler creates unique events every minute. Workers lock the affected cases and events, re-check current dates/statuses and deliver one grouped email for ordinary work. Transient failures back off; permanent SMTP failures and exhausted jobs remain visible through health counts and attempt records. Never log provider bodies or credentials when investigating failures. Settings > Reminders lists failed reminder events and offers a current-target-checked retry. Retry a failed queue job only after correcting the cause; stale jobs will be suppressed on execution.

Dashboard health refreshes every minute. It reports stale scheduler/worker heartbeats, old queued work, failed delivery counts and missing verified backup status. The command `tracker:health --alert` sends directly over HTTPS to `TRACKER_HEALTH_ALERT_URL`, outside the queue. Run it from an independent host schedule or monitoring service, not Laravel's own scheduler. The real external destination is pending by user choice; the direct path is covered with a fake endpoint in tests.

## Backup and restore

Set `POSTGRES_BIN` to the PostgreSQL CLI directory when its tools are not on PATH. Run:

```sh
php artisan tracker:backup --no-interaction
php artisan tracker:restore-drill backups/NAME.enc --no-interaction
```

The backup holds a PostgreSQL repeatable-read snapshot while pg_dump and a domain manifest are captured. It encrypts the dump and manifest with authenticated application encryption and writes only under private local storage. Protect APP_KEY separately; losing it makes the backup and encrypted notes unrecoverable.

Restore creates a new `<application_database>_restore` database, imports with error-stop and a transaction, and compares counts and SHA-256 hashes for cases, hearings, report tasks, checklists, reminder events, audit events and settings. It refuses to overwrite an existing database. The drill database is retained for inspection; a database administrator must explicitly remove or rename it before a subsequent drill. No application data is deleted by these commands.

Verified local drill on 25 November 2026: `probation_restore`, 2.04 seconds; matching hashes for 6 cases, 6 hearings, 6 report tasks, 30 checklist items, 27 reminder events, 6 audit events and 1 settings record. The snapshot predates the additional archived browser acceptance fixture.

For Dropbox off-host copying, configure `DROPBOX_APP_KEY`, `DROPBOX_APP_SECRET` and `DROPBOX_REFRESH_TOKEN`, then run `php artisan tracker:backup --dropbox --no-interaction`. Use an app-folder-scoped Dropbox application with `files.content.write` permission. See the [Contabo Dropbox setup procedure](contabo-deployment.md#dropbox-off-host-backups) for authorization and daily cron configuration. Failed uploads return a nonzero status and preserve the local snapshot; retry with `php artisan tracker:dropbox-upload backups/NAME.enc --no-interaction`. Upload confirmation checks the returned filename and byte count, and does not mark recovery verified. The uploader supports encrypted files up to 150 MB and does not automatically retry failed uploads or delete retained backups. Download a Dropbox copy and run the restore drill to verify recovery.

Production credentials, off-host transfer, monitoring and scheduling still need to be configured and verified on the VPS. Keep an encrypted copy of the application keys in an access-controlled recovery location independent of the database backup. Institution-defined retention must govern application records and backup deletion; no legal retention period is embedded in code.

## Incident and credential recovery

1. Record discovery time and assign an incident owner. Stop network access or put the application in maintenance mode if needed; preserve relevant redacted logs and backup copies.
2. Revoke other sessions, rotate affected mail/database/monitoring credentials and determine the affected records with the responsible institution.
3. Recover into an isolated environment using a verified snapshot, compare the manifest, and recheck case deadlines and hearing changes before service resumes. Reset sessions and provision replacement MFA recovery codes when appropriate.
4. For application key rotation, preserve the old key securely, set a new APP_KEY and configure APP_PREVIOUS_KEYS for decryption of existing ciphertext. Re-encrypt retained data/backups and test MFA and recovery before retiring old keys. Key rotation has not been exercised against a production deployment.
5. The institution determines notification duties, retention, communications and closure. Record actions, decisions and recovery time. Never paste case notes, keys or recovery codes into issue trackers.

## Production deployment checklist (not executed)

- Approve hosting region/data residency, lawful processing, retention, incident owner and any required assessment before storing official case data.
- Provision isolated staging and production PostgreSQL databases and low-privilege service accounts. The development postgres administrator is unsuitable for production. Keep PostgreSQL and workers private.
- Serve public/ through a maintained HTTPS reverse proxy and PHP-FPM. Set APP_ENV=production, APP_DEBUG=false, APP_URL to the HTTPS origin, SESSION_SECURE_COOKIE=true and a unique APP_KEY. Configure trusted proxies explicitly for the chosen host; do not trust arbitrary forwarded headers.
- Supervise PHP-FPM, `php artisan queue:work --sleep=3 --tries=4 --timeout=60` and a scheduler. Run `php artisan schedule:run` every minute from one host, or supervise `schedule:work`; avoid duplicate scheduler owners. Use restart-on-exit, protected logs and a retry_after longer than the worker timeout. Prove reboot recovery.
- Configure verified SMTP, independent external health checks, encrypted off-host backups, a retention job and a staging restore drill. No live provider has been verified in this build.
- Deploy locked dependencies and built assets, run noninteractive migrations, cache configuration/routes/views, restart workers and smoke-test login, MFA, cases, deadlines, scheduling and health using synthetic records. Preserve a pre-deploy backup and previous release. Prefer forward fixes for data migrations; never roll back populated history tables blindly.
- Review dependency advisories, OS/PHP/PostgreSQL patches and access monthly. Record staging acceptance and institution approval separately from code readiness.
