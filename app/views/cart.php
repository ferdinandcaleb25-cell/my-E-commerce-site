<div class="wrap block narrow-page">
  <h1>Your cart</h1>
  <?php if (!$items): ?><p>Your cart is empty. <a href="/shop">Browse products</a></p><?php return; endif ?>
  <?php foreach ($items as $i): ?>
    <form class="panel line" method="post" action="/cart"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
      <strong><?= e($i['title']) ?></strong>
      <?php if ($i['type'] === 'physical'): ?><input type="number" name="quantity" min="1" max="20" value="<?= (int)$i['quantity'] ?>" aria-label="Quantity"><button class="ghost">Update</button><?php endif ?>
      <span><?= naira($i['line']) ?></span>
      <button class="ghost" name="quantity" value="0" formnovalidate>Remove</button>
    </form>
  <?php endforeach ?>
  <p class="price">Subtotal: <?= naira($subtotal) ?></p>
  <form method="post" action="/checkout"><?= csrf() ?>
    <?php if (!user()): ?><h2>Your details</h2><p>No account needed. <a href="/login?next=/cart">Log in</a> if you have one.</p>
      <label>Name<input name="name" required></label><label>Email<input type="email" name="email" required></label><?php endif ?>
    <?php if ($physical): ?>
      <h2>Delivery</h2>
      <?php if (!$zones): ?><p>Delivery is not set up yet. Please contact support.</p><?php endif ?>
      <label>Delivery option<select name="zone" required><option value="">Choose your state</option><?php foreach ($zones as $z): ?><option value="<?= (int)$z['id'] ?>"><?= e("{$z['state']}: {$z['method']}") ?> (+<?= naira((int)$z['fee']) ?>)</option><?php endforeach ?></select></label>
      <label>Full name<input name="full_name" value="<?= e($saved['full_name'] ?? '') ?>" required></label><label>Phone<input name="phone" type="tel" value="<?= e($saved['phone'] ?? '') ?>" required></label>
      <label>Street address<input name="street" value="<?= e($saved['street'] ?? '') ?>" required></label><label>City<input name="city" value="<?= e($saved['city'] ?? '') ?>" required></label>
      <?php if (user()): ?><label class="check"><input type="checkbox" name="save_address" value="1"> Save this address</label><?php endif ?>
    <?php endif ?>
    <label>Coupon code (optional)<input name="coupon"></label><label>Gift card code (optional)<input name="gift"></label>
    <?php if ($points): ?><label class="check"><input type="checkbox" name="use_points" value="1"> Use my points (<?= (int)$points ?> = <?= naira($points * 100) ?>)</label><?php endif ?>
    <button>Pay with Paystack</button>
  </form>
</div>
