<h2>Workspaces</h2>
<div class="table-wrap card"><table class="table">
  <tr><th>Name</th><th>Plan</th><th>Members</th><th>Projects</th><th>Credits</th><th>Status</th></tr>
  <?php foreach ($rows as $w): ?>
  <tr>
    <td><?= e($w['name']) ?><div class="muted">/<?= e($w['slug']) ?></div></td>
    <td><?= e($w['plan_name'] ?? '—') ?></td>
    <td><?= (int) $w['member_count'] ?></td>
    <td><?= (int) $w['project_count'] ?></td>
    <td><?= (int) $w['credits_balance'] ?></td>
    <td><span class="badge"><?= e($w['status']) ?></span></td>
  </tr>
  <?php endforeach; ?>
</table></div>
