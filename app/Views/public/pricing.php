<h1>Pricing</h1>
<p class="muted">Prices and limits are managed by the platform owner and enforced server-side. No card details are stored by this application.</p>
<div class="feature-row mt-4">
  <?php foreach ($plans as $plan): ?>
  <div class="card">
    <h3><?= e($plan['name']) ?></h3>
    <p class="stat-num"><?= e($plan['currency']) ?> <?= e(number_format((float) $plan['price_monthly'], 2)) ?><span class="hint"> / month</span></p>
    <ul>
      <?php foreach ((array) json_decode((string) $plan['features_json'], true) as $f): ?>
        <li><?= e($f) ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="hint"><?= (int) $plan['render_credits_monthly'] ?> render credits · <?= (int) $plan['max_projects'] ?> projects · <?= (int) $plan['max_scenes_per_project'] ?> scenes/project</p>
    <?php if ((int) $plan['price_monthly'] === 0): ?>
      <a class="btn btn-primary" href="<?= url('/register') ?>">Start free</a>
    <?php else: ?>
      <a class="btn btn-secondary" href="<?= url('/register') ?>">Create account</a>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<p class="hint mt-4">Hosted checkout activates only after the owner connects a payment gateway with verified webhooks; until then the billing portal shows a disabled state and never simulates payments.</p>
