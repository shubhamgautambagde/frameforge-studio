<h2>Operations overview</h2>
<div class="grid grid-4">
  <?php foreach ($metrics as $label => $value): ?>
  <div class="card"><div class="stat-num"><?= (int) $value ?></div><div class="stat-label"><?= e(ucwords(str_replace('_', ' ', $label))) ?></div></div>
  <?php endforeach; ?>
</div>

<div class="grid grid-2 mt-4">
  <div class="card">
    <h3>Jobs by status</h3>
    <table class="table"><tr><th>Status</th><th>Count</th></tr>
    <?php foreach ($byStatus as $row): ?><tr><td><?= e($row['status']) ?></td><td><?= (int) $row['c'] ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h3>Recent audit entries</h3>
    <table class="table"><tr><th>Action</th><th>Actor</th><th>When</th></tr>
    <?php foreach ($recentAudit as $a): ?>
    <tr><td><?= e($a['action']) ?></td><td><?= e($a['full_name'] ?? $a['actor_user_id'] ?? 'system') ?></td><td class="muted"><?= e($a['created_at']) ?></td></tr>
    <?php endforeach; ?>
    </table>
  </div>
</div>

<div class="card mt-4">
  <h3>Latest jobs</h3>
  <table class="table">
    <tr><th>Workspace</th><th>Kind</th><th>Status</th><th>Requester</th><th>Error</th></tr>
    <?php foreach ($recentJobs as $j): ?>
    <tr>
      <td><?= e($j['ws_name'] ?? '') ?></td>
      <td><?= e($j['kind']) ?></td>
      <td><span class="badge <?= $j['status'] === 'failed' ? 'badge-error' : '' ?>"><?= e($j['status']) ?></span></td>
      <td><?= e($j['requester_name'] ?? '') ?></td>
      <td class="muted"><?= e($j['error_code'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
