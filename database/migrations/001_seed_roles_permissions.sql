-- Migration 001 — roles, permissions and role-permission links (idempotent)

INSERT INTO roles (name, label, scope) VALUES
 ('platform_admin', 'Platform Administrator', 'global'),
 ('workspace_owner', 'Workspace Owner', 'workspace'),
 ('workspace_admin', 'Workspace Admin', 'workspace'),
 ('workspace_member', 'Member', 'workspace'),
 ('workspace_viewer', 'Viewer', 'workspace')
ON DUPLICATE KEY UPDATE label = VALUES(label), scope = VALUES(scope);

INSERT INTO permissions (name, label, perm_group) VALUES
 ('app:project:view',    'View projects',        'projects'),
 ('app:project:create',  'Create projects',       'projects'),
 ('app:project:update',  'Update projects',       'projects'),
 ('app:project:delete',  'Delete projects',       'projects'),
 ('app:storyboard:view', 'View storyboards',      'storyboard'),
 ('app:storyboard:edit', 'Edit storyboards',      'storyboard'),
 ('app:job:view',        'View render jobs',      'jobs'),
 ('app:job:create',      'Request render jobs',   'jobs'),
 ('app:job:cancel',      'Cancel render jobs',    'jobs'),
 ('app:clip:view',       'View clips',            'clips'),
 ('app:clip:create',     'Upload clips',          'clips'),
 ('app:clip:review',     'Review clips',          'clips'),
 ('app:clip:download',   'Download clips',        'clips'),
 ('app:caption:view',    'View captions',         'captions'),
 ('app:caption:edit',    'Edit captions',         'captions'),
 ('app:export:view',     'View exports',          'exports'),
 ('app:export:create',   'Create exports',        'exports'),
 ('billing:manage',      'Manage plan and billing','billing'),
 ('member:manage',        'Manage members',        'team'),
 ('admin:view',            'View admin dashboard', 'admin'),
 ('admin:user:manage',     'Manage users',         'admin'),
 ('admin:workspace:view',  'View workspaces',      'admin'),
 ('admin:moderate:manage', 'Moderate clips',       'admin'),
 ('admin:job:manage',       'Manage system jobs',  'admin'),
 ('admin:audit:view',      'View audit logs',      'admin'),
 ('admin:plan:manage',      'Manage plans',         'admin'),
 ('admin:settings:manage',  'Manage settings',       'admin'),
 ('admin:webhook:view',    'View webhook events',  'admin')
ON DUPLICATE KEY UPDATE label = VALUES(label), perm_group = VALUES(perm_group);

-- Workspace owner: full workspace control
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'workspace_owner'
  AND (p.name LIKE 'app:%' OR p.name IN ('billing:manage', 'member:manage'))
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Workspace admin
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'workspace_admin' AND p.name IN (
 'app:project:view','app:project:create','app:project:update','app:project:delete',
 'app:storyboard:view','app:storyboard:edit',
 'app:job:view','app:job:create','app:job:cancel',
 'app:clip:view','app:clip:create','app:clip:review','app:clip:download',
 'app:caption:view','app:caption:edit','app:export:view','app:export:create',
 'billing:manage','member:manage')
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Member
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'workspace_member' AND p.name IN (
 'app:project:view','app:project:create','app:project:update',
 'app:storyboard:view','app:storyboard:edit',
 'app:job:view','app:job:create',
 'app:clip:view','app:clip:create','app:clip:download',
 'app:caption:view','app:caption:edit','app:export:view','app:export:create')
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Viewer (read-only)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'workspace_viewer' AND p.name IN (
 'app:project:view','app:storyboard:view','app:job:view',
 'app:clip:view','app:caption:view','app:export:view')
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Platform admin: every admin:* permission
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'platform_admin' AND p.name LIKE 'admin:%'
ON DUPLICATE KEY UPDATE role_id = role_id;
