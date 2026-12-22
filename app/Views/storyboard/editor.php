<div class="row spread mb-4">
  <div>
    <h2>Storyboard · <?= e($project['title']) ?></h2>
    <p class="muted">Board v<?= (int) $board['version'] ?> · <?= count($scenes) ?> scenes · narration style: <?= e($board['narration_style']) ?></p>
  </div>
  <a class="btn btn-secondary btn-sm" href="<?= url('/projects/' . $project['id']) ?>">Back to project</a>
</div>

<div class="card mb-4">
  <h3>Add scene</h3>
  <form method="post" action="<?= url('/projects/' . $project['id'] . '/scenes') ?>" class="form-grid">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="grid grid-2">
      <div><label for="title">Scene title</label><input class="input" id="title" name="title" required></div>
      <div><label for="duration_sec">Duration (seconds, <?= (int) config('limits.scene_min_seconds', 2) ?>–<?= (int) config('limits.scene_max_seconds', 600) ?>)</label>
        <input class="input" type="number" id="duration_sec" name="duration_sec" min="2" max="600" value="5" required></div>
    </div>
    <div><label for="prompt_text">Visual prompt</label><textarea class="input" id="prompt_text" name="prompt_text" placeholder="Describe the shot, camera motion and style"></textarea></div>
    <div class="grid grid-2">
      <div><label for="voiceover_text">Voice-over text</label><textarea class="input" id="voiceover_text" name="voiceover_text"></textarea></div>
      <div><label for="caption_text">On-screen caption</label><input class="input" id="caption_text" name="caption_text"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Add scene</button></div>
  </form>
</div>

<?php if (!$scenes): ?>
<div class="empty-state">The board is empty. Add your first scene above.</div>
<?php else: ?>
<div class="timeline">
  <?php foreach ($scenes as $s): ?>
  <div class="card scene-card">
    <div class="scene-head">
      <h3>#<?= (int) $s['scene_no'] ?> · <?= e($s['title']) ?></h3>
      <div class="row">
        <span class="badge"><?= e($s['status']) ?></span>
        <?php foreach ($jobsByScene[$s['id']] ?? [] as $j): ?>
          <span class="badge <?= $j['status'] === 'failed' ? 'badge-error' : 'badge-info' ?>">job: <?= e($j['status']) ?><?= $j['error_code'] ? ' (' . e($j['error_code']) . ')' : '' ?></span>
        <?php endforeach; ?>
        <?php foreach ($clipsByScene[$s['id']] ?? [] as $c): ?>
          <span class="badge <?= $c['review_status'] === 'approved' ? 'badge-success' : '' ?>">clip: <?= e($c['review_status']) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <p class="scene-meta"><?= (int) $s['duration_sec'] ?>s · <?= e($s['visual_style'] ?: 'default style') ?></p>
    <?php if ($s['prompt_text']): ?><p><?= e($s['prompt_text']) ?></p><?php endif; ?>
    <?php if ($s['voiceover_text']): ?><p class="muted">Voice-over: <?= e($s['voiceover_text']) ?></p><?php endif; ?>

    <form method="post" action="<?= url('/scenes/' . $s['id']) ?>" class="form-grid mt-2">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div class="grid grid-2">
        <div><label>Title</label><input class="input" name="title" value="<?= e($s['title']) ?>"></div>
        <div><label>Duration (s)</label><input class="input" type="number" name="duration_sec" value="<?= (int) $s['duration_sec'] ?>" min="2" max="600"></div>
      </div>
      <div><label>Prompt</label><textarea class="input" name="prompt_text"><?= e($s['prompt_text']) ?></textarea></div>
      <div class="row">
        <button class="btn btn-secondary btn-sm" type="submit">Save scene</button>
        <button class="btn btn-primary btn-sm" formaction="<?= url('/jobs') ?>" formmethod="post" name="scene_id" value="<?= (int) $s['id'] ?>">Request render</button>
        <button class="btn btn-danger btn-sm" formaction="<?= url('/scenes/' . $s['id'] . '/delete') ?>" formmethod="post" data-confirm="Delete this scene?">Delete</button>
      </div>
    </form>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<p class="hint mt-4">Render requests reserve credits immediately. If no provider is connected, the job fails with <code>provider_disabled</code> and the credits are released automatically.</p>
