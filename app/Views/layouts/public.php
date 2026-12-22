<?php $noindex = false; require __DIR__ . '/../Partials/head.php'; ?>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a href="<?= url('/') ?>" class="brand-mark"><?= e(\Models\Setting::get(null, 'brand_logo_text', config('brand.logo_text', 'FrameForge'))) ?></a>
    <nav class="public-nav" aria-label="Public">
      <a href="<?= url('/features') ?>">Features</a>
      <a href="<?= url('/pricing') ?>">Pricing</a>
      <a href="<?= url('/faq') ?>">FAQ</a>
      <a href="<?= url('/contact') ?>">Contact</a>
    </nav>
    <div class="header-actions">
      <?php if (Auth::check()): ?>
        <a class="btn btn-secondary" href="<?= url('/dashboard') ?>">Dashboard</a>
      <?php else: ?>
        <a class="btn btn-secondary" href="<?= url('/login') ?>">Sign in</a>
        <a class="btn btn-primary" href="<?= url('/register') ?>">Get started</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="container public-main">
  <?php require __DIR__ . '/../Partials/flash.php'; ?>
  <?= $content ?>
</main>
<footer class="site-footer">
  <div class="container footer-inner">
    <p>© <?= date('Y') ?> <?= e(\Models\Setting::get(null, 'brand_logo_text', config('brand.logo_text', 'FrameForge'))) ?>. Demo data; branding and policies configurable by the owner.</p>
    <nav>
      <a href="<?= url('/privacy') ?>">Privacy</a>
      <a href="<?= url('/terms') ?>">Terms</a>
      <a href="<?= url('/contact') ?>">Contact</a>
    </nav>
  </div>
</footer>
<script src="<?= asset_url('js/app.js') ?>" defer></script>
</body>
</html>
