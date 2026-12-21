---
name: eatria-docs-publish
description: Use whenever publishing, updating, or optimizing SEO-ready HMS module documentation, training guides, or screenshots on the centralized E-Atria Help Center (https://www.e-atria.net/docs) hosted on SSH alias hms-live.
---

# E-Atria Centralized Docs Publishing Skill (`eatria-docs-publish`)

Use this skill whenever you build or update a module in E-Atria HMS and need to publish or update its official, SEO-indexed user guide on **`https://www.e-atria.net/docs/{slug}`**.

---

## 1. Server & Codebase Details

- **SSH Alias**: `hms-live` (configured in `~/.ssh/config`, key-based auth)
- **Website Root**: `/var/www/html/website/e-atria_website`
- **Public URL**: `https://e-atria.net/docs` and `https://e-atria.net/docs/{slug}`
- **Sitemap (Auto-updated)**: `https://e-atria.net/sitemap.xml` (`SitemapController::xml()` automatically indexes every `status = 'published'` row in `help_articles`)
- **Images Directory**: `/var/www/html/website/e-atria_website/public/uploads/docs/` (served at `/uploads/docs/<filename>`)
- **Admin Editor**: `https://e-atria.net/admin/docs` (hospital team can edit any published article directly)
- **Database Access (on `hms-live`)**:
  ```php
  require '/var/www/html/website/e-atria_website/app/Config/Database.php';
  $db = App\Config\Database::getConnection();
  ```

---

## 2. Database Schema (`help_articles` & `categories`)

- **`categories`**: `id`, `name`, `slug`, `icon`, `display_order`
- **`help_articles`**:
  - `category_id` (INT — FK to `categories.id`)
  - `title` (VARCHAR — SEO H1 & `<title>`)
  - `slug` (VARCHAR, unique — URL path `/docs/{slug}`, e.g. `store-stock`, `opd`, `ipd`, `billing`, `pathology`, `radiology`, `pharmacy`, `abdm`)
  - `summary` (TEXT — **140–160 chars** SEO `<meta name="description">` & `TechArticle.description`)
  - `content` (LONGTEXT — clean semantic HTML: `<h2>`, `<h3>`, `<ol>`, `<ul>`, `<table>`, callout boxes, FAQs, and `<img>` pointing to `/uploads/docs/...`)
  - `tags` (VARCHAR — comma-separated SEO keywords for `<meta name="keywords">` and site search)
  - `video_url` (VARCHAR NULL — YouTube URL; auto-generates Schema.org `VideoObject` JSON-LD)
  - `is_featured` (TINYINT 0/1)
  - `status` (`published` / `draft`)

---

## 3. SEO & Content Quality Checklist (Mandatory for Every Article)

1. **Clean Slug**: Lowercase hyphenated matching the HMS `/help?module=<slug>` link (e.g. `store-stock`, `opd-workflow`, `ipd-billing`).
2. **Meta Summary (140–160 characters)**: Clear, keyword-rich description mentioning *E-Atria HMIS*, the module name, and NABH/ABDM compliance where relevant.
3. **Structured HTML Headings**: Use semantic `<h2>` and `<h3>` with `id="..."` anchors (never `<h1>` inside `content` since `view.php` renders the page `<h1>`).
4. **Actionable Training Structure**:
   - Quick Overview & Workflow
   - Roles & Responsibilities table
   - Step-by-Step Setup & Daily Operations (with exact UI button/tab names)
   - NABH / ABDM Compliance Rules (if applicable)
   - Real-World Hospital Case Studies ("How to solve...")
   - Frequently Asked Questions (FAQ)
   - Daily / Weekly / Monthly Checklist
5. **Images**: Upload screenshots via `scp` to `hms-live:/var/www/html/website/e-atria_website/public/uploads/docs/` with descriptive `alt` text for Google Image SEO.
6. **Verify Live Indexing**:
   - Check `HTTP 200` on `https://e-atria.net/docs/{slug}`
   - Confirm `/docs/{slug}` appears in `https://e-atria.net/sitemap.xml`
   - Note: Updating `updated_at` automatically invalidates any cached regional translations (`storage/docs_cache/`) so the 12-language switcher and `✨ Ask E-Atria AI` chat immediately reflect the latest docs.

---

## 4. Standard Publish / Update Workflow (Idempotent Upsert via SSH)

Write a temporary PHP upsert script or pipe JSON/HTML over SSH to `hms-live` that checks `SELECT id FROM help_articles WHERE slug = :slug`:
- If exists → `UPDATE help_articles SET ... WHERE id = :id`
- If not exists → `INSERT INTO help_articles (...) VALUES (...)`
- **Zero-Cost Pre-Translation (Recommended)**: Alongside publishing the English article, pre-generate and write key regional language JSON files (e.g., `hi`, `mr`, `gu`) directly to `/var/www/html/website/e-atria_website/storage/docs_cache/{slug}_{lang}_{contentHash}.json` (where `contentHash = substr(md5($title . '|' . $summary . '|' . $content), 0, 10)`) so hospital users get instant ~100ms regional docs with **zero server Gemini API spend**.
- Verify HTTP 200 and Sitemap inclusion.

---

## 5. Linking from E-Atria HMS

Inside any HMS module view, link directly to the centralized docs portal in a new tab:
```html
<a href="<?= base_url('help?module=store-stock') ?>" target="_blank" rel="noopener">
    <i class="bi bi-book"></i> Help &amp; Training Guide
</a>
```
`HelpCenterController::index()` automatically redirects `/help?module=<slug>` to `https://www.e-atria.net/docs/<slug>` (plus `?lang=<hospital_default_lang>`).
