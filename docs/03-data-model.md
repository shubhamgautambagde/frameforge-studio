# 03 — Database Design (MySQL 8 / MariaDB 10.6+)

Conventions: InnoDB, `utf8mb4` / `utf8mb4_0900_ai_ci` (falls back to `utf8mb4_general_ci` on MariaDB), `UTC` `DATETIME(0)` columns `created_at/updated_at`, `BIGINT UNSIGNED AUTO_INCREMENT` keys, `DECIMAL(10,2)` for money, `VARCHAR(191)` unique strings (index-safe), soft deletes via `deleted_at` where listed. All writes go through PDO prepared statements; sort/column parameters are whitelisted in code.

## 3.1 Entity-relationship overview

```
workspaces 1───* users (via workspace_members)
   │ 1───* video_projects ──1───* storyboards 1───* scenes
   │                                    │
   │                                    └──< video_jobs >──1── clips
   │                                                              │
   │ projects 1───* caption_tracks 1───* caption_cues             │
   │ projects 1───* render_exports                                │
   │ plans 1───* subscriptions; usage_events; payment_transactions
roles *──* permissions (role_permissions); workspace_members → roles
audit_logs, notifications, webhook_events, job_queue, password_reset_tokens
```

## 3.2 Table dictionary (core product tables)

| Table | Key columns (beyond id, timestamps) | Statuses / invariants |
|---|---|---|
| `video_projects` | `workspace_id`, `owner_user_id`, `title`, `description`, `aspect_ratio` enum `16:9,9:16,1:1,4:3`, `status`, `visibility`, `total_duration_sec` | status: `draft,storyboard,rendering,review,approved,archived,exported`; owner = workspace member; `deleted_at` soft delete |
| `storyboards` | `project_id`, `version` int, `title`, `synopsis`, `narration_style`, `status`, `created_by` | unique `(project_id, version)`; one `active` row per project; old versions `superseded` |
| `scenes` | `project_id`, `storyboard_id`, `scene_no`, `title`, `prompt_text`, `visual_style`, `voiceover_text`, `caption_text`, `duration_sec`, `status` | status: `pending,queued,rendering,completed,failed,approved,rejected`; `scene_no` unique within storyboard; duration 2–600 s |
| `video_jobs` | `workspace_id`, `project_id`, `scene_id?`, `kind`, `provider`, `status`, `priority`, `credits_cost`, `minutes_cost`, `provider_job_id`, `error_code`, `error_message`, `attempts`, `requested_by`, `started_at`, `finished_at` | kind: `ai_text_video,ai_image_video,clip_upload,export`; status: `queued,running,succeeded,failed,cancelled`; unique active `(scene_id,kind)`; credits reserved in transaction |
| `clips` | `workspace_id`, `project_id`, `scene_id?`, `job_id?`, `title`, `storage_path`, `thumbnail_path`, `duration_sec`, `width`, `height`, `file_size`, `mime_type`, `status`, `review_status`, `reviewed_by`, `reviewed_at`, `review_note`, `source_kind` | source: `provider,upload`; status: `processing,ready,failed,archived`; review: `pending,approved,rejected`; file outside web root; random 40-char name |
| `caption_tracks` | `project_id`, `language` (BCP-47), `label`, `status`, `total_cues` | unique `(project_id, language)`; status `draft,finalized` |
| `caption_cues` | `caption_track_id`, `cue_no`, `start_ms`, `end_ms`, `text` | `end_ms > start_ms`; non-overlap enforced in service; cue_no ordered |
| `render_exports` | `workspace_id`, `project_id`, `requested_by`, `format`, `status`, `file_path`, `file_size`, `credits_cost`, `error_message`, `completed_at` | format `srt,manifest_json,manifest_zip,video_mp4(unsupported until provider)`; status `pending,processing,succeeded,failed` |

## 3.3 Shared tables

| Table | Purpose / key columns |
|---|---|
| `users` | `email` unique, `password_hash`, `full_name`, `status active/suspended`, `email_verified_at?`, `locale`, `timezone`, `last_login_at`, `deleted_at` |
| `workspaces` | `name`, `slug` unique, `owner_user_id`, `plan_id`, `currency` ISO code, `locale`, `timezone`, `status` |
| `workspace_members` | `workspace_id`, `user_id`, `role_id`; unique `(workspace_id,user_id)` |
| `roles` | `name`, `label`, `scope global/workspace` |
| `permissions` | `name` unique, `label`, `group` |
| `role_permissions` | `role_id`, `permission_id`, composite PK |
| `password_reset_tokens` | `user_id`, `token_hash`, `expires_at`, `used_at`; hash only |
| `sessions` | `user_id`, `workspace_id`, `ip_hash`, `user_agent`, `csrf_token_hash`, `expires_at`, `last_seen_at` |
| `settings` | `workspace_id NULL=global`, `key`, `value_json`, `updated_at`; unique `(workspace_id,key)` |
| `audit_logs` | `workspace_id`, `actor_user_id`, `action`, `entity_type`, `entity_id`, `detail_json`, `ip_hash`, `created_at`; indexed `(workspace_id,created_at)` |
| `notifications` | `user_id`, `type`, `title`, `body_json`, `read_at`, `created_at` |
| `plans` | `slug` unique, `name`, `price_monthly` `DECIMAL(10,2)`, `currency`, `render_credits_monthly`, `max_projects`, `max_scenes_per_project`, `max_upload_mb`, `features_json`, `status` |
| `subscriptions` | `workspace_id`, `plan_id`, `status`, `provider`, `provider_ref`, `current_period_start/end`, `cancel_at_period_end` |
| `usage_events` | `workspace_id`, `user_id`, `event_type`, `credits_delta`, `minutes_delta`, `ref_type`, `ref_id`, `created_at`; monthly rollups read from this table |
| `payment_transactions` | `workspace_id`, `subscription_id?`, `provider`, `provider_ref`, `amount`, `currency`, `status`, `kind`, `raw_payload_json`; unique `(provider,provider_ref)` |
| `webhook_events` | `provider`, `event_type`, `event_id` unique, `signature_verified`, `processed_at`, `payload_json` |
| `job_queue` | `queue`, `payload_json`, `status`, `attempts`, `run_after`, `locked_at`, `error`, `created_at`; indexes `(status,run_after)` |

## 3.4 Integrity and concurrency rules

- Every workspace-scoped query filters `workspace_id`; object checks (`Model::findOwned($id,$userId)`) reject cross-tenant IDs (IDOR defense).
- Credit reservation: `BEGIN; SELECT balance … FOR UPDATE; INSERT usage_events; UPDATE workspace credit snapshot; COMMIT;` failed job terminal state inserts negative `credits_delta` release; cancel reverses reservation.
- Unique constraints prevent duplicate active jobs, duplicate plan checkout refs and duplicate processed webhook event IDs.
- No `ENUM` assumption that blocks MySQL strict mode; columns use `VARCHAR(20)` with application whitelist checks (still indexed where filtered).
- Retention: soft-deleted users/projects anonymized after `settings.retention_days` by `scripts/cron/housekeeping.php`; private uploads unreferenced are swept; logs rotated at 20 MB per file.

## 3.5 Migration policy

- Clean install: `database/schema.sql`; incremental changes: ordered `database/migrations/NNN_description.sql` applied by `scripts/migrate.php` (records applied versions in `schema_migrations`).
- Rollback: migrations paired with `NNN_description_down.sql` where feasible; destructive changes never auto-roll back; backup before apply (see `docs/06-runbook.md`).
