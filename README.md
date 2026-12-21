# Cortes Municipal Document Tracker

Laravel 13 and Inertia 3 with React, TypeScript, Tailwind CSS, shadcn/ui, Radix UI and Lucide React. The application lives in the workspace root. See the [project plan](Plan/plan.md) for municipal workflows and production requirements.

## Local Docker Desktop setup

Start Docker Desktop in Linux container mode. Run these commands in PowerShell from the project root.

For a fresh checkout only, create local configuration. Keep an existing `.env` and its key when restarting or upgrading.

```powershell
Copy-Item -LiteralPath .env.example -Destination .env
```

Set `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` in `.env` to two distinct local passwords before the first MySQL startup. Laravel uses the application account from `DB_USERNAME`. The MySQL container uses the root password for database administration.

```powershell
docker compose up --build -d
docker compose run --rm app php artisan key:generate --show
```

Paste the printed key into `APP_KEY` in `.env`, then apply it and initialize the database.

```powershell
docker compose up -d
docker compose exec --user www-data app php artisan migrate --seed
docker compose exec --user www-data app php artisan test
```

Open the [staff sign-in page](http://localhost:8080/login). The app is bound to the local computer and MySQL 8.4 LTS uses a private Compose connection.

### Set up Staff Administration

Run `php artisan migrate --seed` before provisioning accounts. To create the designated System Admin, run the following command with the administrator’s username and full name.

```powershell
docker compose exec --user www-data app php artisan tracker:create-account sysadmin "Designated Administrator" --system-admin
```

The command displays a generated temporary password once. Give it directly to the account holder. Once signed in, the System Admin can open [Staff Administration](http://localhost:8080/staff) to manage staff and assign one Office Admin per office. Office Admins can manage staff in their assigned office. The app validates section assignments against their parent office and logs changes without storing temporary passwords in the audit log.

For local operator provisioning, supply an active office code. Use `--email` only if a contact address is available.

```powershell
docker compose exec --user www-data app php artisan tracker:create-account jdelacruz "Juan Dela Cruz" --office=ASSR
```

The first sign-in requires a new password. After the staff administration migration, existing staff accounts require an active office assignment. The System Admin can find those accounts in Staff Administration and assign them before their next sign-in. This migration also requires existing browser sessions to sign in again.

### Office Directory

After signing in, open **Office Directory** in the sidebar or go to [localhost:8080/directory](http://localhost:8080/directory). Use search to find an office by name, code, or section. The directory shows active offices and sections.

The directory seeder inserts the 20 office codes from the LGU guide and five sections under the Municipal Assessor. It fills in missing entries when rerun and preserves existing names and active status.

### Document Register

Open [Document Register](http://localhost:8080/documents) after signing in. Choose **Log document** to enter the details and preview the due date. The tracker assigns one municipal tracking number, records the logging office as the initial holder, and adds the first history entry. Staff log for their assigned office. The System Admin selects an active office when logging on its behalf.

Run `php artisan migrate --seed` when upgrading to add the register tables and the default document types and processing categories. Working-day calculation skips weekends and calendar dates approved by the LGU. The calendar starts empty. An operator can add a non-working day with the command below, substituting the approved date and name. Calendar edits apply to future calculations.

```powershell
docker compose exec --user www-data app php artisan tracker:holiday YYYY-MM-DD "Approved holiday name"
```

Open **QR label** from the document record to print or reprint. Staff sign in before a scan opens the record. Set `DOCUMENT_QR_BASE_URL` to the stable municipal hostname before printing labels for LAN use. The default uses the local `APP_URL`. Set `DOCUMENT_TRACKING_PREFIX` before the first pilot registration if the LGU chooses a different prefix.

The first build downloads dependencies and images. Run `docker compose up --build -d` after editing the source to rebuild the images. Use `docker compose stop` or the Docker Desktop dashboard to pause the project. The `mysql-data` named volume persists separately from the service containers. Keep it when recreating the project. MySQL applies the Compose initialization credentials when it creates the database on an empty volume. For a database password change later, update the account in MySQL and the corresponding secret in `.env`.

### Upgrade the initial PostgreSQL scaffold

If your existing `.env` has `DB_CONNECTION=pgsql`, keep the application key, set `DB_CONNECTION=mysql` and `DB_PORT=3306`, and add a separate `MYSQL_ROOT_PASSWORD`. Keep `DB_HOST=db` for Docker. Rebuild and run the migrations against MySQL using the commands above. The old PostgreSQL volume stays separate. If you added records to it, export and verify them before switching.

Once migrations are complete, optionally run `docker compose --profile background up -d` to start the queue worker and scheduler. Production deployment and LAN access arrangements are described in the plan.

## Scaffold source

Based on Laravel's official React starter kit at commit `eb9a44c27a448e4f6464202304a1ac33bcb94f53`. This revision uses standard Vite and includes the specified Inertia and React stack.
