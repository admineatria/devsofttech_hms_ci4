# HMS Automated Update & Post-Deploy Scripts Standard

Whenever a developer pushes a new HMS release to `main`, follow this standard so every client HMS server can update itself with **1 click** (Code Pull + Database Migrations + Post-Update Scripts + Cache Clear).

## 1. Release Manifest (`deploy/release_manifest.json`)
Update `deploy/release_manifest.json` with each release:
```json
{
  "version": "26.12.13",
  "released_at": "2026-12-13 20:05:00",
  "summary": "Short title of this release",
  "highlights": [
    "Key feature or fix 1",
    "Key feature or fix 2"
  ],
  "run_migrations": true,
  "clear_cache": true
}
```
Client HMS instances fetch this file directly from GitHub before updating so admins can preview **What's New** and the release date/time before clicking Update.

## 2. Database Migrations (`app/Database/Migrations/`)
Standard CodeIgniter 4 migrations in `app/Database/Migrations/` are executed automatically after every Git Pull or ZIP Deploy. Always make migrations idempotent.

## 3. Post-Update Scripts (`deploy/updates/`)
If a release requires extra one-time tasks (data backfill, config/permission sync, cron setup, index rebuild, etc.), add a script in `deploy/updates/` using chronological naming:

- **PHP Script (cross-platform, recommended)**: `YYYYMMDD_NN_short_description.php`
- **Shell Script (Linux servers only)**: `YYYYMMDD_NN_short_description.sh`

### Rules for Post-Update Scripts
1. Scripts execute in **alphabetical (chronological)** order.
2. Each script runs **once** per server; successful runs are tracked in `writable/executed_deploy_scripts.json`.
3. Scripts must be **idempotent** (safe if re-run).
4. For `.php` scripts, use `return true;` on success (or `return false;` / throw an Exception on failure) — **avoid `exit()`/`die()`** so scripts also run safely in-process on servers where PHP `exec()` is disabled. Any stdout is captured into the Update History log.
5. `.sh` scripts are automatically skipped on Windows servers and executed via `bash` on Linux servers (requires `exec()`).
