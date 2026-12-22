<div class="row spread mb-4">
  <h2><?= e($clip['title']) ?></h2>
  <span class="badge <?= $clip['review_status'] === 'approved' ? 'badge-success' : ($clip['review_status'] === 'rejected' ? 'badge-error' : '') ?>"><?= e($clip['review_status']) ?></span>
</div>
<div class="grid grid-2">
  <div class="card">
    <div class="media-thumb" style="min-height:180px;display:flex;align-items:center;justify-content:center">
      <?php if ($clip['storage_path'] && \Services\ClipService::absolutePath($clip)): ?>
        <?= str_starts_with((string) $clip['mime_type'], 'image/')
          ? '<img src="' . url('/clips/' . $clip['id'] . '/download') . '" alt="' . e($clip['title']) . '" style="max-height:220px;border-radius:8px">'
          : '<video controls src="' . url('/clips/' . $clip['id'] . '/download') . '" style="max-height:220px;border-radius:8px"></video>' ?>
      <?php else: ?>
        <div>Media file unavailable (<?= e($clip['status']) ?>).</div>
      <?php endif; ?>
    </div>
    <div class="review-row mt-4">
      <?php if (\Services\ClipService::absolutePath($clip)): ?>
      <a class="btn btn-secondary btn-sm" href="<?= url('/clips/' . $clip['id'] . '/download') ?>">Download</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="card">
    <h3>Details</h3>
    <table class="table">
      <tr><th>Source</th><td><?= e($clip['source_kind']) ?></td></tr>
      <tr><th>Status</th><td><?= e($clip['status']) ?></td></tr>
      <tr><th>Dimensions</th><td><?= $clip['width'] ? (int) $clip['width'] . ' × ' . (int) $clip['height'] : '—' ?></td></tr>
      <tr><th>Size</th><td><?= $clip['file_size'] ? round($clip['file_size'] / 1024, 1) . ' KB' : '—' ?></td></tr>
      <tr><th>Uploaded by</th><td><?= e($clip['created_by'] ?: '—') ?></td></tr>
      <tr><th>Reviewed by</th><td><?= e($clip['reviewed_by'] ?: '—') ?> <?= $clip['reviewed_at'] ? e($clip['reviewed_at']) : '' ?></td></tr>
      <tr><th>Review note</th><td><?= e($clip['review_note'] ?: '—') ?></td></tr>
    </table>
    <?php if ($clip['review_status'] === 'pending'): ?>
    <form method="post" action="<?= url('/clips/' . $clip['id'] . '/review') ?>" class="form-grid mt-4">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div><label>Review note (optional)</label><textarea class="input" name="review_note"></textarea></div>
      <div class="row">
        <button class="btn btn-primary" name="decision" value="approved">Approve</button>
        <button class="btn btn-danger" name="decision" value="rejected">Reject</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<p class="mt-4"><a href="<?= url('/clips') ?>">← Back to library</a></p>
