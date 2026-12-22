<?php $noindex = true; require __DIR__ . '/../Partials/head.php'; ?>
<body class="app-body admin-body">
<?php require __DIR__ . '/../Partials/app-nav.php'; ?>
<div class="app-shell">
  <header class="app-topbar">
    <h1 class="page-title">Admin · <?= e($title ?? '') ?></h1>
    <span class="badge badge-warn">Restricted area</span>
  </header>
  <main class="app-main">
    <?php require __DIR__ . '/../Partials/flash.php'; ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= asset_url('js/app.js') ?>" defer></script>
</body>
</html>
