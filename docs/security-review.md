# Local security and privacy review

Current user-directed override (25 November 2026): MFA is temporarily disabled with MFA_ENABLED=false. Password authentication, owner authorization and email verification remain enabled. Prior MFA verification evidence below applies when the flag is enabled again.
Reviewed 25 November 2026. Scope: the synthetic local application, not authorization for official records or a production penetration test.

## Verified controls

- Fortify password authentication, email verification, login throttling, confirmed TOTP and protected one-use recovery codes. Recovery code reuse is rejected. Only the administrative CLI can provision the initial owner; concurrent provisioning locks the users table. Public registration routes are absent.
- Owner middleware on authenticated web requests; case policies allow the owning officer only. Nested hearing, report, checklist and notification operations enforce ownership and parent association. Foreign IDs return no case data. Hard deletion is absent for cases and denied for the owner account.
- Database sessions, encryption, 30-minute inactivity lifetime, HttpOnly and SameSite=Lax cookies. Production configuration defaults to Secure cookies. Laravel supplies CSRF protection, session rotation on login, invalidation on logout and password-confirmed device revocation.
- Form Request validation, bounded text/offsets, allow-listed statuses, bound Eloquent search and restricted assignment of request attributes. Assignment-date changes, hearing adjournments, report deadline corrections and reopenings preserve old/new values and reasons. Historical foreign keys restrict deletion.
- Operational notes and hearing outcomes are encrypted. Passwords, TOTP secrets and recovery codes are hidden from serialized users. Audit reasons are encrypted; audit models deny updates and deletes through the application. Browser rendering uses React text escaping; the only raw SVG is Fortify-generated QR markup.
- Production HTTPS URL generation, HSTS on secure production responses, anti-framing, no-referrer, nosniff, private/no-store caching and nonce-based script CSP. Vite and the inline theme bootstrap use the same nonce. Style inline permission remains for existing component styling; scripts have no unsafe-inline allowance.
- Generic email subject/body and authenticated dashboard link. Case references and notes never enter email content. Opt-in requires the verified account address; changing that address disables delivery. Acknowledgement and snooze do not hide overdue dashboard work.
- Exception logging records the exception class, not its message, SQL bindings or stack payload. Authentication logs omit credentials, email and session identifiers. Validation does not flash passwords, TOTP, recovery codes or notes. Reminder attempt records retain categories rather than raw provider responses.
- Encrypted private PostgreSQL backups and a successful isolated restore with matching domain hashes. Backup output and local demo credentials are under the ignored private storage directory.

Evidence: OwnerAuthenticationTest, AccessSecurityTest, CaseRegisterTest, HearingWorkflowTest, ReportWorkflowTest, NotificationPrivacyTest, ReminderDeliveryTest, ProcessingHealthTest, BackupRecoveryTest, TrackerSchemaTest and SecurityReviewTest. Production-style CLI inspection confirmed APP_DEBUG=false, Secure/HttpOnly cookies, SameSite=Lax, session encryption and 30-minute lifetime. Composer audit and npm production dependency audit returned no advisories at review time.

## Remaining operational limits

- External independent monitoring is deliberately pending. The direct health command is tested with a fake HTTPS endpoint; no real alert destination has been exercised.
- SMTP is not configured or verified; local email uses the log transport and email reminders default off. Local authentication mail logs can contain verification/reset links: keep development logs private and use a real mail transport in production. Do not treat log delivery as an email receipt.
- Off-host backups, approved retention, disk encryption, least-privilege production database credentials, TLS/reverse proxy, reboot recovery and staging sign-off require an approved environment. The local development PostgreSQL account is not a production service account.
- Application-level locks and unique identities suppress repeat jobs. A provider accepting mail immediately before a process/database failure can still produce an ambiguous delivery; provider idempotency is needed for a strict external exactly-once guarantee.
- Lost-device and provider-failure paths have HTTP/service test coverage; no external device or live provider was used. Browser checks use synthetic data.
- No uploads, attachment download routes, public exports, court integration, shared accounts or AI assessment are implemented. Local filesystem HTTP serving is disabled; credential and backup paths return 404.
- Employer approval, data residency, retention, incident ownership and any impact assessment remain institutional decisions. Keep this local build synthetic.
