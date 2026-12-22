# FrameForge Studio — AI Video Generator

A self-hosted **AI video storyboard and render-queue studio** built with plain
**PHP 8.1+ (target 8.3) + MySQL 8 / MariaDB**, no framework, no Composer build
chain: native PHP controllers, PDO prepared statements, a small front-controller
router, vanilla CSS/JS, and SQL schema + migrations.

> **Honest rendering status:** the application never fabricates a video. Without
> a configured AI-video provider, render requests fail with the documented code
> `provider_disabled` and reserved credits are released. Caption SRT exports and
> JSON/ZIP manifest exports, uploads, review workflows, RBAC, credits and admin
> tooling work fully offline. MP4 composite export records an honest
> `unsupported_provider` failure row at zero charge until a provider is connected.


> **Live static demo:** see `demo/index.html` in this repo (features and
> pricing in ₹ — Free ₹0, Pro ₹999/month, Team ₹2,499/month). It is a demo
> page only; the full PHP + MySQL application runs on your own hosting.

---

## 1. Feature summary

| Module | Status | Notes |
|---|---|---|
| Public site (home, pricing, FAQ, features, contact, privacy, terms) | Implemented | Server-rendered, responsive, non-indexed app area |
| Accounts: register, login/logout, password reset, profile, security, delete account | Implemented | `password_hash`/`password_verify`, session rotation, login throttling |
| Workspaces, members, 5 roles, permission matrix | Implemented | `platform_admin`, `workspace_owner/admin/member/viewer`; server-side checks |
| Projects CRUD, archive, dashboard totals | Implemented | Quota checked server-side; tenant isolation on every record |
| Storyboard + scene editor (prompt, style, voiceover, captions, duration 2–600 s) | Implemented | Ordering, soft delete, totals recomputed |
| Render queue: reserve credits, queue row, retry, cancel, settle | Implemented | Disabled provider → `provider_disabled`, credits released on failure |
| Clip library: private uploads, random names, MIME/ext/size validation, review approve/reject, moderation queue | Implemented | Files in `storage/private/`, never web-accessible |
| Captions: tracks, ordered non-overlapping cues, SRT builder/export | Implemented | Cue overlap and out-of-order validation |
| Exports: SRT, manifest JSON, manifest ZIP; MP4 blocked honestly | Implemented | ZIP export guards a missing `zip` extension; no charge on unsupported MP4 |
| Plans (Free / Pro / Team), credit ledger, monthly quota, usage history | Implemented | Money in `DECIMAL(10,2)`; gateway disabled until configured |
| Admin: dashboard, users, workspaces, moderation, jobs, audit log, plans, settings, webhook log | Implemented | Platform admin only; secret values redacted |
| Security: CSRF, AES-256-GCM provider-key encryption, HMAC webhook verify, SSRF guard, output escaping, parameterized SQL, upload hardening | Implemented | See §8 and `docs/04-role-matrix.md` |
| Installer (web wizard + CLI), migration runner, cron worker/housekeeping | Implemented | Locks after install; `install/` must be removed in production |
| Test suite: 6 files, 112 assertions, CLI runner against a disposable DB | Passing | `tests/RESULTS.md` |

## 2. Implemented, blocked and not externally verified

**Implemented and verified by the CLI suite (`php tests/run.php`: 112 pass / 0 fail):**
registration, RBAC matrix, throttle, reset-token shape, project/scene lifecycle,
render reserve → honest `provider_disabled` failure → credit release, clip upload
+ approval, caption cues + SRT build, SRT/JSON export success, MP4 failed row at
zero cost, quota caps, ledger signs, escaping, CSRF token shape, HMAC webhook
signature accept/reject, upload rejection of HTML/text fixtures, provider
`configured() === false`.

**Blocked by an external prerequisite (clearly disabled, never faked):**
- Real AI video generation / MP4 compositing — needs an authorized provider key;
  no FFmpeg or local renderer is bundled.
