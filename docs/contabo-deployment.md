# Contabo deployment: probation.tranzend.co.ke

This guide targets your existing VPS and administrator/deployment account `tranzend`. Packages are already installed. No server changes have been executed.

## Assumptions

Commands use an Ubuntu/Debian Nginx layout, `/var/www/probation`, PHP 8.4 CLI/FPM, PostgreSQL, Supervisor, cron and Certbot. Nginx/PHP-FPM are assumed to run as `www-data`. Adjust the path, service account and socket to match your server.

Run application commands as `tranzend`; use `sudo` for administration. Linux root is UID 0; if already in a UID-0 shell, omit sudo for administrative steps and switch to tranzend for Composer/npm/Artisan. Preserve other sites, global Nginx configuration, existing firewall rules and existing cron entries. Stop on any failed command.

The inspected project uses Laravel 13.44.1, Inertia Laravel 3.8.0, PostgreSQL sessions/cache/queues and reminders scheduled every minute.

```bash
whoami
id tranzend
php8.4 -v
php -v
composer --version
node --version
npm --version
ls -l /run/php/
sudo systemctl status nginx php8.4-fpm supervisor cron --no-pager
```

CLI and FPM need the lockfile-required extensions including PostgreSQL support. Ensure `php` resolves to PHP 8.4 during the build: Wayfinder invokes it. Use a Node release supported by the locked Vite Plus toolchain without changing shared defaults for other projects.

## 1. DNS and checkout

Create an A record for `probation.tranzend.co.ke` pointing to the VPS IPv4. Only publish AAAA when IPv6 works. Ports 80/443 must reach Nginx. With Cloudflare, start DNS-only; TLS terminates directly at Nginx in this guide.

As tranzend:

```bash
sudo mkdir -p /var/www/probation
sudo chown tranzend:tranzend /var/www/probation
# Substitute your actual repository URL.
git clone REPOSITORY_URL /var/www/probation
cd /var/www/probation
git rev-parse HEAD
```

If already checked out, use that directory and adjust all paths instead. Deploy tracked source and lockfiles; exclude local .env, demo credentials, local database contents, Windows vendor and node_modules.

## 2. PostgreSQL and environment

Create an empty database and dedicated login using your existing PostgreSQL administration workflow. For example, open `sudo -u postgres psql` and execute separately:

```sql
CREATE ROLE probation_app LOGIN;
\password probation_app
CREATE DATABASE probation OWNER probation_app;
\q
```

The password command prompts privately. Skip resource creation if already present. Keep PostgreSQL private; this application uses PostgreSQL-specific SQL.

```bash
cd /var/www/probation
# First deployment only; preserve an existing production environment.
cp -n .env.example .env
nano .env
```

Set these values, replacing database/mail credentials:

```dotenv
APP_NAME="Probation Tracker"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://probation.tranzend.co.ke
LOG_LEVEL=warning
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=probation
DB_USERNAME=probation_app
DB_PASSWORD="REPLACE_WITH_DATABASE_PASSWORD"
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null
SESSION_COOKIE=probation_session
CACHE_STORE=database
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=90
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=REPLACE_WITH_SMTP_HOST
MAIL_PORT=587
MAIL_USERNAME=REPLACE_WITH_SMTP_USERNAME
MAIL_PASSWORD="REPLACE_WITH_SMTP_PASSWORD"
MAIL_FROM_ADDRESS="REPLACE_WITH_VERIFIED_SENDER"
MAIL_FROM_NAME="${APP_NAME}"
MFA_ENABLED=true
POSTGRES_BIN=
TRACKER_HEALTH_ALERT_URL=
```

Retain other entries from .env.example. Use your provider's actual mail settings; port 465 typically uses MAIL_SCHEME=smtps. The log mailer cannot deliver verification emails. A dedicated session cookie avoids collisions with other applications.

