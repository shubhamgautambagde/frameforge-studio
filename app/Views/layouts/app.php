<?php $noindex = true; require __DIR__ . '/../Partials/head.php'; ?>
<body class="app-body">
<?php require __DIR__ . '/../Partials/app-nav.php'; ?>
<div class="app-shell">
  <header class="app-topbar">
    <h1 class="page-title"><?= e($title ?? 'Workspace') ?></h1>
    <?php $ws = Auth::workspace(); if ($ws): ?>
      <div class="credits-pill" title="Render credits available">
        Credits: <strong><?= (int) $ws['credits_balance'] ?></strong>
      </div>
    <?php endif; ?>
  </header>
  <main class="app-main">
    <?php require __DIR__ . '/../Partials/flash.php'; ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= asset_url('js/app.js') ?>" defer></script>
</body>
</html>
