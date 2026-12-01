$ErrorActionPreference = 'Stop'

function New-LocalPassword {
    $bytes = New-Object byte[] 24
    $random = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $random.GetBytes($bytes)
        return [System.BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant()
    } finally {
        $random.Dispose()
    }
}

function Invoke-Compose {
    & docker compose @args
    if ($LASTEXITCODE -ne 0) {
        throw "Docker Compose command failed (exit code $LASTEXITCODE)."
    }
}

Push-Location $PSScriptRoot
try {
    $engine = & docker info --format '{{.OSType}}'
    if ($LASTEXITCODE -ne 0 -or $engine -ne 'linux') {
        throw 'Start Docker Desktop with the Linux engine and rerun setup.ps1.'
    }

    foreach ($directory in @('wp-content/themes', 'wp-content/plugins')) {
        New-Item -ItemType Directory -Path $directory -Force | Out-Null
    }
    if (-not (Test-Path -LiteralPath '.env')) {
        @(
            "DB_PASSWORD=$(New-LocalPassword)"
            "DB_ROOT_PASSWORD=$(New-LocalPassword)"
            'WP_ADMIN_USER=wpadmin'
            "WP_ADMIN_PASSWORD=$(New-LocalPassword)"
        ) | Set-Content -LiteralPath '.env' -Encoding Ascii
    }

    $settings = Get-Content -LiteralPath '.env' -Raw | ConvertFrom-StringData
    if (-not $settings.WP_ADMIN_USER -or -not $settings.WP_ADMIN_PASSWORD) {
        throw 'WP_ADMIN_USER and WP_ADMIN_PASSWORD are required in .env.'
    }

    Invoke-Compose up -d --wait --wait-timeout 180
    & docker compose run --rm -T cli wp --url=http://localhost:8080 core is-installed
    if ($LASTEXITCODE -ne 0) {
        # Feed the password through stdin to keep it out of the command arguments.
        $settings.WP_ADMIN_PASSWORD | & docker compose run --rm -T cli wp core install `
            --url=http://localhost:8080 --title=WordPress `
            "--admin_user=$($settings.WP_ADMIN_USER)" --admin_email=admin@example.test `
            --skip-email --prompt=admin_password | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw 'WordPress installation failed.'
        }
    }

    Invoke-Compose run --rm -T cli wp language core install ru_RU --activate
    Invoke-Compose run --rm -T cli wp theme activate forma
    Invoke-Compose run --rm -T cli wp eval-file wp-content/themes/forma/setup-demo.php
    Write-Host 'WordPress: http://localhost:8080/wp-admin/'
    Write-Host 'phpMyAdmin: http://localhost:8081/'
    Write-Host 'Local credentials are stored in .env.'
} finally {
    Pop-Location
}
