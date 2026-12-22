-- =====================================================================
-- Optional demo data for FrameForge Studio (fictional records only).
--
-- Purpose: give reviewers recognizable dashboards after install. It does
-- NOT upload binary media: clip rows reference placeholder paths, and the
-- UI hides previews when the file is absent. Import after schema + the
-- two migrations:
--   mysql frameforge < database/seeds/demo_data.sql
--
-- Demo logins (change or delete these accounts in production):
--   maya@example.test  / DemoPass123!  (workspace owner)
--   jonas@example.test / DemoPass123!  (workspace member)
--   priya@example.test / DemoPass123!  (workspace viewer)
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Users (bcrypt hash of DemoPass123!)
INSERT IGNORE INTO users (id, email, password_hash, full_name, status, is_admin, email_verified_at, locale, timezone, created_at, updated_at) VALUES
(1001, 'maya@example.test',  '$2y$10$kruNBK9fJ1vEG6mNpdsM8unORjGilQeSYYhV9KKqAosrYk2zUftXm', 'Maya Chen',    'active', 0, NOW(), 'en', 'UTC', NOW(), NOW()),
(1002, 'jonas@example.test', '$2y$10$kruNBK9fJ1vEG6mNpdsM8unORjGilQeSYYhV9KKqAosrYk2zUftXm', 'Jonas Weber',  'active', 0, NOW(), 'en', 'UTC', NOW(), NOW()),
(1003, 'priya@example.test', '$2y$10$kruNBK9fJ1vEG6mNpdsM8unORjGilQeSYYhV9KKqAosrYk2zUftXm', 'Priya Nair',   'active', 0, NOW(), 'en', 'UTC', NOW(), NOW());

-- Workspaces
INSERT IGNORE INTO workspaces (id, name, slug, owner_user_id, plan_id, currency, locale, timezone, status, credits_balance, created_at, updated_at) VALUES
(1001, 'Northwind Video Lab', 'northwind-video-lab', 1001, (SELECT id FROM plans WHERE slug='free' LIMIT 1), 'INR', 'en', 'UTC', 'active', 10, NOW(), NOW()),
(1002, 'Brightline Ads',      'brightline-ads',      1002, (SELECT id FROM plans WHERE slug='pro'   LIMIT 1), 'INR', 'en', 'UTC', 'active', 42, NOW(), NOW());

UPDATE users SET primary_workspace_id = 1001 WHERE id IN (1001, 1003);
UPDATE users SET primary_workspace_id = 1002 WHERE id = 1002;

-- Membership
INSERT IGNORE INTO workspace_members (workspace_id, user_id, role_id, created_at) VALUES
(1001, 1001, (SELECT id FROM roles WHERE name='workspace_owner'      LIMIT 1), NOW()),
(1001, 1002, (SELECT id FROM roles WHERE name='workspace_member'    LIMIT 1), NOW()),
(1001, 1003, (SELECT id FROM roles WHERE name='workspace_viewer'    LIMIT 1), NOW()),
(1002, 1002, (SELECT id FROM roles WHERE name='workspace_owner'      LIMIT 1), NOW());

-- Subscriptions
INSERT IGNORE INTO subscriptions (workspace_id, plan_id, status, provider, current_period_start, current_period_end, created_at, updated_at) VALUES
(1001, (SELECT id FROM plans WHERE slug='free' LIMIT 1), 'active',     'none', NOW(), NOW() + INTERVAL 1 MONTH, NOW(), NOW()),
(1002, (SELECT id FROM plans WHERE slug='pro'  LIMIT 1), 'past_due',   'none', NOW() - INTERVAL 20 DAY, NOW() + INTERVAL 10 DAY, NOW() - INTERVAL 20 DAY, NOW());

-- Projects
INSERT IGNORE INTO video_projects (id, workspace_id, owner_user_id, title, description, aspect_ratio, status, visibility, total_scenes, total_duration_sec, created_at, updated_at) VALUES
(1001, 1001, 1001, 'Product launch teaser',  '60-second social teaser for the autumn launch.', '16:9', 'review',   'team', 3, 42, NOW() - INTERVAL 6 DAY, NOW()),
(1002, 1002, 1002, 'Retail explainer reel',  'Store sign-up explainer, vertical format.',       '9:16', 'storyboard','team', 2, 28, NOW() - INTERVAL 2 DAY, NOW());

-- Storyboards
INSERT IGNORE INTO storyboards (id, project_id, version, title, synopsis, narration_style, status, created_by, created_at, updated_at) VALUES
(1001, 1001, 1, 'Product launch teaser Board v1', 'Hook, feature beats, closing offer.', 'upbeat',  'active', 1001, NOW() - INTERVAL 6 DAY, NOW()),
(1002, 1002, 1, 'Retail explainer reel Board v1', 'Problem, solution, call to action.', 'friendly','active', 1002, NOW() - INTERVAL 2 DAY, NOW());

