<div class="row spread mb-4">
  <h2>Captions · <?= e($project['title']) ?></h2>
  <a class="btn btn-secondary btn-sm" href="<?= url('/projects/' . $project['id']) ?>">Back</a>
</div>

<div class="card mb-4">
  <h3>Add caption track</h3>
  <form method="post" action="<?= url('/projects/' . $project['id'] . '/captions/tracks') ?>" class="row" style="gap:12px">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input class="input" name="language" placeholder="Language code, e.g. en" required style="max-width:160px">
    <input class="input" name="label" placeholder="Label, e.g. English (CC)" style="max-width:260px">
    <button class="btn btn-primary" type="submit">Add track</button>
  </form>
</div>

<?php if (!$tracks): ?>
<div class="empty-state">No caption tracks yet. Add one above, then time your cues.</div>
<?php else: ?>
  <?php foreach ($tracks as $track): $cues = $cuesByTrack[(int) $track['id']] ?? []; ?>
  <div class="card">
    <div class="row spread">
      <h3><?= e($track['label']) ?> <span class="badge"><?= e($track['language']) ?></span> <span class="muted"><?= (int) $track['total_cues'] ?> cues</span></h3>
      <a class="btn btn-sm btn-secondary" href="<?= url('/caption-tracks/' . $track['id'] . '/srt') ?>">Download SRT</a>
    </div>
    <form method="post" action="<?= url('/caption-tracks/' . $track['id'] . '/cues') ?>" class="mt-4">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <table class="table">
        <thead><tr><th style="width:140px">Start (ms)</th><th style="width:140px">End (ms)</th><th>Text</th></tr></thead>
        <tbody>
        <?php foreach ($cues as $cue): ?>
          <tr>
            <td><input class="input" name="cues[][start_ms]" value="<?= (int) $cue['start_ms'] ?>"></td>
            <td><input class="input" name="cues[][end_ms]" value="<?= (int) $cue['end_ms'] ?>"></td>
            <td><input class="input" name="cues[][text]" value="<?= e($cue['text']) ?>"></td>
          </tr>
        <?php endforeach; ?>
        <tr>
          <td><input class="input" name="cues[][start_ms]" placeholder="0"></td>
          <td><input class="input" name="cues[][end_ms]" placeholder="2000"></td>
          <td><input class="input" name="cues[][text]" placeholder="New cue text"></td>
        </tr>
        </tbody>
      </table>
      <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Save cues</button></div>
    </form>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
