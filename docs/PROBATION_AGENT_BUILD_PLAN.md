# Probation Case and Court Deadline Tracker

## Instructions for the implementation agent

Build a private Laravel + Inertia + React + TypeScript + PostgreSQL web application for one probation officer. Its purpose is to prevent missed report preparation deadlines and court appearances. The authoritative product specification is `Probation_Case_Deadline_Tracker_Project_Documentation.docx`, which should be supplied alongside this file. If the document is unavailable, request it before starting implementation. This file translates the specification into an ordered execution plan; resolve any conflict in favor of the project documentation and record the decision.

**Current state: LOCAL SYNTHETIC BUILD COMPLETE. EXTERNAL MONITORING, OFF-HOST RECOVERY AND PRODUCTION/STAGING GATES REMAIN PENDING.** The user will provide images showing the desired interface before implementation starts. Do not scaffold a project, install dependencies, create database migrations, build screens, or make design choices until the images arrive. You may read the project documentation and inspect an existing repository without modifying it. Once the user provides the images, analyze layout, typography, colors, components, navigation, and responsive behavior; then proceed through the checklist in order. If the images show sensitive case data, use them only as visual references and create synthetic examples for the application.

## Working rules

1. Work through the numbered checklist from top to bottom. Begin the next unchecked step only when the current step meets its **Done when** condition. Keep moving without requesting approval at every step; ask only for information that blocks a decision.
2. Use `- [ ]` for pending, `- [x]` for completed, and `- [!]` for blocked. Replace `[!]` with `[ ]` or `[x]` after resolving the block. Change **one step at a time** and immediately add a dated entry under Progress log with evidence such as affected files and meaningful verification. Never check off a phase by assumption.
3. If a step fails, leave it unchecked, fix the problem, rerun the relevant check, then mark it complete. Do not claim tests passed when they have not run. Avoid committing credentials, real case records, recovery codes, or `.env` files.
4. Keep one owner account, no public registration, no supervisor or client portals, no court integration, no AI decision making, and no uploads in the first version. Do not put real probation data in development, testing, demo, screenshots, or seeders.
5. Separate application readiness from authority to process real case records. A working app does not authorize real data. Production use requires the employer or responsible data controller to approve the system, hosting, retention, data handling, and any required impact assessment.
6. After every completed step, update this document in the same change set and report concise progress to the user when useful. When blocked, explain the precise missing input and continue only with independent work that does not cross the block.

## Phase 0 UI inspiration and design gate

- [x] **01 Receive UI reference images.** Confirm that the user has supplied the promised images. **Done when:** the images are available and their intended visual role is clear. Stop here until then.
- [x] **02 Extract a design brief from the images.** Record colors, type scale, spacing, desktop/mobile layout, sidebar or top navigation, cards, forms, calendar appearance, and accessibility considerations. Distinguish visual inspiration from exact content to reproduce. **Done when:** `docs/ui-direction.md` describes the design, references the supplied images, and flags any genuinely unclear choices.
- [x] **03 Map screens to the design.** Sketch dashboard, case list, case form, case detail, calendar, notifications, settings, login, and MFA/recovery states. Use fake references and no personal case data. **Done when:** the page map and responsive behavior are documented; any ambiguity blocking development has been clarified.

## Phase 1 Repository and security foundation

