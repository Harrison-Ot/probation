# Local build release summary

Current user-directed override (25 November 2026): MFA is temporarily disabled with MFA_ENABLED=false. Password authentication, owner authorization and email verification remain enabled. Prior MFA verification evidence below applies when the flag is enabled again.
25 November 2026. The local synthetic application is complete and reviewable. It is not deployed or approved for official probation records.

## Delivered

- Responsive green/white/near-black desktop and mobile workspace based on the supplied references.
- Owner-only login, verified email, TOTP MFA, one-use recovery codes, password recovery and other-device session revocation; public registration disabled.
- Case register with search/status/archive/deadline-window filters, validated create/edit forms and encrypted operational notes.
- Later hearing scheduling, hearing history and transactional adjournments, independently reviewed report deadlines, report progress/submission, closure guards for unfinished work, editable checklists and append-only application audit history.
- Overdue/due-soon dashboard, 30-day upcoming work, month/week calendar and persistent overdue visibility.
- Configurable Nairobi reminder schedules, immediate urgent in-app alerts, acknowledgement/snooze and verified-email opt-in with generic content.
- Queued grouped delivery, unique event identities, stale-target suppression, attempt records, transient retry, reviewable failed deliveries with current-target-checked retry, and visible health details. Local worker and scheduler run under restart-on-failure supervision.
- Encrypted PostgreSQL snapshots, protected local storage and an isolated restore drill with matching domain hashes.

## Verification

- PostgreSQL suite: **85 passed, 2 intentionally skipped**, 418 assertions. The skipped starter tests require public registration; separate tests confirm registration is denied.
- TypeScript, frontend lint/format, Laravel Pint, PHPStan level 7 and production frontend build pass.
- Composer audit and npm production dependency audit report no advisories.
- Browser screen review at 1440px and 390px; no page overflow. Actual password/MFA sign-in, case creation and archiving exercised. Extension-origin errors were identified separately from application code.
- Restore into `probation_restore`: **2.04 seconds**, all seven domain manifests match. Synthetic source included 6 cases, 6 hearings, 6 reports, 30 checklist items, 27 reminders, 6 audit events and 1 settings record.
- Local health reports current worker/scheduler, no queued backlog and no failed jobs/reminders at handover. A killed local worker was restarted by its supervisor.

## Use and review

Start PostgreSQL and `composer run dev` when needed; avoid duplicate web servers on port 8000. The current local app is running. Read `storage/app/private/demo-credentials.txt` for the synthetic owner's password and an unused recovery code; use the recovery-code alternative after entering the password. Configure an authenticator in Settings. Do not share or commit that private file.

Screenshots: [dashboard](screenshots/dashboard-desktop.png), [mobile dashboard](screenshots/dashboard-mobile.png), [case detail](screenshots/case-detail-desktop.png), [mobile case form](screenshots/new-case-mobile.png), [calendar](screenshots/calendar-desktop.png).

Detailed evidence: `acceptance.md`, `security-review.md`, `operations.md`, and the updated build checklist. The original Word specification is preserved under docs.

## Pending outside local delivery

The user requested external monitoring remain pending. Real SMTP delivery, an independent monitoring destination, approved off-host backup retention, staging/production infrastructure and institutional approval are also pending. These are recorded as blocked operational gates in checklist steps 18, 20 and 22. No real case records should be entered on the strength of this local release alone.

The application does not include uploads, public exports, team/client portals, court integrations or AI assessments. Local development uses the PostgreSQL administrator account; a production deployment requires separate least-privilege service credentials. Ordinary SMTP delivery cannot guarantee strict external exactly-once semantics during an ambiguous provider/process failure.
