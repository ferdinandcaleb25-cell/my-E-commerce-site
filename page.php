<div class="wrap block narrow-page"><h1><?= e($pg['title']) ?></h1><p><?= nl2br(e($pg['body'])) ?></p>
<?php if ($pg['slug'] === 'contact'): ?><p><?php foreach (['email', 'phone', 'address'] as $k) if (brand($k)) echo e(brand($k)) . '<br>' ?></p><?php endif ?></div>
