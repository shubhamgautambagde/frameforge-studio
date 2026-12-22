<h2>Edit project</h2>
<div class="card" style="max-width:640px">
  <form method="post" action="<?= url('/projects/' . $project['id']) ?>" class="form-grid">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div>
      <label for="title">Title</label>
      <input class="input" id="title" name="title" required value="<?= e($old['title'] ?? $project['title']) ?>">
      <?php if (!empty($errors['title'])): ?><div class="field-error"><?= e($errors['title'][0]) ?></div><?php endif; ?>
    </div>
    <div>
      <label for="description">Description</label>
      <textarea class="input" id="description" name="description"><?= e($old['description'] ?? $project['description']) ?></textarea>
    </div>
    <div>
      <label for="aspect_ratio">Aspect ratio</label>
      <select class="input" id="aspect_ratio" name="aspect_ratio">
        <?php foreach (['16:9','9:16','1:1','4:3'] as $v): ?>
        <option value="<?= $v ?>" <?= ($old['aspect_ratio'] ?? $project['aspect_ratio']) === $v ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Save changes</button>
      <a class="btn btn-secondary" href="<?= url('/projects/' . $project['id']) ?>">Back</a>
    </div>
  </form>
</div>
