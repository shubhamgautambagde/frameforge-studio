<h2>Profile</h2>
<div class="card" style="max-width:560px">
  <form method="post" action="<?= url('/settings/profile') ?>" class="form-grid">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div>
      <label for="full_name">Full name</label>
      <input class="input" id="full_name" name="full_name" required value="<?= e(($old['full_name'] ?? Auth::user()['full_name'])) ?>">
      <?php if (!empty($errors['full_name'])): ?><div class="field-error"><?= e($errors['full_name'][0]) ?></div><?php endif; ?>
    </div>
    <div class="grid grid-2">
      <div>
        <label for="locale">Locale</label>
        <input class="input" id="locale" name="locale" value="<?= e(($old['locale'] ?? Auth::user()['locale'])) ?>">
      </div>
      <div>
        <label for="timezone">Timezone</label>
        <input class="input" id="timezone" name="timezone" value="<?= e(($old['timezone'] ?? Auth::user()['timezone'])) ?>">
      </div>
    </div>
    <p class="muted">Email address cannot be changed in this MVP; contact an administrator.</p>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save profile</button></div>
  </form>
</div>
