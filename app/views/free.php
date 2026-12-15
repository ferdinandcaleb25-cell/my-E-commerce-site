<div class="wrap block narrow-page"><h1>Free downloads</h1>
<?php if (!$items): ?><p>New free resources are coming soon.</p><?php endif ?>
<?php foreach ($items as $f): ?><form class="panel" method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <h2><?= e($f['title']) ?></h2><p><?= e($f['description']) ?></p>
  <label>Your email<input type="email" name="email" required></label><button>Email it to me</button>
  <p><small>We will send the link and add you to our deals emails. Contact us to be removed.</small></p></form><?php endforeach ?></div>
