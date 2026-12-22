<?php
$u = Auth::user();
$ws = Auth::workspace();
$can = fn(string $p) => Auth::can($p);
?>
<aside class="sidebar" id="appSidebar">
  <div class="brand">
    <a href="<?= url('/dashboard') ?>" class="brand-mark"><?= e(\Models\Setting::get(null, 'brand_logo_text', config('brand.logo_text', 'FrameForge'))) ?></a>
    <?php if ($ws): ?><span class="ws-name"><?= e($ws['name']) ?></span><?php endif; ?>
  </div>
  <nav class="side-nav" aria-label="Main application">
    <a href="<?= url('/dashboard') ?>" <?= ($_SERVER['REQUEST_URI'] ?? '') === '/dashboard' ? 'aria-current="page"' : '' ?>>Dashboard</a>
    <?php if ($can('app:project:view')): ?><a href="<?= url('/projects') ?>">Projects</a><?php endif; ?>
    <?php if ($can('app:clip:view')): ?><a href="<?= url('/clips') ?>">Clip library</a><?php endif; ?>
    <?php if ($can('app:job:view')): ?><a href="<?= url('/jobs') ?>">Render queue</a><?php endif; ?>
    <?php if ($can('billing:manage')): ?><a href="<?= url('/billing/plans') ?>">Plans &amp; credits</a><?php endif; ?>
    <?php if (Auth::isPlatformAdmin()): ?>
      <hr>
      <a href="<?= url('/admin/dashboard') ?>">Admin overview</a>
      <a href="<?= url('/admin/moderation') ?>">Moderation</a>
      <a href="<?= url('/admin/jobs') ?>">System jobs</a>
      <a href="<?= url('/admin/plans') ?>">Plans</a>
      <a href="<?= url('/admin/audit') ?>">Audit log</a>
      <a href="<?= url('/admin/settings') ?>">Settings</a>
    <?php endif; ?>
  </nav>
  <div class="side-foot">
    <a href="<?= url('/settings/profile') ?>">Profile</a>
    <a href="<?= url('/settings/security') ?>">Security</a>
    <a href="<?= url('/notifications') ?>">Notifications</a>
    <form method="post" action="<?= url('/logout') ?>">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <button type="submit" class="link-button">Sign out (<?= e($u['email'] ?? '') ?>)</button>
    </form>
  </div>
</aside>
<button class="sidebar-toggle" data-toggle="appSidebar" aria-label="Toggle navigation">☰</button>
