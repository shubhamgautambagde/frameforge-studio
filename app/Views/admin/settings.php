<h2>System settings</h2>

<?php if (!empty($test)): ?>
<div class="alert <?= !empty($test['ok']) ? 'alert-success' : 'alert-error' ?>">
  <?= e($test['message'] ?? 'Test finished.') ?> <?php if (!empty($test['reason'])): ?><code><?= e($test['reason']) ?></code><?php endif; ?>
</div>
<?php endif; ?>

<form method="post" action="<?= url('/admin/settings') ?>" class="card form-grid">
  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
  <h3>Branding</h3>
  <div class="grid grid-2">
    <div><label>Brand text</label><input class="input" name="brand_logo_text" value="<?= e($settings['brand_logo_text']) ?>"></div>
    <div><label>Primary color (hex)</label><input class="input" name="brand_color_primary" value="<?= e($settings['brand_color_primary']) ?>"></div>
  </div>

  <h3>AI video provider</h3>
  <div class="grid grid-2">
    <div><label>Driver</label>
      <select class="input" name="provider_driver">
        <?php foreach (['disabled' => 'Disabled (no rendering)', 'openai-compatible' => 'OpenAI-compatible HTTPS API', 'replicate-like' => 'Replicate-style API'] as $v => $label): ?>
        <option value="<?= $v ?>" <?= $settings['provider_driver'] === $v ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label>Base URL (HTTPS)</label><input class="input" name="provider_base_url" value="<?= e($settings['provider_base_url']) ?>" placeholder="https://api.example.test"></div>
  </div>
  <div class="grid grid-2">
    <div><label>Model / model id</label><input class="input" name="provider_model" value="<?= e($settings['provider_model']) ?>"></div>
    <div><label>API key <?= $settings['provider_has_key'] ? '(leave blank to keep stored encrypted key)' : '(stored AES-256-GCM encrypted, write-only)' ?></label>
      <input class="input" type="password" name="provider_api_key" autocomplete="new-password"></div>
  </div>
  <div class="row">
    <button class="btn btn-primary" type="submit">Save settings</button>
    <button class="btn btn-secondary" formaction="<?= url('/admin/provider/test') ?>" formmethod="post">Test connection</button>
  </div>
</form>

<div class="card">
  <h3>Payments</h3>
  <form method="post" action="<?= url('/admin/settings') ?>" class="row" style="gap:12px">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <label class="sr-only" for="payment_driver">Payment driver</label>
    <select class="input" id="payment_driver" name="payment_driver" style="max-width:260px">
      <?php foreach (['disabled' => 'Disabled (no checkout)', 'stripe' => 'Stripe (hosted checkout + webhook)', 'paypal' => 'PayPal'] as $v => $label): ?>
      <option value="<?= $v ?>" <?= $settings['payment_driver'] === $v ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-secondary" type="submit">Save payment driver</button>
  </form>
  <p class="hint mt-2">Mail driver currently: <code><?= e($settings['mail_driver']) ?></code>. Configure SMTP before production; reset tokens log to <code>storage/logs/mail.log</code> in development.</p>
</div>
