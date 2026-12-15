<div class="wrap block narrow-page"><h1>Sell with us</h1>
<?php if (!$seller): ?><p>Sell your own notes, templates, books or student products. We keep a commission on each sale.</p>
  <form method="post"><?= csrf() ?><label>Shop or creator name<input name="shop_name" required></label><label>What will you sell?<textarea name="about" required></textarea></label>
  <label class="check"><input type="checkbox" name="agree" value="1" required> I will only sell what I made or have permission to sell.</label><button>Apply</button></form>
<?php elseif ($seller['status'] !== 'approved'): ?><p>Your application is <?= e($seller['status']) ?>.</p>
<?php else: ?>
  <p class="panel">Earned: <?= naira($balance['earned']) ?><br>Paid to you: <?= naira($balance['paid']) ?><br><strong>Owed: <?= naira($balance['owed']) ?></strong><br><small>Commission: <?= (int)$seller['commission'] ?>%. We contact you to arrange payment.</small></p>
  <h2>Your products</h2><?php foreach ($products as $p): ?><p><?= e($p['title']) ?> · <?= naira((int)$p['price']) ?> · <?= $p['is_published'] ? 'Live' : 'Waiting for review' ?> · <?= (int)$p['sales_count'] ?> sold</p><?php endforeach ?>
  <h2>Submit a product</h2><form method="post" enctype="multipart/form-data"><?= csrf() ?><label>Title<input name="title" required></label>
  <label>Type<select name="type"><option value="digital">Digital</option><option value="physical">Physical</option></select></label>
  <label>Price (₦)<input type="number" name="price" min="100" required></label><label>Stock (physical only)<input type="number" name="stock" min="0" value="0"></label>
  <label>Description<textarea name="description" rows="4" required></textarea></label><label>Picture<input type="file" name="image"></label><label>File (digital only)<input type="file" name="file"></label><button>Submit for review</button></form>
<?php endif ?></div>
