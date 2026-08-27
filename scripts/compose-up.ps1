param(
    [string]$ComposeFile = ""
)

$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $PSScriptRoot
if ([string]::IsNullOrWhiteSpace($ComposeFile)) {
    $ComposeFile = Join-Path $projectRoot "docker-compose.yml"
}

docker compose -f $ComposeFile up -d
