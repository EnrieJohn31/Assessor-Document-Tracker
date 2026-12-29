# Cortes Document Tracker handoff

The local Laravel scaffold, staff sign-in, Office Directory, Staff Administration, Document Register, Tracker Settings, and Audit Log are built. Document Routing between offices and reassignment within an office are built. The next core work is the **staff dashboard and Assessor stages**. The client’s January 2027 pilot target covers the full core tracker and printed QR labels.

## Start here

| Reference | What it covers |
| --- | --- |
| [Current implementation plan](./plan.md) | Agreed stack, module boundaries, client requirements and acceptance checks |
| Client Revision 2 PDF, available in the local `Plan` folder | Source for client scope and pilot target |
| [Routing diagram](./routing.svg) | Internal handoffs and external QR receipts |
| [Project README](../README.md) | Docker Desktop setup, rebuild and local test commands |

Use the Markdown plan for implementation. The older `plan.pdf` records the superseded Active Directory proposal.

## Completed and verified

| Area | Current state | Evidence |
| --- | --- | --- |
| Application scaffold | Laravel 13.47.0 with Inertia, React, TypeScript, Tailwind CSS, shadcn/ui, Radix UI and Lucide React. Composer and npm dependencies are locked. | Production asset build and TypeScript checks passed during setup. |
| Local hosting | Run [setup.ps1](../setup.ps1) from PowerShell after cloning or updating `development`. See the [README](../README.md) for commands. Docker Desktop runs Nginx, PHP-FPM and MySQL 8.4 LTS at [localhost:8080](http://localhost:8080) with a private database network and named MySQL volume. | Tested a fresh GitHub checkout in an isolated Compose project. All eight migrations, both seeders, first sign-in, the Document Register and 41 application tests passed. Recreating containers preserved the administrator, settings and reference counts. The optional worker and scheduler started successfully. |
| Staff sign-in | A responsive shadcn/ui sign-in page uses username and password, with keyboard-accessible password visibility and an administrator help note. The local account command issues a temporary password and requires a change before dashboard access. Public registration and email reset remain disabled. | The username schema migrated on MySQL. The suite passed 29 tests and 130 assertions. Browser checks covered desktop and mobile, invalid credentials, the keyboard password toggle, and a complete first sign-in and password change with a temporary MySQL account. The verification account was removed. |
| Office Directory | Staff can browse and search a read-only register of active offices and sections. Seed data includes 20 LGU offices and five Assessor sections. `ASSR` identifies the Assessor and `MAO` identifies Agriculture. | MySQL migration and reseeding passed with stable IDs. The full suite passed 32 tests and 153 assertions. Browser checks covered the first-password gate, search by code and section, empty results, and a 320 px layout. The temporary account was removed. |
| Staff Administration | The System Admin provisions users and assigns Office Admins. Office Admins manage staff in their own office. Administrators can change assignments, reset credentials, suspend, reactivate, and unlock accounts. The audit records contain no passwords. | MySQL migration passed. The application suite passed 35 tests and 216 assertions. Desktop and mobile browser checks covered System Admin setup, office-scoped provisioning, cross-office denial, and revoking a suspended account’s active session. Temporary browser accounts were removed. |
| Document Register | Office-scoped intake, searchable records, tracking numbers, due dates, initial custody and registration history, and printable QR labels. Scanning uses staff authentication. | The local MySQL migration and reference seeds passed. The full suite passed 41 tests and 304 assertions, including first-password QR redirects and rollback when history creation fails. Browser checks on a separate MySQL database covered intake, deadline preview, concurrent saves and duplicate retries, search, QR print preview, and cross-office access controls. The temporary database was removed. |
| Tracker administration | The System Admin adds, renames, and retires offices, sections, document types, and processing categories, manages holidays, and browses the audit log. Offices and sections in use cannot be retired. Group and membership tables exist with no screens or routing, as planned for Phase 2. | The full suite passed 53 tests and 598 assertions. The migration, rollback, and upgrade with an existing audit record passed on MySQL. Browser checks covered each screen on desktop and at 360 px. |
| Document corrections | Holding-office staff correct unfinished records. Its Office Admin or the System Admin adjusts due dates. Both need a reason and keep old and new values in the history. A version check rejects stale edits. The register filters by stage, assignee, and received or due date. | Covered by the same test and browser run. |
| Document Routing | Forward, receive, recall, return with a checklist, confirm the return, and complete. An office can return a document before or after receiving it. A late return reopens the transfer that brought the document in, and the returning office stays responsible until the sender confirms. One open transfer per document is enforced by a unique index. Each action saves the document, transfer, and history together and rejects stale pages. Offices see documents sent to them, and a recall ends that access. The register has To receive, On hand, and Sent and waiting views. The System Admin manages return reasons. | The full suite passed 69 tests and 1,115 assertions on SQLite. Browser checks covered a late return, its confirmation, and a 360 px layout. |
| Reassignment | Staff in the holding office assign an unfinished document to an active colleague. Reassigning needs a note. The history keeps both names and the note. | Covered by the same test and browser run. |
| Repository | `main` is the production branch and `development` is the working branch. | Start feature work from `development` and promote tested releases to `main`. |

The suite and migrations above were verified during setup. The HTTP checks were repeated for this handoff.

The initial PostgreSQL database contained the starter schema with no staff accounts or queued jobs. MySQL started on a fresh volume. The original PostgreSQL volume remains available for recovery.

## First core milestone — Identity and Office Directory

1. **Directory.** Office and section lookup and staff assignment are complete. Directory maintenance is complete. Group membership screens remain Phase 2 work.
2. **Staff sign-in.** Username sign-in, the first System Admin bootstrap, and first-use password changes are complete. Suspension retains the account and reserves its username. The local common-password check uses a short starter list.
3. **Provisioning and access.** Staff Administration supports password resets, suspension, session revocation, and a 15-minute account lock after five bad passwords. It retains a 30-minute idle session. Audit records cover these actions. Audit browsing is complete. A per-device session management screen remains future work.
4. **Office policies.** The server enforces the System Admin, Office Admin and Staff roles. Office Admins can provision and manage staff from their own office. Existing unassigned staff need an active office assignment before signing in.

**Local setup.** On a new installation, use the [README](../README.md) command to provision the designated System Admin. The current development database already has one. Keep a separate backup of the original `.env` with the database backup. Setup detects a missing configuration for an existing MySQL volume and stops for restoration.

## Core work after staff access

1. Replace the placeholder dashboard with the staff queues and counts. The register already provides the queries.
2. Add Assessor stage updates. Forwarding or returning clears the section and assignee. The office that has the document can assign a person but cannot set a section yet.
3. Implement the limited public QR receipt page, signed-proof fallback and duplicate protection. Keep staff access on the municipal LAN. Confirm with the LGU who may see a recipient’s name on a repeat submission.
4. Rehearse migration, label printing, restore from backup and pilot operation alongside the paper logbook. The local Compose scaffold still needs the LGU’s production networking, backup and recovery setup.

Committee routing, Sangguniang Bayan communications, internal office tracking, the Mayor’s dashboard and alerts remain required Phase 2 work after the core stabilizes.

## Register pilot settings

- Confirm the three working-day categories and enter the LGU-approved holiday calendar in Tracker Settings. The database starts with no holiday dates.
- Confirm who may correct records and adjust due dates. The current rules are in the Document corrections row above.
- Confirm the label stock and test a real printer. Set the stable municipal QR hostname in `DOCUMENT_QR_BASE_URL` before printing LAN labels.
- Keep QR lookup internally authenticated until the public receipt module is ready.

## Repository files

- Keep the real `.env`, database dumps, backup files and credentials outside version control. Include `.env.example`, both lockfiles, the application source and Docker configuration.
- Client PDFs, guides, workbooks and the legacy prototype stay in the local `Plan` folder. The repository includes the Markdown plan, handoff and routing diagram.
- Update this handoff after each completed milestone with the changes, verification results and remaining decisions.
