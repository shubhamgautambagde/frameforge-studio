# 06 — Deployment, Operations and Recovery Runbook

Audience: the owner deploying FrameForge Studio on a VPS or PHP/shared host.
Companion documents: `README.md`, `docs/01-scope.md`, `docs/05-roadmap.md`.

---

## 1. Prerequisites

- PHP 8.1+ (production recommended 8.3) with `pdo_mysql curl openssl mbstring gd fileinfo json xml`; `zip` for ZIP manifest exports.
- MySQL 8 / MariaDB 10.6+, utf8mb4 schema.
- HTTPS certificate (Let's Encrypt or host-provided). Cookies are already HttpOnly + SameSite=Lax; set the site behind TLS so the browser can mark the session cookie `Secure`.
- Web server with `public/` as the document root. The project root (`app/`, `config/`, `storage/`, `database/`) must never be web-served.

## 2. Filesystem layout and permissions

```
/var/www/frameforge/          # project root (no direct web access)
├── public/                   # document root
├── app/  routes/  config/  database/  docs/  tests/  scripts/
├── install/                  # DELETE after first successful setup
└── storage/
    ├── logs/                 # error.log, mail.log, cron output
    ├── private/uploads/clips/
    ├── private/uploads/thumbs/
    └── private/exports/
```

Recommended ownership/permissions on a Debian/UPS-style host:

```bash
sudo chown -R www-data:www-data /var/www/frameforge/storage
sudo find /var/www/frameforge/storage -type d -exec chmod 0775 {} \;
sudo find /var/www/frameforge/storage -type f -exec chmod 0640 {} \;
chmod 0640 /var/www/frameforge/config/env.php
```

`storage/.htaccess` denies direct web access on Apache; the Nginx config below
does the equivalent with `location /storage/ { deny all; }`.

## 3. Web server configuration

### 3.1 Apache (shared/cPanel)

- Document root: `<home>/ai-video-generator/public`.
- `public/.htaccess` already performs front-controller rewriting, security headers,
  `Options -Indexes`, dotfile blocking and compression.
- Ensure `AllowOverride All` for the application vhost (cPanel hosts normally
  enable it). The root `.htaccess` blocks the parent tree if a host resolves the
  project folder as a fallback.
- If the host runs PHP-FPM/PHP selector, pick PHP 8.3 (or 8.1 minimum) and
  enable the extensions listed in §1.

### 3.2 Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name videos.example.com;
    root /var/www/frameforge/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/videos.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/videos.example.com/privkey.pem;

    # No access to application storage or dotfiles.
    location ^~ /storage/ { deny all; return 403; }
    location ~ /\. { deny all; }

    # Static assets with cache headers; everything else to the front controller.
    location ^~ /assets/ {
        try_files $uri =404;
        expires 7d;
        add_header Cache-Control "public, max-age=604800";
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # match your FPM pool
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_read_timeout 60s;
        client_max_body_size 24m;                       # match upload quota
    }

    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Content-Security-Policy "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'self'" always;
}

