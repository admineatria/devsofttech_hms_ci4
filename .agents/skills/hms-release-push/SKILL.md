---
name: hms-release-push
description: Use whenever committing, releasing, or pushing HMS changes to GitHub so client HMS servers can auto-update cleanly with release notes, database migrations, post-update scripts, and reliable Git push handling on Windows.
---

# HMS Commit, Release & Push Skill

Follow this standard workflow every time you commit and push changes in E-Atria HMS so that client HMS servers (such as `demo.e-atria.net`) can update themselves in 1 click via **Admin → System Operations**.

---

## 1. Pre-Commit Checks
1. **Verify PHP syntax** on every modified or added `.php` file:
   ```powershell
   php -l <path/to/file.php>
   ```
2. **Inspect `git status -s`** and stage **only** intentional source/config/deploy files.
   - **NEVER** commit untracked large media folders (e.g., `demo_videos/`), `.env`, `vendor/`, `node_modules/`, or runtime files under `writable/`.

---

## 2. Database Migrations & Post-Update Scripts (If Required)
Client HMS servers automatically run migrations and post-update scripts after every **Quick Update (Git Pull)** or **Full ZIP Deploy**:

1. **Schema / Master Data Changes**:
   - Place idempotent CodeIgniter 4 migrations in `app/Database/Migrations/YYYY-MM-DD-NNNNNN_Name.php`.
   - Test locally with `php spark migrate`.
2. **One-Time Server / Data / Cron / Setup Tasks**:
   - Add a script in `deploy/updates/` using chronological naming:
     - `YYYYMMDD_NN_short_description.php` (preferred, cross-platform)
     - `YYYYMMDD_NN_short_description.sh` (Linux-only; automatically skipped on Windows)
   - Every script MUST be **idempotent**; for `.php` scripts, use `return true;` / `return false;` (avoid `exit()`/`die()`) so they work both via CLI and in-process when `exec()` is disabled.
   - Executed scripts are tracked per server in `writable/executed_deploy_scripts.json` so each script runs only once.
   - See `deploy/README.md` for full conventions.

---

## 3. Update the Release Manifest (`deploy/release_manifest.json`)
Whenever pushing user-facing features, fixes, migrations, or post-update scripts, update `deploy/release_manifest.json` before committing so client servers can preview **What's New** before pulling:

```json
{
  "version": "YY.MM.DD",
  "released_at": "YYYY-MM-DD HH:MM:SS",
  "summary": "Short release headline",
  "highlights": [
    "Clear user-facing bullet 1",
    "Clear user-facing bullet 2"
  ],
  "run_migrations": true,
  "clear_cache": true
}
```
Validate JSON syntax before committing:
```powershell
php -r "json_decode(file_get_contents('deploy/release_manifest.json'), true, 512, JSON_THROW_ON_ERROR); echo 'OK';"
```

---

## 4. Commit Standard
Use concise conventional commit messages:
- `feat(<module>): ...`
- `fix(<module>): ...`
- `refactor(<module>): ...`
- `docs(<module>): ...`

Stage explicit file paths (avoid blind `git add -A` when untracked artifacts like `demo_videos/` exist):
```powershell
git add <files...>
git commit -m "feat(<module>): concise summary"
```

---

## 5. Push to GitHub (`origin main`)
- The active deployment remote is `origin` (`https://github.com/admineatria/devsofttech_hms_ci4.git`), branch `main`.
- **Standard Push**:
  ```powershell
  git push origin main
  ```
- **Windows Schannel TLS Fallback**:
  If Windows `schannel` fails with `SEC_E_UNTRUSTED_ROOT (0x80090325)`, **do not disable SSL verification** (`http.sslVerify=false`). Instead, use Git for Windows' bundled OpenSSL CA store (which keeps full TLS verification enabled):
  ```powershell
  git -c http.sslBackend=openssl push origin main
  ```
- Confirm the push output shows `<old_sha>..<new_sha>  main -> main` and report the pushed commit SHA(s) to the user.
