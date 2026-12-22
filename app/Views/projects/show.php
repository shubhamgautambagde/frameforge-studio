<div class="row spread mb-4">
  <div>
    <h2><?= e($project['title']) ?> <span class="badge"><?= e($project['status']) ?></span></h2>
    <p class="muted"><?= e($project['description']) ?: 'No description.' ?> · Aspect <?= e($project['aspect_ratio']) ?> · <?= (int) $project['total_scenes'] ?> scenes · <?= (int) $project['total_duration_sec'] ?>s total</p>
  </div>
  <div class="row">
    <a class="btn btn-secondary btn-sm" href="<?= url('/projects/' . $project['id'] . '/storyboard') ?>">Storyboard</a>
    <a class="btn btn-secondary btn-sm" href="<?= url('/projects/' . $project['id'] . '/captions') ?>">Captions</a>
    <a class="btn btn-secondary btn-sm" href="<?= url('/projects/' . $project['id'] . '/export') ?>">Export</a>
    <a class="btn btn-secondary btn-sm" href="<?= url('/projects/' . $project['id'] . '/edit') ?>">Edit</a>
    <form method="post" action="<?= url('/projects/' . $project['id'] . '/archive') ?>">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <button class="btn btn-secondary btn-sm" type="submit">Archive</button>
    </form>
    <form method="post" action="<?= url('/projects/' . $project['id'] . '/delete') ?>" data-confirm="Delete this project? This cannot be undone.">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <button class="btn btn-danger btn-sm" type="submit">Delete</button>
    </form>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h3>Scenes (<?= count($scenes) ?>)</h3>
    <?php if (!$scenes): ?><div class="empty-state">No scenes yet. Open the storyboard editor to add one.</div><?php else: ?>
    <div class="table-wrap"><table class="table">
      <tr><th>#</th><th>Title</th><th>Duration</th><th>Status</th></tr>
      <?php foreach ($scenes as $s): ?>
      <tr>
        <td><?= (int) $s['scene_no'] ?></td>
        <td><?= e($s['title']) ?></td>
        <td><?= (int) $s['duration_sec'] ?>s</td>
        <td><span class="badge"><?= e($s['status']) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>Clips</h3>
    <?php if (!$clips): ?><div class="empty-state">No clips yet. Upload one or request a render.</div><?php else: ?>
    <div class="table-wrap"><table class="table">
      <tr><th>Title</th><th>Review</th><th>Size</th></tr>
      <?php foreach ($clips as $c): ?>
      <tr>
        <td><a href="<?= url('/clips/' . $c['id']) ?>"><?= e($c['title']) ?></a></td>
        <td><span class="badge <?= $c['review_status'] === 'approved' ? 'badge-success' : ($c['review_status'] === 'rejected' ? 'badge-error' : '') ?>"><?= e($c['review_status']) ?></span></td>
        <td class="muted"><?= $c['file_size'] ? round($c['file_size'] / 1024, 1) . ' KB' : '—' ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
</div>

<?php if ($exports): ?>
<div class="card mt-4">
  <h3>Recent exports</h3>
  <table class="table">
    <tr><th>Format</th><th>Status</th><th>Created</th><th></th></tr>
    <?php foreach ($exports as $ex): ?>
    <tr>
      <td><?= e($ex['format']) ?></td>
      <td><span class="badge <?= $ex['status'] === 'succeeded' ? 'badge-success' : ($ex['status'] === 'failed' ? 'badge-error' : '') ?>"><?= e($ex['status']) ?></span></td>
      <td class="muted"><?= e($ex['created_at']) ?></td>
      <td><?php if ($ex['file_path']): ?><a href="<?= url('/exports/' . $ex['id'] . '/download') ?>">Download</a><?php else: ?><span class="muted"><?= e($ex['error_message'] ?? '') ?></span><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
