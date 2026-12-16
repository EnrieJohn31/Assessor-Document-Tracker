# Cortes Document Tracker handoff

The local Laravel scaffold, staff sign-in, and read-only Office Directory are running. **Identity and Office Directory** is in progress. The client’s January 2027 pilot target covers the full core tracker and printed QR labels.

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
| Local hosting | Docker Desktop runs Nginx, PHP-FPM and MySQL 8.4 LTS. The web app is available at [localhost:8080](http://localhost:8080). MySQL uses a named volume and an internal Compose network without a published database port. Queue and scheduler services are available through the optional `background` profile. | Four starter migrations applied to MySQL. The SQLite-backed application suite passed 26 tests and 104 assertions after the switch. CI also checks migrations on MySQL. |
| Staff sign-in | A responsive shadcn/ui sign-in page uses username and password, with keyboard-accessible password visibility and an administrator help note. The local account command issues a temporary password and requires a change before dashboard access. Public registration and email reset remain disabled. | The username schema migrated on MySQL. The suite passed 29 tests and 130 assertions. Browser checks covered desktop and mobile, invalid credentials, the keyboard password toggle, and a complete first sign-in and password change with a temporary MySQL account. The verification account was removed. |
| Office Directory | Staff can browse and search a read-only register of active offices and sections. Seed data includes 20 LGU offices and five Assessor sections. `ASSR` identifies the Assessor and `MAO` identifies Agriculture. | MySQL migration and reseeding passed with stable IDs. The full suite passed 32 tests and 153 assertions. Browser checks covered the first-password gate, search by code and section, empty results, and a 320 px layout. The temporary account was removed. |
| Repository | `main` is the production branch and `development` is the working branch. | Start feature work from `development` and promote tested releases to `main`. |

The suite and migrations above were verified during setup. The HTTP checks were repeated for this handoff.

The initial PostgreSQL database contained the starter schema with no staff accounts or queued jobs. MySQL started on a fresh volume. The original PostgreSQL volume remains available for recovery.

## First core milestone — Identity and Office Directory

1. **Directory.** The office and section tables, seed data, and staff lookup are complete. Add office assignments and administrator-only directory maintenance with the office permissions. Prepare group and membership tables later in core, with group and member destinations disabled until Phase 2.
2. **Staff sign-in.** The username form, console provisioning and first-use password change are complete. Add the designated System Admin bootstrap when office roles exist and preserve retired usernames.
3. **Provisioning and access.** Add office-scoped account creation and password resets, suspension and session revocation. Complete the common-password check, 15-minute account lockout, and audit records. The current sign-in uses starter username/IP throttling and a 30-minute idle session.
4. **Office policies.** Allow the System Admin to administer all offices. Limit each Office Admin to staff in their own office. Apply these checks on the server as well as in the interface.

**Acceptance.** Provision the first System Admin and test accounts in two offices. Verify first-use password change, failed-attempt lockout, suspension and session revocation. Confirm Office Admins can administer their own staff and receive a denial when they target another office.

## Core work after staff access

1. Deliver one complete document path through intake, annual tracking number, deadline, printed QR label, transfer, receive and audit history.
2. Add search, staff queues, Assessor stages, recalls, checklist-based returns and completion.
3. Implement the limited public QR receipt page, signed-proof fallback and duplicate protection. Keep staff access on the municipal LAN. Confirm with the LGU who may see a recipient’s name on a repeat submission.
4. Rehearse migration, label printing, restore from backup and pilot operation alongside the paper logbook. The local Compose scaffold still needs the LGU’s production networking, backup and recovery setup.

Committee routing, Sangguniang Bayan communications, internal office tracking, the Mayor’s dashboard and alerts remain required Phase 2 work after the core stabilizes.

## Repository files

- Keep the real `.env`, database dumps, backup files and credentials outside version control. Include `.env.example`, both lockfiles, the application source and Docker configuration.
- Client PDFs, guides, workbooks and the legacy prototype stay in the local `Plan` folder. The repository includes the Markdown plan, handoff and routing diagram.
- Update this handoff after each completed milestone with the changes, verification results and remaining decisions.
