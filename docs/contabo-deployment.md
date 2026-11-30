# Contabo VPS deployment procedure

Prepared 27 November 2026 for this Probation Tracker. This is a deployment runbook; no server, DNS or production database has been changed.

## 1. Deployment plan and placeholders

This procedure assumes a **fresh Ubuntu 24.04 LTS VPS**, an x86-64 CPU, SSH access, and a domain you already own. If the server already hosts websites or a control panel, have its administrator adapt the web server and firewall steps rather than replacing its configuration.

The inspected application uses Laravel 13.44.1, Inertia Laravel 3.8.0, PHP 8.4, React 19, PostgreSQL, database queues, database sessions and database cache. Use the committed lockfiles. This procedure uses Nginx, PHP-FPM, Supervisor and cron. No Docker, Redis or public database port is required.

Replace these examples throughout before running commands:

| Example | Replace with |
| --- | --- |
| `example.com` | Your existing domain |
| `probation.example.com` | Your chosen subdomain |
| `SERVER_IP` | Contabo public IPv4 address |
| `deploy` | Dedicated Linux deployment user |
| `/var/www/probation` | Application directory |
| `officer@example.com` | Real owner's email address |

Budget enough memory for PHP, PostgreSQL and the JavaScript build; 4 GB RAM is a practical starting point, subject to testing. Choose a hosting region and backup destination approved for the records being stored. Keep staging separate from production.

Commands below run in **Bash on the VPS**, except commands explicitly marked Windows PowerShell. Run administrative steps through a sudo-capable account. Application commands run as `deploy`, never root. Stop at any failed command and fix it before continuing.

## 2. Create the subdomain

1. Find the domain's authoritative DNS provider in your registrar account. DNS may be at your registrar, Cloudflare, Contabo or another provider.
2. At that provider, add an **A record**:

   | Field | Value |
   | --- | --- |
   | Type | A |
   | Name/Host | `probation` (some providers require `probation.example.com`) |
   | Value/Target | `SERVER_IP` |
   | TTL | 300 seconds, or provider default |

3. Leave the main domain's records and existing mail records unchanged. A subdomain does not need a new domain purchase or a nameserver change. Do not create a CNAME at the same name as the A record.
4. Add an AAAA record only if IPv6 is configured and reachable on this VPS. Remove an obsolete AAAA record for this subdomain, otherwise clients and certificate validation may reach the wrong server.
5. If using Cloudflare, start with DNS-only mode. This runbook terminates HTTPS directly at Nginx. Introducing a proxy later requires explicit trusted-proxy configuration in Laravel and Full (strict) TLS at Cloudflare.

Check from Windows PowerShell:

```powershell
Resolve-DnsName probation.example.com -Type A
Resolve-DnsName probation.example.com -Type AAAA
```

The A result must be your VPS IP. No AAAA answer is normal if not using IPv6. Wait for DNS caches to expire before requesting a certificate. Contabo's [DNS instructions](https://help.contabo.com/en/support/solutions/articles/103000336144-dns-and-rdns-managment-with-contabo) explain its full-hostname format; use them only if Contabo hosts your DNS zone.

## 3. Secure and update the VPS

Connect from Windows PowerShell:

```powershell
ssh root@SERVER_IP
```

On the VPS:

```bash
apt update
apt upgrade -y
apt install -y sudo ufw ca-certificates curl git unzip rsync acl software-properties-common
adduser deploy
usermod -aG sudo deploy
timedatectl set-timezone Africa/Nairobi
timedatectl status
```

Install your SSH public key in `/home/deploy/.ssh/authorized_keys` (directory mode 700, file mode 600, owner `deploy`). Test `ssh deploy@SERVER_IP` in a second terminal and verify `sudo -v` before restricting root login or password authentication. Keep Contabo console access available.

For standard SSH port 22:

```bash
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
sudo ufw status
```

