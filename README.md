<div align="center">

# 🎬 FrameForge Studio

### Forge scenes into cinematic AI video, frame by frame

A self-hosted AI video storyboard and render-queue studio — storyboard and scene
editor, captions with SRT export, a private clip library with review workflow,
workspaces with roles, render credits, and a full admin console. Plain PHP + MySQL,
no framework, no build step.

[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL 8 / MariaDB](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-Try%20it%20now-2ea44f)](https://shubhamgautambagde.github.io/frameforge-studio/demo/)
[![No framework](https://img.shields.io/badge/Framework-None%20%C2%B7%20Vanilla%20JS-f7df1e)](#-tech-stack)

</div>

---

## 🚀 Live Demo

### 👉 [**Try the interactive demo**](https://shubhamgautambagde.github.io/frameforge-studio/demo/)

A working interactive demo — try the tools in your browser: build a storyboard,
add and reorder scenes, preview captions, download a real `.srt` file, export the
storyboard as JSON, and run the render-queue simulation with credit reservation.
No sign-up, nothing to install.

> The demo is a static page (`demo/index.html`) that runs entirely in your browser.
> The full PHP + MySQL application runs on your own hosting — see [Installation](#-installation).

---

## ✨ Features

### 🎞️ Storyboard & scenes
- Projects with archive and dashboard totals, quota-checked server-side
- Scene editor: prompt, style, voiceover text, captions, duration (2–600 s), ordering, soft delete
- Tenant isolation on every record — workspaces never see each other's data

### ⚙️ Render queue with credits
- Reserve credits → queue → retry / cancel → settle, with an auditable credit ledger
- Failed renders release reserved credits automatically — no charge for failures
- Monthly plan quotas and usage history

### 💬 Captions & exports
- Caption tracks with ordered, non-overlapping cues (overlap and out-of-order validation)
- **SRT export** that works fully offline, plus storyboard manifest **JSON / ZIP** exports

### 🎥 Clip library & review
- Private uploads with random names, MIME/extension/size validation, stored outside the web root
- Review approve/reject flow with an admin moderation queue

### 👥 Workspaces & roles
- Five roles (`platform_admin`, `workspace_owner`, `workspace_admin`, `member`, `viewer`) with a permission matrix, enforced server-side
- Accounts: register, login/logout, password reset, profile, security settings, delete account

### 🛡️ Admin & security
- Admin console: dashboard, users, workspaces, moderation, jobs, audit log, plans, settings, webhook log (secrets redacted)
- CSRF protection, AES-256-GCM provider-key encryption, HMAC webhook verification, SSRF guard, output escaping, parameterized SQL, upload hardening
- Public site included: home, pricing, FAQ, features, contact, privacy, terms

---

## 🛠 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Plain PHP 8.1+ (production target 8.3), no framework, no Composer |
| Database | MySQL 8 / MariaDB 10.6+, InnoDB, `utf8mb4`, PDO prepared statements |
| Frontend | Server-rendered HTML, vanilla CSS + JavaScript |
| Routing | Small front-controller router with permission middleware |
| Jobs | Cron queue worker + housekeeping scripts |
| Hosting | Apache `mod_rewrite` or Nginx; cPanel/shared-hosting friendly |

---

## 💰 Pricing

Default plan catalogue, priced in ₹ and editable any time in **Admin → Plans**:

|  | **Free** | **Pro** ⭐ Most popular | **Team** |
|---|---|---|---|
| Price | **₹0** / month | **₹999** / month | **₹2,499** / month |
| Projects | 3 | 20 | 100 |
| Scenes per project | 20 | 60 | 100 |
| Render credits | 10 / month | 150 / month | 600 / month |
| Uploads | 10 MB | 100 MB | 512 MB |
| Extras | Community support | Priority render queue, email support | 5 team seats, shared clip library, review workflow, admin controls |

---

## 📦 Installation

### Requirements
- PHP **8.1+** (designed/tested on 8.1; recommended production 8.3) with extensions:
  `pdo_mysql`, `curl`, `openssl`, `mbstring`, `gd`, `fileinfo`, `json`, `xml`
  (`zip` recommended for ZIP manifest exports)
- MySQL 8 or MariaDB 10.6+
- HTTPS-capable web server (Apache `mod_rewrite` or Nginx — see `docs/06-runbook.md`)
- No Node.js, Composer, or build step

### Option A — Web wizard (recommended on cPanel / shared hosting)
1. Upload the source tree; point the web root (or a subdomain document root) at **`public/`** (not the project root).
2. Browse `https://your-domain/install/`. The wizard checks PHP version, extensions, DB connectivity and writable storage before importing anything.
3. Enter database credentials and the first administrator's strong password; the wizard creates the database/schema, seeds roles/permissions/plans, writes `config/env.php` (chmod 0640) and `storage/installed.lock`.
4. **Delete or rename the `install/` directory after a successful install.** The wizard already refuses to run when the lock file exists.

### Option B — CLI installer (VPS / shell access)
```bash
php scripts/install_cli.php \
  --db-host=127.0.0.1 --db-name=frameforge --db-user=frameforge --db-pass='strong-db-pass' \
  --url=https://your-domain --admin-name='Platform Admin' \
  --admin-email=admin@your-domain --admin-pass='StrongAdminPass!23'

php scripts/migrate.php   # already applied by the installer; safe to repeat
```

### Option C — Manual / shared-host checklist
1. Create a MySQL user with **least privilege** on one database (no global grants).
2. Import `database/schema.sql`, then `database/migrations/001_seed_roles_permissions.sql` and `002_seed_plans.sql`.
3. Copy `config/env.example.php` to `config/env.php`, fill secrets, chmod 0640.
4. Ensure `storage/` is writable by the web user but not web-served (`.htaccess` rules on Apache; Nginx equivalent in the runbook).
5. Optionally import fictional review data: `database/seeds/demo_data.sql` (logins in its header; delete in production).

### Configuration (`config/env.php`)
| Key | Purpose | Default |
|---|---|---|
| `APP_ENV` | `local` / `testing` / `production` | `production` |
| `APP_DEBUG` | Stack traces only when true; must be `false` live | `false` |
| `APP_URL` | Canonical origin used in emails and links | `http://localhost` |
| `APP_KEY` | 64-hex secret; encrypts provider keys (AES-256-GCM) | generated |
| `DB_HOST` / `DB_PORT` / `DB_NAME` / `DB_USER` / `DB_PASS` | PDO connection | — |
| `MAIL_DRIVER` | `log` until SMTP is wired | `log` |
| `PROVIDER_DRIVER` | `disabled`; set `openai-compatible` + key to enable rendering | `disabled` |
| `PROVIDER_API_KEY` / `PROVIDER_BASE_URL` / `PROVIDER_MODEL` | Fallback provider settings; Admin → Settings can store encrypted values | empty |
| `PAYMENT_DRIVER` | `disabled`; gateway integration not bundled | `disabled` |

Full non-secret defaults live in `config/app.php`, DB settings in `config/database.php`.

### Cron (run as the web user, not root)
```cron
* * * * * php /var/www/frameforge/scripts/cron/queue_worker.php 20 >> /var/www/frameforge/storage/logs/worker.log 2>&1
15 3 * * * php /var/www/frameforge/scripts/cron/housekeeping.php >> /var/www/frameforge/storage/logs/housekeeping.log 2>&1
```

---

## 🧪 Demo vs. Full App — Honest Limits

This app **never fabricates a video**. Read this before you deploy:

- **No AI video without a provider.** Without a configured AI-video provider, render
  requests fail with the documented code `provider_disabled` and reserved credits are
  released. No FFmpeg or local renderer is bundled. Connect an authorized provider
  (`PROVIDER_DRIVER=openai-compatible` + key) to enable real rendering.
- **MP4 composite export** records an honest `unsupported_provider` failure row at zero
  charge until a provider is connected. SRT and JSON/ZIP manifest exports work fully offline.
- **No payment gateway.** `PAYMENT_DRIVER=disabled`; plans, credits and the ledger work,
  but no real checkout or charge can happen until you integrate a gateway. No fake checkout success.
- **Email is log-only by default.** `MAIL_DRIVER=log`; password-reset links are written to
  `storage/logs/mail.log` until SMTP/transactional mail is configured.
- The browser demo simulates the render queue locally — it does not generate video.
- Not externally verified: a real provider account, production HTTPS deployment, a
  payment-gateway sandbox, and load/concurrency soak testing. Treat this as a
  feature-complete MVP build, not a certified production release.

---

## 📁 Project Structure

```
frameforge-studio/
├── public/                  # sole web entry: index.php, assets, .htaccess
├── app/
│   ├── Core/                # Config, Database, Router, Auth, Csrf, Crypto, View, Validator…
│   ├── Models/              # table models on a thin active-row base
│   ├── Services/            # credits, quota, jobs, clips, captions, exports, provider, auth, billing
│   ├── Controllers/         # public/app controllers + Controllers/Admin/*
│   ├── Middleware/          # RequireAuth, RequireGuest, RequirePermission, AdminOnly
│   └── Views/               # layouts, partials, pages, error templates
├── routes/web.php           # all browser/JSON routes with permission middleware
├── database/
│   ├── schema.sql           # 27 InnoDB/utf8mb4 tables, FKs, indexes
│   ├── migrations/          # roles/permissions matrix; plans
│   └── seeds/demo_data.sql  # optional fictional review data
├── demo/index.html          # interactive static demo (GitHub Pages)
├── install/index.php        # protected web wizard (remove after setup)
├── scripts/                 # install_cli.php, migrate.php, cron/queue_worker.php, cron/housekeeping.php
├── storage/                 # private: logs, uploads, exports (web-blocked)
├── docs/                    # scope, page map, data model, roles, roadmap, runbook
└── tests/                   # CLI suite (6 files, 112 assertions), fixtures, RESULTS.md
```

Run the tests against a disposable database: `php tests/run.php`
(see `tests/bootstrap.php` header for the test DB setup; results in `tests/RESULTS.md`).

---

## 🔐 Security Notes

- PDO prepared statements everywhere; `ORDER BY` columns whitelisted; no raw SQL interpolation
- CSRF token (64-hex, per session) on all unsafe browser methods; provider webhook verifies HMAC-SHA256 with constant-time compare and freshness window
- Passwords via `password_hash` (bcrypt); session ID regenerated on login; HttpOnly + SameSite=Lax cookies; idle/absolute expiry; brute-force throttle per email + IP hash
- Provider API keys encrypted at rest (AES-256-GCM via `APP_KEY`), redacted from logs and settings screens; provider calls restricted to HTTPS public hosts with SSRF/private-IP and redirect guards
- Uploads: private directory, random 40-char names, `finfo` MIME sniffing, extension allow-list, size cap, SVG/HTML rejection, no executable permissions
- Object-level authorization on pages, JSON routes, jobs, exports and downloads; output escaping through `e()`; generic error pages in production
- Money columns `DECIMAL(10,2)`; immutable credit-ledger event rows; no card data ever collected

---

## 🗺️ Owner Setup Checklist & Roadmap

Before charging real users, the owner still needs to:

- [ ] Connect an authorized AI-video provider key (Admin → Settings) and test a real render
- [ ] Integrate a payment gateway behind the existing plans/ledger
- [ ] Configure SMTP/transactional mail (replace `MAIL_DRIVER=log`)
- [ ] Delete the `install/` directory and any demo seed data; set `APP_DEBUG=false`; serve over HTTPS
- [ ] Schedule the cron worker + housekeeping jobs; set up backups (`docs/06-runbook.md`)

Backlog: structured-data/sitemap tooling, full i18n dictionaries, provider result
polling hardening. Prioritized roadmap: `docs/05-roadmap.md` · Data model:
`docs/03-data-model.md` · Roles: `docs/04-role-matrix.md` · Runbook: `docs/06-runbook.md`.

---

<div align="center">

**Built by Shubham Bagde** · [Live Demo](https://shubhamgautambagde.github.io/frameforge-studio/demo/) · [Source](https://github.com/shubhamgautambagde/frameforge-studio)

</div>
