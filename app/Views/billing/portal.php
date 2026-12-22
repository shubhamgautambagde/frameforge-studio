<h2>Billing portal</h2>
<div class="grid grid-3 mb-4">
  <div class="card"><div class="stat-num"><?= e($summary['plan']) ?></div><div class="stat-label">Current plan</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['credits_balance'] ?></div><div class="stat-label">Credits balance</div></div>
  <div class="card"><div class="stat-num"><?= (int) $summary['clips'] ?></div><div class="stat-label">Clips stored</div></div>
</div>

<?php if (!$checkoutEnabled): ?>
<div class="alert alert-warn">Payment gateway not configured. Plan changes and invoices are recorded only after the owner enables a verified provider; this page intentionally shows no fake charges.</div>
<?php endif; ?>

<div class="card">
  <h3>Invoices &amp; transactions</h3>
  <?php if (!$invoices): ?>
  <div class="empty-state">No transactions yet.</div>
  <?php else: ?>
  <table class="table">
    <tr><th>Date</th><th>Provider</th><th>Amount</th><th>Status</th></tr>
    <?php foreach ($invoices as $tx): ?>
    <tr>
      <td class="muted"><?= e($tx['created_at']) ?></td>
      <td><?= e($tx['provider']) ?></td>
      <td><?= e($tx['currency']) ?> <?= e(number_format((float) $tx['amount'], 2)) ?></td>
      <td><span class="badge"><?= e($tx['status']) ?></span></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
