# Manual Acceptance Checklist

Covers the product-specific cases in brief §12 that cannot be fully exercised
from the CLI suite (UI flows, cross-tenant negatives, responsive rendering,
download authorization, browser security). Run after a clean install against a
disposable database; do not use real customer data.

Environment assumed: local install, two workspaces `A` (owner: `ownerA@example.test`)
and `B` (owner: `ownerB@example.test`), passwords matching the installer policy.
CLI results are recorded in `tests/RESULTS.md`.

## A. Installation and guest behavior

| # | Case | Steps | Expected |
|---|---|---|---|
| A1 | Clean install wizard | Remove `storage/installed.lock`, visit `/install/` | Requirements table marks PHP/extensions/storage writable before asking for DB details; no existing DB dropped |
| A2 | Install lock | Submit valid DB/admin form; reload `/install/` | Wizard refuses with “already installed”; `config/env.php` chmod 0640; `storage/installed.lock` exists |
| A3 | Post-hardening | Delete `install/` directory; request `/install/` | 404; no setup surface remains |
| A4 | Guest routes | Browse `/`, `/pricing`, `/features`, `/faq`, `/login`, `/register` | Public pages render; `/dashboard`, `/projects`, `/billing` redirect to `/login` |
| A5 | Login/logout/reset | Register → log out → “Forgot password” submit own email; open link from `storage/logs/mail.log`, set new password; log in; log out | Session rotates on login; old session id invalid; reset link valid once, expired after TTL; logout clears session row |
| A6 | Throttle | Enter wrong password 5× for one email; then correct password until window passes | 6th+ attempt shows generic locked message; success path clears counter |

## B. Project, storyboard and scene limits

| # | Case | Steps | Expected |
|---|---|---|---|
| B1 | Scene duration validation | Open `/projects/{id}/storyboard`; enter 1 s and 900 s; save | Server rejects outside 2–600 s with field error; valid 5–60 s saves |
| B2 | Project cap (Free plan) | Free workspace creates 3 projects; attempt a 4th | Blocked with plan-limit message; quota badge shows used/max |
| B3 | Scene cap | Add scenes up to the plan cap (default 20/project) | Next add blocked; dashboard totals reflect scene count and total seconds |
| B4 | Invalid inputs | Title blank, aspect ratio outside allow-list, non-numeric duration | Form re-renders with inline errors; no DB row created; no raw exception |
| B5 | Archive/delete recovery | Archive a project; open trash/archive view; restore | Status transitions persisted; totals recomputed; deleted rows soft-deleted |
| B6 | Duplicate submission | Double-click save on a project form (slow network) | Only one row/audit entry; CSRF rejects repeated stale token after reload |

## C. Renders, credits and honest failure states

| # | Case | Steps | Expected |
|---|---|---|---|
| C1 | Render reserve | Workspace with ≥5 credits; request AI render on a queued scene | `usage_events` shows a `render.reserve` −5 row; balance drops; job `queued`, scene `queued`, project `rendering` |
| C2 | Provider-disabled failure | With `PROVIDER_DRIVER=disabled`, process the job (open job or run worker) | Job `failed` with `error_code=provider_disabled`; scene `failed`; balance restored via `render.release`; UI explains how to connect a provider; no fake video URL/MP4 appears |
| C3 | Retry honesty | Click Retry on the failed job | New reserve attempt fails or releases again; no provider artifact invented; error remains `provider_disabled` |
| C4 | Insufficient credits | Workspace balance 0; request render | Blocked before queue with `insufficient_credits`; balance unchanged; no job row |
| C5 | Settle on success | When a real provider key exists, submit and complete a job | `render.charge` ledger row; credits not refunded; succeeded job references provider id (only possible with configured provider; otherwise marked not applicable) |
| C6 | Queue ordering/pagination | Create >20 jobs; open `/jobs` | Pagination works; newest first; queued/running/succeeded/failed filters show correct counts |

## D. Clip library, uploads and reviews

