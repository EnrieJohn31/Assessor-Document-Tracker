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

### Create a local staff account

Run the account command after the migrations. Supply the staff username and full name. The optional `--email` flag stores a contact email.

```powershell
docker compose exec --user www-data app php artisan tracker:create-account jdelacruz "Juan Dela Cruz"
```

The command displays a generated temporary password once. Give it directly to the account holder. The first sign-in requires a new password before the dashboard opens. Existing starter accounts receive usernames in the form `staff-<user ID>` during migration and retain their passwords. The command creates sign-in credentials. Office assignments and System Admin permissions are part of the next milestone.

### Office Directory

After signing in, open **Office Directory** in the sidebar or go to [localhost:8080/directory](http://localhost:8080/directory). Use search to find an office by name, code, or section. The directory shows active offices and sections.

The directory seeder inserts the 20 office codes from the LGU guide and five sections under the Municipal Assessor. It fills in missing entries when rerun and preserves existing names and active status.

The first build downloads dependencies and images. Run `docker compose up --build -d` after editing the source to rebuild the images. Use `docker compose stop` or the Docker Desktop dashboard to pause the project. The `mysql-data` named volume persists separately from the service containers. Keep it when recreating the project. MySQL applies the Compose initialization credentials when it creates the database on an empty volume. For a database password change later, update the account in MySQL and the corresponding secret in `.env`.

### Upgrade the initial PostgreSQL scaffold

If your existing `.env` has `DB_CONNECTION=pgsql`, keep the application key, set `DB_CONNECTION=mysql` and `DB_PORT=3306`, and add a separate `MYSQL_ROOT_PASSWORD`. Keep `DB_HOST=db` for Docker. Rebuild and run the migrations against MySQL using the commands above. The old PostgreSQL volume stays separate. If you added records to it, export and verify them before switching.

Once migrations are complete, optionally run `docker compose --profile background up -d` to start the queue worker and scheduler. Production deployment and LAN access arrangements are described in the plan.

## Scaffold source

Based on Laravel's official React starter kit at commit `eb9a44c27a448e4f6464202304a1ac33bcb94f53`. This revision uses standard Vite and includes the specified Inertia and React stack.
