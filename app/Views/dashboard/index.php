<div class="grid grid-4">
  <div class="card"><div class="stat-num"><?= (int) $summary['credits_balance'] ?></div><div class="stat-label">Render credits (monthly grant <?= (int) $summary['credits_monthly_grant'] ?>)</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['projects']['used'] ?> / <?= (int) $summary['projects']['max'] ?></div><div class="stat-label">Projects used</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['clips'] ?></div><div class="stat-label">Clips in library</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['active_jobs'] ?></div><div class="stat-label">Queued / running jobs</div></div>
</div>

<div class="grid grid-2 mt-4">
  <div class="card">
    <div class="row spread"><h3>Recent projects</h3><a href="<?= url('/projects') ?>">All</a></div>
    <?php if (!$projects): ?><div class="empty-state">No projects yet. <a href="<?= url('/projects/create') ?>">Create your first project</a>.</div><?php else: ?>
    <div class="table-wrap"><table class="table">
      <tr><th>Title</th><th>Status</th><th>Scenes</th><th>Duration</th></tr>
      <?php foreach ($projects as $p): ?>
      <tr>
        <td><a href="<?= url('/projects/' . $p['id']) ?>"><?= e($p['title']) ?></a></td>
        <td><span class="badge"><?= e($p['status']) ?></span></td>
        <td><?= (int) $p['scene_count'] ?></td>
        <td><?= (int) $p['duration_sec'] ?>s</td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>Recent render jobs</h3>
    <?php if (!$jobs): ?><div class="empty-state">No jobs yet. Request a render from a scene.</div><?php else: ?>
    <div class="table-wrap"><table class="table">
      <tr><th>Scene</th><th>Status</th><th>Credits</th><th>Error</th></tr>
      <?php foreach ($jobs as $j): ?>
      <tr>
        <td><?= e($j['scene_title'] ?? '—') ?></td>
        <td><span class="badge <?= $j['status'] === 'failed' ? 'badge-error' : ($j['status'] === 'succeeded' ? 'badge-success' : 'badge-info') ?>"><?= e($j['status']) ?></span></td>
        <td><?= (int) $j['credits_cost'] ?></td>
        <td class="muted"><?= e($j['error_code'] ?? '') ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
</div>

<div class="card mt-4">
  <h3>Notifications</h3>
  <?php if (!$notifications): ?><div class="empty-state">No notifications.</div><?php else: ?>
  <ul>
    <?php foreach ($notifications as $n): ?>
    <li><?= e($n['title']) ?> <span class="muted">· <?= e(date('M j, H:i', strtotime($n['created_at']))) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>