| # | Case | Steps | Expected |
|---|---|---|---|
| D1 | Valid upload | Upload `tests/fixtures/test-clip.png` (or short MP4/WebM) to a scene | Row in `/clips`; file under `storage/private/uploads/clips/` with random name; file extension preserved; no URL under public assets |
| D2 | Rejected uploads | Upload `.html`, `.svg`, a renamed `.txt`, and a file over the plan size cap | Rejected with specific `invalid_mime`/`invalid_extension`/`file_too_large` code; no row/file stored; SVG/HTML never executed |
| D3 | Preview completed clip | Approve a clip; open project `/show` and clip detail | Existing image renders preview; missing/binary rows show a guarded empty state; `<img>` uses escaped attributes |
| D4 | Review workflow | Member uploads; owner approves and rejects another; check notifications | Clip statuses `approved`/`rejected`; scene status follows decision; uploader receives a notification; moderation queue lists pending items for platform admin |
| D5 | Locked deletion | Attempt to delete a scene with an approved clip | Blocked with explanation; pending-only scenes soft-delete; totals refresh |
| D6 | Download authorization | Open a clip/export file URL while logged out, and from workspace `B` knowing an `A` record id | 403/404; no cross-tenant file read; direct storage URLs return 403 (Apache/Nginx rule) |

## E. Captions and exports

| # | Case | Steps | Expected |
|---|---|---|---|
| E1 | Cue validation | Add cues 0–2000 ms and 2500–4000 ms (overlap); reorder out of sequence | Overlap rejected; contiguous ordered cues saved; `total_cues` matches |
| E2 | SRT export | Export `srt` on a project with a track and cues | Downloaded `.srt` uses `HH:MM:SS,mmm --> HH:MM:SS,mmm`; credit cost 1 reserved then settled |
| E3 | Manifest without clips | Create a project with no approved clips; export `manifest_json` | Blocked `no_approved_clips`; no credit charged |
| E4 | Manifest JSON/ZIP | After approving a clip, export JSON and ZIP | Manifest lists scenes, clips, cues and credits; ZIP contains manifest + SRT when available; missing `zip` extension yields a clear JSON-only message |
| E5 | MP4 honesty | Request `video_mp4` export without a provider | Row `failed`, `error_code=unsupported_provider`, `credits_cost=0`; message names the provider setup path; no file generated |
| E6 | Export history/permission | Owner exports; member/viewer opens the export list and a foreign export id | Per-tenant list only; foreign id returns 403/404; export row records requester and file size |

## F. Billing, plans and RBAC

| # | Case | Steps | Expected |
|---|---|---|---|
| F1 | Plan page | Guest view `/pricing` | Free/Pro/Team cards show prices, credits and limits; no fake checkout button enabled when `PAYMENT_DRIVER=disabled` |
| F2 | Usage history | Workspace `/billing` after renders/exports | Ledger rows with types, deltas and timestamps; balance math consistent (sum = current balance) |
| F3 | Role matrix | Login as viewer, member, admin, owner; attempt project create, clip review, member invite, plan change | Matrix from `docs/04-role-matrix.md` enforced server-side; forbidden pages return 403, not just hidden buttons |
| F4 | Cross-tenant negatives | From `B`, manually open URLs `/projects/{A-id}`, `/jobs/{A-id}`, `/clips/{A-id}`, `/exports/{A-id}`, `/captions` edit POSTs | 403/404 for every record; audit log records the denied attempt; no data leak in responses |
| F5 | Platform admin boundary | Non-admin visits `/admin/*`; platform admin opens `/admin/users`, `/admin/moderation`, `/admin/jobs`, `/admin/audit`, `/admin/plans`, `/admin/settings`, `/admin/webhooks` | 403 outside admin; admin pages list tenant-isolated aggregate data; secret provider key masked; audit rows contain no password/key material |
| F6 | Webhook negative | POST `/webhooks/openai-compatible` with bad/empty signature and with a valid HMAC using the configured secret | Bad signature rejected and logged unverified; valid signature processed; timestamp/freshness window enforced |
| F7 | Payment disabled state | Inspect upgrade button behavior with `PAYMENT_DRIVER=disabled` | Shows “checkout unavailable / contact owner”; no transaction row, no fake success redirect |

