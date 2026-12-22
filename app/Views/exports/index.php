<div class="row spread mb-4">
  <h2>Export · <?= e($project['title']) ?></h2>
  <a class="btn btn-secondary btn-sm" href="<?= url('/projects/' . $project['id']) ?>">Back</a>
</div>

<div class="card mb-4">
  <h3>Create export</h3>
  <p class="muted">Approved clips in this project: <strong><?= (int) $approvedCount ?></strong>. Manifests require at least one approved clip.</p>
  <div class="row">
    <?php foreach (['srt' => 'Caption SRT', 'manifest_json' => 'Project JSON', 'manifest_zip' => 'ZIP manifest + captions'] as $format => $label): ?>
    <form method="post" action="<?= url('/exports') ?>">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="project_id" value="<?= (int) $project['id'] ?>">
      <input type="hidden" name="format" value="<?= $format ?>">
      <button class="btn btn-secondary" type="submit"><?= e($label) ?></button>
    </form>
    <?php endforeach; ?>
  </div>
  <div class="alert alert-warn mt-4">
    MP4 video output requires a connected AI render provider.
    <?php if (!$providerConfigured): ?>Currently disabled; the button below records an honest failure and charges nothing.<?php endif; ?>
    <form method="post" action="<?= url('/exports') ?>" class="mt-2">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="project_id" value="<?= (int) $project['id'] ?>">
      <input type="hidden" name="format" value="video_mp4">
      <button class="btn btn-danger btn-sm" type="submit">Request MP4 render export</button>
    </form>
  </div>
</div>

<div class="card">
  <h3>Export history</h3>
  <?php if (!$exports): ?><div class="empty-state">No exports yet.</div><?php else: ?>
  <table class="table">
    <tr><th>Format</th><th>Status</th><th>Credits</th><th>Created</th><th>Result</th></tr>
    <?php foreach ($exports as $ex): ?>
    <tr>
      <td><?= e($ex['format']) ?></td>
      <td><span class="badge <?= $ex['status'] === 'succeeded' ? 'badge-success' : ($ex['status'] === 'failed' ? 'badge-error' : 'badge-info') ?>"><?= e($ex['status']) ?></span></td>
      <td><?= (int) $ex['credits_cost'] ?></td>
      <td class="muted"><?= e($ex['created_at']) ?></td>
      <td>
        <?php if ($ex['file_path']): ?><a href="<?= url('/exports/' . $ex['id'] . '/download') ?>">Download</a>
        <?php else: ?><span class="muted"><?= e($ex['error_message'] ?? '') ?></span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
