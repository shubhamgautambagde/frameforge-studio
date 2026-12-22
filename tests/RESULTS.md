# Test Results — FrameForge Studio

Run date: 2026-12-22 (Europe/Berlin).
Runner: `php tests/run.php` (disposable database `frameforge_test`, rebuilt from
`database/schema.sql` + both migrations on every run).

## Environment

| Component | Version / value |
|---|---|
| PHP CLI | 8.1.2 NTS (code kept 8.1-compatible; target 8.3 per brief) |
| Database | MariaDB 10.6.23 (MySQL-compatible; InnoDB, utf8mb4) |
| Extensions loaded | `pdo_mysql`, `curl`, `openssl`, `mbstring`, `gd`, `fileinfo`, `json`, `xml` |
| `zip` extension | Not installed in this VM; `ExportService` guards `class_exists(\ZipArchive::class)` so JSON/SRT exports still pass; ZIP export reports a clear host-message when unavailable |
| Web server | Not part of CLI results; browser/manual cases are tracked in `MANUAL_TESTS.md` |

## Command

```bash
# One-time test database/user (bootstrap connects to 127.0.0.1 as fftest/fftest):
sudo mysql -e "CREATE DATABASE IF NOT EXISTS frameforge_test CHARACTER SET utf8mb4; \
  CREATE USER IF NOT EXISTS 'fftest'@'127.0.0.1' IDENTIFIED BY 'fftest'; \
  GRANT ALL ON frameforge_test.* TO 'fftest'@'127.0.0.1'; FLUSH PRIVILEGES;"
php tests/run.php
```

## Result summary

**PASS=112 FAIL=0** (exit code 0). PHP lint sweep: **143 PHP files, 0 syntax errors**
(`find . -name '*.php' -exec php -l {} \;`).

| Suite | Assertions | Focus |
|---|---:|---|
| `01_schema.php` | 39 | 27 tables exist; FK/index/column invariants; plan seeds (3 plans), role/permission seeds (5 roles, 28 permissions, matrix links); decimal money and credit defaults |
| `02_auth_rbac.php` | 11 | Registration creates user + workspace + owner membership; bcrypt hash; owner/member/viewer permission matrix; login throttle lock and clear; password-reset token hash + future expiry |
| `03_workflow_e2e.php` | 26 | Project → two scenes → totals; render request fails `provider_disabled` with credits released; PNG upload + approval; caption track + two valid cues; overlap rejected; SRT content format; SRT and manifest-JSON exports succeed; MP4 failed `unsupported_provider` at zero cost; manifest blocked without approved clips; approved clip blocks scene deletion |
| `04_quota_billing.php` | 16 | Free plan zero price and 10 starting credits; reserve/release ledger signs; oversized reservation rejected without mutation; three plans listed; checkout disabled; free-plan project cap enforced |
| `05_security.php` | 11 | HTML escaping; CSRF token 64-hex shape and verify/reject; AES-256-GCM round trip; validator rules; HTML/text upload rejected; PNG accepted; SQLi-safe search; password minimum policy |
| `06_provider_disabled.php` | 9 | `configured()=false`; `testConnection()` reason `not_configured`; `submit()` code `provider_disabled` with no fabricated URL; HMAC valid accepted / bad and empty rejected; MP4 export failure code; stored provider key never plaintext |

## Honest non-goals recorded as “not run” rather than faked

- Real AI video generation / MP4 output: no provider key in this environment;
  the disabled-driver path is asserted instead.
- Live payment transactions: `PAYMENT_DRIVER=disabled`; checkout-disabled state
  asserted, no fake invoice.
- Outbound SMTP: `MAIL_DRIVER=log`; reset token row and expiry asserted, delivery
  not performed.
- Provider webhook live payloads: HMAC verification unit cases covered; a real
  provider event stream requires credentials.
- Browser rendering, responsive breakpoints, keyboard/contrast and download
  permission UI: covered by `tests/MANUAL_TESTS.md`, not by the CLI runner.

## Notes for maintainers

- Each suite starts from a clean schema; registrations use unique emails via
  `unique_email()`, and the PNG fixture is generated once under `tests/fixtures/`.
- Failures that surfaced and were fixed during the run: nullable FK columns for
  `ON DELETE SET NULL`; placeholder/column count mismatches in job, clip and
  usage-event inserts; missing `ELSE NULL` in the throttle `IF()`; flattened
  config dot-lookups; autoloader missing in `scripts/migrate.php`.
- After changing SQL, rerun `php tests/run.php` before packaging; the bootstrap
  drops and rebuilds only `frameforge_test` and never touches the production DB.
