# Cortes municipal document tracker

**Revision 2 · Municipality of Cortes, Bohol · Laravel 13**

This plan follows `Cortes Document Tracker Plan Rev2 (1).pdf` from the Municipal Assessor and MPDC. It supersedes the earlier AD-based plan in `plan.pdf`. Both PDFs are available in the local `Plan` folder. Page references below refer to the client PDF.

**January 2027 target** — Have the core tracker and printed QR labels ready for pilot practice. The Mayor’s Office, Municipal Assessor and Accounting are proposed pilot offices, subject to LGU confirmation. Keep the paper logbook alongside the tracker until the LGU retires it.

Build one shared tracker on the municipal local area network (LAN). Staff use a browser to answer three questions for any document they can access. **Who last accepted it? Where is it going? When is it due?** Each handoff keeps the same tracking number and adds an entry to the history.

### What changed (p. 1)

- Cortes has no Active Directory domain. Use individual database accounts. Remove AD, LDAP and third-party identity dependencies.
- Keep staff work on the LAN. Allow outside agencies to acknowledge dispatches without an account through one public QR path. Retain the signed receiving copy as fallback.
- Committees, Sangguniang Bayan (SB) communications, internal office tracking, the Mayor’s dashboard and alerts are required in Phase 2. Section 7 separates proposed dates from the LGU’s January target.

### Current build scope

Build the **core tracker as a modular monolith**. Deploy one Laravel application and one MySQL 8.4 LTS database per municipality. Keep business rules in modules with clear responsibilities so future releases can add capabilities without duplicating custody logic.

**Hosting decision.** Municipal IT will manage the tracker as one Docker Compose project in Docker Desktop on a dedicated Windows computer. Staff use a browser. Section 5 defines the services, storage and restart procedure. MySQL 8.4 LTS replaces the PostgreSQL configuration in the client’s Revision 2 infrastructure diagram.

| Release | Included work |
| --- | --- |
| Core pilot | Local accounts, office permissions, document intake, deadlines, QR labels, search, staff queues, Assessor stages, interoffice routing, external receipts, history, administration, migration and recovery. |
| Prepare in core | Create the group and membership tables required by Revision 2. Keep group destinations unavailable in forms and reject them on the server until Phase 2. |
| After core stabilization | Deliver the five required Phase 2 features in section 7. Core includes the staff dashboard and overdue lists. The Mayor’s summary dashboard and proactive alerts come later. |

## 1. Document flow (pp. 1–2, 6, 11)

![Flowchart showing intake, routing, recall, receipt, return, external delivery and completion](./routing.svg)

[Open the full-size flowchart offline](./routing.svg). Keep the SVG next to this file. The table below defines the rules for each arrow.

**Incoming letter.** When the Mayor’s Office directs a PSA letter to the Assessor or MPDC, the receiving office checks for an existing number, logs an unregistered letter, attaches a QR sticker and works on it or forwards it.

**Outgoing letter.** The Mayor’s Office logs a request, for example `CORTES-2027-000001`. The Assessor receives it, prepares the letter and forwards it back for signature. The Mayor’s Office receives it again and dispatches to the Provincial Legal Office (PLO). The PLO recipient confirms through the public QR page.

**Free routing.** The holding office chooses each destination. Offices may receive the same document more than once. Offer common and office-specific return checklists with multiple selections and notes. Examples include missing receipt, Mayor’s signature or documentary stamp.

| Current state | Who acts and what they do | Result |
| --- | --- | --- |
| New | Any active staff member logs an internal document or an incoming request. | **On hand** at the logging office. Generate the number, due date, QR and first history entry. Optionally forward immediately. |
| On hand | Holding office assigns a staff member, changes the work stage or adds a note. | **On hand** at the same office. Record the change without creating a transfer. |
| On hand | Holding office forwards to another active office. | **In transit**. Clear the current personal assignment. Show **Sent and waiting** to the sender and **To receive** to the destination. |
| In transit | Destination checks the paper and taps **Receive**. | **On hand** at the destination. Record the receiving user and time. |
| In transit | Sender recovers the paper and taps **Recall** before receipt or return. | **On hand** at the sender. Remove the pending task from the destination. |
| In transit | Destination taps **Return**, checks at least one common or office-specific reason and optionally adds notes. | **Return pending**. Send it back to the original sender’s **To receive** list. Show the returning office that confirmation is pending. |
| On hand | Holding office finds a problem after receiving the document, taps **Return** and checks at least one reason. | **Return pending** to the office that last sent it, on the original transfer. The returning office stays responsible until the sender acknowledges. |
| Return pending | Original sender acknowledges physical receipt. | **On hand** at the original sender. Correct the issue and forward again as a new transfer. |
| On hand | Holding office dispatches to a named outside agency and records departure time. | **Awaiting external receipt**. Enable the public form for this transfer. The dispatching office follows up. |
| Awaiting external receipt | Outside recipient scans, enters full name and position or office, ticks confirmation and taps **Received** without signing in. | **Completed** for final delivery. Record time and source “self-confirmed by outside recipient”. Show the receipt to the dispatching office and disable the form. |
| Awaiting external receipt | If scanning is unavailable, dispatching staff enter the recipient, delivery time and signed-copy proof reference. | **Completed** for final delivery. Mark as staff-recorded proof, distinguish recorder from recipient and disable the form. |
| Awaiting external receipt | Sender recalls an unconfirmed dispatch and recovers the paper. | **On hand** at sender. Immediately invalidate the receipt authorization for that transfer. |
| On hand | Holding office records a final outcome, such as release to the client or internal closure. | **Completed**. Stamp completion time, stop overdue counting and retain a read-only timeline. |

