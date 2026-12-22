<div class="auth-wrap">
  <div class="card">
    <h1>Choose a new password</h1>
    <?php if (!$valid): ?>
      <div class="alert alert-error">This reset link is invalid or expired. Request a new one from the forgot-password page.</div>
    <?php else: ?>
      <?php if (!empty($errors)): ?><div class="alert alert-error">Please correct the errors below.</div><?php endif; ?>
      <form method="post" action="<?= url('/password/reset/' . $token) ?>" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div>
          <label for="password">New password</label>
          <input class="input" type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
          <?php if (!empty($errors['password'])): ?><div class="field-error"><?= e($errors['password'][0]) ?></div><?php endif; ?>
        </div>
        <div>
          <label for="password_confirm">Repeat new password</label>
          <input class="input" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
          <?php if (!empty($errors['confirm'])): ?><div class="field-error"><?= e($errors['confirm'][0]) ?></div><?php endif; ?>
        </div>
        <div class="form-actions"><button class="btn btn-primary w-100" type="submit">Update password</button></div>
      </form>
    <?php endif; ?>
  </div>
</div>