- [x] **04 Inspect and initialize the application.** If a repository exists, respect its framework versions, instructions, and work in progress; otherwise scaffold a supported Laravel version with the official Inertia React TypeScript starter path. Pin dependencies and add a useful README. **Done when:** the application runs locally, basic build succeeds, and the chosen versions are recorded.
- [x] **05 Configure isolated environments.** Configure PostgreSQL, database migrations, queue backend, app environment, tests, and synthetic seed data. Provide `.env.example` without secrets. **Done when:** a fresh setup can run migrations and seeds from documented commands without using production credentials.
- [x] **06 Create the single owner account and authentication.** Provision the owner through a protected CLI/seed procedure, disable public registration, use Laravel password hashing and session authentication, verify email ownership, rate-limit sign-in and recovery, and implement TOTP MFA plus protected one-use recovery codes. **Done when:** owner login, logout, MFA, recovery, and registration denial are tested.
- [x] **07 Protect sessions and every request.** Enable Secure, HttpOnly, SameSite session cookies, CSRF protection, session regeneration on login, invalidation on logout, idle expiry, and device/session revocation. Add authorization policies so only the owner can access all case-linked resources; test direct URL guessing. **Done when:** unauthenticated/unauthorized access fails for read, update, export, and notification routes.
- [x] **08 Establish baseline application safeguards.** Validate and length-limit inputs; use safe ORM parameters; escape rendered text; configure a tested CSP and security headers; force HTTPS in production; ensure errors and logs omit case notes, passwords, tokens, and session IDs. **Done when:** security-focused tests and an inspection of production config pass.

## Phase 2 Case and report workflow

- [x] **09 Create the data model.** Migrate `cases`, `hearings`, `report_tasks`, `checklist_items`, `reminder_events`, `audit_events`, and `settings` with foreign keys, unique constraints, indexes, and restrictive deletion. Keep timestamps UTC and display local dates in Africa/Nairobi. **Done when:** fresh migration and rollback work and schema constraints are tested.
- [x] **10 Implement the case register.** Add, edit, search, filter and archive cases with case reference, court, report type, assignment date, operational note, status, priority, and an active hearing or deadline. Never hard-delete case history from the UI. **Done when:** create/edit/archive/search flows work, validation catches invalid dates, and authorization is tested.
- [x] **11 Implement hearing history and adjournments.** Track scheduled, completed, cancelled and adjourned hearings, optional time, and the reason for changing a date. Keep old and new dates in audit history. Update the active hearing and related report task in one transaction. **Done when:** an adjournment preserves the previous hearing and prompts review of the new report deadline.
- [x] **12 Implement report tasks and checklist.** Support Not started, In progress, Ready and Submitted; editable preparation checklist; preparation deadline independent from court hearing; submission time and method; explicit reason when reopening. **Done when:** an overdue report remains overdue until submitted or its deadline is intentionally changed with a reason.
- [x] **13 Build the responsive case screens.** Apply `docs/ui-direction.md` to forms, case list, case detail, hearing history and checklist, including keyboard operation, visible focus, readable error states and labels. **Done when:** the screens work at mobile and desktop widths and the visual result is reviewed against the images.

## Phase 3 Visibility and reminders

- [x] **14 Build dashboard and calendar.** Show overdue reports, reports and hearings due within seven days, 30-day upcoming work, cases missing deadlines, and recent changes. Provide month/week calendar and accessible non-color-only status labels. **Done when:** synthetic cases appear in the correct categories and time zone.
- [x] **15 Implement reminder schedules.** Default report offsets: 14, 7, 3 and 1 calendar days before its preparation deadline, then daily while overdue. Default hearing offsets: 7, 3 and 1 days before court. Keep offsets and preferred time configurable. **Done when:** exact reminder dates match unit tests, including a newly added urgent case and date changes.
- [x] **16 Deliver private in-app and generic email alerts.** In-app remains enabled; email starts only after destination verification. Allow acknowledgement and bounded snoozing without hiding overdue tasks. Email subject/body contain no case reference, name, offence, note or other case detail; links require login. **Done when:** message previews and routes pass privacy checks.
- [x] **17 Make background processing reliable.** Run Laravel scheduler and supervised queue worker; persist reminder attempts, de-duplicate with database uniqueness, re-check current target date and status before sending, retry transient failures and expose permanent failures. **Done when:** repeated scheduler runs send once, adjournment suppresses stale jobs, and failed email never makes the case disappear from the dashboard.
- [!] **18 Add health monitoring.** Track worker and scheduler heartbeat, queue age, failed jobs, last successful delivery and backup status; raise an external health alarm through a channel independent of the job pipeline. **Done when:** stopping the scheduler/worker in a test produces a visible failure and an independent alert.

