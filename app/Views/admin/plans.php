<h2>Plans &amp; entitlements</h2>
<div class="table-wrap card mb-4"><table class="table">
  <tr><th>Slug</th><th>Name</th><th>Price</th><th>Credits/mo</th><th>Projects</th><th>Scenes/project</th><th>Upload MB</th><th>Status</th></tr>
  <?php foreach ($all as $p): ?>
  <tr>
    <td><?= e($p['slug']) ?></td>
    <td><?= e($p['name']) ?></td>
    <td><?= e($p['currency']) ?> <?= e(number_format((float) $p['price_monthly'], 2)) ?></td>
    <td><?= (int) $p['render_credits_monthly'] ?></td>
    <td><?= (int) $p['max_projects'] ?></td>
    <td><?= (int) $p['max_scenes_per_project'] ?></td>
    <td><?= (int) $p['max_upload_mb'] ?></td>
    <td><span class="badge"><?= e($p['status']) ?></span></td>
  </tr>
  <?php endforeach; ?>
</table></div>

<div class="card">
  <h3>Add / update plan</h3>
  <form method="post" action="<?= url('/admin/plans') ?>" class="form-grid">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="grid grid-3">
      <div><label>Name</label><input class="input" name="name" required></div>
      <div><label>Slug</label><input class="input" name="slug" required></div>
      <div><label>Currency</label><input class="input" name="currency" value="INR"></div>
    </div>
    <div class="grid grid-3">
      <div><label>Monthly price (decimal)</label><input class="input" type="number" step="0.01" name="price_monthly" value="0.00" required></div>
      <div><label>Monthly credits</label><input class="input" type="number" name="render_credits_monthly" value="10"></div>
      <div><label>Status</label><select class="input" name="status"><option value="active">active</option><option value="inactive">inactive</option></select></div>
    </div>
    <div class="grid grid-3">
      <div><label>Max projects</label><input class="input" type="number" name="max_projects" value="3"></div>
      <div><label>Max scenes / project</label><input class="input" type="number" name="max_scenes_per_project" value="20"></div>
      <div><label>Max upload MB</label><input class="input" type="number" name="max_upload_mb" value="10"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save plan</button></div>
    <p class="hint">Prices are decimal values stored server-side; the browser never supplies totals at checkout.</p>
  </form>
</div>
