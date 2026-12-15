<div class="wrap block narrow-page">
  <h1>Hello, <?= e($u['name']) ?></h1>
  <p class="buttons"><?php if (in_array($u['role'], STAFF, true)): ?><a class="button" href="/admin">Admin dashboard</a><?php endif ?></p>
  <form method="post" action="/logout"><?= csrf() ?><button class="ghost">Log out</button></form>
  <p class="panel">Your points: <strong><?= (int)$points ?></strong> (1 point = ₦1 at checkout)</p>
  <p><a href="/planner">My study plan</a> · <a href="/refer">Invite friends</a> · <a href="/practice">Practice tests</a> · <a href="/sell">Sell with us</a></p>
  <?php if ($courses): ?><h2>My courses</h2><?php foreach ($courses as $c): ?><p class="panel"><a href="/learn?id=<?= (int)$c['id'] ?>"><?= e($c['title']) ?></a> · <?= (int)$c['done'] ?>/<?= (int)$c['total'] ?> lessons</p><?php endforeach ?><?php endif ?>
  <h2>My downloads</h2>
  <?php if (!$files): ?><p>Digital purchases appear here after payment.</p><?php endif ?>
  <?php foreach ($files as $f): ?><p class="panel"><?= e($f['title']) ?> — <a href="/download?file=<?= (int)$f['id'] ?>">Download <?= e($f['label']) ?></a></p><?php endforeach ?>
  <h2>My orders</h2>
  <?php if (!$orders): ?><p>No orders yet.</p><?php endif ?>
  <?php foreach ($orders as $o): ?><p class="panel">#<?= (int)$o['id'] ?> · <?= e(substr($o['created_at'], 0, 10)) ?> · <?= naira((int)$o['total']) ?> · <strong><?= e($o['status']) ?></strong><?php if ($o['paid_at']): ?> · <a href="/receipt?id=<?= (int)$o['id'] ?>">Receipt</a><?php endif ?><?php if ($o['tracking']): ?><br>Tracking: <?= e($o['tracking']) ?><?php endif ?></p><?php endforeach ?>
  <?php if ($gifts): ?><h2>Gift cards I bought</h2><?php foreach ($gifts as $g): ?><p class="panel"><?= e($g['code']) ?> · <?= naira($g['left']) ?> left</p><?php endforeach ?><?php endif ?>
  <?php if ($addresses): ?><h2>Saved addresses</h2><?php foreach ($addresses as $a): ?><form method="post" class="panel"><?= csrf() ?><input type="hidden" name="address" value="<?= (int)$a['id'] ?>"><p><?= e("{$a['full_name']}, {$a['street']}, {$a['city']}") ?></p><button class="ghost" name="do" value="address-delete">Delete</button></form><?php endforeach ?><?php endif ?>
  <h2>Wishlist</h2>
  <?php if (!$wishes): ?><p>Nothing saved yet.</p><?php endif ?>
  <?php foreach ($wishes as $w): ?><p><a href="/product/<?= e($w['slug']) ?>"><?= e($w['title']) ?></a></p><?php endforeach ?>
  <h2>Account settings</h2>
  <form method="post"><?= csrf() ?><input type="hidden" name="do" value="profile"><label>Full name<input name="name" value="<?= e($u['name']) ?>" required></label><label>Phone<input name="phone" value="<?= e($u['phone']) ?>"></label><button>Save</button></form>
  <p><a href="/forgot">Change password</a></p>
  <h2>Support</h2>
  <?php foreach ($tickets as $t): ?><p class="panel"><strong><?= e($t['subject']) ?></strong> (<?= e($t['status']) ?>)<?php if ($t['reply']): ?><br>Reply: <?= e($t['reply']) ?><?php endif ?></p><?php endforeach ?>
  <form method="post"><?= csrf() ?><input type="hidden" name="do" value="ticket"><label>Subject<input name="subject" required></label><label>Message<textarea name="message" rows="4" required></textarea></label><button>Send</button></form>
</div>