If SSH uses a different port, allow that port before enabling UFW. Match any Contabo network firewall rules to allow SSH, HTTP and HTTPS. Do not expose PostgreSQL 5432, Vite 5173, SSR 13714 or application development ports. Enable security updates and plan OS reboots.

## 4. Install the runtime

Ubuntu 24.04's default PHP is not this project's chosen PHP 8.4 runtime. The commands below explicitly add the third-party Ondrej PHP PPA; review your organisation's package-source policy first.

```bash
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y nginx postgresql postgresql-client supervisor cron certbot python3-certbot-nginx \
  php8.4-cli php8.4-fpm php8.4-pgsql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-bcmath php8.4-intl
sudo systemctl enable --now nginx php8.4-fpm postgresql supervisor cron
php8.4 -v
php -v
php8.4 -m
```

Ensure `php` also resolves to PHP 8.4, because Composer scripts and the frontend Wayfinder build invoke it. On a fresh server, if needed, run `sudo update-alternatives --set php /usr/bin/php8.4`; on shared servers coordinate this with their administrator. Required extensions also include OpenSSL, PDO, tokenizer, fileinfo, ctype, filter, hash, session and DOM. Verify CLI and FPM use the intended version.

Install Composer 2 using the verified installer procedure at [getcomposer.org](https://getcomposer.org/download/). Verify the installer signature exactly as instructed there before running it; install the resulting executable as `/usr/local/bin/composer` and check `composer --version`.

Install a maintained **Node.js 24 LTS version >=24.11.0**, with npm, using the Linux installation options at [nodejs.org](https://nodejs.org/en/download). Make `node` and `npm` available system-wide, including to Supervisor's service user. Do not rely on an interactive shell's nvm activation. Verify:

```bash
node --version
npm --version
command -v node
command -v npm
```

The installed Vite package accepts Node `^20.19.0 || ^22.18.0 || >=24.11.0`; Node 24 is the selected production baseline here. Do not install old Ubuntu Node packages blindly. PostgreSQL client tools must match or exceed the server's major version for `pg_dump`; matching versions are simplest.

## 5. Create a private PostgreSQL database

```bash
sudo -u postgres psql
```

At the PostgreSQL prompt:

```sql
CREATE ROLE probation_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;
\password probation_app
CREATE DATABASE probation OWNER probation_app;
\q
```

Use a generated password and store it securely. The interactive `\password` avoids putting it into a shell command. Keep PostgreSQL bound to loopback; inspect `SHOW listen_addresses;` as the postgres administrator and confirm with `sudo ss -lntp`. Use password authentication for TCP loopback connections. Never use the development `postgres` superuser in the application environment.

## 6. Transfer application source

From your `deploy` SSH session:

```bash
sudo install -d -o deploy -g www-data -m 2750 /var/www/probation
```

This local workspace has no Git metadata. Either create a private release repository and clone it into that directory, or transfer a clean source archive. Do not run `git pull` here until a repository actually exists.

For direct transfer, run this from **Windows PowerShell in `C:\Projects\probation`**:

```powershell
tar --exclude=.env --exclude=.env.* --exclude=vendor --exclude=node_modules --exclude=.git --exclude=.agents --exclude=.codex --exclude=storage --exclude=public/hot --exclude=public/build --exclude=public/storage --exclude=bootstrap/cache --exclude=bootstrap/ssr -czf "$env:TEMP\probation-source.tar.gz" .
scp "$env:TEMP\probation-source.tar.gz" deploy@SERVER_IP:/home/deploy/probation-source.tar.gz
```

This excludes `.env.example` too; the production environment is created manually in the next section. Review the archive listing (`tar -tzf ...`) before transfer to ensure it contains source and both lockfiles, and no credentials, local database dumps or private files. Do not upload `storage/app/private/demo-credentials.txt` or any local storage data.

Back on the VPS as `deploy`:

```bash
tar -xzf /home/deploy/probation-source.tar.gz -C /var/www/probation
cd /var/www/probation
mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
```

Do not run `composer update`, `npm update`, `composer run setup`, demo commands, or database seeders in production.

## 7. Configure the production environment

```bash
cd /var/www/probation
umask 027
touch .env
chmod 640 .env
nano .env
```

Enter the following, replacing all placeholders. Quote passwords; escape special dotenv characters correctly. Nothing below is a usable production secret.

```dotenv
APP_NAME="Probation Tracker"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://probation.example.com
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=probation
DB_USERNAME=probation_app
DB_PASSWORD="REPLACE_DATABASE_PASSWORD"

SESSION_DRIVER=database
SESSION_LIFETIME=30
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=90
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.YOUR_PROVIDER.example
MAIL_PORT=587
MAIL_USERNAME="REPLACE_SMTP_USERNAME"
MAIL_PASSWORD="REPLACE_SMTP_PASSWORD"
MAIL_FROM_ADDRESS="notifications@example.com"
MAIL_FROM_NAME="${APP_NAME}"

POSTGRES_BIN=/usr/bin
TRACKER_HEALTH_ALERT_URL=
MFA_ENABLED=true
VITE_APP_NAME="${APP_NAME}"
```

Use the SMTP provider's exact host, port and TLS requirements. Port 587 with `smtp` uses STARTTLS when supported; port 465 normally needs `MAIL_SCHEME=smtps`. Use a verified sender and publish the provider's SPF/DKIM records; configure DMARC according to your domain's existing mail policy. Keep other mail services working. `MAIL_MAILER=log` does not send email and is unsuitable for owner verification.

For a **new empty installation only**:

```bash
php artisan key:generate --force --no-interaction
php artisan migrate --force --no-interaction
npm ci
npm run build:ssr
```

Keep npm development dependencies installed during the build: the build tools live there. The repository's `.npmrc` disables dependency lifecycle scripts; retain that setting. Build on Linux rather than copying Windows `node_modules`. The Inertia Vite plugin handles the SSR build; there is no handwritten `resources/js/ssr.tsx` in this project. Confirm both `public/build/manifest.json` and a bundle under `bootstrap/ssr` exist before proceeding.

Back up APP_KEY separately in your approved secrets store. Never regenerate it during updates or when restoring encrypted application data. A migration of an existing real installation must preserve its original key, database and private files; this runbook intentionally creates an empty installation.

## 8. Set filesystem permissions

```bash
sudo chown -R deploy:www-data /var/www/probation
sudo chmod -R u=rwX,g=rX,o= /var/www/probation
sudo chmod 2750 /var/www/probation
sudo chmod 640 /var/www/probation/.env
sudo find /var/www/probation/storage /var/www/probation/bootstrap/cache -type d -exec chmod 2770 {} \;
sudo find /var/www/probation/storage /var/www/probation/bootstrap/cache -type f -exec chmod 660 {} \;
sudo setfacl -R -m u:deploy:rwX,u:www-data:rwX /var/www/probation/storage /var/www/probation/bootstrap/cache
sudo setfacl -R -d -m u:deploy:rwx,u:www-data:rwx /var/www/probation/storage /var/www/probation/bootstrap/cache
```

Only `storage` and `bootstrap/cache` need web-process write access. Do not use mode 777. Do not create a public storage symlink: this application has private records/backups and no public uploads. Ensure no stale `public/hot` file is deployed.

## 9. Configure Nginx

Create `/etc/nginx/sites-available/probation` with sudo:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name probation.example.com;
    root /var/www/probation/public;
    index index.php;
    charset utf-8;
    server_tokens off;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_hide_header X-Powered-By;
        fastcgi_buffer_size 32k;
        fastcgi_buffers 8 32k;
    }

    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known).* { deny all; }
}
```

Serve **only `public/`**, never the project root. Enable the site:

```bash
sudo ln -s /etc/nginx/sites-available/probation /etc/nginx/sites-enabled/probation
sudo nginx -t
sudo systemctl reload nginx
```

If the link already exists, inspect it rather than creating it again. Keep unrelated sites intact. On a fresh server remove/disable the packaged default site only if it conflicts. No application login is expected to work over HTTP with secure cookies enabled; complete HTTPS first.

## 10. Issue the HTTPS certificate

Only after DNS points to the VPS and ports 80/443 are reachable:

```bash
sudo certbot --nginx -d probation.example.com --redirect
sudo nginx -t
sudo systemctl reload nginx
sudo certbot renew --dry-run
sudo systemctl status certbot.timer
```

Use your operational email when prompted. Confirm automatic renewal is scheduled. If validation fails, check A/AAAA records, firewall rules, existing CAA restrictions and proxy settings. Keep port 80 open for HTTP validation and HTTPS redirects.

## 11. Supervise the queue and SSR

Create `/etc/supervisor/conf.d/probation.conf`:

```ini
[program:probation-worker]
directory=/var/www/probation
command=/usr/bin/php8.4 /var/www/probation/artisan queue:work --sleep=3 --tries=4 --timeout=60 --backoff=60 --max-time=3600 --no-interaction
user=deploy
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/probation/storage/logs/worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
environment=PATH="/usr/local/bin:/usr/bin:/bin"

