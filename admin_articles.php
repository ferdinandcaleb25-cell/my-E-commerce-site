<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php' ?><h2>Study articles</h2>
<?php foreach ($articles as $a): ?><details class="panel" <?= $a ? '' : 'open' ?>><summary><?= $a ? e($a['title']) . ($a['is_published'] ? ' (live)' : ' (draft)') : 'New article' ?></summary>
<form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)($a['id'] ?? 0) ?>"><?= field('title', 'Title', $a['title'] ?? '') . field('body', 'Text', $a['body'] ?? '', 'textarea') . field('is_published', 'Published', $a['is_published'] ?? 0, 'checkbox') ?>
<button>Save</button><?php if ($a): ?> <button class="ghost" name="delete" value="1">Delete</button><?php endif ?></form></details><?php endforeach ?></div>