## G. Browser security checks

| # | Case | Steps | Expected |
|---|---|---|---|
| G1 | CSRF | Disable JS, submit a project POST without token; repeat with stale token | 400/403 rejection; valid token required; webhook route exempt but signature-protected |
| G2 | Stored XSS | Set project title / scene prompt / clip note to `<img src=x onerror=alert(1)>`; reload pages | Rendered as escaped text; no script execution; CSP header present |
| G3 | Reflected XSS | Put payload in search/query parameters and error messages | Output encoded; DOM sinks (`innerHTML` with untrusted data) not used; review `public/assets/js/app.js` data-attribute handlers |
| G4 | SQL injection | Search box and sort parameters with `' OR 1=1 --`, `UNION SELECT`, backticks | Prepared statements; generic empty/error result; no schema dump; CLI suite covers search safety |
| G5 | Path traversal / unsafe archives | Filenames containing `../`, `..\`, ZIP with absolute/traversal entries | Names randomized; traversal rejected; ZIP build guards entries; no file outside `storage/private` |
| G6 | Security headers | `curl -I https://host/` and on an app page | `X-Content-Type-Options`, `X-Frame-Options`, CSP, `Referrer-Policy`; private pages noindex-able and auth-gated |
| G7 | Session cookie | Inspect cookie | HttpOnly, SameSite=Lax; Secure when HTTPS; idle expiry forces re-login; “revoke other sessions” terminates rows |

## H. Responsive, accessibility and content

| # | Case | Steps | Expected |
|---|---|---|---|
| H1 | 375 px phone | Test sidebar nav, tables, forms, storyboard editor, job list, billing cards | Sidebar collapses/toggles; no horizontal scroll; tap targets usable; primary actions reachable |
| H2 | 768 px tablet | Dashboard, clips grid, admin tables | Layout adapts; filters usable; empty states clear |
| H3 | 1440 px desktop | All sections | Max readable width, sidebar stable, data tables scannable; badges/status legible |
| H4 | Keyboard | Tab through login, project form, editor, review actions; Enter/Space on buttons | Focus styles visible; labels associated with inputs; no trap; destructive actions carry confirm |
| H5 | Empty/error states | New workspace dashboard; failed job; missing clip; 404/403/405/500 pages | Helpful copy and next action; no broken layout; generic production error without trace |
| H6 | SEO basics | View source on public pages | Unique title/description/OG tags; robots-disallowed on `/dashboard`; app routes never indexed |

## I. Operations and recovery

| # | Case | Steps | Expected |
|---|---|---|---|
| I1 | CLI test suite | `php tests/run.php` | All files pass; summary recorded in `tests/RESULTS.md` |
| I2 | Lint sweep | `find . -name '*.php' -exec php -l {} \;` | No syntax errors |
| I3 | Backup restore | §7.1 dump + file snapshot; restore to scratch DB | Login, projects, clips metadata and exports readable; `migrate.php` clean |
| I4 | Cron behavior | Run both cron scripts manually; then simulate cron schedule | Worker logs per-run lines; housekeeping trims expired sessions; monthly grant creates ledger rows |
| I5 | Production logs | Tail `storage/logs/error.log`, `mail.log`, worker log | No passwords, API keys, or full token values; errors include actionable context |
| I6 | Uninstall/privacy | Use account deletion; inspect user row and audit trail | Account marked closed/anonymized; sessions revoked; retention consistent with policy text |

## Sign-off

- [ ] All A–I cases executed on the deployment host (not only the development VM).
- [ ] Failures listed with reproduction steps in `tests/RESULTS.md` or the issue tracker.
- [ ] Installer removed, backups verified, cron verified before announcing production.
