<div class="auth-wrap">
  <div class="card">
    <h1>Sign in</h1>
    <?php if (!empty($error)): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('/login') ?>" class="form-grid">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div>
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" required autofocus autocomplete="email">
      </div>
      <div>
        <label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
      </div>
      <div class="form-actions">
        <button class="btn btn-primary w-100" type="submit">Sign in</button>
      </div>
    </form>
    <p class="auth-alt"><a href="<?= url('/password/forgot') ?>">Forgot password?</a> · New here? <a href="<?= url('/register') ?>">Create an account</a></p>
  </div>
</div>
