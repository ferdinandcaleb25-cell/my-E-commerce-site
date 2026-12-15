<?php
$p = row(product_query() . ' WHERE p.slug = ? AND p.is_published = 1', [$slug]) ?? not_found();
if ($method === 'POST') {
    $u = require_user();
    $bought = val("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.user_id = ? AND i.product_id = ? AND o.status IN ('paid','processing','shipped','delivered')", [$u['id'], $p['id']]);
    if (!$bought) throw new RuleError('Only verified buyers can review this product.');
    $data = ['rating' => max(1, min(5, (int)input('rating'))), 'body' => input('body', 2000), 'is_approved' => 0];
    $id = val('SELECT id FROM reviews WHERE user_id = ? AND product_id = ?', [$u['id'], $p['id']]);
    $id ? update('reviews', $data, 'id', $id) : insert('reviews', $data + ['user_id' => $u['id'], 'product_id' => $p['id']]);
    redirect("/product/$slug", 'Thank you. Your review will appear after approval.');
}
view('product', [
    'also' => all(product_query() . ' WHERE p.is_published = 1 AND p.id IN (SELECT b.product_id FROM order_items a JOIN order_items b ON b.order_id = a.order_id AND b.product_id <> a.product_id
        JOIN orders o ON o.id = a.order_id WHERE a.product_id = ? AND o.paid_at IS NOT NULL) LIMIT 4', [$p['id']]),
    'images' => all('SELECT filename FROM product_images WHERE product_id = ?', [$p['id']]),
    'inside' => all('SELECT p.title, p.slug FROM bundle_items b JOIN products p ON p.id = b.product_id WHERE b.bundle_id = ?', [$p['id']]),
    'title' => $p['title'], 'description' => mb_substr((string)$p['description'], 0, 155), 'p' => $p, 'canonical' => "/product/$slug", 'ogImage' => $p['image'],
    'reviews' => all('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? AND r.is_approved = 1', [$p['id']]),
    'related' => all(product_query() . ' WHERE p.is_published = 1 AND p.category_id = ? AND p.id <> ? LIMIT 4', [$p['category_id'], $p['id']]),
]);
