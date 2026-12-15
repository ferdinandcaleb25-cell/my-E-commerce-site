<?php
/* The cart is kept in the visitor's session on the server. */
$cart = $_SESSION['cart'] ?? [];
if ($method === 'POST') {
    $id = (int)input('id');
    $p = row('SELECT id, type FROM products WHERE id = ? AND is_published = 1', [$id]);
    $qty = input('action') === 'add' ? ($cart[$id] ?? 0) + 1 : (int)input('quantity');
    if (!$p || $qty < 1) unset($cart[$id]);
    elseif (count($cart) < 30 || isset($cart[$id])) $cart[$id] = $p['type'] === 'physical' ? min(20, $qty) : 1;
    $_SESSION['cart'] = $cart;
    redirect('/cart', 'Cart updated.');
}
$items = []; $subtotal = 0; $physical = false;
foreach ($cart as $id => $qty) {
    $p = row('SELECT * FROM products WHERE id = ? AND is_published = 1', [$id]);
    if (!$p) { unset($_SESSION['cart'][$id]); continue; }
    $price = (int)($p['sale_price'] ?: $p['price']);
    $items[] = $p + ['quantity' => $qty, 'line' => $price * $qty];
    $subtotal += $price * $qty;
    $physical = $physical || $p['type'] === 'physical';
}
view('cart', ['points' => user() ? points_balance((int)user()['id']) : 0,
    'saved' => user() ? row('SELECT * FROM addresses WHERE user_id = ? ORDER BY id DESC LIMIT 1', [user()['id']]) : null,
    'title' => 'Your cart', 'items' => $items, 'subtotal' => $subtotal, 'physical' => $physical,
    'zones' => all('SELECT * FROM shipping_zones WHERE is_active = 1 ORDER BY state, method')]);
