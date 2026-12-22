# 05 — Implementation Phases and Prioritized Backlog

## 5.1 Phases executed for this delivery

| Phase | Output in this tree | Status in `README.md` |
|---|---|---|
| 1 Discovery | `docs/01-scope.md`, `02-page-map.md`, `03-data-model.md`, `04-role-matrix.md` | done |
| 2 Foundation | `public/index.php` front controller, Core (DB/Router/View/Auth/CSRF/Response), config, schema, installer, RBAC, session | done; provider/DB runtime verified in tests where available |
| 3 Interface | Responsive public/app/admin layouts, forms, tables, empty/error/loading states, CSS design system, vanilla JS enhancements | done |
| 4 Core product | Projects, storyboard/scenes, jobs, clips, captions, exports; E2E happy/failure paths; credit reserve/settle | done; AI render = honest disabled/failure path; upload path fully working |
| 5 Integrations & jobs | Provider abstraction with disabled/connected states, encrypted key storage, webhook verification skeleton, `scripts/cron/queue_worker.php`, retry/backoff/idempotency | skeleton delivered; live provider blocked on credentials |
| 6 Commercial operations | Plans, quotas, usage events, credit balance, invoices view; checkout disabled state; no fake payments | delivered up to gateway boundary |
| 7 Quality | `tests/` PHP CLI suites, `php -l` on every file, manual UI checklist in `tests/MANUAL_TESTS.md` | executed; results in `tests/RESULTS.md` |
| 8 Release | README, install guide, `docs/06-runbook.md`, backup/restore checklist, `.htaccess`, version tag `v1.0.0-mvp` | done |
| 9 Future upgrades | Backlog below | backlog |

## 5.2 Prioritized backlog (value / effort / risk)

| # | Item | Value | Effort | Risk / dependency |
|---|---|---|---|---|
| 1 | Official video-provider connector (sandbox key, signed webhook, retries, metering) | Critical | M | External T&Cs, data/consent policy for likeness/voice |
| 2 | Hosted payment gateway (Stripe/PayPal), receipts, refund handling | High | M | PCI: use hosted checkout + webhooks only; never store cards |
| 3 | FFmpeg-free or server-permitted video stitch on host (if hosting allows binary) | High | L | Shared hosts often forbid binaries; document fallback |
| 4 | Email transport (SMTP), verification tokens, notification emails | High | S | Deliverability/spf/dkim setup |
| 5 | Scene templates, brand kit (logo/watermark), captions style presets | Medium | M | Brand assets storage rules |
| 6 | Team comments, activity feed, notifications center polish | Medium | S | — |
| 7 | SRT import/export, auto-translate captions via provider | Medium | M | Translation API terms |
| 8 | Public gallery toggle, SEO landing variants, OG images | Low–Medium | S | Moderation before public exposure |
| 9 | Usage dashboard charts, monthly invoices PDF | Low | S | Require `ext-gd`/pdf lib choices; keep stack-native |
| 10 | SSO/OAuth login, audit CSV export, SLA health page | Low | M | OAuth provider review; data minimization review |

## 5.3 Security review checklist before production go-live

- [ ] Independent review of `app/Services/VideoProvider.php` and any gateway client.
- [ ] HTTPS valid certificate; HSTS enabled after verification; secure cookies confirmed.
- [ ] Rotate `APP_KEY` and DB credentials; delete `install/` route locks; verify `storage/` unreachable via web.
- [ ] Backup schedule tested (database dump + `storage/private`); restore drill documented.
- [ ] Rate limits tuned; login/reset throttling confirmed with log review.
- [ ] Privacy policy / terms reviewed by owner; consent banners if required by applicable law.
