# 02 — Page Map, Menus and Route Contract

Routes are defined in `routes/web.php` (HTML pages) and `routes/api.php` (JSON/Fetch endpoints). Every state-changing request requires a valid CSRF token; every record action enforces workspace/owner permission server-side.

## 2.1 Public pages (guest allowed; `noindex` not required)

| Method | Path | Auth | Permission | Purpose / main inputs | Response / failure |
|---|---|---|---|---|---|
| GET | `/` | guest | — | Landing: value prop, features, CTA, public stats from real DB | 200 HTML; DB error → graceful notice |
| GET | `/features` | guest | — | Feature overview matching delivered modules | 200 |
| GET | `/pricing` | guest | — | Plan cards read from `plans` table; non-purchaser disabled checkout | 200; empty state if no plans seeded |
| GET | `/faq` | guest | — | FAQ accordion (vanilla JS) | 200 |
| GET | `/contact` | guest | — | Contact form → stored to `notifications`/message log; mail=log driver | 200; invalid input → 422 field errors |
| GET | `/privacy` | guest | — | Marked placeholder for owner review | 200 |
| GET | `/terms` | guest | — | Marked placeholder for owner review | 200 |
| GET | `/robots.txt` | guest | — | Allow public, disallow `/app`, `/admin`, `/login`… | text/plain |
| GET | `/sitemap.xml` | guest | — | Public URLs only | XML |

## 2.2 Account pages (auth middleware)

| Method | Path | Auth | Permission | Inputs | Failure codes |
|---|---|---|---|---|---|
| GET/POST | `/register` | guest | — | name, email, password (policy-checked), workspace name optional | 422 validation; 409 email taken; 429 rate limited |
| GET/POST | `/login` | guest | — | email, password, remember omitted | 401 generic error; 429; 200 + session rotation |
| POST | `/logout` | any | — | CSRF | redirect; 403 bad token |
| GET/POST | `/password/forgot` | guest | — | email | 422; token row created; 429 |
| GET/POST | `/password/reset/{token}` | guest | — | new password policy | 404 expired/invalid token; 422 |
| GET/POST | `/settings/profile` | auth | self | name, locale, timezone, email preference | 422 |
| GET/POST | `/settings/security` | auth | self | current + new password; session list; revoke one | 401 wrong current; 403 others' session |
| POST | `/account/delete` | auth | self + password confirm | — | 401; soft-delete + anonymize; 200 |
| GET | `/notifications` | auth | self | paged list; mark-read POST | 404 other user's |

## 2.3 Application (workspace auth; permission prefix `app:`)