[program:probation-ssr]
directory=/var/www/probation
command=/usr/bin/php8.4 /var/www/probation/artisan inertia:start-ssr --no-interaction
user=deploy
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=30
redirect_stderr=true
stdout_logfile=/var/www/probation/storage/logs/ssr.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
environment=PATH="/usr/local/bin:/usr/bin:/bin"
```

The installed SSR command has no `--host` option. Keep port 13714 blocked externally and inspect the actual bind with `ss`. Laravel connects through the configured loopback SSR URL. If Node is installed outside the listed PATH, correct the Supervisor environment. The app currently enables SSR in `config/inertia.php`, so do not leave the SSR process unmanaged.

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
cd /var/www/probation
php artisan inertia:check-ssr --no-interaction
```

The queue retry interval is 90 seconds, greater than the 60-second worker timeout. Keep that relationship when tuning.

## 12. Start the reminder scheduler

Create `/etc/cron.d/probation`:

```cron
* * * * * deploy cd /var/www/probation && /usr/bin/php8.4 artisan schedule:run --no-interaction >> /var/www/probation/storage/logs/scheduler.log 2>&1
```

Use root ownership, mode 644 and a final newline. Run exactly one Laravel scheduler. Do not also start `schedule:work` or the development server. Configure logrotate for scheduler output with `daily`, `rotate 14`, `compress`, `missingok`, `notifempty` and `su deploy www-data`; use the institution's approved log retention if different.