- Live payment processing — `PAYMENT_DRIVER=disabled`; no fake checkout success.
- Outbound email — `MAIL_DRIVER=log`; reset links are written to
  `storage/logs/mail.log` until SMTP/transactional mail is configured.
- Asynchronous provider result polling — worker code exists
  (`scripts/cron/queue_worker.php`) but cannot advance without a live provider.

**Not externally verified in this environment:** a real provider account,
production HTTPS deployment, a payment-gateway sandbox, and load/concurrency
soak testing. Treat this as a feature-complete MVP build, not a certified
production release (see `docs/01-scope.md` and `docs/05-roadmap.md`).

## 3. Requirements

- PHP **8.1+** (designed/tested on 8.1; recommended production 8.3) with
  extensions: `pdo_mysql`, `curl`, `openssl`, `mbstring`, `gd`, `fileinfo`,
  `json`, `xml`; `zip` recommended for ZIP manifest exports.
- MySQL 8 or MariaDB 10.6+.
- HTTPS-capable web server (Apache `mod_rewrite` or Nginx; see runbook).
- No Node.js, Composer, or build step.

## 4. Installation

### 4.1 Web wizard (recommended on cPanel / shared hosting)

1. Upload the source tree; point the web root (or a subdomain document root) at
   **`public/`** (not the project root).
2. Browse `https://your-domain/install/`. The wizard checks PHP version,
   extensions, DB connectivity and writable storage before importing anything.
3. Enter database credentials and the first administrator's strong password;
   the wizard creates the database/schema, seeds roles/permissions/plans, writes
   `config/env.php` (chmod 0640) and `storage/installed.lock`.
4. **Delete or rename the `install/` directory after a successful install.**
   The wizard already refuses to run when the lock file exists.

### 4.2 CLI installer (VPS / shell access)

```bash
php scripts/install_cli.php \
  --db-host=127.0.0.1 --db-name=frameforge --db-user=frameforge --db-pass='strong-db-pass' \
  --url=https://your-domain --admin-name='Platform Admin' \
  --admin-email=admin@your-domain --admin-pass='StrongAdminPass!23'
```

Then run pending migrations (already applied by the installer, but safe to repeat):

```bash
php scripts/migrate.php
```

### 4.3 Manual / shared-host checklist

1. Create a MySQL user with **least privilege** on one database (no global grants).
2. Import `database/schema.sql`, then `database/migrations/001_seed_roles_permissions.sql`
   and `002_seed_plans.sql` (phpMyAdmin/Adminer or CLI).
3. Copy `config/env.example.php` to `config/env.php`, fill secrets, chmod 0640.
4. Ensure `storage/` (and subfolders) are writable by the web user but not
   web-served; rules in `.htaccess` enforce this on Apache; the runbook gives
   the Nginx equivalent.
5. Optionally import fictional review data:
   `database/seeds/demo_data.sql` (logins in its header; delete in production).

## 5. Configuration (`config/env.php`)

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

## 6. Directory map

```
ai-video-generator/
├── public/                  # sole web entry: index.php, assets, .htaccess
├── app/
│   ├── Core/                # bootstrap, Config, Database, Router, Auth, Csrf, Crypto, View, Validator, Request, Response
│   ├── Models/              # 26 table models on a thin active-row base
│   ├── Services/            # business rules: credits, quota, jobs, clips, captions, exports, provider, auth, billing
│   ├── Controllers/        # public/app controllers + Controllers/Admin/*
│   ├── Middleware/         # RequireAuth, RequireGuest, RequirePermission, AdminOnly
│   └── Views/               # layouts, partials, pages, error templates
├── routes/web.php           # all browser/JSON routes with permission middleware
├── database/
│   ├── schema.sql           # 27 InnoDB/utf8mb4 tables, FKs, indexes
│   ├── migrations/           # roles/permissions matrix; plans
│   └── seeds/demo_data.sql  # optional fictional review data
├── install/index.php        # protected web wizard (remove after setup)
├── scripts/
│   ├── install_cli.php      # unattended installer
│   ├── migrate.php          # forward migration runner
│   └── cron/queue_worker.php, cron/housekeeping.php
├── storage/                 # private: logs, uploads, exports (web-blocked)
├── docs/                    # scope, page map, data model, roles, roadmap, runbook
└── tests/                   # bootstrap, runner, 6 suites, fixtures
```

