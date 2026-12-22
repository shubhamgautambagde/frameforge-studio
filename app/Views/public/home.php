<section class="hero">
  <h1>Turn scenes into review-ready video sequences</h1>
  <p class="lead">FrameForge Studio organizes your storyboard, render requests, clip reviews and caption exports in one secure PHP workflow.</p>
  <div class="hero-actions">
    <a class="btn btn-primary" href="<?= url('/register') ?>">Start free</a>
    <a class="btn btn-secondary" href="<?= url('/features') ?>">See features</a>
  </div>
</section>

<section class="grid grid-4 mt-4">
  <div class="card"><div class="stat-num"><?= (int) ($stats['projects'] ?? 0) ?></div><div class="stat-label">Projects tracked</div></div>
  <div class="card"><div class="stat-num"><?= (int) ($stats['clips'] ?? 0) ?></div><div class="stat-label">Clips in library</div></div>
  <div class="card"><div class="stat-num"><?= (int) ($stats['jobs'] ?? 0) ?></div><div class="stat-label">Render jobs logged</div></div>
  <div class="card"><div class="stat-num"><?= (int) ($stats['plans'] ?? 0) ?></div><div class="stat-label">Published plans</div></div>
</section>

<section class="grid grid-3 mt-4">
  <div class="card"><h3>Storyboard editor</h3><p class="muted">Order scenes, prompts, voice-over text, captions and per-scene durations in one board.</p></div>
  <div class="card"><h3>Render queue</h3><p class="muted">Request AI renders with credit reservations; failures and retries are recorded honestly.</p></div>
  <div class="card"><h3>Review &amp; export</h3><p class="muted">Approve clips, build caption tracks and export SRT plus project manifests.</p></div>
</section>
