<h2>Plans &amp; credits</h2>
<div class="grid grid-4 mb-4">
  <div class="card"><div class="stat-num"><?= (int) $summary['credits_balance'] ?></div><div class="stat-label">Credits balance</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['projects']['used'] ?>/<?= (int) $summary['projects']['max'] ?></div><div class="stat-label">Projects</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['active_jobs'] ?></div><div class="stat-label">Active jobs</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['credits_consumed_this_month'] ?></div><div class="stat-label">Credits used this month</div></div>
</div>

<?php if (!$checkoutEnabled): ?>
<div class="alert alert-warn">Online checkout is disabled until the owner connects a payment gateway with verified webhooks. No test transactions are simulated.</div>
<?php endif; ?>

<div class="feature-row">
  <?php foreach ($plans as $plan): ?>
  <div class="card">
    <h3><?= e($plan['name']) ?></h3>
    <p class="stat-num"><?= e($plan['currency']) ?> <?= e(number_format((float) $plan['price_monthly'], 2)) ?><span class="hint">/mo</span></p>
    <ul>
      <?php foreach ((array) json_decode((string) $plan['features_json'], true) as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
    </ul>
    <p class="hint"><?= (int) $plan['render_credits_monthly'] ?> credits · <?= (int) $plan['max_scenes_per_project'] ?> scenes/project</p>
    <a class="btn btn-secondary" href="<?= url('/billing/portal') ?>">Manage in portal</a>
  </div>
  <?php endforeach; ?>
</div>