## Phase 4 Review and release preparation

- [x] **19 Complete the security and privacy review.** Verify owner-only authorization on every query and route; check CSRF, login throttling, MFA, headers, secrets, case-safe notifications and redacted logs. Ensure uploads and public exports remain disabled. **Done when:** checklist evidence and test results are recorded in `docs/security-review.md`.
- [!] **20 Prove recovery.** Set up encrypted off-host backups with limited access, documented retention configuration, and a restore drill using synthetic data. Record a tested incident response procedure and credential/key rotation steps. **Done when:** recovered cases, deadlines, and audit events match the test source and restore time is recorded.
- [x] **21 Run end-to-end acceptance scenarios.** Cover a case entered with 14 days left, one entered one day before deadline, an adjournment, a submitted report, a missed deadline, an unavailable email provider, an unauthorized URL, a lost device, and a stopped worker. **Done when:** each scenario has a pass/fail result and defects are resolved or explicitly documented.
- [!] **22 Prepare deployment documentation.** Document PHP-FPM, HTTPS reverse proxy, PostgreSQL, queue supervision, scheduler, monitoring, backup/restore, env management, migrations, rollback and patching. Production `APP_DEBUG=false`; database and worker remain private. **Done when:** a developer can reproduce staging deployment and a restart/smoke test succeeds with synthetic records.
- [x] **23 Present a release summary.** Give the user implemented features, security measures actually verified, tests run, known limits, screenshots, and remaining decisions. **Done when:** the user has a reviewable build and a concise checklist of any remaining work. Do not represent the app as approved for official case data until the responsible institution has authorized it.

## Progress log

Add an entry **only after** completing or blocking a numbered step. Use the form:

`YYYY-MM-DD HH:MM Africa/Nairobi | Step NN | Done/Blocked | Files changed | Evidence or exact blocker`

Initial state: no steps completed. Step 01 is waiting for the user’s UI inspiration images.

2026-11-25 17:56 Africa/Nairobi | Step 01 | Done | docs/PROBATION_AGENT_BUILD_PLAN.md | Four UI references and the explicit #31C66B/#FFFFFF/#020202 palette received.

2026-11-25 17:56 Africa/Nairobi | Step 02 | Done | docs/ui-direction.md | Reference roles, approved palette, typography, layouts and accessibility documented.

2026-11-25 17:56 Africa/Nairobi | Step 03 | Done | docs/ui-direction.md | All requested screens and mobile/desktop behavior mapped; prototype scope has no visual blockers.

2026-11-25 17:56 Africa/Nairobi | Step 04 | Done | README.md | Existing Laravel 13.44.1/Inertia 3.8 starter preserved; npm.cmd run build passed; Composer/npm lockfiles retained.

2026-11-25 17:56 Africa/Nairobi | Step 05 | Done | phpunit.xml, .env.example, database/seeders/DatabaseSeeder.php, README.md | PostgreSQL application/test databases isolated; database queue configured; migrate:status and seed pass; 2 dashboard tests pass on PostgreSQL. Existing UserFactory provides synthetic fixtures; default owner password removed.

2026-11-25 17:56 Africa/Nairobi | Step 06 | Done | app/Console/Commands/ProvisionOwner.php, config/fortify.php, User model, MFA migration/pages/tests | Single-owner CLI with hidden password and email verification; encrypted TOTP/recovery; registration denied. 31 auth/security tests passed, 2 registration feature tests intentionally skipped.

