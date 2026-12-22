<h2>Clip moderation</h2>
<?php if (!$rows): ?><div class="empty-state">No clips awaiting moderation.</div><?php else: ?>
<div class="table-wrap card"><table class="table">
  <tr><th>Clip</th><th>Workspace</th><th>Uploader</th><th>Review</th><th>Actions</th></tr>
  <?php foreach ($rows as $c): ?>
  <tr>
    <td><?= e($c['title']) ?><div class="muted"><?= e($c['mime_type'] ?? '') ?> · <?= $c['file_size'] ? round($c['file_size']/1024,1).' KB' : '' ?></div></td>
    <td><?= e($c['workspace_name'] ?? '') ?></td>
    <td><?= e($c['full_name'] ?? '') ?></td>
    <td><span class="badge"><?= e($c['review_status']) ?></span></td>
    <td class="row">
      <form method="post" action="<?= url('/admin/moderation/' . $c['id']) ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="decision" value="approved">
        <button class="btn btn-sm btn-primary">Approve</button>
      </form>
      <form method="post" action="<?= url('/admin/moderation/' . $c['id']) ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="decision" value="rejected">
        <button class="btn btn-sm btn-secondary">Reject</button>
      </form>
      <form method="post" action="<?= url('/admin/moderation/' . $c['id']) ?>" data-confirm="Remove this clip from all libraries?">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="decision" value="remove">
        <button class="btn btn-sm btn-danger">Remove</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