server {
    listen 80;
    server_name videos.example.com;
    return 301 https://$host$request_uri;
}
```

### 3.3 PHP upload limits

Align with plan quotas (`limits.clip_max_bytes`, Free plan 10 MB):

```ini
upload_max_filesize = 24M
post_max_size       = 28M
memory_limit        = 128M
max_execution_time  = 60
```

## 4. First deployment steps

1. Upload/extract the ZIP to the host; do not upload `config/env.php` or
   `storage/private/*` from a developer machine.
2. Create the MySQL database and least-privilege user:

   ```sql
   CREATE DATABASE frameforge CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   CREATE USER 'frameforge'@'localhost' IDENTIFIED BY 'a-strong-random-password';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
       ON frameforge.* TO 'frameforge'@'localhost';
   FLUSH PRIVILEGES;
   ```

3. Run the web wizard at `/install/` (extensions, DB connectivity and
   writable-storage checks run before any import; the existing database is never
   dropped — schema statements are `CREATE TABLE IF NOT EXISTS`).
4. Sign in as the administrator created in step 3; verify a new free workspace,
   a sample project and that a render request shows the honest provider-disabled
   failure while credits return to balance.
5. **Delete `install/`** (or rename to a non-web-accessible name). The lock file
   `storage/installed.lock` also blocks the wizard, but removing the directory
   removes the attack surface entirely.
6. Complete the release checklist in §9 before announcing the site.

## 5. Scheduler (cron)

`crontab -u www-data -e` (paths adjusted):

```cron
# Render queue worker: processes due jobs when a provider is configured.
* * * * * php /var/www/frameforge/scripts/cron/queue_worker.php 20 >> /var/www/frameforge/storage/logs/worker.log 2>&1
# Housekeeping: expired sessions, stale locks, log trim, monthly credit grants.
15 3 * * * php /var/www/frameforge/scripts/cron/housekeeping.php >> /var/www/frameforge/storage/logs/housekeeping.log 2>&1
```

Shared hosts without cron: the web UI still records and displays job states;
the worker only advances external-provider calls. Ask the host provider to add
the two entries if cron is available.

## 6. Provider and integration settings

- **AI video provider:** Admin → Settings → Provider. Choose `openai-compatible`
  (or leave `disabled`), enter an HTTPS base URL, model name and API key. The
  key is encrypted with `APP_KEY` (AES-256-GCM) before storage and masked in the
  UI. “Test connection” performs a live HTTPS `/models` check; SSRF/private-IP
  guards reject internal targets.
- **Provider webhook:** `POST /webhooks/openai-compatible` verifies an
  `X-Signature` HMAC-SHA256 header with the configured secret; events are logged
  to `webhook_events` with `signature_verified` before processing.
- **Email:** `MAIL_DRIVER=log` writes reset emails to `storage/logs/mail.log`.
  Switch to SMTP/transactional mail by extending `Services\MailService`; reset
  tokens expire (`security.reset_token_ttl`, default 1 hour).
- **Payments:** `PAYMENT_DRIVER=disabled`. Plan cards display pricing, but no
  checkout creates a transaction. A gateway must be an authorized, server-side
  hosted checkout with verified webhooks before enabling.

> Rotating `APP_KEY` invalidates ciphertext already stored for provider keys:
> rotate only in a maintenance window and re-enter stored secrets afterward.

## 7. Backup

### 7.1 Database dump (daily, encrypted off-site)

```bash
mysqldump --single-transaction --quick --routines --triggers \
  --default-character-set=utf8mb4 frameforge \
  | gzip > /backups/frameforge-$(date +%F).sql.gz
```

Include `storage/private/uploads`, `storage/private/exports`, `storage/logs`
(depending on retention), and `config/env.php` (store the latter in your
password manager / encrypted vault, never in a public bucket):

```bash
tar -czf /backups/frameforge-files-$(date +%F).tar.gz \
  /var/www/frameforge/storage/private /var/www/frameforge/config/env.php
```

Verify backups monthly by restoring into a scratch database and booting the app.

### 7.2 Restore procedure

1. Provision a clean database and user; do not reuse an untrusted dump schema.
2. `gunzip < frameforge-YYYY-MM-DD.sql.gz | mysql frameforge`
3. Restore files into `storage/private/`, re-apply §2 ownership and chmods.
4. Restore `config/env.php`, confirm `APP_KEY` matches the dump's era (provider
   ciphertext only decrypts under the same key).
5. Run `php scripts/migrate.php`; visit `/`; verify login, a project and the
   exports page before serving traffic.

## 8. Troubleshooting

| Symptom | Likely cause / check |
|---|---|
| Blank page / 500 | `storage/logs/error.log`; ensure `APP_DEBUG=false` logs traces server-side; check `config/env.php` exists and is readable by the web user. |
| “Database connection unavailable” | DB credentials/host in `env.php`; user grants; firewall; charset `utf8mb4`. |
| Wizard refuses to run | `storage/installed.lock` exists (intended); remove only on a deliberate reinstall, then delete `install/` again. |
| Upload fails “file too large” | `upload_max_filesize`/`post_max_size` in §3.3; plan `max_upload_mb`; `storage/private/uploads` writable. |
| Upload rejected “unsupported file type” | Only `mp4/webm/png/jpg/jpeg/webp` with matching `finfo` MIME; SVG/HTML rejected by design. |
| ZIP export unavailable | PHP `zip` extension missing; JSON manifest export still succeeds; enable `zip` in the host panel/FPM build. |
| Render job stays failed `provider_disabled` | No provider configured; that is expected offline. Connect a provider in Admin → Settings and run the queue worker. |
| Credits did not return after a failed job | Inspect `usage_events`; reserve/release rows must balance; report the job id from Admin → Jobs. |
| Throttle after bad logins | Wait for the window (`security.login_window_sec`) or clear the `auth_throttles` row for the email. |
| Cron produces nothing | CLI PHP uses a different `php.ini`; run `php scripts/cron/queue_worker.php` manually and inspect output; verify DB creds are in `env.php`. |
| Sensitive file listed publicly | Document root was the project root, not `public/`; also confirm Nginx/Apache deny rules from §3. |

## 9. Release checklist (before going live)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`; display_errors off.
- [ ] HTTPS enforced; HSTS after TLS verified; security headers present (curl -I).
- [ ] `install/` removed; `storage/installed.lock` present.
- [ ] `config/env.php` chmod 0640, owned by the web user; no secrets in git (`.gitignore` covers it).
- [ ] DB credentials least-privilege; `frameforge_test` / demo seed absent from production.
- [ ] Two cron entries active and producing recent log lines.
- [ ] Backup dump + file snapshot created and restored once in a scratch environment.
- [ ] Administrator password rotated from the installer value; no shared admin accounts.
- [ ] Provider/payment/mail drivers intentionally disabled or deliberately configured with documented keys.
- [ ] `php scripts/migrate.php` reports all migrations applied.
- [ ] Manual checklist (`tests/MANUAL_TESTS.md`) executed on phone/tablet/desktop widths.

## 10. Upgrades

1. Backup DB and files (§7).
2. Extract the new tree alongside; copy `config/env.php` and `storage/` over.
3. Run `php scripts/migrate.php`; review `docs/05-roadmap.md` for breaking notes.
4. Smoke-test: login, project create, upload, export SRT, admin dashboard.
5. Roll back by restoring the DB dump and previous file snapshot.
