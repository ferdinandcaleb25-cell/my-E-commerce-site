<div class="wrap block narrow-page">
<?php if ($a): ?><h1><?= e($a['title']) ?></h1><p><?= nl2br(e($a['body'])) ?></p><p><a href="/articles">All study tips</a></p>
<?php else: ?><h1>Study tips</h1><?php if (!$list): ?><p>Articles are coming soon.</p><?php endif ?>
<?php foreach ($list as $x): ?><p class="panel"><a href="/articles/<?= e($x['slug']) ?>"><strong><?= e($x['title']) ?></strong></a><br><?= e(mb_substr((string)$x['body'], 0, 140)) ?></p><?php endforeach ?><?php endif ?></div>
