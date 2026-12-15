<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php';
$open = function (string $do, ?array $r) { echo '<form method="post" class="panel" enctype="multipart/form-data">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . (int)($r['id'] ?? 0) . '">'; };
$close = function (?array $r) { echo '<button>' . ($r ? 'Save' : 'Add') . '</button>' . ($r ? ' <button class="ghost" name="delete" value="1">Delete</button>' : '') . '</form>'; }; ?>
  <h2>Delivery areas and fees</h2>
  <?php foreach ($zones as $z) { $open('zone', $z);
    echo field('state', 'State', $z['state'] ?? '') . field('method', 'Method, e.g. Standard', $z['method'] ?? '') . field('fee', 'Fee (₦)', $z ? $z['fee'] / 100 : '', 'number') . field('is_active', 'Active', $z['is_active'] ?? 1, 'checkbox'); $close($z); } ?>
  <h2>Coupons (one use per customer)</h2>
  <?php foreach ($coupons as $c) { $open('coupon', $c);
    echo field('code', 'Code', $c['code'] ?? '') . field('percent_off', 'Percent off', $c['percent_off'] ?? '', 'number') . field('max_uses', 'Maximum uses (empty = no limit)', $c['max_uses'] ?? '', 'number') . field('is_active', 'Active', $c['is_active'] ?? 1, 'checkbox'); $close($c); } ?>
  <h2>Categories</h2>
  <?php foreach ($categories as $c) { $open('category', $c);
    echo field('name', 'Name', $c['name'] ?? '') . field('sort_order', 'Order', $c['sort_order'] ?? 0, 'number') . field('image', 'Image', '', 'file'); $close($c); } ?>
  <h2>Customers</h2><?php foreach ($customers as $c): ?><p><?= e($c['name']) ?> · <?= e($c['email']) ?> · <?= e(substr($c['created_at'], 0, 10)) ?></p><?php endforeach ?>
</div>
