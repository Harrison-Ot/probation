# Probation case and court deadline tracker

Private single-owner Laravel 13 application using Inertia 3, React 19, TypeScript, Tailwind 4 and PostgreSQL. See `docs/PROBATION_AGENT_BUILD_PLAN.md` for verified progress and `docs/ui-direction.md` for the approved visual direction. Dependency versions are recorded in the Composer and npm lockfiles.

## Local setup

Use PHP 8.4 with `pdo_pgsql`, Node.js, Composer and a running PostgreSQL instance. Create separate `probation` and `probation_test` databases. Copy `.env.example` to `.env`, set database credentials and an application URL, then run:

```sh
composer install
npm install
php artisan key:generate
php artisan migrate --no-interaction
npm run build
composer run dev
```

On Windows with restricted PowerShell script execution, use `npm.cmd` instead of `npm`.

The local PostgreSQL binaries are installed under `%LOCALAPPDATA%\PostgreSQL\18\pgsql\bin`, with cluster data at `%LOCALAPPDATA%\PostgreSQL\18\data`. If the database is stopped, run in PowerShell:

```powershell
& "$env:LOCALAPPDATA/PostgreSQL/18/pgsql/bin/pg_ctl.exe" start -D "$env:LOCALAPPDATA/PostgreSQL/18/data" -l "$env:LOCALAPPDATA/PostgreSQL/18/server.log"
```

## Open the local demo

The synthetic workspace is already seeded. Sign in with `owner@example.test`; its generated password and unused one-use MFA recovery code are in `storage/app/private/demo-credentials.txt`. MFA is temporarily disabled: sign in with email and password only. Set `MFA_ENABLED=true` and clear configuration cache to restore the MFA requirement. Keep this file private.

See [operating instructions](docs/operations.md), [acceptance evidence](docs/acceptance.md), [security review](docs/security-review.md), and [desktop dashboard preview](docs/screenshots/dashboard-desktop.png). For an empty installation, use the interactive `tracker:owner` command documented in operations. Never use the demo owner for official records.

## Testing

Tests use the separate PostgreSQL database `probation_test`, never the application database. Supply its credentials through `.env` locally or environment variables in CI. Run `php artisan test --compact`, `npm run types:check`, and `npm run build`. Tests reset only the isolated test database. Fixtures must contain synthetic records only.

## Scope

There is one administratively provisioned owner, no public registration, no uploads and no public case exports. Keep real probation records out of development and demonstrations. Production requires institution-approved hosting, retention and data handling, verified email, supervised jobs, encrypted off-host backups and a tested restore procedure.
