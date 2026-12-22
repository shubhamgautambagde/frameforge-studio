<h1>Contact</h1>
<?php if (!empty($sent)): ?>
  <div class="alert alert-success">Thanks — your message has been recorded. We reply via the contact channel configured by the owner.</div>
<?php else: ?>
<div class="card" style="max-width:620px">
  <form method="post" action="<?= url('/contact') ?>" class="form-grid">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div>
      <label for="name">Name</label>
      <input class="input" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" required>
      <?php if (!empty($errors['name'])): ?><div class="field-error"><?= e($errors['name'][0]) ?></div><?php endif; ?>
    </div>
    <div>
      <label for="email">Email</label>
      <input class="input" type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required>
      <?php if (!empty($errors['email'])): ?><div class="field-error"><?= e($errors['email'][0]) ?></div><?php endif; ?>
    </div>
    <div>
      <label for="message">Message</label>
      <textarea class="input" id="message" name="message" required><?= e($old['message'] ?? '') ?></textarea>
      <?php if (!empty($errors['message'])): ?><div class="field-error"><?= e($errors['message'][0]) ?></div><?php endif; ?>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Send message</button></div>
  </form>
</div>
<?php endif; ?>
