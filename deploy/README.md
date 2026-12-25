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

---

## 4. Client Server Permissions for 1-Click GitHub Auto-Update (Ubuntu vs CentOS 9)

For **Admin → System Operations → Quick Update (Git Pull + Migrate)** to work without `Permission denied` errors, the **web server user** must own the HMS directory (including `.git/`) and have write access (`775`) to `writable/`, `public/assets/images/`, and `public/uploads/`.

> **Rule of Thumb:** Never run `git pull` as `root` over SSH. If you must update via CLI, run Git as the web user (`sudo -u www-data` on Ubuntu or `sudo -u apache` on CentOS 9).

### Option 1: Ubuntu / Debian (`www-data:www-data`)
```bash
HMS_DIR="/var/www/html/eatria_client/hospital"
cd "$HMS_DIR"

# If recovering from a failed/partial pull:
sudo git fetch origin main
sudo git reset --hard origin/main

# Set ownership and writable directories:
sudo chown -R www-data:www-data "$HMS_DIR"
sudo find "$HMS_DIR" -type d -exec chmod 755 {} \;
sudo find "$HMS_DIR" -type f -exec chmod 644 {} \;
sudo chmod -R 775 "$HMS_DIR/writable" "$HMS_DIR/public/assets/images" "$HMS_DIR/public/uploads"
sudo chmod 640 "$HMS_DIR/.env"
sudo -u www-data git config --global --add safe.directory "$HMS_DIR"
```

### Option 2: CentOS Stream 9 / AlmaLinux 9 / Rocky Linux 9 (`apache:apache` or `nginx:nginx`)
```bash
HMS_DIR="/var/www/html/hms_etria"
WEB_USER="apache"   # Change to "nginx" if using Nginx + PHP-FPM
cd "$HMS_DIR"

# Verify active web user:
ps aux | grep -E 'httpd|apache|nginx|php-fpm' | grep -v grep | head -n 5

# If recovering from a failed/partial pull:
git fetch origin main
git reset --hard origin/main

# Set ownership and writable directories:
chown -R ${WEB_USER}:${WEB_USER} "$HMS_DIR"
find "$HMS_DIR" -type d -exec chmod 755 {} \;
find "$HMS_DIR" -type f -exec chmod 644 {} \;
chmod -R 775 "$HMS_DIR/writable" "$HMS_DIR/public/assets/images" "$HMS_DIR/public/uploads"
chmod 640 "$HMS_DIR/.env"
sudo -u "$WEB_USER" git config --global --add safe.directory "$HMS_DIR"

# If SELinux is Enforcing on CentOS 9:
if command -v getenforce >/dev/null 2>&1 && [ "$(getenforce)" = "Enforcing" ]; then
  chcon -R -t httpd_sys_rw_content_t "$HMS_DIR/writable" "$HMS_DIR/public/assets/images" "$HMS_DIR/public/uploads" "$HMS_DIR/.git"
fi
```

After fixing permissions, open **Admin → System Operations** in the browser and click **Run Post-Deploy** (or **Quick Update**) to clear cache and OPcache.
