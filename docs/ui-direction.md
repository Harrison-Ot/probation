# UI direction

Approved references: `design inspiration.png` (calendar layout), `dashboard inspisration.png` (rounded workspace, sidebar and task cards), `mobile designs.png` (single-column mobile forms), `login page.png` (split desktop sign-in), and `colours we are using .png` (authoritative palette). Originals are in the user's Downloads directory.

Use green #31C66B for primary actions and selected navigation, white #FFFFFF for cards, and near-black #020202 for text and the desktop sidebar. Pale green and neutral gray are surface tints. Danger and warning colors supplement text labels. Green actions use near-black text for contrast. Purple and cyan in the layout references are superseded by the supplied palette.

Instrument Sans is already installed through the Vite font pipeline. Use 14–16px body text, 12px supporting labels, 20–24px section headings and 30–36px page headings. Use an 8px spacing rhythm, 20–28px card padding, 16–24px radii, subtle borders and restrained shadows. Prefer whitespace and clear hierarchy over decoration.

Desktop: dark 240px navigation rail, white rounded workspace, page header with date and primary action, responsive content grid. Dashboard has urgent work on the left and calendar/next hearing on the right. Show actual empty states rather than invented statistics. Compact task cards replace team/project cards from the inspiration; this is a single-owner product.

Mobile: a compact header and accessible navigation menu, single-column cards, full-width form controls and comfortable 44px targets. Tables scroll within their card. Calendars offer a week view and event list. No horizontal page overflow. Sign-in uses a single column on mobile; desktop pairs the form with a green geometric calendar illustration made from HTML/CSS, without an external image dependency.

Accessibility: visible labels, keyboard focus, semantic headings, descriptive icon buttons, validation linked to fields, minimum readable contrast and text in addition to color. Support existing dark appearance settings. Avoid unnecessary animation and honor reduced motion.

No public registration, team avatars, real case data, or copied personal content from the references. MFA, verification and recovery screens use the same sign-in layout. No unresolved visual decisions block the prototype.

## Page map and responsive sketches

- Dashboard: heading/action → four summary cards → urgent reports and upcoming work beside a mini calendar → recent activity and health status. Mobile stacks in that order, with overdue work first.
- Cases: heading/create → search and status/archive filters → reference/court/report/deadline/status table → pagination. Mobile retains a contained scrolling table with clear detail links.
- Case form: reference/court/type/assignment → priority and operational note → hearing date/optional time and independent preparation deadline → warning if preparation follows hearing → save/cancel. Two columns desktop, one mobile.
- Case detail: reference/status/edit/archive → active report status, submission and checklist → hearing timeline and adjournment form → immutable change history. Forms require a reason for date changes and reopening.
- Calendar: previous/today/next and month/week switch → labeled hearing and report events → accessible date/event list. Mobile defaults to a compact list alongside the selected range.
- Notifications: unread/open/acknowledged state → case-linked alert cards → acknowledge or bounded snooze. Persistent overdue indicators live independently on the dashboard.
- Settings: reminder offsets/time/email preference → delivery and processing health → profile, password, MFA/recovery and device-session management. Existing settings navigation is reused.
- Login: white form with owner-only copy beside green decorative calendar; no signup. Mobile hides the decorative panel.
- Verification/recovery/MFA: same auth shell with a single task per page, explicit errors, recovery-code alternative and confirmation feedback.

Synthetic examples use DEMO-2026-001 and Example Court. All operational dates display in Africa/Nairobi; stored timestamps remain UTC. Production approval and hosting decisions do not block a synthetic local prototype.
