<h2>Notifications</h2>
<div class="card">
  <?php if (!$items): ?>
  <div class="empty-state">You are all caught up.</div>
  <?php else: ?>
  <table class="table">
    <tr><th>Title</th><th>When</th><th>Status</th><th></th></tr>
    <?php foreach ($items as $n): ?>
    <tr>
      <td><?= e($n['title']) ?></td>
      <td class="muted"><?= e(date('m-d H:i', strtotime($n['created_at']))) ?></td>
      <td><?= $n['read_at'] ? '<span class="badge">read</span>' : '<span class="badge badge-info">new</span>' ?></td>
      <td><?php if (!$n['read_at']): ?>
        <form method="post" action="<?= url('/notifications/' . $n['id'] . '/read') ?>">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-sm btn-secondary">Mark read</button>
        </form>
      <?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