## 3. Dependencies, build and permissions

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
# First installation only, when APP_KEY is empty:
php8.4 artisan key:generate --no-interaction
npm ci
npm run build
```

Never regenerate an existing production APP_KEY: encrypted records and backups depend on it. Keep lockfiles unchanged. Build tools are devDependencies; do not omit them from npm ci. Retain the repository's intentional ignore-scripts=true policy. Resolve any reported native-binding error before proceeding. The build downloads the configured Bunny font and needs outbound access.

This guide uses client rendering. The installed Inertia adapter falls back to client rendering when no SSR bundle exists. Start from a clean checkout without an old bootstrap/ssr bundle; no Node service is needed. If adding SSR later, allocate a unique local port: config/inertia.php currently hardcodes 13714, which could conflict with another project.

For the assumed www-data web/FPM account:

```bash
sudo chown -R tranzend:www-data /var/www/probation
sudo chmod -R u=rwX,g=rX,o= /var/www/probation
sudo find /var/www/probation -type d -exec chmod g+s {} \;
sudo chmod -R ug+rwX /var/www/probation/storage /var/www/probation/bootstrap/cache
sudo chmod 640 /var/www/probation/.env
```

New files in writable directories must remain writable by both accounts. If ACL tools are installed:

```bash
sudo setfacl -R -m u:tranzend:rwX,u:www-data:rwX /var/www/probation/storage /var/www/probation/bootstrap/cache
sudo setfacl -R -d -m u:tranzend:rwx,u:www-data:rwx /var/www/probation/storage /var/www/probation/bootstrap/cache
```

Otherwise use your existing equivalent group/umask arrangement. Do not use 777. No public storage symlink is needed by this application.

```bash
php8.4 artisan migrate --force --no-interaction
php8.4 artisan optimize --no-interaction
```

Do not run db:seed, tracker:demo or migrate:fresh in production.

## 4. Nginx and HTTPS

Use [the companion Nginx configuration](probation.tranzend.co.ke.nginx.conf). Confirm its document root and FPM socket first. Back up any existing configuration for this hostname. If your server uses conf.d instead of sites-available, follow its existing layout and load the file only once.

From the project directory:

```bash
sudo cp docs/probation.tranzend.co.ke.nginx.conf /etc/nginx/sites-available/probation.tranzend.co.ke
# First activation only; skip when this symlink already exists.
sudo ln -s /etc/nginx/sites-available/probation.tranzend.co.ke /etc/nginx/sites-enabled/probation.tranzend.co.ke
sudo nginx -t
# Continue only if the test succeeds.
sudo systemctl reload nginx
```

Preserve the other sites and default virtual host. Resolve duplicate server_name warnings. Once DNS points to this server, install HTTPS for this hostname:

```bash
sudo certbot --nginx -d probation.tranzend.co.ke --redirect
sudo nginx -t
sudo systemctl reload nginx
sudo certbot renew --dry-run
```

Certbot adds certificate directives and the HTTPS redirect to the installed site. The repository file is an HTTP bootstrap: do not copy it over the Certbot-managed TLS configuration during future releases. Retain the existing renewal timer and ensure renewal reloads Nginx.

## 5. Queue worker and scheduler

Create /etc/supervisor/conf.d/probation-worker.conf using sudo nano:

```ini
[program:probation-worker]
directory=/var/www/probation
command=/usr/bin/php8.4 /var/www/probation/artisan queue:work database --sleep=3 --tries=4 --timeout=60 --max-time=3600 --no-interaction
user=tranzend
umask=0002
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=120
redirect_stderr=true
stdout_logfile=/var/www/probation/storage/logs/worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
```

Confirm the PHP binary path. Keep job timeout (60 seconds) lower than retry_after (90 seconds).

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status probation-worker
```

As tranzend, open `crontab -e` and append this line, preserving existing entries:

```cron
* * * * * cd /var/www/probation && /usr/bin/php8.4 artisan schedule:run >> /var/www/probation/storage/logs/scheduler.log 2>&1
```

Avoid duplicate scheduler entries. Rotate the scheduler log using your existing logrotate setup. The app schedules tracker:reminders every minute.

## 6. First owner and verification

After SMTP and HTTPS work, run as tranzend:

```bash
cd /var/www/probation
php8.4 artisan tracker:owner YOUR_REAL_EMAIL --name="Owner"
```

This command intentionally runs interactively: it prompts for a strong password, creates the first owner and sends email verification. It refuses a second owner. If email fails after creation, repair SMTP and use the verification resend flow after signing in. Verify the email, enroll MFA and save recovery codes privately.

```bash
php8.4 artisan migrate:status --no-interaction
php8.4 artisan schedule:list --no-interaction
php8.4 artisan tracker:health --no-interaction
sudo supervisorctl status probation-worker
```

Check login, email verification, MFA, navigation, HTTPS assets and a synthetic reminder through cron/worker. Initial health alerts may identify missing heartbeats or backup verification; investigate them. Worker heartbeat is recorded when a reminder job executes.

## 7. Backups and later releases

Establish encrypted off-host backups and a restore drill before storing operational records:

```bash
php8.4 artisan tracker:backup --no-interaction
php8.4 artisan tracker:restore-drill backups/REPLACE_WITH_ACTUAL_BACKUP.enc --no-interaction
```

Backups are written under private local storage. Transfer them to an approved off-host destination and protect APP_KEY separately. The restore drill creates <database>_restore and refuses to overwrite it. Arrange database creation permissions with your database administrator. See [operations](operations.md) for recovery details.

For later deployments, record the previous commit and run as tranzend. Stop on any failure and retain maintenance mode until repaired:

```bash
cd /var/www/probation
php8.4 artisan tracker:backup --no-interaction
php8.4 artisan down --no-interaction
sudo supervisorctl stop probation-worker
# Fetch and check out the reviewed release using your existing Git workflow.
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
npm ci
npm run build
php8.4 artisan migrate --force --no-interaction
php8.4 artisan optimize --no-interaction
sudo supervisorctl start probation-worker
php8.4 artisan up --no-interaction
```

Retain .env, APP_KEY and private storage; check permissions on new files. Follow your existing OPcache policy: if timestamps are disabled, gracefully reload FPM, accounting for other sites sharing that service. Do not replace the Certbot-managed Nginx file. Roll back only to code compatible with the current schema; do not blindly roll back migrations or overwrite recent data.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| 502 | FPM socket path, service and socket permissions |
| 403 or write errors | Parent traversal, FPM account and storage/cache permissions |
| Missing assets or localhost URLs | Successful build, public/build/manifest.json; remove stale public/hot from deployed checkout |
| 419 | HTTPS, secure cookies, dedicated session cookie, database sessions; clear old cookies |
| Missing mail | SMTP credentials, verified sender, provider logs and spam |
| Stalled reminders | Cron, Supervisor, queued jobs and tracker:health |
| Failed certificate validation | A/AAAA, port 80 and duplicate hostnames |

Inspect /var/log/nginx/probation.error.log, storage/logs/laravel.log and worker logs without sharing secrets or private records.

References: [Laravel deployment](https://laravel.com/docs/13.x/deployment), [Nginx directives](https://nginx.org/en/docs/http/ngx_http_core_module.html), [Certbot Nginx plugin](https://eff-certbot.readthedocs.io/en/stable/using.html#nginx).