| Method | Path | Permission | Purpose | Key inputs / failures |
|---|---|---|---|---|
| GET | `/dashboard` | app:view | Real metrics: projects, scenes, ready clips, pending jobs, credits balance, recent activity | empty state when no data |
| GET | `/projects` | app:project:view | Paged project list, filter status, search title | 403 cross-workspace |
| GET | `/projects/create` | app:project:create | Form | 403 over plan project cap |
| POST | `/projects` | app:project:create | title, description, aspect_ratio | 422; 402 quota |
| GET | `/projects/{id}` | app:project:view | Detail: scenes, clips, captions, exports, progress bars | 404/403 |
| GET | `/projects/{id}/edit` | app:project:update | Form prefilled | 403 |
| POST | `/projects/{id}` | app:project:update | update fields | 422; 403 |
| POST | `/projects/{id}/archive` | app:project:update | soft archive | 403 |
| DELETE | `/projects/{id}` | app:project:delete | owner/admin only; confirm dialog | 403; 409 used-by-job |
| GET | `/projects/{id}/storyboard` | app:storyboard:view | Script editor: scenes table, prompts, voiceover, durations | 403 |
| POST | `/projects/{id}/scenes` | app:storyboard:edit | add scene: title, prompt, voiceover, caption, duration | 422 duration limits; 403 |
| POST | `/scenes/{id}` | app:storyboard:edit | update scene | 422; 403 |
| POST | `/scenes/{id}/reorder` | app:storyboard:edit | ordered scene_no payload | 422 bad order; 403 |
| DELETE | `/scenes/{id}` | app:storyboard:edit | remove scene (blocks if rendered approved clip) | 409; 403 |
| GET | `/jobs` | app:job:view | Queue: status filter, paging, retry/cancel buttons | 403 |
| POST | `/jobs` | app:job:create | scene_id, kind; reserves credits atomically | 402 insufficient credits; 422; 403 |
| POST | `/jobs/{id}/retry` | app:job:create | requeue failed job | 409 not failed; 403 |
| POST | `/jobs/{id}/cancel` | app:job:cancel | cancel queued job, release credits | 409; 403 |
| GET | `/clips` | app:clip:view | Library: filter status/approval/search, paging | 403 |
| GET | `/clips/{id}` | app:clip:view | Player/detail: metadata, history, captions | 404/403 |
| GET | `/clips/{id}/download` | app:clip:download | Private streamed file with ownership check | 403; 404 missing file |
| POST | `/clips/{id}/review` | app:clip:review | approve/reject + note; actor recorded | 403; 409 final state |
| POST | `/clips/upload` | app:clip:create | multipart file; size/MIME/extension validated; random name | 413; 415; 422; 403 |
| GET | `/projects/{id}/captions` | app:caption:view | Tracks + cue editor | 403 |
| POST | `/projects/{id}/captions/tracks` | app:caption:edit | language, label | 422; 403 |
| POST | `/caption-cues/{trackId}` | app:caption:edit | cues ordered: start_ms, end_ms, text; monotonic validation | 422 overlap; 403 |
| GET | `/projects/{id}/export` | app:export:view | Export status list; format choices | 403 |
| POST | `/exports` | app:export:create | project_id, format(srt|manifest_json|manifest_zip); requires approved clips | 422 missing approvals; 402 credits; 403 |
| GET | `/exports/{id}/download` | app:export:download | Stream generated file; quota/ownership checked | 403; 404 |
| GET | `/billing/plans` | auth | Plan comparison, current plan, usage meter | 200 |
| GET/POST | `/billing/portal` | billing:manage | Checkout disabled state when no gateway; list invoices | 503 provider disabled (honest) |

## 2.4 Admin area (`admin:` permission; `noindex`; strict IP-free audit)

| Method | Path | Permission | Purpose |
|---|---|---|---|
| GET | `/admin/dashboard` | admin:view | Totals, active jobs, failures, usage, credit sales (placeholders zero when disabled) |
| GET | `/admin/users` | admin:user:view | Search, filter; activate/suspend; reset password |
| POST | `/admin/users/{id}/status` | admin:user:manage | confirm dialog; audit logged |
| GET | `/admin/workspaces` | admin:workspace:view | Plans, member counts, usage |
| GET | `/admin/moderation` | admin:moderate:view | Rejected/pending clips across workspaces; evidence detail |
| POST | `/admin/moderation/{clipId}` | admin:moderate:manage | force approve/reject/remove; audit |
| GET | `/admin/jobs` | admin:job:view | System queue, failures, provider health snapshot |
| POST | `/admin/jobs/{id}/retry` | admin:job:manage | Operator retry |
| GET | `/admin/audit` | admin:audit:view | Filter by actor/action/date; no raw secrets |
| GET/POST | `/admin/plans` | admin:plan:manage | CRUD plans; prices DECIMAL + currency; never client-sent totals |
| GET/POST | `/admin/settings` | admin:settings:manage | Branding, provider keys (write-only, encrypted), quota defaults, mail driver |
| GET | `/admin/webhooks` | admin:webhook:view | Received events, verification status, replay safety status |

## 2.5 Navigation

- Public header: Home, Features, Pricing, FAQ, Contact; right: Log in / Sign up.
- App sidebar (role-aware): Dashboard, Projects, Clips, Jobs, Captions, Exports, Billing; Settings (profile/security); admin items only for `platform_admin`.
- Mobile: hamburger toggle, bottom-safe touch targets ≥ 44 px; tested widths 375 / 768 / 1440.

## 2.6 Error convention

HTML: friendly page with code-specific message; JSON (Fetch): `{ "ok": false, "error": { "code": "...", "message": "...", "fields": {name: msg} } }`, HTTP status 400/401/403/404/409/413/415/422/429/500/503. Never leak stack traces in production (`APP_DEBUG=false`).
