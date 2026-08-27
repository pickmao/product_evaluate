param(
    [string]$ContainerName = "finance-laravel-mysql",
    [string]$Database = "laravel_db",
    [string]$Username = "root",
    [string]$Password = "123456",
    [string]$BackupRoot = ""
)

$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $PSScriptRoot
if ([string]::IsNullOrWhiteSpace($BackupRoot)) {
    $BackupRoot = Join-Path $projectRoot "storage\backups\mysql"
}

New-Item -ItemType Directory -Force -Path $BackupRoot | Out-Null

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$backupFile = Join-Path $BackupRoot "${Database}_${timestamp}.sql"

$containerState = docker inspect -f "{{.State.Status}}" $ContainerName 2>$null
if ($LASTEXITCODE -ne 0 -or $containerState.Trim() -ne "running") {
    throw "MySQL container $ContainerName is not running."
}

$dumpArgs = @(
    "exec",
    $ContainerName,
    "mysqldump",
    "--single-transaction",
    "--routines",
    "--triggers",
    "-u$Username",
    "-p$Password",
    $Database
)

$dump = & docker @dumpArgs

if ($LASTEXITCODE -ne 0) {
    throw "mysqldump failed."
}

[System.IO.File]::WriteAllText($backupFile, ($dump -join [Environment]::NewLine), [System.Text.UTF8Encoding]::new($false))

Write-Host "Database backup created: $backupFile"
