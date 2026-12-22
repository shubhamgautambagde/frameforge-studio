<h2>Users</h2>
<form method="get" class="card row mb-4" style="gap:12px">
  <input class="input" name="q" placeholder="Search name or email" value="<?= e($q) ?>">
  <select class="input" name="status">
    <option value="">Any status</option>
    <?php foreach (['active','suspended','closed'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-secondary" type="submit">Search</button>
</form>
<div class="table-wrap card"><table class="table">
  <tr><th>Email</th><th>Name</th><th>Status</th><th>Admin</th><th>Last login</th><th>Actions</th></tr>
  <?php foreach ($users as $u): ?>
  <tr>
    <td><?= e($u['email']) ?></td>
    <td><?= e($u['full_name']) ?></td>
    <td><span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-error' ?>"><?= e($u['status']) ?></span></td>
    <td><?= (int) $u['is_admin'] ? '✓' : '' ?></td>
    <td class="muted"><?= e($u['last_login_at'] ?: '—') ?></td>
    <td>
      <?php if ($u['status'] === 'active'): ?>
      <form method="post" action="<?= url('/admin/users/' . $u['id'] . '/status') ?>" data-confirm="Suspend this account?">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="status" value="suspended">
        <button class="btn btn-sm btn-danger">Suspend</button>
      </form>
      <?php else: ?>
      <form method="post" action="<?= url('/admin/users/' . $u['id'] . '/status') ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="status" value="active">
        <button class="btn btn-sm btn-secondary">Activate</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
