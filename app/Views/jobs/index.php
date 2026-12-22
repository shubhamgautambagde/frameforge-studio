<h2>Render queue</h2>
<?php if (!$providerConfigured): ?>
<div class="alert alert-warn">
  <strong>AI provider not connected.</strong> Render jobs cannot produce media yet.
  Connect credentials in <a href="<?= url('/admin/settings') ?>">Admin → Settings</a>; until then requests fail honestly as
  <code>provider_disabled</code> and reserved credits are released.
</div>
<?php else: ?>
<div class="alert alert-success">Provider driver active: <?= e($providerDriver) ?>.</div>
<?php endif; ?>

<form method="get" class="card row mb-4" style="gap:12px">
  <select class="input" name="status" data-autosubmit>
    <option value="">All statuses</option>
    <?php foreach (['queued','running','succeeded','failed','cancelled'] as $s): ?>
    <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if (!$jobs): ?>
<div class="empty-state">No jobs. Open a scene in the storyboard and request a render.</div>
<?php else: ?>
<div class="table-wrap card"><table class="table">
  <tr><th>Scene</th><th>Kind</th><th>Status</th><th>Credits</th><th>Attempts</th><th>Requested by</th><th>When</th><th>Actions</th></tr>
  <?php foreach ($jobs as $j): ?>
  <tr>
    <td><?= e($j['scene_title'] ?? '—') ?></td>
    <td class="muted"><?= e($j['kind']) ?></td>
    <td><span class="badge <?= $j['status'] === 'failed' ? 'badge-error' : ($j['status'] === 'succeeded' ? 'badge-success' : 'badge-info') ?>"><?= e($j['status']) ?></span></td>
    <td><?= (int) $j['credits_cost'] ?></td>
    <td><?= (int) $j['attempts'] ?></td>
    <td><?= e($j['requester_name'] ?? '') ?></td>
    <td class="muted"><?= e(date('m-d H:i', strtotime($j['created_at']))) ?></td>
    <td class="row">
      <?php if ($j['status'] === 'failed'): ?>
      <form method="post" action="<?= url('/jobs/' . $j['id'] . '/retry') ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-secondary">Retry</button></form>
      <?php endif; ?>
      <?php if ($j['status'] === 'queued'): ?>
      <form method="post" action="<?= url('/jobs/' . $j['id'] . '/cancel') ?>" data-confirm="Cancel this job and release its credits?"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-danger">Cancel</button></form>
      <?php endif; ?>
    </td>
  </tr>
  <?php if ($j['error_message']): ?><tr><td colspan="8" class="muted text-danger"><?= e($j['error_code']) ?>: <?= e($j['error_message']) ?></td></tr><?php endif; ?>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