```bash
cd /var/www/probation
php artisan schedule:list --no-interaction
php artisan optimize --no-interaction
```

The application schedules `tracker:reminders` every minute. Confirm it appears in the schedule list.

## 13. Provision the real owner

After HTTPS and SMTP are working, run as deploy:

```bash
cd /var/www/probation
php artisan tracker:owner officer@example.com --name="Owner"
```

This is intentionally interactive: it requires a hidden password prompt and rejects noninteractive execution. Enter a unique password of at least 12 characters with mixed case, numbers and symbols. It creates the only owner and sends verification email. Do not use `--no-interaction` for this command.

Verify the email, sign in over HTTPS, set up authenticator-based MFA and save recovery codes securely. `MFA_ENABLED=true` requires MFA setup before case access. If mail delivery fails after account creation, fix SMTP and use the verification resend flow; do not delete the account or run the demo seeder.

## 14. Backups, restore and monitoring

As deploy:

```bash
cd /var/www/probation
php artisan tracker:backup --no-interaction
```

The command prints a private path such as `backups/tracker-TIMESTAMP-RANDOM.enc`. The encrypted file lives beneath `storage/app/private`. Copy these encrypted files to an approved off-host destination using a restricted backup identity, and verify transfer success. Contabo snapshots alone are not a substitute for off-host application backups. Keep APP_KEY in a separate protected recovery location.

