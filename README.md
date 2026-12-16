# Cortes Municipal Document Tracker

Laravel 13 and Inertia 3 with React, TypeScript, Tailwind CSS, shadcn/ui, Radix UI and Lucide React. The application lives in the workspace root. See the [project plan](Plan/plan.md) for municipal workflows and production requirements.

## Local Docker Desktop setup

Start Docker Desktop in Linux container mode. Run these commands in PowerShell from the project root.

For a fresh checkout only, create local configuration. Keep an existing `.env` and its key when restarting or upgrading.

```powershell
Copy-Item -LiteralPath .env.example -Destination .env
```

Set `DB_PASSWORD` in `.env` to a unique local password before starting PostgreSQL. Then run:

```powershell
docker compose up --build -d
docker compose run --rm app php artisan key:generate --show
```

Paste the printed key into `APP_KEY` in `.env`, then apply it and initialize the database.

```powershell
docker compose up -d
docker compose exec --user www-data app php artisan migrate
docker compose exec --user www-data app php artisan test
```

Open [localhost:8080](http://localhost:8080). The app is bound to the local computer and PostgreSQL uses a private Compose connection. The starter has no seeded account. Its local Fortify sign-in still uses email as the identifier. Municipal username authentication and staff provisioning are core implementation work.

The first build downloads dependencies and images. Run `docker compose up --build -d` after editing the source to rebuild the images. Use `docker compose stop` or the Docker Desktop dashboard to pause the project. The PostgreSQL named volume persists separately from the service containers. Keep it when recreating the project.

Once migrations are complete, optionally run `docker compose --profile background up -d` to start the queue worker and scheduler. Production deployment and LAN access arrangements are described in the plan.

## Scaffold source

Based on Laravel's official React starter kit at commit `eb9a44c27a448e4f6464202304a1ac33bcb94f53`. This revision uses standard Vite and includes the specified Inertia and React stack.
