$ErrorActionPreference = 'Stop'
$envFile = Join-Path $PSScriptRoot '..\.env'
if (-not (Test-Path $envFile)) {
    throw 'File whatsapp-bot/.env belum ada. Salin .env.example menjadi .env terlebih dahulu.'
}

Get-Content $envFile | ForEach-Object {
    if ($_ -match '^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$' -and $Matches[1] -notlike '#*') {
        [Environment]::SetEnvironmentVariable($Matches[1], $Matches[2], 'Process')
    }
}

if (-not $env:WA_API_KEY) { throw 'WA_API_KEY belum diisi di whatsapp-bot/.env.' }

Set-Location (Join-Path $PSScriptRoot '..')
& .\node_modules\.bin\wa-automate.cmd --config ./wa.config.mjs --host 127.0.0.1 --port 8080