**One open transfer per document.** While a handoff is pending, display the last confirmed office and the intended recipient separately. Block another forward, assignment or completion until the handoff is resolved. A late rejection after **Receive** uses the same **Return** checklist and reopens the transfer that brought the document in. A scan alone never changes custody.

## 2. Municipal network and QR access (p. 3)

```mermaid
flowchart TD
    A["Office PCs and managed staff phones"] -->|Internal DNS and HTTPS| B["LAN access to staff screens"]
    C["Outside recipient scans the same QR"] -->|Public DNS and HTTPS| D["Public reverse proxy"]
    D -->|Only the QR receipt path| E["Minimal receipt view and submission"]
    D -->|All other paths| F["Block"]
    B --> N
    E --> N
    subgraph Host["Windows PC with Docker Desktop and WSL 2"]
        N["Nginx with separate LAN and receipt entry points"] --> G["Laravel 13 with PHP-FPM"]
        G --> H["MySQL on private Compose network"]
        W["Queue worker and scheduler"] --> H
        H --> V["Persistent MySQL volume"]
    end
    H -->|Scheduled database backup| I["Encrypted separate storage and off-site copy"]
```

- **IT** reserves a server address and stable LGU-controlled hostname before label printing. Configure split DNS, trusted certificates and HTTPS on port 443. The same hostname resolves to the internal server on approved networks and to the public reverse proxy externally. Keep MySQL inaccessible to workstations.
- **Public boundary.** Forward only GET and POST for `/q/{random-token}` to the same application. Use a publicly trusted certificate. Block all other public routes, including sign-in, dashboard, search, admin and API. Never redirect external requests to staff pages or expose staff data through the proxy. Rate-limit and audit every attempt without recording raw tokens or credentials.
- **Labels.** Encode only a stable URL such as `https://tracker.cortes.example/q/{random-token}`. Print the tracking number below it. Put the QR at the bottom of LGU-prepared documents and on stickers for letters logged on arrival. Reprints preserve the identifier. Use no personal data or credentials in the code.
- **Internal lookup.** After login and authorization, staff on the LAN can open the full record. Apply the same office access check to direct links, counts, search, history and QR lookup. A QR alone never grants staff privileges.
- **Public disclosure.** For a valid QR show only the tracking number. Only during **Awaiting external receipt** add the destination agency and the confirmation form. Never show subject, sender, client, lot, TD number, notes or history. An invalid token reveals no document information. Section 5 addresses repeat submissions.
- **Continuity.** Bundle dependencies, fonts, scripts, QR generation and styles locally. During an internet outage keep LAN sign-in, work queues, lookup and reprinting operational. Use signed copies for external receipts. During LAN or server failure log time, parties and a temporary reference on paper. Reconcile against existing numbers before back-entry and retain both actual and entry times.

## 3. Tracker sign-in and permissions (pp. 4–5)

```mermaid
flowchart TD
    A["Open staff tracker or QR on the LAN"] --> B{"Valid active session?"}
    B -->|No| C["Enter tracker username and password over HTTPS"]
    C --> D{"Hash valid, unlocked, active, office and role assigned?"}
    D -->|No| E["Deny sign-in"]
    D -->|Yes| F{"Temporary password?"}
    F -->|Yes| G["Require new password before any staff access"]
    F -->|No| H["Regenerate session ID and sign in"]
    G --> H
    H --> I{"Allowed to view the requested record or screen?"}
    B -->|Yes| I
    I -->|Yes| J["Open dashboard or authorized document"]
    I -->|No| K["Deny access and hide private details"]
```

