-- Migration 002 — fictional public plans (prices owner-editable in Admin → Plans)
INSERT INTO plans (slug, name, price_monthly, currency, render_credits_monthly,
                   max_projects, max_scenes_per_project, max_upload_mb, features_json, status)
VALUES
 ('free', 'Free', 0.00, 'INR', 10, 3, 20, 10,
  '["3 projects","20 scenes per project","10 render credits / month","Community support"]', 'active'),
 ('pro',  'Pro', 999.00, 'INR', 150, 20, 60, 100,
  '["Unlimited scenes per project (60)","150 render credits / month","100 MB uploads","Priority queue","Email support"]', 'active'),
 ('team', 'Team', 2499.00, 'INR', 600, 100, 100, 512,
  '["Everything in Pro","5 team seats","Shared clip library","Review workflow","Admin controls"]', 'active')
ON DUPLICATE KEY UPDATE
 name = VALUES(name), price_monthly = VALUES(price_monthly), currency = VALUES(currency),
 render_credits_monthly = VALUES(render_credits_monthly), max_projects = VALUES(max_projects),
 max_scenes_per_project = VALUES(max_scenes_per_project), max_upload_mb = VALUES(max_upload_mb),
 features_json = VALUES(features_json), status = VALUES(status);
