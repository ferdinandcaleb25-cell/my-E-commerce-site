<div class="wrap block narrow-page"><h1>Scholarships and internships</h1><p>Always confirm details on the organiser's own website. Never pay anyone to apply.</p>
<?php if (!$items): ?><p>Nothing open right now. Check back soon.</p><?php endif ?>
<?php foreach ($items as $o): ?><article class="panel"><small class="category"><?= e(ucfirst($o['kind'])) ?></small><h2><?= e($o['title']) ?></h2><p><?= e($o['organisation']) ?></p><p><?= nl2br(e($o['summary'])) ?></p>
  <?php if ($o['deadline']): ?><p><strong>Deadline: <?= e($o['deadline']) ?></strong></p><?php endif ?><a href="<?= e($o['link']) ?>" target="_blank" rel="noopener nofollow">Official page</a></article><?php endforeach ?></div>