### Screens

Use large buttons, plain labels and simple screens on office PCs and phones. Design the core tasks for one short orientation.

| Screen | What staff can do |
| --- | --- |
| Sign in | Show username, password, a show-password toggle and clear errors. Force a password change on first use or reset. Return to the requested record only after authorization. |
| Dashboard | Open **To receive**, **On hand**, **Sent and waiting**, **Assigned to me**, **Overdue** or **All visible**. Include pending returns and external follow-ups. Mark overdue and urgent items with text and color. |
| Log document | Enter received date, origin, outside sender or client when applicable, subject, type, processing category, Normal or Urgent priority and optional remarks. Choose a section, assignee or immediate destination as appropriate. Preview the deadline and print or reprint the label after saving. |
| Search and detail | Search by tracking number, legacy number, sender, subject, lot or tax declaration (TD) number. Filter by office, stage, assignee and dates. Display current custody, destination, due date, permitted actions and chronological history. |
| My account | Change password, view last sign-in and sign out other sessions. |
| Administration | Manage tracker accounts (create, suspend, unlock and reset), offices, sections, document types, processing categories, holidays and common or office-specific return reasons. Retire used codes without rewriting history. |
| Public receipt | No account. Display only the fields in section 2 and accept one confirmed receipt per pending external transfer. |

### Authority

- **Staff** see documents logged, received or returned by their office, plus incoming transfers while pending. A recalled transfer alone grants no continuing access. Prior participation permits viewing history. Only the office specified in the action table can act.
- **One Office Admin per office** has staff access and can view and create staff accounts, assign sections, reset passwords, suspend and unlock staff only in that office. No self-promotion or cross-office management.
- **One System Admin** creates office accounts and Office Admins, manages configuration and all accounts, and alone can audit all documents. The Mayor’s Office has ordinary office visibility until the LGU decides otherwise. Dashboard access does not itself grant global document access. Routing still requires the appropriate office. Record corrections as attributed events with reasons.
- **Intake.** Staff log documents for their assigned office. The System Admin can log on behalf of an active office by selecting it on the intake form. The history records the actor and logging office separately.
- **Initial setup.** IT creates the first System Admin via a deployment command for the person designated in writing by the LGU. Never grant privileges based on first login or a matching name.

