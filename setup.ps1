# Run from Windows PowerShell with Docker Desktop in Linux container mode.
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'

function Invoke-TrackerCompose {
    docker compose @args
    if ($LASTEXITCODE -ne 0) {
        throw "Docker Compose failed during '$($args[0])'. Correct the error above and rerun setup.ps1."
    }
}

function New-TrackerSecret {
    $bytes = New-Object byte[] 32
    $generator = [Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $generator.GetBytes($bytes)
        return [Convert]::ToBase64String($bytes)
    } finally {
        $generator.Dispose()
    }
}

Push-Location -LiteralPath $PSScriptRoot
try {
    $engine = docker info --format '{{.OSType}}'
    if ($LASTEXITCODE -ne 0 -or $engine -ne 'linux') {
        throw 'Start Docker Desktop in Linux container mode and rerun setup.ps1.'
    }

    $envFile = Join-Path $PSScriptRoot '.env'
    if (-not (Test-Path -LiteralPath $envFile)) {
        $project = $env:COMPOSE_PROJECT_NAME
        if (-not $project) {
            $project = 'cortes-tracker-dev'
        }
        $volumes = docker volume ls --quiet
        if ($LASTEXITCODE -ne 0) {
            throw 'Could not check for existing Docker volumes.'
        }
        if ($volumes -contains "$($project)_mysql-data") {
            throw 'The MySQL volume already exists. Restore its original .env before running setup.'
        }

        $template = Get-Content -LiteralPath '.env.example' -Raw -Encoding UTF8
        $template = $template.Replace('APP_KEY=', 'APP_KEY=base64:' + (New-TrackerSecret))
        $template = $template.Replace('DB_PASSWORD=', 'DB_PASSWORD=' + (New-TrackerSecret))
        $template = $template.Replace('MYSQL_ROOT_PASSWORD=', 'MYSQL_ROOT_PASSWORD=' + (New-TrackerSecret))
        if ($env:TRACKER_PORT) {
            $template = $template.Replace('http://localhost:8080', "http://localhost:$env:TRACKER_PORT")
        }
        $stream = [IO.File]::Open($envFile, [IO.FileMode]::CreateNew)
        try {
            $bytes = [Text.Encoding]::UTF8.GetBytes($template)
            $stream.Write($bytes, 0, $bytes.Length)
        } finally {
            $stream.Dispose()
        }
        Write-Host 'Created .env with a unique application key and database passwords. Keep a private backup.'
    }

    # Only migrate the local MySQL service described by this checkout.
    $config = Invoke-TrackerCompose config --format json | ConvertFrom-Json
    $app = $config.services.app.environment
    if ($app.DB_CONNECTION -ne 'mysql' -or $app.DB_HOST -ne 'db' -or $app.DB_URL) {
        throw 'Local setup requires DB_CONNECTION=mysql, DB_HOST=db and an empty DB_URL. Check .env.'
    }
    if ($app.DB_USERNAME -ne $config.services.db.environment.MYSQL_USER -or
        $app.DB_DATABASE -ne $config.services.db.environment.MYSQL_DATABASE -or
        $app.DB_PASSWORD -cne $config.services.db.environment.MYSQL_PASSWORD) {
        throw 'The app and MySQL settings differ. Check for shell variables overriding .env.'
    }
    Invoke-TrackerCompose build app web
    Invoke-TrackerCompose up --wait db
    Invoke-TrackerCompose run --rm --no-deps -T --user www-data app php artisan migrate --seed --no-interaction
    Invoke-TrackerCompose up --no-build --wait

    $binding = Invoke-TrackerCompose port web 80
    $port = $binding.Split(':')[-1]
    $login = "http://localhost:$port/login"
    $response = Invoke-WebRequest -UseBasicParsing -Uri $login -TimeoutSec 15
    if ($response.StatusCode -ne 200) {
        throw 'The sign-in page did not respond successfully.'
    }
    Write-Host "Tracker ready at $login"
    Write-Host 'For a new installation, create the first System Admin using the command in README.md.'
} finally {
    Pop-Location
}
