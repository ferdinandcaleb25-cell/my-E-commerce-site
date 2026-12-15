<div class="wrap block narrow-page"><h1><?= e($title) ?></h1>
<?php $done = count(array_filter($lessons, fn($l) => $l['done'])) ?><p><?= $done ?> of <?= count($lessons) ?> lessons completed</p><progress max="<?= max(1, count($lessons)) ?>" value="<?= $done ?>"></progress>
<?php foreach ($lessons as $l): $src = video_embed((string)$l['video_url']) ?><section class="panel"><h2><?= e($l['title']) ?></h2>
  <?php if ($src): ?><iframe class="video" src="<?= e($src) ?>" title="<?= e($l['title']) ?>" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe><?php endif ?>
  <p><?= nl2br(e($l['notes'])) ?></p>
  <?php if ($l['done']): ?><p>✓ Completed</p><?php else: ?><form method="post"><?= csrf() ?><input type="hidden" name="lesson" value="<?= (int)$l['id'] ?>"><button>Mark as completed</button></form><?php endif ?>
</section><?php endforeach ?></div>