Use [Laravel policies](https://laravel.com/docs/13.x/authorization#creating-policies) for actions and office-scoped list queries. Deny unknown actions. Protect forms against CSRF. Follow OWASP guidance on authentication, password storage, [authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) and [throttling](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html#login-throttling). The LGU requires handling personal data in line with the Data Privacy Act of 2012 (RA 10173).

## 4. Deadlines and Assessor work (p. 6)

**Due dates.** Seed the Citizen’s Charter categories as configurable working-day counts selected at intake. Simple gets 3 days, Complex 7 and Highly Technical 20. These are planning defaults pending confirmation by the municipality. Use `Asia/Manila` for calendar dates, annual numbering and display. Store event timestamps in UTC.

1. Propose counting from the first working day after receipt. Skip Saturdays, Sundays and dates entered in the municipal holiday calendar. A Simple request received Friday with Monday marked as a holiday falls due Thursday if there are no other holidays.
2. Store the original deadline and the current deadline. Forwarding, a return, an urgent flag or waiting for client requirements does not automatically reset or pause the clock. Log authorized adjustments with old date, new date, reason and actor. Calendar edits must not silently change existing records.
3. Flag an unfinished item when its due date is earlier than today in Manila. A document due today is still on time. Preserve actual completion time for reporting even when it was late.

**Assessor pilot.** Keep interoffice custody separate from work inside the Assessor’s Office. For example, an item can be **On hand** at ASSR, assigned to Tax Mapping and **For Field Inspection** at the same time.

- Seed Records, Appraisal and Assessment, Tax Mapping, Releasing and Office of the Assessor, plus the 12 document types in `Code.gs.txt`. Capture client, lot, TD number and property location where relevant.
- Support Received, For Field Inspection, For Appraisal, For Review, For Signature and Awaiting Client Requirements as work stages. Allow stages to be skipped or revisited. Preserve prior stages in history when routing elsewhere.
- Map Released and Closed to distinct final outcomes under **Completed**. A paper sent to another municipal office for signature uses **Forward** and remains open.

## 5. Web application implementation

### Mandatory web stack

This project decision supersedes the Blade page design on page 7 of the client PDF. Use exactly the following web stack for the core tracker, public QR receipt and Phase 2. Do not introduce alternative or parallel frameworks, UI kits, styling systems or icon libraries.

| Technology | Purpose |
| --- | --- |
| **Laravel 13** | Backend framework |
| **Inertia.js** | Bridge between Laravel and React |
| **React** | Frontend framework |
| **TypeScript** | Type-safe frontend development |
| **Tailwind CSS** | Styling and responsive layouts |
| **shadcn/ui** | Reusable UI components |
| **Radix UI** | Accessible component primitives used by many shadcn/ui components |
| **Lucide React** | Icons |

### Core modules and ownership

| Module | Owns | Interface for other modules |
| --- | --- | --- |
| Identity | Users, authentication, password resets, sessions and account status | Resolve active staff identity and permissions. |
| Directory | Offices, sections, group definitions, memberships and municipality settings | Resolve valid destinations, membership and local configuration. |
| Documents | Intake, annual numbering, document types, deadlines, holiday calendar, Assessor stages, assignments and search | Register and query documents, apply authorized changes and preserve the original deadline. |
| Routing | Transfers, return reasons and custody transitions, including dispatch and completion | Accept forward, receive, return, acknowledge, recall and completion commands. Coordinate the transaction for each handoff. |
| QR and receipts | Label rendering, QR lookup, public confirmations and signed proof | Validate the receipt and call Routing to complete the current external transfer. |
| Audit | Append-only document events and administrator audit records | Record attributed actions and return authorized timelines. |

**Write boundaries.** Each module provides application actions and queries. Other modules call those interfaces instead of writing its tables directly. Routing coordinates changes to the current document, transfer, receipt when applicable, and history in one InnoDB transaction. A failure anywhere rolls back the whole operation. Keep the current document row for fast lookup and the event ledger for accountability. Append a correction with the reason and actor when a past entry needs clarification.

**Example extension.** When committee routing starts, Directory resolves eligible BAC members and Routing checks the sender’s authority and applies the existing transfer rules. The committee screen reads the same timeline. A committee handoff must keep the tracking number, due date and custody history.

### Code organization

```text
app/
  Modules/
    Identity/
    Directory/
    Documents/
    Routing/
    QrReceipts/
    Audit/
  Shared/
resources/js/
  pages/                 Inertia page entry points
  features/              Feature-specific components, hooks and types
  components/ui/         shadcn/ui and Radix primitives
  components/shared/     Reusable application controls
  layouts/               Staff and isolated public layouts
  hooks/                 Cross-feature hooks
  lib/                   Shared frontend utilities
  types/                 Common TypeScript contracts
```

Keep actions, queries, models, policies, request validation and controllers with their owning module. Create only the directories each module needs. Reserve `Shared` for genuinely reusable code. Keep office-specific rules inside the responsible module. Register modules explicitly through Laravel service providers and named routes. Use migrations and seeders tracked in Git.

### Application structure

- **Laravel** owns routes, sessions, validation, authorization, transactions and persistence. Controllers return Inertia pages with only the data the current viewer may access.
- **React and TypeScript** implement every screen and form as typed components in `.tsx` files. Limit Blade to the Inertia root HTML shell. Keep application pages and UI logic in React.
- **Shared UI** uses Tailwind CSS for responsive layouts, shadcn/ui with Radix UI primitives for interactive controls, and Lucide React for icons. Pair icon-only controls with accessible names.
- **Public QR receipt** uses a separate minimal Inertia page with no staff layout, navigation or shared staff data. Inline its compiled JavaScript and CSS in the initial response so it loads through the single public QR path in section 2. Keep all staff assets on the LAN.

Use strict PHP typing and TypeScript strict mode. Use Laravel routes, Inertia navigation and typed page data for core workflows. Avoid a separate API, client router or global state library for this release. Use Vite for production builds. Target Inertia 3, React 19 and Tailwind CSS 4, consistent with the [Laravel React starter kit](https://laravel.com/docs/13.x/starter-kits#react). Select the Radix-based shadcn/ui components.

### How to add a module

1. Document the use case, owner, permissions, data it owns and interfaces it needs. Reuse existing business actions for shared workflows.
2. Add the module provider, policies, scoped queries and migrations. Default new permissions to denied. Test migrations against a copy of existing data and document recovery steps.
3. Add typed Inertia pages, navigation and tests for authorized and denied requests. Keep the public QR allowlist unchanged.
4. Test the module in staging alongside the core. Verify existing tracking numbers, custody, permissions and old QR labels still work. Update the schema documentation, release notes and office guides before rollout.

### Windows hosting with Docker Desktop

Use a dedicated, supported **Windows 11 Pro** computer with hardware virtualization, WSL 2 and Docker Desktop running Linux containers. This is the proposed host configuration for the LGU to verify. Docker Desktop does not support Windows Server. Confirm [Windows prerequisites](https://docs.docker.com/desktop/setup/install/windows-install/) and budget for the [paid Docker Desktop subscription required for government entities](https://docs.docker.com/subscription/desktop-license/) before deployment.

Ship a versioned `compose.yaml` with a consistent project name, `cortes-tracker`. IT can use the Docker Desktop dashboard to inspect service health and logs and to start or stop the project. Reuse the same tested Laravel image for the app, worker and scheduler. Build frontend assets during packaging and include them in the release.

| Compose service | Responsibility | Exposure |
| --- | --- | --- |
| `web` | Nginx serves Laravel’s `public/` directory and forwards PHP requests to the app. | Publish only the required web listeners. Keep the receipt proxy restricted to section 2’s QR path, including when requests arrive from outside via the same host. |
| `app` | Laravel 13 on PHP 8.4 with PHP-FPM and the MySQL PDO driver. | Internal connection from Nginx. Disable debug mode and keep secrets outside the image, repository and web root. |
| `db` | MySQL 8.4 LTS stores accounts, documents, receipts and history. | Private network only. No published database port. |
| `worker` | Process queued jobs from the database. | No published ports. |
| `scheduler` | Run one instance of Laravel’s scheduled tasks. | No published ports. |

Laravel connects to `db:3306` by [Compose service name](https://docs.docker.com/compose/how-tos/networking/). This replaces the client diagram’s loopback address because the database runs in its own container. Preserve the same privacy requirement. Only the application services that need database access join that private network. Verify the [Laravel deployment requirements](https://laravel.com/docs/13.x/deployment#server-requirements) in the release image.

### Storage and routine operation

- **Persistent data.** Pre-create a named volume for MySQL and declare it [external to the Compose project](https://docs.docker.com/reference/compose-file/volumes/#external). Mount it at the data directory for the MySQL image (`/var/lib/mysql`). Use a separate volume for any durable application files. External volumes still reside on the host and can be lost with it. Keep independent backups as described in section 6.
- **Routine restart.** Enable [Docker Desktop startup at Windows sign-in](https://docs.docker.com/desktop/settings-and-maintenance/settings/) for the designated IT-managed Windows profile. Use [restart policies](https://docs.docker.com/engine/containers/start-containers-automatically/) and health checks for long-running services. After a reboot, the operator signs in with the deployment profile, checks all five services, verifies a staff lookup and tests a QR before announcing availability. Lock the workstation and keep that session active. Do not assume unattended recovery before sign-in.
- **Availability.** Disable automatic sleep while hosting, provide a UPS and schedule Windows and Docker updates with IT. A host or disk failure interrupts the entire tracker. Use the paper procedure in section 2. Assign an operator and backup operator for recovery and document how they access the deployment securely.
- **Updates.** Take a verified backup first. Recreate services using the tested release, retaining the same volumes. Run migrations once, check record counts and confirm an existing QR still resolves. Treat MySQL major-version changes as planned database migrations. Exclude volume deletion, factory reset and data cleanup from routine updates.

### Operations and scaling

- **Pilot baseline.** Separate development, staging and production projects, credentials and volumes. Keep the deployment reproducible with Git, Composer and frontend dependency lockfiles. Use the same tested build for staging and production. Keep release images available locally so routine startup during an internet outage requires no downloads.
- **Background work.** Use Laravel Scheduler for recurring maintenance. Use a database-backed queue for slow work that can run after commit, with retry-safe jobs and failed-job monitoring. Keep receipt confirmation, custody writes and audit records synchronous. Staff must see the committed result even if the worker is down.
- **Measure first.** At rehearsal, record response times for search, dashboards and receipt submission, database lock waits and queue delay at expected office concurrency. Agree on service targets with IT. Tune queries and indexes first. Start with database-backed caching where needed. Never use cached custody or permissions to authorize a write.
- **Later options.** Evaluate Redis if measured queue or cache load interferes with transactions. Consider Laravel Reverb if alerts need live delivery. Neither is required for the core pilot. Keep separate LGU installations until shared hosting is explicitly required.

### Database authentication (pp. 4–5, 7)

Use Laravel Fortify within Identity for authentication actions, with the existing React and Inertia screens. Configure only the flows below and verify that no default route bypasses the temporary-password or office-access checks.

1. Use Laravel’s session guard with the MySQL-backed `users` provider. Disable self-registration, email reset links and persistent “remember me” sessions. Usernames follow one agreed format, are unique ignoring case and never pass to another person after retirement.
2. Require at least 10 characters and reject common passwords using a local list. Use Laravel’s `Hash` facade with Argon2id or bcrypt if unavailable. Rehash at sign-in when cost settings change. Map the authentication model to `password_hash`. Never log, export or email passwords. Keep plaintext out of storage, backups, sessions, debug output and telemetry.
3. For creation and authorized admin resets, generate a random temporary password, display it once and store only its hash. Set `must_change_password` until the user chooses a new password. Users who forget passwords contact their Office Admin or System Admin. Audit every reset with the actor, target and time.
4. Throttle by username and device address. After **5 failed attempts**, lock for **15 minutes** and show the lock to the Office Admin. Audit every lock and unlock, including expiration and manual unlock.
5. Expire sessions after **30 minutes idle**. Use revocable server-side sessions. Administratively changing an account, password, office, role or active status revokes all its sessions and requires fresh sign-in. Self-service profile and password changes rotate the current session and revoke other sessions.

### Data model

| Component | Responsibility and data |
| --- | --- |
| Directory | Create `offices`, `sections`, `groups`, group membership and `users` in core. Use stable IDs and codes. Store username, full name, office, section, role, `password_hash`, `must_change_password`, `failed_attempts`, `locked_until`, `last_login_at` and `active`. Reference user IDs for history and assignments. |
| Rules | `document_types`, `processing_categories`, `holidays`, `return_reasons` supply validated choices. A working-day calculator handles all deadline calculations. |
| Register | `documents` stores identity, origin, subject, current state, last confirmed office, section, assignee, stage, deadlines, priority, QR token, final outcome and legacy reference. `tracking_counters` holds the annual sequence. |
| Routing | `transfers` records each trip, sender, destination office or outside agency, dispatch, acceptance, recall, return and external proof. Add group and member destinations in Phase 2. `transfer_reasons` preserves selected reason text. A return stays on its original trip until acknowledged. |
| External receipt | `external_receipts` has a unique transfer ID, recipient name, position or office, receipt time, device address, source, optional proof reference and staff recorder ID for fallback. A self-confirmation is a typed claim, separate from a staff identity. |
| History | Append one `document_events` entry per action with actor, acting office, occurrence time, entry time, old and new values, transfer reference and remarks. Record account, password-reset, lock, unlock and configuration changes in a separate admin audit log. |

### Saving an update

```mermaid
flowchart TD
    A["Staff action or public receipt"] --> B["Validate input and session or receipt token"]
    B --> C{"Authorized for this office or external transfer?"}
    C -->|No| D["Deny without mutation"]
    C -->|Yes| E["Begin transaction and lock document and transfer"]
    E --> F{"Permission, version and pending state still valid?"}
    F -->|No| G["Roll back and return a safe conflict or duplicate response"]
    F -->|Yes| H["Save transfer, optional receipt, document and history together"]
    H --> I["Commit and refresh affected queues"]
```

- **Logging** uses a separate creation action. Atomically initialize and increment the Manila-year counter in the same transaction as the new document and first event. Use one LGU-wide series in the format `CORTES-YYYY-NNNNNN`, enforce uniqueness and use a unique submission key to make retries safe. A printer failure should only require reprinting.
- **Routing** goes through a single service called by the staff controllers and the public receipt page. Inside a [database transaction](https://laravel.com/docs/13.x/database#database-transactions), use [row locking](https://laravel.com/docs/13.x/queries#pessimistic-locking) and recheck the submitted version, office and transfer ID. In MySQL, enforce one unresolved transfer per document with a unique index on a nullable generated column. Set the column to the document ID while the transfer is unresolved and to NULL after resolution, so completed trips retain their history. If two people try to receive or recall simultaneously, commit only the first valid action.
- **One-time confirmation.** Keep the printed document token stable. Bind the form to the current external transfer and invalidate that authorization on receipt, fallback or recall. Never let a stale form confirm a later dispatch. If recall, signed proof and a public submission race, only the first valid transaction commits.
- **Duplicate response needs LGU confirmation.** Page 8 requests “Already received on [date] by [name]” after a second tap. Page 3 limits ordinary public scans to the tracking number after completion. We propose showing the named response only on a verified retry of the same submission in the original browser session. Fresh scans see only the tracking number. No duplicate changes history.
- **Performance** starts with server-side pagination, a unique tracking-number index and indexes on destination and transfer state, holding office and state, open due dates, and document event order. Measure searches against representative data before adding full-text search or caching. Never send the whole register to a browser.

## 6. Delivery and pilot readiness (pp. 9–10)

| Work | Deliverable | Acceptance check |
| --- | --- | --- |
| 1. Infrastructure | Provision the Windows host, licensed Docker Desktop, WSL 2, Compose services, persistent volumes, split DNS, certificates, firewall, receipt-only proxy, staging database, test devices, UPS and backup storage. | With internet disconnected, office PC and staff phone still work. Verify guest and external networks cannot reach staff routes. |
| 2. Register | Build local sign-in, accounts, permissions, intake, deadlines, QR printing and search. | Pass account tests below. Simultaneous saves produce distinct numbers. Retries and reprints preserve the original record. No unrelated office sees private details or counts. |
| 3. Routing | Implement free routing, recall, returns, public and fallback receipts, timelines and Assessor stages. | Exercise both day-one flows in section 1. Accounting returns a voucher for missing Obligation Request. Sender confirms, corrects and resends. Verify every actor and original deadline. |
| 4. Rehearsal | Import a copy in staging and reconcile against paper. | Compare totals by office and state, assignments, due dates, histories and unmatched rows. Test holidays, concurrent receive versus recall, and suspension. |
| 5. Core pilot and cutover | Practice with live-format QR labels in January 2027. Provide orientation materials, per-office desk guides and IT recovery instructions. At cutover freeze old digital writes, back up and reconcile the final import. Onboard offices in groups. | Leads verify custody and queues. Restore an isolated backup and test login, labels, counters and history. Keep parallel paper logging until LGU approval to retire it. |
| 6. Phase 2 | Start the required features in section 7 once the core pilot is stable. | Test each group and role separately, retaining custody history across member handoffs. |

### Core build order and release checks

First deliver one complete path in staging. Sign in, log a document, print the QR, forward to another office, receive it and verify the timeline. Then add returns, recall, Assessor work, outside delivery and recovery procedures. Run the checks below before declaring the core pilot ready.

### Acceptance tests

- [ ] In staging, create a sample document and receipt, recreate the containers with the same volumes, then reboot Windows. Follow the sign-in procedure with internet disconnected. Record downtime and check all five services, accounts, history, tracking counters and QR links. Verify staff access continues with the Windows session locked.
- [ ] Confirm MySQL cannot be reached from a workstation. Restore the latest independent backup on a clean, isolated host without the original Docker volumes. Compare counts, receipts, audit history and QR lookups, and record recovery time and the latest recovered transaction.
- [ ] Run automated PHP and frontend tests, Laravel Pint, ESLint, Prettier, TypeScript checks and the production build in continuous integration. Verify a fresh installation with migrations and seeders and an upgrade from the rehearsal database.
- [ ] Test real concurrent transfers against MySQL. Force a history-write failure and verify that no partial document, transfer or receipt change survives. Stop the queue worker and confirm core handoffs still commit correctly.
- [ ] Confirm the pilot works without Phase 2 screens or services. Reject premature group and member destinations on the server. Verify office-level permissions on every module and both internal and public QR paths.
- [ ] Inventory pilot PCs and phones against [Tailwind browser requirements](https://tailwindcss.com/docs/compatibility). Test the oldest supported office browser, a mobile browser, the actual label printer and a fresh browser with internet disconnected on the LAN.

- [ ] Verify the production build uses only the mandatory web stack for the roles in section 5. Run TypeScript checks and test the React screens on office PCs and phones, including keyboard navigation and QR label printing.
- [ ] Load and submit the public QR page from a fresh browser on mobile data with only the QR path exposed. Verify no extra asset routes, external dependencies or staff data are required or delivered.
- [ ] With no internet, sign in on LAN devices, scan before login and verify authorization after login. Test temporary-password change, common and short passwords, invalid credentials, suspension, five failures, 15-minute expiry, manual unlock and audit records.
- [ ] Confirm 30-minute idle expiry, sign-out of other sessions and immediate revocation on reset or profile changes. Verify hashes only in storage and no readable passwords in logs, errors or backups. Reject case duplicates and reuse of retired usernames.
- [ ] Verify Office Admins cannot view, create or reset another office’s users or promote themselves. Confirm only the System Admin sees all records.
- [ ] On mobile data, verify only the QR path is accessible. Check undispatched and completed labels show only the number. A dispatched label adds only agency and form. Verify required fields, confirmation, rate limits, attempt logging and absence of private data.
- [ ] Test a successful PLO receipt, double tap, fresh scan, signed-copy fallback, recall and stale form after re-dispatch. Race public submission against staff proof and recall. Verify one result, correct source and time, deactivated form and no duplicate events.

### Migration and recovery

- Start with admin-created accounts and an empty register if there are no live records. Otherwise import Users, Documents and History, plus Offices and Holidays if available. Exclude old PINs and passwords. Issue each imported user a fresh temporary password before access. Keep unmatched historical users inactive for attribution.
- Seed all 20 offices from the LGU guide. These are the Mayor’s Office, Vice Mayor’s Office, Accounting, Budget, Treasurer, RHU, LCR, Municipal Agriculture, PESO, Engineering, Waterworks, MPDC, Municipal Assessor, SB, SB Secretary, Nutrition, DRRMO, PNP, DepEd and BFP.
- **ASSR means Municipal Assessor. MAO means Municipal Agriculture.** Preserve old Assessor identifiers such as `MAO-2026-0001` as searchable legacy values. Never infer the office from that prefix. Preserve existing LGU numbers and initialize each counter above the highest imported sequence.
- Preserve original timestamps, source references and historical names. Flag missing actors or inconsistent handoffs for review. Printed Google URLs will still point to Google. Relabel active legacy folders with new split-DNS QR labels and retain number lookup.
- Schedule nightly [MySQL backups](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html) using `mysqldump --single-transaction` for InnoDB tables. Coordinate schema changes outside the dump window. Preserve database accounts and grants separately, along with any durable application files, Laravel application key, protected configuration and release files. Encrypt backups, transfer them to separate municipal storage and keep at least one encrypted copy outside the municipal hall. Store recovery keys separately.
- Monitor backup freshness from outside the host so a stopped Docker Desktop or failed PC cannot silently skip backups. Check disk capacity and failed jobs. Agree on retention, acceptable data loss and recovery time with IT. A nightly schedule risks losing up to a day of transactions between successful backups. Shorten the interval or use MySQL binary logs for point-in-time recovery if needed. Rehearse restoration before launch and periodically thereafter.
- If reconciliation fails, pause writes, retain the new event log and use the paper fallback until IT restores the last verified state and reconciles intervening transactions. Avoid two active registers.

## 7. Required Phase 2 work and LGU decisions (pp. 10–11)

**Proposed schedule for review.** The client targets January 2027 for core pilot practice. The dates below are planning proposals, subject to staffing, infrastructure readiness and LGU agreement. Begin Phase 2 as soon as core operations stabilize. Revisit dates if the pilot uncovers unresolved custody, access or recovery defects.

| Milestone | Scope and acceptance | Proposed target |
| --- | --- | --- |
| Core pilot | Complete core acceptance checks and practice with printed QR labels and the parallel logbook. | 25 Jan 2027 |
| Committees | BAC and Zoning Board receive as groups. Individual users forward to other members under the same custody rules and history. | 26 Feb 2027 |
| Sangguniang Bayan | Support the SB as a group and route internal communications between SB members. | 12 Mar 2027 |
| Internal office tracking | Any office, including PNP, can track communications within its own group separately from interoffice transfers. | 26 Mar 2027 |
| Mayor’s dashboard | Summarize documents by office, overdue items and processing times. System Admin enables access only on LGU authorization. | 9 Apr 2027 |
| Alerts | Show incoming, overdue and returned items on screen to authorized users. Agree separately on other reminder channels. | 23 Apr 2027 |

### Decisions and deliverables before the pilot

| Owner | Required action |
| --- | --- |
| LGU and System Admin | Confirm designated administrators, one Office Admin per office, pilot participants, username format, recipients, prior-visit visibility and restricted categories. Resolve the duplicate receipt disclosure in section 5. |
| Office heads | Verify connectivity for all 20 offices. Arrange a network link or agreed alternative for off-site offices such as PNP, DepEd, BFP and RHU. |
| Records lead | Confirm working-day start, holidays, exceptions, escalation, completion, acceptable external proof and handling of replies. |
| Municipal IT | Confirm the supported Windows edition, WSL 2, Docker Desktop subscription and renewal cost, host capacity, restart coverage, trusted devices, public hostname, proxy, firewall, certificates, label printers, uptime, UPS, backup retention and recovery targets. |
| Developer | Submit a dated core and Phase 2 schedule and itemized total cost for hardware, software, services and annual maintenance. Pricing remains open pending estimates. Agree turnover and acceptance with the LGU. |

**Ownership and turnover.** The Municipality of Cortes owns the system. Deliver source code, database design, module responsibilities and interfaces, business rules, test instructions, deployment and recovery procedures, and user documentation to the LGU. Configure municipality name, logo, brand colors, offices, tracking prefix, document types, deadlines, holidays, return reasons and permissions per installation. Preserve existing tracking numbers and printed QR links when configuration changes.

### Local references

The local `Plan` folder holds the LGU and Assessor setup guides, `Code.gs.txt` and `Index.html`. These references cover the municipal directory, specialist fields, status choices and search behavior.
