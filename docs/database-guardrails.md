# Database Guardrails

## What changed

1. `docker-compose.yml` now fixes the Compose project name as `laravel`.
2. The MySQL volume is pinned to the existing volume name `laravel_mysql_data`.
3. Local scripts were added for startup, backup, restore, and volume inspection.

This prevents the common case where Compose is started from another directory or with another project name and silently creates a second empty database volume.

## Recommended startup

```powershell
cd D:\code\财务部系统\docker\laravel
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\compose-up.ps1
```

## Check running state

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\db-info.ps1
```

## Backup database

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\backup-db.ps1
```

Default backup location:

`D:\code\财务部系统\docker\laravel\storage\backups\mysql`

## Restore database

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\restore-db.ps1 -BackupFile .\storage\backups\mysql\laravel_db_20260730_170000.sql
```

## Avoid these commands

1. `docker compose down -v`
2. `docker volume prune`
3. `php artisan migrate:fresh`
4. Running `php artisan db:seed` directly against real business data

## Current project risk

These seeders contain `truncate()` and will clear tables before recreating records:

1. `database/seeders/UserSeeder.php`
2. `database/seeders/PlantSeeder.php`
3. `database/seeders/ProjectSeeder.php`
4. `database/seeders/ProjectPlantSeeder.php`

If you only need to restore an admin account, do not run the full `db:seed` command blindly. Back up first, then run the smallest possible recovery step.