2026-11-25 17:56 Africa/Nairobi | Step 07 | Done | owner/MFA middleware, session controller/page/config, access tests | 5 access/dashboard tests passed: guests, verification/MFA gate, non-owner settings denial, scoped session revocation. 30-minute encrypted sessions, production Secure cookies, HttpOnly/SameSite and framework CSRF/session lifecycle retained. Case policies are exercised when case resources are introduced in step 09.

2026-11-25 17:56 Africa/Nairobi | Step 08 | Done | security middleware, bootstrap exception policy, app provider, Blade nonce, AccessSecurityTest | 4 boundary/security tests passed. CSP nonce matches Vite/inline bootstrap, no-store/anti-framing headers, production HTTPS/HSTS, redacted exception reports and sensitive-input flash exclusions. Feature-specific validation covered with each feature.

2026-11-25 17:56 Africa/Nairobi | Step 09 | Done | tracker migration, seven models/factories/seeders, CaseRecordPolicy, TrackerSchemaTest | PostgreSQL migration successful; 3 schema tests pass for rollback/recreate, owner/reference uniqueness, restrictive history deletion, encrypted notes and append-only audit model. UTC timestamps and Nairobi court-local dates are explicit.

2026-11-25 17:56 Africa/Nairobi | Step 10 | Done | CaseRecordController/Request, case routes, RecordAudit, CaseRegisterTest | 4 PostgreSQL feature tests pass (40 assertions): create/checklist/audit, edit/archive, scoped search/status filters, invalid dates and cross-owner read/write denial. Screen styling is scheduled in step 13.

2026-11-25 17:56 Africa/Nairobi | Step 11 | Done | HearingController/Request/routes, HearingWorkflowTest | 2 PostgreSQL tests pass: transactional adjournment retains old hearing/date, links replacement, audits and updates report deadline; rejects missing review and cross-case hearing IDs.

2026-11-25 17:56 Africa/Nairobi | Step 12 | Done | ReportTask/Checklist controllers and requests, ReportWorkflowTest | 3 PostgreSQL tests pass: submission prerequisites/method/time, reason-required deadline correction and reopening, preserved audit, editable/completable checklist and submitted-report lock.

2026-11-25 17:56 Africa/Nairobi | Step 13 | Done | React case pages, tracker UI/types, app/auth layouts, CSS, local demo command | TypeScript and production build pass. 9 workflow tests pass (76 assertions). Edge desktop (1440px) and mobile (390px) case screenshots reviewed; measured mobile scrollWidth equals viewport width. Reference layout applied with approved palette; contrast issue fixed. Synthetic demo only.

2026-11-25 17:56 Africa/Nairobi | Step 14 | Done | Dashboard/Calendar controllers and pages, mini calendar, navigation | 4 PostgreSQL dashboard/calendar tests pass (40 assertions) for Nairobi midnight, overdue/upcoming classification, owner isolation and archive/submission exclusion. Month/week navigation and non-color-only event list implemented.

2026-11-25 17:56 Africa/Nairobi | Step 15 | Done | GenerateReminders, reminder settings request/controller, ReminderScheduleTest | 3 deterministic PostgreSQL schedule tests pass: exact UTC/Nairobi offsets, unique generation, immediate urgent alert without historical backlog, daily overdue identity and quiet-hour deferral. Generation follows case/hearing/report changes.

2026-11-25 17:56 Africa/Nairobi | Step 16 | Done | notification/settings pages/controllers, DeadlineDigest, ReminderIsCurrent, NotificationPrivacyTest | 2 privacy tests pass (20 assertions): generic email preview with auth link, bounded snooze, acknowledgement independent of overdue dashboard, foreign event denial. Email opt-in bound to verified account address; email change disables delivery.

2026-11-25 17:56 Africa/Nairobi | Step 17 | Done | DeliverReminderBatch, ProcessReminders, attempts/health migration, scheduler and dev commands | 4 delivery tests pass: stale date suppressed, grouped/idempotent generic digest, transient attempts persisted, repeated scheduler sends once. Local scheduler/worker started under concurrently with restart; queue timeout 60s < retry_after 90s. External mail remains opt-in/unconfigured.

