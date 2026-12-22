<div class="auth-wrap">
  <div class="card">
    <h1>Reset password</h1>
    <?php if (!empty($sent)): ?>
      <div class="alert alert-success">If that address exists, a reset link has been generated. With the log mail driver, check <code>storage/logs/mail.log</code> in development.</div>
    <?php else: ?>
      <p class="muted">Enter your email and we will issue a reset link.</p>
      <form method="post" action="<?= url('/password/forgot') ?>" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div>
          <label for="email">Email</label>
          <input class="input" type="email" id="email" name="email" required>
        </div>
        <div class="form-actions"><button class="btn btn-primary w-100" type="submit">Send reset link</button></div>
      </form>
    <?php endif; ?>
    <p class="auth-alt"><a href="<?= url('/login') ?>">Back to sign in</a></p>
  </div>
</div>