Add a daily backup entry to `/etc/cron.d/probation` (02:15 in the configured VPS timezone):

```cron
15 2 * * * deploy cd /var/www/probation && /usr/bin/php8.4 artisan tracker:backup --no-interaction >> /var/www/probation/storage/logs/backup.log 2>&1
```

This entry creates **local backups only**. Configure and monitor the off-host transfer separately before storing real records. Set retention, deletion and restore ownership explicitly; monitor disk usage. Rotate backup logs too. The custom backup command has a 120-second process timeout and holds the dump in memory; measure it with realistic data volumes.

The built-in restore drill creates `probation_restore`, refuses an existing target and compares domain counts and hashes. The normal database role intentionally has no CREATEDB permission. For a supervised first drill, a DBA may temporarily grant it:

```bash
sudo -u postgres psql -c 'ALTER ROLE probation_app CREATEDB;'
```

As deploy, use the exact printed backup path:

```bash
php artisan tracker:restore-drill backups/EXACT_BACKUP_FILENAME.enc --no-interaction
```

Immediately revoke the permission, **even if the drill failed**:

```bash
sudo -u postgres psql -c 'ALTER ROLE probation_app NOCREATEDB;'
```

The drill retains its database for inspection. Have the DBA approve its disposal before another drill. Prefer subsequent drills on an isolated recovery server with the original APP_KEY, PostgreSQL tools, backup file and the same configured source database name (`probation`). Verify an off-host downloaded copy, not only the local file. A drill verifies a copy; it does not switch the live application to that copy. Full incident recovery requires a controlled restore into a fresh database, reconciliation of records, environment reconfiguration, service restarts and functional checks before reopening access.

The dashboard's verified-backup marker becomes stale after two days. A daily backup alone does not refresh that marker; the restore drill does. Plan verified restores at least within that interval, handling the retained drill database explicitly. See [operations.md](operations.md) for existing recovery behavior.

Configure an independent HTTPS monitor for the subdomain's `/up` path. `/up` alone does not prove background jobs or backups work. Set `TRACKER_HEALTH_ALERT_URL` to your approved HTTPS alert webhook, rebuild the config cache, and arrange independent monitoring to invoke:

```bash
cd /var/www/probation
php artisan tracker:health --alert --no-interaction
```

For example, a separate monitoring host can invoke it over restricted SSH every minute. That host must also alert when SSH/commands fail; the app cannot alert if the whole VPS is offline. Do not rely on Laravel's own scheduler for its outage detection. Alerts contain generic status, not case details.

## 15. Acceptance before real records

- Confirm DNS, valid HTTPS certificate, HTTP redirect and certificate renewal dry run.
- Confirm `.env` and private storage are inaccessible through Nginx; only `public/` is served.
- Confirm production mode, debug disabled, secure host-only session cookies and no demo account/data.
- Confirm owner verification email arrives; complete login, MFA enrollment, logout and recovery-code handling.
- Use synthetic cases to check create/update, deadlines, hearing changes and reminders. Confirm email preferences and actual provider delivery.
- After a few minutes, run `php artisan tracker:health --no-interaction`. Scheduler and worker heartbeats must be fresh. Resolve failed jobs, pending mail or backup warnings.
- Check `php artisan migrate:status --no-interaction`, Supervisor status, SSR health, PHP-FPM and Nginx logs.
- Confirm encrypted off-host transfer, isolated restore verification, protected key recovery and approved retention.
- Reboot during a controlled window and prove Nginx, PostgreSQL, PHP-FPM, Supervisor and cron return automatically.
- Run automated checks in staging/CI using a separate test database; never run database-resetting tests against production.

