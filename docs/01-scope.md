# 01 — Product Scope, Assumptions and Limitations

**Project:** FrameForge Studio (default brand name; configurable in admin → Settings)
**Stack:** Core PHP 8.3+ (plain, no framework), MySQL 8+ / MariaDB 10.6+, InnoDB / utf8mb4, semantic HTML5, native CSS3, vanilla ES6 JavaScript. No Laravel/Symfony/CodeIgniter/WordPress, no React/Vue/Angular, no Node/npm build chain, no Tailwind/Bootstrap.

## 1.1 Vision

A web workflow for short-video creators, marketing teams and training businesses:

1. Create a **project** and a **storyboard** with ordered **scenes** (visual prompt, voice-over text, captions, duration).
2. Request **render jobs** for scenes; review produced **clips** (approve / reject) in a **clip library**.
3. Compose **caption tracks**, then **export** the approved sequence in whatever format the host stack can produce (caption file, project manifest; rendered video files only when a connected provider renders them).

Monetization: monthly subscription **plans** (Free / Pro / Team) with server-enforced **render credits** and per-project/scene limits; optional hosted-checkout payment gateway that stays disabled until the owner configures credentials.

## 1.2 MVP functional scope (this delivery)

| Module | Delivered behavior |
|---|---|
| Storyboard & script editor | Projects → storyboard version → ordered scenes; prompt/voiceover/caption editing; reorder; duration totals |
| Scene & duration settings | Per-scene duration seconds, aspect ratio at project level, style/tone fields; totals computed server-side |
| Generation queue | `video_jobs` + `job_queue` records; reserve credits at request; settle/release on terminal state; retry/cancel; CLI worker |
| Clip library | Uploaded clips and provider-produced clips; private storage; thumbnails; filters, search, paging; review approve/reject |
| Project previews | Per-project scene list, clip status, approval progress, totals; JSON manifest export |
| Captions & exports | Caption tracks + cues; SRT export; ZIP manifest export; MP4 export gated on provider availability (honest disabled state) |
| Review & moderation | Workspace-level clip approval queue; platform admin moderation queue with audit trail |
| Accounts & teams | Registration/login, password reset token flow, profile, security/sessions, workspace members, roles |
| Admin area | Dashboard metrics, users/workspaces, moderation, jobs, audit log, plans & entitlements, provider settings |
| Billing / credits | Plans, usage events, credit balances, server-side quota enforcement; gateway disabled-state UI; no fake transactions |

## 1.3 Explicit non-goals / known limitations

- **No real AI video rendering in this environment.** Actual generation requires an owner-configured external HTTPS media API (see `app/Services/VideoProvider.php`). When no provider key is configured, render jobs transition to `failed` with code `provider_disabled` and reserved credits are released. The UI never shows a fabricated "rendered" result.
- **No FFmpeg / video compositing.** The app stores and serves files; it does not transcode or stitch MP4s. Video-file exports are marked unsupported until a provider supplies final media.
- **No SMTP mailer in MVP.** Password-reset and email-verification tokens are generated and logged to `storage/logs` under the `mail=log` driver; configure a real mail transport before production.
- **Payment gateways are integration stubs with safe disabled states.** No card data is stored; no transaction succeeds without configured, verified provider credentials and webhook signature verification.
- Multi-tenancy supports workspaces (owner/admin/member/viewer); single-workspace users are the default on free plan.

## 1.4 Assumptions

- Host runs PHP 8.3+ with PDO MySQL, cURL, OpenSSL, mbstring, fileinfo, JSON, GD (extension detection enforced by the installer).
- Document root points at `public/`; `app/`, `config/`, `storage/`, `database/` live outside web root (shared-host equivalent documented in README).
- Fictional seed data only; no live credentials, no real personal data.
- Timezone stored as UTC; display timezone configured per workspace/user.

## 1.5 Expansion path (backlog, prioritized)

1. Connect one official video-provider API with sandbox tests and signed webhooks.
2. Hosted checkout (Stripe/PayPal) with idempotent webhook settlement and receipts.
3. Scheduled worker on cron-capable hosts; retry/backoff and provider usage metering.
4. Template gallery, stock-media picker, team comment threads, SRT import/auto-translation.
5. OAuth social login, email verification flow, audit export.
