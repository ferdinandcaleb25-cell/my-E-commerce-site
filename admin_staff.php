<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php' ?><h2>Staff logins</h2>
<?php foreach ($staff as $s): ?><p class="panel"><?= e($s['name']) ?> · <?= e($s['email']) ?> · <strong><?= e(str_replace('_', ' ', $s['role'])) ?></strong></p><?php endforeach ?>
<form method="post"><?= csrf() ?><?= field('name', 'Name (new staff)') . field('email', 'Email', '', 'email') . field('role', 'Role', 'support', 'select', $roles) ?><button>Save</button></form></div>
