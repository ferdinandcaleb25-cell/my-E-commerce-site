<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php' ?>
  <h2>Reviews waiting for approval</h2>
  <?php foreach ($reviews as $r): ?><form method="post" class="panel"><?= csrf() ?><input type="hidden" name="do" value="review"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <p><?= e($r['title']) ?>: <?= (int)$r['rating'] ?>/5. <?= e($r['body']) ?></p><button>Approve</button> <button class="ghost" name="delete" value="1">Delete</button></form><?php endforeach ?>
  <h2>Support requests</h2>
  <?php foreach ($tickets as $t): ?><form method="post" class="panel"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
    <p><strong><?= e($t['subject']) ?></strong> from <?= e($t['email']) ?><br><?= e($t['message']) ?></p><label>Reply<textarea name="reply" required></textarea></label><button>Reply and close</button></form><?php endforeach ?>
</div>