## 7. Operations

Crontab example (run as the web user, not root):

```cron
* * * * * php /var/www/frameforge/scripts/cron/queue_worker.php 20 >> /var/www/frameforge/storage/logs/worker.log 2>&1
15 3 * * * php /var/www/frameforge/scripts/cron/housekeeping.php >> /var/www/frameforge/storage/logs/housekeeping.log 2>&1
```

- `queue_worker.php` advances queued jobs when a provider is configured; with
  the disabled driver it leaves failure state untouched.
- `housekeeping.php` purges expired sessions/stale queue locks, rotates logs and
  grants monthly plan credits.

Backup and restore commands, Nginx vhost, permissions and troubleshooting are in
**`docs/06-runbook.md`**.

## 8. Security hardening (implemented)

- PDO prepared statements everywhere; `ORDER BY` columns whitelisted; no raw
  string interpolation into SQL.
- CSRF token (64-hex, per session) verified on all unsafe browser methods; the
  provider webhook path instead verifies HMAC-SHA256 signatures with constant-time
  compare and freshness window.
- Passwords via `password_hash` (bcrypt); session ID regenerated on login;
  HttpOnly + SameSite=Lax cookies; idle/absolute expiry; brute-force throttle per
  email + IP hash.
- Provider API keys stored encrypted (AES-256-GCM via `APP_KEY`), redacted from
  logs and settings screens; cURL provider calls restricted to HTTPS public
  hosts with SSRF/private-IP and redirect guards.
- Uploads: private directory, random 40-char names, `finfo` MIME sniffing,
  extension allow-list, size cap, SVG/HTML rejection, no executable permissions.
- Object-level authorization: workspace membership and permissions checked on
  pages, JSON routes, jobs, exports and downloads; admin actions guarded separately.
- Output escaping through `e()`; error pages render a generic message in
  production; detailed traces go to `storage/logs/error.log`.
- Money columns `DECIMAL(10,2)`; credits ledger immutable event rows; no card
  data ever collected.

## 9. Testing

```bash
# Create the disposable test DB/user once (see tests/bootstrap.php header):
#   CREATE DATABASE frameforge_test CHARACTER SET utf8mb4;
#   CREATE USER 'fftest'@'127.0.0.1' IDENTIFIED BY 'fftest';
#   GRANT ALL ON frameforge_test.* TO 'fftest'@'127.0.0.1';
php tests/run.php
```

Results: `tests/RESULTS.md`. Manual acceptance checklist (responsive breakpoints,
negative IDOR/CSRF/XSS cases, honest failures, download permissions):
`tests/MANUAL_TESTS.md`. `php -l` passes on every PHP file in the tree.

## 10. Known limitations and roadmap

- No local video renderer; real generation requires a connected authorized
  provider (no FFmpeg bundled, per brief constraint).
- Payment gateway, SMTP mailer and provider webhook receivers are stubbed in a
  disabled state; integration points (`VideoProvider`, `PlanService`, `MailService`)
  are isolated for swapping drivers.
- Public pages include basic SEO head/OG tags; structured-data/sitemap tooling
  and full i18n dictionaries are backlog items.

Prioritized backlog: `docs/05-roadmap.md`. Data dictionary and invariants:
`docs/03-data-model.md`. Route/permission map: `docs/02-page-map.md`.
Role matrix: `docs/04-role-matrix.md`. Release/backup checklist:
`docs/06-runbook.md`.
