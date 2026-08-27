param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,
    [string]$ContainerName = "finance-laravel-mysql",
    [string]$Database = "laravel_db",
    [string]$Username = "root",
    [string]$Password = "123456"
)

$ErrorActionPreference = "Stop"

$resolvedBackup = Resolve-Path -LiteralPath $BackupFile -ErrorAction Stop
$containerState = docker inspect -f "{{.State.Status}}" $ContainerName 2>$null
if ($LASTEXITCODE -ne 0 -or $containerState.Trim() -ne "running") {
    throw "MySQL container $ContainerName is not running."
}

$restoreArgs = @(
    "exec",
    "-i",
    $ContainerName,
    "mysql",
    "-u$Username",
    "-p$Password",
    $Database
)

Get-Content -LiteralPath $resolvedBackup -Raw | & docker @restoreArgs

if ($LASTEXITCODE -ne 0) {
    throw "Database restore failed."
}

Write-Host "Database restore completed: $resolvedBackup"
