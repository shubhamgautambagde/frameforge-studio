<h2>System jobs</h2>
<form method="get" class="card row mb-4" style="gap:12px">
  <select class="input" name="status">
    <option value="">All statuses</option>
    <?php foreach (['queued','running','succeeded','failed','cancelled'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-secondary" type="submit">Filter</button>
</form>
<div class="table-wrap card"><table class="table">
  <tr><th>Workspace</th><th>Kind</th><th>Status</th><th>Attempts</th><th>Requester</th><th>Error</th><th></th></tr>
  <?php foreach ($rows as $j): ?>
  <tr>
    <td><?= e($j['ws_name'] ?? '') ?></td>
    <td><?= e($j['kind']) ?></td>
    <td><span class="badge <?= $j['status'] === 'failed' ? 'badge-error' : ($j['status'] === 'succeeded' ? 'badge-success' : 'badge-info') ?>"><?= e($j['status']) ?></span></td>
    <td><?= (int) $j['attempts'] ?></td>
    <td><?= e($j['requester_name'] ?? '') ?></td>
    <td class="muted"><?= e($j['error_code'] ?? '') ?> <?= e($j['error_message'] ?? '') ?></td>
    <td><?php if ($j['status'] === 'failed'): ?>
      <form method="post" action="<?= url('/admin/jobs/' . $j['id'] . '/retry') ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-sm btn-secondary">Retry</button>
      </form><?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>

<div class="card mt-4">
  <h3>Queue rows</h3>
  <table class="table"><tr><th>Queue</th><th>Status</th><th>Priority</th><th>Run after</th><th>Error</th></tr>
  <?php foreach ($queued as $q): ?>
  <tr><td><?= e($q['queue']) ?></td><td><?= e($q['status']) ?></td><td><?= (int) $q['priority'] ?></td><td class="muted"><?= e($q['run_after']) ?></td><td class="muted"><?= e($q['error'] ?? '') ?></td></tr>
  <?php endforeach; ?>
  </table>
</div>
