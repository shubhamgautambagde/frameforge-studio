<div class="auth-wrap">
  <div class="card">
    <h1>Create your account</h1>
    <?php if (!empty($errors)): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
    <form method="post" action="<?= url('/register') ?>" class="form-grid">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div>
        <label for="name">Full name</label>
        <input class="input" id="name" name="name" required value="<?= e($old['name'] ?? '') ?>">
        <?php if (!empty($errors['name'])): ?><div class="field-error"><?= e($errors['name'][0]) ?></div><?php endif; ?>
      </div>
      <div>
        <label for="workspace_name">Workspace name <span class="hint">(optional)</span></label>
        <input class="input" id="workspace_name" name="workspace_name" value="<?= e($old['workspace_name'] ?? '') ?>">
      </div>
      <div>
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" required value="<?= e($old['email'] ?? '') ?>">
        <?php if (!empty($errors['email'])): ?><div class="field-error"><?= e($errors['email'][0]) ?></div><?php endif; ?>
      </div>
      <div>
        <label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
        <div class="hint">At least <?= (int) config('security.password_min', 10) ?> characters.</div>
        <?php if (!empty($errors['password'])): ?><div class="field-error"><?= e($errors['password'][0]) ?></div><?php endif; ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary w-100" type="submit">Create account</button>
      </div>
    </form>
    <p class="auth-alt">Already registered? <a href="<?= url('/login') ?>">Sign in</a></p>
  </div>
</div>