This guide has not been executed on your VPS. Real SMTP delivery, DNS, certificates, Linux package installation, reboot recovery and off-host restore require acceptance on the target infrastructure.

## 16. Future deployments and rollback

Prepare and validate a locked release in staging first. Keep a copy of the previous source release and built assets. Take an encrypted database backup and confirm its off-host copy before changes. Preserve `.env`, APP_KEY and private storage.

For a simple maintenance-window update of this single directory:

```bash
cd /var/www/probation
php artisan down --retry=60 --no-interaction
sudo supervisorctl stop probation-worker probation-ssr
```

Transfer the reviewed new source without overwriting `.env`, private storage or backups. Do not blindly extract an old archive over the live directory: removed source files would remain. Use a reviewed release sync with explicit exclusions or a versioned release directory strategy.

Then, as deploy:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
npm ci
npm run build:ssr
php artisan migrate --force --no-interaction
php artisan optimize --no-interaction
```

Reapply the permissions from section 8 if needed, then:

```bash
sudo systemctl reload php8.4-fpm
sudo supervisorctl start probation-worker probation-ssr
php artisan inertia:check-ssr --no-interaction
php artisan up --no-interaction
php artisan tracker:health --no-interaction
```

Stop if any step fails; keep maintenance enabled while repairing it. Supervisor restarts here load the new code. With a deployment method that keeps workers running instead, use `queue:restart` and `inertia:stop-ssr --graceful` under Supervisor after updating the release.

For rollback, keep maintenance enabled, stop workers/SSR, restore the previous compatible code and assets, restore permissions, rebuild caches, reload PHP-FPM, restart services and smoke-test before `artisan up`. Do not run `migrate:rollback` blindly: new writes and schema changes may make a code rollback unsafe. Prefer a forward fix; any database recovery requires an explicitly accepted recovery point and review of records written since that point.

## 17. Troubleshooting

| Symptom | Check |
| --- | --- |
| Wrong site or certificate validation failure | Authoritative DNS, A/AAAA, firewall, CAA and Nginx `server_name` |
| 502 Bad Gateway | `systemctl status php8.4-fpm`, FPM socket path, Nginx error log |
| 500 response | Private Laravel logs, PHP extensions, DB connection, APP_KEY and directory permissions |
| Vite manifest missing | Successful `npm ci` and `npm run build:ssr`, `public/build/manifest.json`, no stale `public/hot` |
| Login loops / 419 | HTTPS URL, secure cookies, host-only domain, session table and browser cookies |
| Email missing | SMTP credentials/TLS, verified sender, provider restrictions, queue and failed jobs |
| Reminder health stale | cron service, scheduler log, Supervisor worker status and database queue |
| SSR stopped | SSR bundle, system-wide Node PATH, Supervisor SSR log and `inertia:check-ssr` |
| Backup failure | `pg_dump` version, PATH, DB password, free disk, memory and private storage permissions |
| Restore drill failure | Existing `probation_restore`, temporary CREATEDB permission, original key, source database name |

Useful commands: `sudo nginx -t`, `sudo supervisorctl status`, `sudo journalctl -u php8.4-fpm -n 50`, `df -h`, `free -h`. Redact credentials and record content before sharing logs.

## References

- [Laravel 13 deployment](https://laravel.com/docs/13.x/deployment): public document root, production configuration and optimization.
- [Laravel queue deployment](https://laravel.com/docs/13.x/queues#queue-workers-and-deployment): supervised worker restarts.
- [Inertia 3 SSR deployment](https://inertiajs.com/docs/v3/advanced/server-side-rendering): build and supervised SSR lifecycle.
- [Contabo DNS management](https://docs.contabo.com/docs/network-services/dns-management/): authoritative zones and record management.
- [Certbot instructions](https://certbot.eff.org/instructions): certificate installation and renewal guidance; this runbook uses Ubuntu apt packages.
- [Composer verified installer](https://getcomposer.org/download/) and [Node.js downloads](https://nodejs.org/en/download).
