# 04 — Role and Permission Matrix

Roles are seeded in `database/seeds/roles_permissions.sql`. Permission checks run server-side in middleware and service classes; UI hides buttons but never relies on that for security.

## 4.1 Roles

| Role | Scope | Membership |
|---|---|---|
| `platform_admin` | global | Installer-created first admin; invited admins only |
| `workspace_owner` | workspace | Creator of the workspace; one primary; transferable by owner |
| `workspace_admin` | workspace | Manages members, billing, project settings |
| `workspace_member` | workspace | Creates/edits projects, requests jobs, uploads clips |
| `workspace_viewer` | workspace | Read-only access, no downloads unless explicitly granted later |
| `guest` | public | Landing/pricing/FAQ/contact only; registration creates own workspace |

## 4.2 Permission matrix (● allowed, ○ none, dash not applicable)

| Permission | platform_admin | owner | admin | member | viewer | guest |
|---|---:|---:|---:|---:|---:|---:|
| `app:project:view` | ● all tenants | ● own WS | ● own WS | ● own WS | ● own WS | ○ |
| `app:project:create` | ○ | ● | ● | ● | ○ | ○ |
| `app:project:update` | ○ | ● | ● | ● own | ○ | ○ |
| `app:project:delete` | ○ | ● | ● | ○ | ○ | ○ |
| `app:storyboard:view` | ● | ● | ● | ● | ● | ○ |
| `app:storyboard:edit` | ○ | ● | ● | ● own scenes | ○ | ○ |
| `app:job:view` | ● all | ● | ● | ● own | ○ | ○ |
| `app:job:create` (request render, reserve credits) | ○ | ● | ● | ● | ○ | ○ |
| `app:job:cancel` | ○ | ● | ● | ● own | ○ | ○ |
| `app:clip:view` | ● all | ● | ● | ● | ● | ○ |
| `app:clip:create` (upload) | ○ | ● | ● | ● | ○ | ○ |
| `app:clip:review` (approve/reject) | ● all | ● | ● | ○ | ○ | ○ |
| `app:clip:download` | ● | ● | ● | ● own | ○ | ○ |
| `app:caption:view` | ● | ● | ● | ● | ● | ○ |
| `app:caption:edit` | ○ | ● | ● | ● own project | ○ | ○ |
| `app:export:view` | ● | ● | ● | ● | ○ | ○ |
| `app:export:create` | ○ | ● | ● | ● | ○ | ○ |
| `billing:manage` | ● | ● | ● | ○ | ○ | ○ |
| `member:manage` | ○ | ● | ● | ○ | ○ | ○ |
| `admin:view` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:user:manage` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:workspace:view` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:moderate:manage` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:job:manage` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:audit:view` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:plan:manage` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:settings:manage` | ● | ○ | ○ | ○ | ○ | ○ |
| `admin:webhook:view` | ● | ○ | ○ | ○ | ○ | ○ |

## 4.3 State transitions (records)

- **Project:** `draft → storyboard → rendering → review → approved → exported`; any active state → `archived` (admin/owner); delete only when no non-terminal jobs exist.
- **Scene:** `pending → queued → rendering → completed`; `completed → approved | rejected`; render failure → `failed` (retry → `queued`).
- **Job:** `queued → running → succeeded | failed`; `queued → cancelled`; `failed → queued` (retry, attempts++).
- **Clip:** `processing → ready → approved | rejected`; any non-approved → `archived`; provider failure → `failed` (no file).
- **Export:** `pending → processing → succeeded | failed`; expired/purged files regenerate on demand.
- **Subscription:** `trialing|active|past_due|canceled`; platform reconciliation only after verified webhook.

## 4.4 Authorization enforcement points

1. Middleware `RequireAuth`, `RequirePermission`, `RequireWorkspace` for page routes.
2. JSON endpoints call the same permission service before querying.
3. Service methods accept `$actor` and verify workspace membership / object ownership (no caller-supplied workspace ID trust).
4. Admin routes additionally log every access to `audit_logs` with action prefix `admin.`.
