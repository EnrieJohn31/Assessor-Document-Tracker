# Cortes Document Tracker handoff

The local Laravel scaffold is running. The first unimplemented core milestone is **Identity and Office Directory**. The client’s January 2027 pilot target covers the full core tracker and printed QR labels.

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
| Local hosting | Docker Desktop runs Nginx, PHP-FPM and PostgreSQL. The web app is available at [localhost:8080](http://localhost:8080). PostgreSQL uses a named volume and a private Compose connection. Queue and scheduler services are available through the optional `background` profile. | Four starter migrations applied to PostgreSQL. The setup verification recorded 26 passing tests and 104 assertions. |
| Starter authentication | Fortify uses email and password. The database has no seeded staff account. | At handoff, `/up` and `/login` returned HTTP 200. `/register` and `/forgot-password` returned HTTP 404. |
| Repository | `main` is the production branch and `development` is the working branch. | Start feature work from `development` and promote tested releases to `main`. |

The suite and migrations above were verified during setup. The HTTP checks were repeated for this handoff.

## First core milestone — Identity and Office Directory

1. **Directory.** Create the office and section migrations and seed them from the approved directory in the plan. Prepare group and membership tables for Phase 2. Keep group and member destinations disabled in core.
2. **Staff sign-in.** Switch Fortify and the React form to usernames. Enforce case-insensitive uniqueness and keep retired usernames reserved. Create a command for the designated first System Admin. Keep public registration and email reset disabled.
3. **Provisioning and access.** Add staff creation and reset actions, temporary credentials with mandatory first-use password change, suspension and session revocation. Apply the client’s lockout and idle-session rules. Audit account creation, resets and access changes.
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
