<h2>Security</h2>
<div class="grid grid-2">
  <div class="card">
    <h3>Change password</h3>
    <form method="post" action="<?= url('/settings/security/password') ?>" class="form-grid">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div>
        <label>Current password</label>
        <input class="input" type="password" name="current_password" required autocomplete="current-password">
        <?php if (!empty($errors['current_password'])): ?><div class="field-error"><?= e($errors['current_password'][0]) ?></div><?php endif; ?>
      </div>
      <div>
        <label>New password</label>
        <input class="input" type="password" name="new_password" required minlength="10" autocomplete="new-password">
        <?php if (!empty($errors['new'])): ?><div class="field-error"><?= e($errors['new'][0]) ?></div><?php endif; ?>
      </div>
      <div>
        <label>Repeat new password</label>
        <input class="input" type="password" name="new_password_confirm" required autocomplete="new-password">
        <?php if (!empty($errors['confirm'])): ?><div class="field-error"><?= e($errors['confirm'][0]) ?></div><?php endif; ?>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Update password</button></div>
    </form>
  </div>
  <div class="card">
    <h3>Active sessions</h3>
    <table class="table">
      <tr><th>Started</th><th>Last seen</th><th></th></tr>
      <?php foreach ($sessions as $s): ?>
      <tr>
        <td class="muted"><?= e(date('Y-m-d H:i', strtotime($s['created_at']))) ?></td>
        <td class="muted"><?= e(date('Y-m-d H:i', strtotime($s['last_seen_at']))) ?></td>
        <td>
          <?php if ((int) $s['id'] !== (int) ($_SESSION['db_session_id'] ?? 0)): ?>
          <form method="post" action="<?= url('/settings/sessions/' . $s['id'] . '/revoke') ?>" data-confirm="Sign out this session?">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-sm btn-danger">Revoke</button>
          </form>
          <?php else: ?><span class="badge badge-success">This device</span><?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>

<div class="card mt-4" style="border-color:#fecaca">
  <h3 class="text-danger">Delete account</h3>
  <p class="muted">Your profile is anonymized and sessions revoked. Project content remains under workspace retention rules.</p>
  <form method="post" action="<?= url('/account/delete') ?>" data-confirm="Permanently delete your account? This cannot be undone.">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="row">
      <input class="input" type="password" name="password_confirm" placeholder="Confirm password" required style="max-width:280px">
      <button class="btn btn-danger" type="submit">Delete my account</button>
    </div>
  </form>
</div>
