<h2>Audit log</h2>
<form method="get" class="card row mb-4" style="gap:12px">
  <input class="input" name="action" placeholder="Filter action prefix, e.g. job." value="<?= e($action) ?>">
  <button class="btn btn-secondary" type="submit">Filter</button>
</form>
<div class="table-wrap card"><table class="table">
  <tr><th>Time</th><th>Action</th><th>Entity</th><th>Actor</th><th>Workspace</th><th>Details</th></tr>
  <?php foreach ($rows as $a): ?>
  <tr>
    <td class="muted"><?= e($a['created_at']) ?></td>
    <td><?= e($a['action']) ?></td>
    <td><?= e($a['entity_type']) ?> #<?= e($a['entity_id'] ?? '') ?></td>
    <td><?= e($a['full_name'] ?? $a['email'] ?? 'system') ?></td>
    <td><?= e($a['ws_name'] ?? '—') ?></td>
    <td class="muted" style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e(mb_substr((string) $a['detail_json'], 0, 120)) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
