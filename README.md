# Cortes Municipal Document Tracker

Laravel 13 and Inertia 3 with React, TypeScript, Tailwind CSS, shadcn/ui, Radix UI and Lucide React. The application lives in the workspace root. See the [project plan](Plan/plan.md) for municipal workflows and production requirements.

## Local Docker Desktop setup

Install Git and Docker Desktop with Docker Compose. Start Docker Desktop in Linux container mode. PHP, Composer, Node, Nginx and MySQL run in containers. The first build needs internet access to download images and dependencies.

For a fresh checkout, run these commands in Windows PowerShell.

```powershell
git clone --branch development https://github.com/EnrieJohn31/Assessor-Document-Tracker.git
Set-Location Assessor-Document-Tracker
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\setup.ps1
```

Setup creates a private `.env` with a random Laravel key and separate MySQL passwords, builds the images, applies migrations, seeds the directory and register, and verifies the [sign-in page](http://localhost:8080/login). The default port is bound to the local computer. Only the containers can reach MySQL. Create a System Admin using the command below on a new installation.

Keep a private backup of `.env` alongside your database backup. GitHub carries the code and reference data. Staff accounts, documents and password hashes live in the local MySQL volume. To move an existing installation, restore its matching configuration and database backup before use. Setup stops if it detects an existing MySQL volume with a missing `.env`.

### Update after a pull

From the existing development checkout, back up your data before applying schema changes, then run the following.

```powershell
git pull --ff-only
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\setup.ps1
```

Setup reuses the existing `.env` and MySQL volume. For an ordinary stop and restart, use Docker Desktop or `docker compose stop` and `docker compose up -d --wait`. Containers also start again whenever Docker Desktop starts, unless someone stopped them. On the PC that hosts the tracker, turn on Docker Desktop's start at sign-in setting and sign in to Windows after every restart. To check the services and run the isolated application tests, use the following.

```powershell
docker compose ps
docker compose exec --user www-data app php artisan test
```

### Set up Staff Administration

After setup, run this once with the designated administrator’s username and full name.

```powershell
docker compose exec --user www-data app php artisan tracker:create-account vic_edem "Designated Administrator" --system-admin
```

The command displays a generated temporary password once. Give it directly to the account holder. Once signed in, the System Admin can open [Staff Administration](http://localhost:8080/staff) to manage staff and assign one Office Admin per office. Office Admins can manage staff in their assigned office. The app validates section assignments against their parent office and logs changes without storing temporary passwords in the audit log.

For local operator provisioning, supply an active office code. Use `--email` only if a contact address is available.

```powershell
docker compose exec --user www-data app php artisan tracker:create-account jdelacruz "Juan Dela Cruz" --office=ASSR
```

The first sign-in requires a new password. After the staff administration migration, existing staff accounts require an active office assignment. The System Admin can find those accounts in Staff Administration and assign them before their next sign-in. This migration also requires existing browser sessions to sign in again.

### Office Directory

After signing in, open **Office Directory** in the sidebar or go to [localhost:8080/directory](http://localhost:8080/directory). Use search to find an office by name, code, or section. The directory shows active offices and sections.

The System Admin can choose **Manage offices** to add, rename, or retire offices and sections. Codes stay fixed after creation. An office or section can be retired once it has no active staff or open documents.

The directory seeder inserts the 20 office codes from the LGU guide and five sections under the Municipal Assessor. It fills in missing entries when rerun and preserves existing names and active status.

### Document Register

Open [Document Register](http://localhost:8080/documents) after signing in. Choose **Log document** to enter the details and preview the due date. The tracker assigns one municipal tracking number, records the logging office as the initial holder, and adds the first history entry. Staff log for their assigned office. The System Admin selects an active office when logging on its behalf.

Working-day calculation skips weekends and calendar dates approved by the LGU. The calendar starts empty. The System Admin enters holidays in **Tracker Settings**, or an operator can use the command below with the approved date and name. Calendar edits apply to future calculations.

```powershell
docker compose exec --user www-data app php artisan tracker:holiday YYYY-MM-DD "Approved holiday name"
```

Staff in the holding office can choose **Correct details** on an unfinished document. An Office Admin of that office or the System Admin can choose **Adjust due date**. Both need a reason, and the document history keeps the old and new values. A correction never moves the due date.

Staff in the holding office can choose **Assign** or **Reassign** to pass an unfinished document to a colleague. Reassigning needs a note, which appears in the document history.

Open **QR label** from the document record to print or reprint. Staff sign in before a scan opens the record. Set `DOCUMENT_QR_BASE_URL` to the stable municipal hostname before printing labels for LAN use. The default uses the local `APP_URL`. Set `DOCUMENT_TRACKING_PREFIX` before the first pilot registration if the LGU chooses a different prefix.

### Document Routing

Each document page shows where the paper is now and offers the next step to the office that must act.

| Step | Who acts | Result |
| --- | --- | --- |
| Forward | Holding office | In transit. The sending office stays responsible. |
| Receive | Destination | The destination becomes the holding office. |
| Recall | Sender, before receipt or return | The sender has it again and the destination loses access. |
| Return | Destination, before or after receiving, with at least one reason | Waits for the sender to confirm. After a receipt, the returning office stays responsible until then. |
| Confirm return | Sender | The sender can correct it and forward it again. |
| Complete | Holding office | Records the final outcome and closes the record. It cannot be reopened. |

Use the **To receive**, **On hand**, and **Sent and waiting** views in the Document Register to follow pending work. The System Admin can see every document but belongs to no office, so routing needs an office staff account.

### Tracker Settings and Audit Log

These screens are for the System Admin. [Tracker Settings](http://localhost:8080/configuration) manages processing categories, holidays, document types, and return reasons. Changes apply to documents logged afterwards. The [Audit Log](http://localhost:8080/audit) lists changes to staff accounts, offices, and settings, with filters for area, date, and name.

### User guide

Staff open **Documentation** in the sidebar for instructions on using the tracker. Administrator topics appear only for the roles that need them. Update `resources/js/pages/documentation.tsx` when a screen or rule changes.

**About**, below it in the sidebar, names the developers. Edit them in `resources/js/pages/about.tsx`.

### Database storage

The `mysql-data` named volume persists separately from the service containers. Removing this volume, including via `docker compose down -v`, deletes the database. MySQL applies the Compose initialization credentials when it creates the database on an empty volume. For a database password change later, update the account in MySQL and the corresponding secret in `.env`.

### Upgrade the initial PostgreSQL scaffold

If your existing `.env` has `DB_CONNECTION=pgsql`, keep the application key, set `DB_CONNECTION=mysql` and `DB_PORT=3306`, and add a separate `MYSQL_ROOT_PASSWORD`. Keep `DB_HOST=db` for Docker. Rebuild and run the migrations against MySQL using the commands above. The old PostgreSQL volume stays separate. If you added records to it, export and verify them before switching.

To include the optional queue worker and scheduler on each update, set `COMPOSE_PROFILES=background` in `.env` before running setup. Production deployment and LAN access arrangements are described in the plan.

## Scaffold source

Based on Laravel's official React starter kit at commit `eb9a44c27a448e4f6464202304a1ac33bcb94f53`. This revision uses standard Vite and includes the specified Inertia and React stack.
