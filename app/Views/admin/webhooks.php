<h2>Webhook events</h2>
<?php if (!$rows): ?><div class="empty-state">No provider webhooks received yet.</div><?php else: ?>
<div class="table-wrap card"><table class="table">
  <tr><th>Provider</th><th>Event</th><th>Signature</th><th>Processed</th><th>Received</th></tr>
  <?php foreach ($rows as $w): ?>
  <tr>
    <td><?= e($w['provider']) ?></td>
    <td><?= e($w['event_type']) ?></td>
    <td><span class="badge <?= $w['signature_verified'] ? 'badge-success' : 'badge-error' ?>"><?= $w['signature_verified'] ? 'verified' : 'invalid' ?></span></td>
    <td><?= $w['processed_at'] ? e($w['processed_at']) : '<span class="muted">pending (gateway disabled)</span>' ?></td>
    <td class="muted"><?= e($w['created_at']) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
