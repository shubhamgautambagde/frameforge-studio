<div class="row spread mb-4">
  <h2>Clip library</h2>
</div>

<div class="card mb-4">
  <h3>Upload a clip or image</h3>
  <form method="post" action="<?= url('/clips/upload') ?>" enctype="multipart/form-data" class="form-grid">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="grid grid-3">
      <div><label>Title (optional)</label><input class="input" name="title"></div>
      <div><label>Project</label>
        <select class="input" name="project_id">
          <option value="">— none —</option>
          <?php foreach ($projects as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['title']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label>File (mp4, webm, png, jpg, webp; plan size limit)</label>
        <input class="input" type="file" name="file" accept="video/mp4,video/webm,image/png,image/jpeg,image/webp" required></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Upload</button></div>
  </form>
</div>

<form method="get" class="card row mb-4" style="gap:12px">
  <input class="input" style="max-width:220px" name="q" placeholder="Search title" value="<?= e($filters['q'] ?? '') ?>">
  <select class="input" name="review_status" data-autosubmit>
    <option value="">All review states</option>
    <?php foreach (['pending','approved','rejected'] as $r): ?>
    <option value="<?= $r ?>" <?= ($filters['review_status'] ?? '') === $r ? 'selected' : '' ?>><?= e($r) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if (!$clips): ?>
<div class="empty-state">No clips yet. Upload a file above.</div>
<?php else: ?>
<div class="grid grid-3">
  <?php foreach ($clips as $c): ?>
  <div class="card">
    <div class="scene-head"><h3><?= e($c['title']) ?></h3>
      <span class="badge <?= $c['review_status'] === 'approved' ? 'badge-success' : ($c['review_status'] === 'rejected' ? 'badge-error' : '') ?>"><?= e($c['review_status']) ?></span>
    </div>
    <div class="media-thumb">
      <?php if (str_starts_with((string) $c['mime_type'], 'image/')): ?>
        [image clip]
      <?php else: ?>
        [video clip] · <?= $c['duration_sec'] ? (int) $c['duration_sec'] . 's' : 'duration n/a' ?>
      <?php endif; ?>
    </div>
    <p class="scene-meta mt-2">Source: <?= e($c['source_kind']) ?> · <?= $c['file_size'] ? round($c['file_size'] / 1024, 1) . ' KB' : 'no file' ?> · by <?= e($c['creator_name'] ?? '') ?></p>
    <div class="review-row">
      <a class="btn btn-sm btn-secondary" href="<?= url('/clips/' . $c['id']) ?>">Open</a>
      <?php if ($c['review_status'] === 'pending'): ?>
      <form method="post" action="<?= url('/clips/' . $c['id'] . '/review') ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="decision" value="approved">
        <button class="btn btn-sm btn-primary">Approve</button>
      </form>
      <form method="post" action="<?= url('/clips/' . $c['id'] . '/review') ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="decision" value="rejected">
        <button class="btn btn-sm btn-danger">Reject</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