-- Scenes
INSERT IGNORE INTO scenes (id, project_id, storyboard_id, scene_no, title, prompt_text, visual_style, voiceover_text, caption_text, duration_sec, status, created_at, updated_at) VALUES
(1001, 1001, 1001, 1, 'Cold open',        'Bright studio logo reveal with soft particles.',        'clean, modern', 'Meet the product everyone is talking about.', 'Meet the product everyone is talking about.', 8, 'approved', NOW() - INTERVAL 6 DAY, NOW()),
(1002, 1001, 1001, 2, 'Feature beat',     'Three quick UI highlights with kinetic typography.',    'kinetic',        'Three features in thirty seconds.',           'Three features in thirty seconds.',           18, 'completed', NOW() - INTERVAL 5 DAY, NOW()),
(1003, 1001, 1001, 3, 'Call to action',   'Hand holding phone with download button pulse.',        'warm',           'Try it free today.',                          'Try it free today.',                          16, 'pending',   NOW() - INTERVAL 1 DAY, NOW()),
(1004, 1002, 1002, 1, 'Pain point',       'Person confused at an empty store counter.',            'documentary',    'Running a store should not be guesswork.',    'Running a store should not be guesswork.',    14, 'pending',   NOW() - INTERVAL 2 DAY, NOW());

-- Clips (placeholder rows; no binary file on disk by design)
INSERT IGNORE INTO clips (id, workspace_id, project_id, scene_id, title, storage_path, duration_sec, width, height, file_size, mime_type, status, review_status, reviewed_by, reviewed_at, source_kind, created_by, created_at, updated_at) VALUES
(1001, 1001, 1001, 1001, 'Opening frame placeholder', 'seeds/demo/clip-1001.png', 3, 1280, 720, 482133, 'image/png', 'ready', 'approved', 1001, NOW() - INTERVAL 5 DAY, 'upload', 1001, NOW() - INTERVAL 5 DAY, NOW()),
(1002, 1001, 1001, 1002, 'UI highlight still',        'seeds/demo/clip-1002.png', 4, 1280, 720, 512900, 'image/png', 'ready', 'pending', NULL, NULL, 'upload', 1002, NOW() - INTERVAL 1 DAY, NOW());

-- Captions
INSERT IGNORE INTO caption_tracks (id, project_id, language, label, status, total_cues, created_by, created_at, updated_at) VALUES
(1001, 1001, 'en', 'English captions', 'draft', 3, 1001, NOW() - INTERVAL 4 DAY, NOW());

INSERT IGNORE INTO caption_cues (id, caption_track_id, cue_no, start_ms, end_ms, text, created_at, updated_at) VALUES
(1001, 1001, 1, 0,     3200, 'Meet the product everyone is talking about.', NOW(), NOW()),
(1002, 1001, 2, 3200,  9000, 'Three features in thirty seconds.',          NOW(), NOW()),
(1003, 1001, 3, 9000, 15000, 'Try it free today.',                         NOW(), NOW());

-- Exports: one honest unsupported MP4 failure, one successful SRT placeholder record
INSERT IGNORE INTO render_exports (id, workspace_id, project_id, requested_by, format, status, file_path, file_size, credits_cost, error_code, error_message, created_at, completed_at, updated_at) VALUES
(1001, 1001, 1001, 1001, 'video_mp4', 'failed', NULL, NULL, 0, 'unsupported_provider', 'MP4 rendering requires a configured AI video provider.', NOW() - INTERVAL 1 DAY, NOW(), NOW()),
(1002, 1001, 1001, 1001, 'srt', 'succeeded', 'exports/demo-1002.srt', 1284, 1, NULL, NULL, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY, NOW());

-- Ledger sample
INSERT IGNORE INTO usage_events (workspace_id, user_id, event_type, credits_delta, minutes_delta, ref_type, ref_id, created_at) VALUES
(1001, 1001, 'grant.plan',      10, 0, 'grant',   NULL, NOW() - INTERVAL 6 DAY),
(1001, 1001, 'render.reserve',  -5, 0, 'video_jobs', NULL, NOW() - INTERVAL 5 DAY),
(1001, 1001, 'render.release',  5, 0, 'video_jobs', NULL, NOW() - INTERVAL 5 DAY),
(1002, 1002, 'grant.plan',      50, 0, 'grant',  NULL, NOW() - INTERVAL 20 DAY);

-- Audit log sample
INSERT IGNORE INTO audit_logs (id, workspace_id, actor_user_id, action, entity_type, entity_id, detail_json, ip_hash, created_at) VALUES
(1001, 1001, 1001, 'project.create',  'video_projects', 1001, '{"title":"Product launch teaser"}', '', NOW() - INTERVAL 6 DAY),
(1002, 1001, 1001, 'clip.approved',    'clips',          1001, '{"decision":"approved"}',          '', NOW() - INTERVAL 5 DAY),
(1003, 1002, 1002, 'project.create',  'video_projects', 1002, '{"title":"Retail explainer reel"}','', NOW() - INTERVAL 2 DAY);

SET FOREIGN_KEY_CHECKS = 1;
