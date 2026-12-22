-- =====================================================================
-- FrameForge Studio — clean-install schema (MySQL 8 / MariaDB 10.6+)
-- Engine InnoDB, utf8mb4. UTC DATETIME timestamps; DECIMAL money.
-- Import order: this file first, then files in database/migrations/.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- Identity & access -----------------------------------------

CREATE TABLE IF NOT EXISTS users (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email              VARCHAR(191) NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,
  full_name         VARCHAR(120) NOT NULL,
  status             VARCHAR(20) NOT NULL DEFAULT 'active',          -- active | suspended | closed
  is_admin           TINYINT(1) NOT NULL DEFAULT 0,
  email_verified_at  DATETIME NULL,
  locale             VARCHAR(10) NOT NULL DEFAULT 'en',
  timezone           VARCHAR(64) NOT NULL DEFAULT 'UTC',
  primary_workspace_id BIGINT UNSIGNED NULL,
  last_login_at      DATETIME NULL,
  created_at         DATETIME NOT NULL,
  updated_at         DATETIME NOT NULL,
  deleted_at         DATETIME NULL,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_status (status),
  KEY idx_users_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS workspaces (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name               VARCHAR(120) NOT NULL,
  slug               VARCHAR(160) NOT NULL,
  owner_user_id      BIGINT UNSIGNED NULL,
  plan_id            BIGINT UNSIGNED NULL,
  currency           VARCHAR(3) NOT NULL DEFAULT 'INR',
  locale             VARCHAR(10) NOT NULL DEFAULT 'en',
  timezone           VARCHAR(64) NOT NULL DEFAULT 'UTC',
  status             VARCHAR(20) NOT NULL DEFAULT 'active',          -- active | suspended | closed
  credits_balance    INT NOT NULL DEFAULT 0,
  created_at         DATETIME NOT NULL,
  updated_at         DATETIME NOT NULL,
  UNIQUE KEY uq_workspaces_slug (slug),
  KEY idx_workspaces_owner (owner_user_id),
  KEY idx_workspaces_plan (plan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS roles (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(60) NOT NULL,
  label       VARCHAR(120) NOT NULL,
  scope       VARCHAR(20) NOT NULL DEFAULT 'workspace',           -- global | workspace
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(80) NOT NULL,
  label      VARCHAR(160) NOT NULL,
  perm_group VARCHAR(40) NOT NULL DEFAULT 'app',
  UNIQUE KEY uq_permissions_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id       BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  KEY idx_rp_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS workspace_members (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id  BIGINT UNSIGNED NOT NULL,
  user_id       BIGINT UNSIGNED NOT NULL,
  role_id       BIGINT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_member_workspace_user (workspace_id, user_id),
  KEY idx_member_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NOT NULL,
  token_hash VARCHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reset_token_hash (token_hash),
  KEY idx_reset_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS sessions (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          BIGINT UNSIGNED NOT NULL,
  workspace_id     BIGINT UNSIGNED NULL,
  ip_hash          VARCHAR(64) NOT NULL,
  user_agent       VARCHAR(255) NOT NULL DEFAULT '',
  csrf_token_hash  VARCHAR(64) NOT NULL,
  expires_at       DATETIME NOT NULL,
  last_seen_at     DATETIME NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_sessions_user (user_id),
  KEY idx_sessions_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS auth_throttles (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email_hash   VARCHAR(64) NOT NULL,
  ip_hash      VARCHAR(64) NOT NULL,
  attempts     INT NOT NULL DEFAULT 1,
  window_start DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  locked_until DATETIME NULL,
  UNIQUE KEY uq_throttle_email (email_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- Platform configuration & audit ----------------------------

CREATE TABLE IF NOT EXISTS settings (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id BIGINT UNSIGNED NULL,
  `key`        VARCHAR(80) NOT NULL,
  value_json   LONGTEXT NULL,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_settings_scope_key (workspace_id, `key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id   BIGINT UNSIGNED NULL,
  actor_user_id  BIGINT UNSIGNED NULL,
  action         VARCHAR(80) NOT NULL,
  entity_type    VARCHAR(60) NOT NULL DEFAULT '',
  entity_id      BIGINT UNSIGNED NULL,
  detail_json    LONGTEXT NULL,
  ip_hash        VARCHAR(64) NOT NULL DEFAULT '',
  created_at     DATETIME NOT NULL,
  KEY idx_audit_ws_time (workspace_id, created_at),
  KEY idx_audit_actor (actor_user_id),
  KEY idx_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NOT NULL,
  type       VARCHAR(40) NOT NULL,
  title      VARCHAR(160) NOT NULL,
  body_json LONGTEXT NULL,
  read_at    DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY idx_notif_user_unread (user_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- Monetization ------------------------------------------------

CREATE TABLE IF NOT EXISTS plans (
  id                     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug                   VARCHAR(60) NOT NULL,
  name                   VARCHAR(120) NOT NULL,
  price_monthly          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency               VARCHAR(3) NOT NULL DEFAULT 'INR',
  render_credits_monthly INT NOT NULL DEFAULT 10,
  max_projects           INT NOT NULL DEFAULT 3,
  max_scenes_per_project INT NOT NULL DEFAULT 20,
  max_upload_mb          INT NOT NULL DEFAULT 10,
  features_json          LONGTEXT NULL,
  status                 VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_plans_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
  id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id         BIGINT UNSIGNED NOT NULL,
  plan_id              BIGINT UNSIGNED NULL,
  status               VARCHAR(20) NOT NULL DEFAULT 'trialing',  -- trialing|active|past_due|canceled
  provider             VARCHAR(40) NOT NULL DEFAULT 'none',
  provider_ref         VARCHAR(191) NULL,
  current_period_start DATETIME NULL,
  current_period_end   DATETIME NULL,
  cancel_at_period_end TINYINT(1) NOT NULL DEFAULT 0,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_sub_ws (workspace_id),
  KEY idx_sub_provider (provider, provider_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS usage_events (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id  BIGINT UNSIGNED NOT NULL,
  user_id       BIGINT UNSIGNED NULL,
  event_type    VARCHAR(60) NOT NULL,
  credits_delta INT NOT NULL DEFAULT 0,
  minutes_delta INT NOT NULL DEFAULT 0,
  ref_type      VARCHAR(40) NULL,
  ref_id        BIGINT UNSIGNED NULL,
  created_at    DATETIME NOT NULL,
  KEY idx_usage_ws_time (workspace_id, created_at),
  KEY idx_usage_ref (ref_type, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id     BIGINT UNSIGNED NOT NULL,
  subscription_id  BIGINT UNSIGNED NULL,
  provider         VARCHAR(40) NOT NULL,
  provider_ref     VARCHAR(191) NULL,
  amount           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency         VARCHAR(3) NOT NULL DEFAULT 'INR',
  status           VARCHAR(20) NOT NULL DEFAULT 'pending',  -- pending|succeeded|failed|refunded
  kind             VARCHAR(40) NOT NULL DEFAULT 'invoice',
  raw_payload_json LONGTEXT NULL,
  created_at       DATETIME NOT NULL,
  settled_at       DATETIME NULL,
  UNIQUE KEY uq_tx_provider_ref (provider, provider_ref),
  KEY idx_tx_ws (workspace_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS webhook_events (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider            VARCHAR(40) NOT NULL,
  event_type          VARCHAR(80) NOT NULL,
  event_id            VARCHAR(191) NOT NULL,
  signature_verified  TINYINT(1) NOT NULL DEFAULT 0,
  processed_at        DATETIME NULL,
  payload_json        LONGTEXT NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_webhook_event (provider, event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS job_queue (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  queue        VARCHAR(40) NOT NULL DEFAULT 'default',
  payload_json LONGTEXT NOT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'pending',   -- pending|running|succeeded|failed|cancelled
  priority     INT NOT NULL DEFAULT 5,
  attempts     INT NOT NULL DEFAULT 0,
  run_after    DATETIME NOT NULL,
  locked_at    DATETIME NULL,
  error        VARCHAR(255) NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  KEY idx_queue_status (status, run_after, queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- Product core -----------------------------------------------

CREATE TABLE IF NOT EXISTS video_projects (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id       BIGINT UNSIGNED NOT NULL,
  owner_user_id      BIGINT UNSIGNED NULL,
  title              VARCHAR(160) NOT NULL,
  description        TEXT NULL,
  aspect_ratio       VARCHAR(10) NOT NULL DEFAULT '16:9',
  status             VARCHAR(20) NOT NULL DEFAULT 'draft',
  visibility         VARCHAR(20) NOT NULL DEFAULT 'team',
  total_scenes       INT NOT NULL DEFAULT 0,
  total_duration_sec INT NOT NULL DEFAULT 0,
  created_at         DATETIME NOT NULL,
  updated_at         DATETIME NOT NULL,
  deleted_at         DATETIME NULL,
  KEY idx_proj_ws (workspace_id, status, updated_at),
  KEY idx_proj_owner (owner_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS storyboards (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id     BIGINT UNSIGNED NOT NULL,
  version        INT NOT NULL DEFAULT 1,
  title          VARCHAR(160) NOT NULL,
  synopsis       TEXT NULL,
  narration_style VARCHAR(40) NOT NULL DEFAULT 'neutral',
  status         VARCHAR(20) NOT NULL DEFAULT 'active',      -- active|superseded|archived
  created_by     BIGINT UNSIGNED NULL,
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NOT NULL,
  UNIQUE KEY uq_board_project_version (project_id, version),
  KEY idx_board_project (project_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS scenes (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id     BIGINT UNSIGNED NOT NULL,
  storyboard_id  BIGINT UNSIGNED NOT NULL,
  scene_no       INT NOT NULL DEFAULT 1,
  title          VARCHAR(160) NOT NULL,
  prompt_text    TEXT NULL,
  visual_style   VARCHAR(80) NULL,
  voiceover_text TEXT NULL,
  caption_text   TEXT NULL,
  duration_sec   INT NOT NULL DEFAULT 5,
  status         VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NOT NULL,
  deleted_at     DATETIME NULL,
  KEY idx_scene_project (project_id, scene_no),
  KEY idx_scene_board (storyboard_id, scene_no),
  KEY idx_scene_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS video_jobs (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id   BIGINT UNSIGNED NOT NULL,
  project_id     BIGINT UNSIGNED NOT NULL,
  scene_id       BIGINT UNSIGNED NULL,
  kind           VARCHAR(30) NOT NULL DEFAULT 'ai_text_video',
  provider       VARCHAR(40) NOT NULL DEFAULT 'disabled',
  status         VARCHAR(20) NOT NULL DEFAULT 'queued',
  priority       INT NOT NULL DEFAULT 5,
  credits_cost   INT NOT NULL DEFAULT 0,
  minutes_cost   INT NOT NULL DEFAULT 0,
  provider_job_id VARCHAR(191) NULL,
  error_code     VARCHAR(60) NULL,
  error_message  VARCHAR(500) NULL,
  attempts       INT NOT NULL DEFAULT 0,
  requested_by   BIGINT UNSIGNED NULL,
  started_at     DATETIME NULL,
  finished_at    DATETIME NULL,
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NOT NULL,
  KEY idx_job_ws_status (workspace_id, status, created_at),
  KEY idx_job_scene (scene_id, status),
  KEY idx_job_provider (provider, provider_job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS clips (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id   BIGINT UNSIGNED NOT NULL,
  project_id     BIGINT UNSIGNED NULL,
  scene_id       BIGINT UNSIGNED NULL,
  job_id         BIGINT UNSIGNED NULL,
  title          VARCHAR(160) NOT NULL,
  storage_path   VARCHAR(255) NOT NULL,
  thumbnail_path VARCHAR(255) NULL,
  duration_sec   INT NULL,
  width          INT NULL,
  height         INT NULL,
  file_size      INT NULL,
  mime_type      VARCHAR(80) NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'ready',
  review_status  VARCHAR(20) NOT NULL DEFAULT 'pending',
  reviewed_by    BIGINT UNSIGNED NULL,
  reviewed_at    DATETIME NULL,
  review_note    VARCHAR(500) NULL,
  source_kind    VARCHAR(20) NOT NULL DEFAULT 'upload',      -- provider|upload
  metadata_json  LONGTEXT NULL,
  created_by     BIGINT UNSIGNED NULL,
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NOT NULL,
  deleted_at     DATETIME NULL,
  KEY idx_clip_ws (workspace_id, status, review_status, created_at),
  KEY idx_clip_project (project_id),
  KEY idx_clip_scene (scene_id),
  KEY idx_clip_review (review_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS caption_tracks (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id   BIGINT UNSIGNED NOT NULL,
  language     VARCHAR(10) NOT NULL DEFAULT 'en',
  label        VARCHAR(120) NOT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'draft',
  total_cues   INT NOT NULL DEFAULT 0,
  created_by   BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  UNIQUE KEY uq_track_project_lang (project_id, language)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS caption_cues (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  caption_track_id  BIGINT UNSIGNED NOT NULL,
  cue_no            INT NOT NULL,
  start_ms          INT NOT NULL,
  end_ms            INT NOT NULL,
  text              TEXT NOT NULL,
  created_at        DATETIME NOT NULL,
  updated_at        DATETIME NOT NULL,
  KEY idx_cue_track (caption_track_id, start_ms)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS render_exports (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  workspace_id  BIGINT UNSIGNED NOT NULL,
  project_id    BIGINT UNSIGNED NOT NULL,
  requested_by  BIGINT UNSIGNED NOT NULL,
  format        VARCHAR(20) NOT NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'pending',
  file_path     VARCHAR(255) NULL,
  file_size     INT NULL,
  credits_cost  INT NOT NULL DEFAULT 0,
  error_code    VARCHAR(60) NULL,
  error_message VARCHAR(500) NULL,
  created_at    DATETIME NOT NULL,
  completed_at  DATETIME NULL,
  updated_at    DATETIME NOT NULL,
  KEY idx_export_ws (workspace_id, created_at),
  KEY idx_export_project (project_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  version    VARCHAR(80) NOT NULL,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_migration_version (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- Foreign keys ----------------------------------------------

ALTER TABLE workspaces
  ADD CONSTRAINT fk_ws_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_ws_plan  FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL;

ALTER TABLE workspace_members
  ADD CONSTRAINT fk_member_ws   FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_member_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_member_role FOREIGN KEY (role_id) REFERENCES roles (id);

ALTER TABLE role_permissions
  ADD CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE;

ALTER TABLE password_reset_tokens
  ADD CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE sessions
  ADD CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE subscriptions
  ADD CONSTRAINT fk_sub_ws   FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_sub_plan  FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL;

ALTER TABLE usage_events
  ADD CONSTRAINT fk_usage_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE;

ALTER TABLE payment_transactions
  ADD CONSTRAINT fk_tx_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE;

ALTER TABLE video_projects
  ADD CONSTRAINT fk_proj_ws    FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_proj_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE SET NULL;

ALTER TABLE storyboards
  ADD CONSTRAINT fk_board_project FOREIGN KEY (project_id) REFERENCES video_projects (id) ON DELETE CASCADE;

ALTER TABLE scenes
  ADD CONSTRAINT fk_scene_project FOREIGN KEY (project_id) REFERENCES video_projects (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_scene_board   FOREIGN KEY (storyboard_id) REFERENCES storyboards (id) ON DELETE CASCADE;

ALTER TABLE video_jobs
  ADD CONSTRAINT fk_job_ws      FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_job_project FOREIGN KEY (project_id) REFERENCES video_projects (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_job_scene   FOREIGN KEY (scene_id) REFERENCES scenes (id) ON DELETE SET NULL;

ALTER TABLE clips
  ADD CONSTRAINT fk_clip_ws      FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_clip_project FOREIGN KEY (project_id) REFERENCES video_projects (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_clip_scene   FOREIGN KEY (scene_id) REFERENCES scenes (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_clip_job      FOREIGN KEY (job_id) REFERENCES video_jobs (id) ON DELETE SET NULL;

ALTER TABLE caption_tracks
  ADD CONSTRAINT fk_track_project FOREIGN KEY (project_id) REFERENCES video_projects (id) ON DELETE CASCADE;

ALTER TABLE caption_cues
  ADD CONSTRAINT fk_cue_track FOREIGN KEY (caption_track_id) REFERENCES caption_tracks (id) ON DELETE CASCADE;

ALTER TABLE render_exports
  ADD CONSTRAINT fk_export_ws      FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_export_project  FOREIGN KEY (project_id) REFERENCES video_projects (id) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
