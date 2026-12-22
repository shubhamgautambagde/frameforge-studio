<div class="row spread mb-4">
  <h2>Projects</h2>
  <a class="btn btn-primary" href="<?= url('/projects/create') ?>">New project</a>
</div>
<form method="get" class="card row mb-4" style="gap:12px">
  <input class="input" style="max-width:260px" name="q" placeholder="Search title" value="<?= e($filters['q'] ?? '') ?>">
  <select class="input" name="status" data-autosubmit>
    <option value="">All statuses</option>
    <?php foreach (['draft','storyboard','rendering','review','approved','exported','archived'] as $s): ?>
    <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-secondary" type="submit">Filter</button>
</form>

<?php if (!$projects): ?>
<div class="empty-state">No projects match. <a href="<?= url('/projects/create') ?>">Create one</a>.</div>
<?php else: ?>
<div class="table-wrap card"><table class="table">
  <tr><th>Title</th><th>Status</th><th>Scenes</th><th>Duration</th><th>Owner</th><th>Updated</th><th></th></tr>
  <?php foreach ($projects as $p): ?>
  <tr>
    <td><a href="<?= url('/projects/' . $p['id']) ?>"><?= e($p['title']) ?></a></td>
    <td><span class="badge"><?= e($p['status']) ?></span></td>
    <td><?= (int) $p['scene_count'] ?></td>
    <td><?= (int) $p['duration_sec'] ?>s</td>
    <td><?= e($p['owner_name'] ?? '') ?></td>
    <td class="muted"><?= e(date('Y-m-d', strtotime($p['updated_at']))) ?></td>
    <td><a class="btn btn-sm btn-secondary" href="<?= url('/projects/' . $p['id'] . '/storyboard') ?>">Storyboard</a></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