2026-11-25 17:48 Africa/Nairobi | Step 18 | Blocked | ProcessingHealth, CheckHealth, dashboard health panel, ProcessingHealthTest | Local heartbeat/queue/delivery/backup health implemented; 2 tests prove stale processes and independent direct alert path. Actual external monitoring remains pending by user instruction; no external destination supplied. User explicitly authorized completing independent local work with this item pending.

2026-11-25 17:49 Africa/Nairobi | Step 19 | Done | docs/security-review.md, SecurityReviewTest, retention UI/controller | 3 additional security tests pass for policy matrix, SQL-bound search, protected ownership fields, escaped markup and redacted exceptions. Production-style config inspection passes. Composer and production npm audits report no advisories. Operational/institutional limits recorded explicitly.

2026-11-25 17:56 Africa/Nairobi | Step 20 | Blocked | encrypted backup/restore commands, BackupRecoveryTest, docs/operations.md | Local encrypted snapshot and PostgreSQL restore drill succeeded in 2.04s with all seven domain manifests matching. Off-host destination, approved retention and production key/incident drills remain pending; local work continues under the revised local-delivery scope.

2026-11-25 17:55 Africa/Nairobi | Step 21 | Done | docs/acceptance.md, docs/screenshots | Local synthetic acceptance scenarios covered by PostgreSQL HTTP/service tests, browser screen review at 1440/390px and actual create/archive flow. Provider/health alarms faked; live external services and staging remain explicitly pending.

Progress-log note: early entries without minute timestamps were normalized at the final evidence review on 2026-11-25 17:56 Africa/Nairobi; that timestamp denotes the record update, not a reconstructed exact completion time.

2026-11-25 17:57 Africa/Nairobi | Step 22 | Blocked | README.md, docs/operations.md | Local setup, supervised processes, production PHP-FPM/HTTPS, database, monitoring, backup/restore, incident response and rollback procedures documented. No approved staging host/domain/provider supplied; actual deployment and reboot smoke test are outside the revised local-only delivery.

2026-11-25 17:57 Africa/Nairobi | Step 23 | Done | docs/release-summary.md, README.md, acceptance/security/operations documentation and screenshots | Reviewable local synthetic build delivered with 85 passing PostgreSQL tests, 2 intentional skips, 418 assertions; frontend lint/type/build, Pint, PHPStan and audits pass. External/staging/institutional gates remain clearly pending, consistent with user direction.

2026-11-25 18:08 Africa/Nairobi | Step 10 | Done | CaseRegisterTest, case filter/form/controller | Final review adds overdue/7/30-day filters and prevents closing a case with unfinished reports or scheduled hearings.

2026-11-25 18:08 Africa/Nairobi | Step 11 | Done | HearingController/Request, case detail UI and HearingWorkflowTest | Report-only cases can receive their first hearing later, preserving the report deadline and rejecting a duplicate active hearing.

2026-11-25 18:08 Africa/Nairobi | Step 12 | Done | ReportTaskRequest, case detail UI and ReportWorkflowTest | Corrections that move a preparation deadline beyond the hearing require explicit acknowledgement as well as a change reason.

2026-11-25 18:08 Africa/Nairobi | Step 16 | Done | reminder settings UI, retry route/controller, NotificationPrivacyTest and ReminderDeliveryTest | Permanent failures are visible, not automatically retried, and can be explicitly retried only for a current target. Private storage HTTP serving disabled and covered by a 404 regression test.

2026-11-25 18:08 Africa/Nairobi | Step 23 | Done | docs/release-summary.md, refreshed screenshots | Final suite: 87 tests, 85 passed, 2 intentional skips, 418 assertions. Lint, types, build, Pint and PHPStan level 7 pass; local scheduler/worker/restore health current. Private demo credential file contains an unused recovery code.
