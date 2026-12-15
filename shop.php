<?php
$where = ['p.is_published = 1']; $args = [];
$term = input('q', 80);
if ($term !== '') {
    $where[] = '(p.title LIKE ? OR p.author LIKE ? OR p.keywords LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    array_push($args, ...array_fill(0, 5, '%' . str_replace(['%', '_'], '', $term) . '%'));
}
if (input('category') !== '') { $where[] = 'c.slug = ?'; $args[] = input('category'); }
if (in_array(input('level'), LEVELS, true)) { $where[] = 'p.level = ?'; $args[] = input('level'); }
if (in_array(input('type'), ['digital', 'physical'], true)) { $where[] = 'p.type = ?'; $args[] = input('type'); }
if ((float)input('min') > 0) { $where[] = 'COALESCE(p.sale_price, p.price) >= ?'; $args[] = (int)round((float)input('min') * 100); }
if ((float)input('max') > 0) { $where[] = 'COALESCE(p.sale_price, p.price) <= ?'; $args[] = (int)round((float)input('max') * 100); }
$sorts = ['newest' => 'p.created_at DESC', 'popular' => 'p.sales_count DESC', 'rating' => 'rating_avg DESC',
    'low' => 'COALESCE(p.sale_price, p.price) ASC', 'high' => 'COALESCE(p.sale_price, p.price) DESC'];
$order = $sorts[input('sort')] ?? $sorts['newest'];
$page = max(1, min(1000, (int)input('page')));
$filter = ' WHERE ' . implode(' AND ', $where);
$count = (int)val("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id $filter", $args);
view('shop', [
    'title' => 'Shop', 'page' => $page, 'pages' => max(1, (int)ceil($count / 12)), 'count' => $count,
    'products' => all(product_query() . "$filter ORDER BY $order, p.id DESC LIMIT 12 OFFSET " . (($page - 1) * 12), $args),
    'categories' => all('SELECT * FROM categories ORDER BY sort_order'),
]);
