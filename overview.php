<?php
require __DIR__ . '/fields.php';
$u = require_role(STAFF);
if (!in_array($u['role'], MANAGERS, true)) redirect($u['role'] === 'support' ? '/admin/orders' : '/admin/products');
$sold = "status IN ('paid','processing','shipped','delivered')";
admin_view('overview', ['title' => 'Admin',
    'stats' => [
        'Revenue' => naira((int)val("SELECT COALESCE(SUM(total),0) FROM orders WHERE $sold")),
        'Paid orders' => val("SELECT COUNT(*) FROM orders WHERE $sold"),
        'Pending orders' => val("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
        'Customers' => val("SELECT COUNT(*) FROM users WHERE role = 'customer'"),
        'Products' => val('SELECT COUNT(*) FROM products'),
        'Digital sales' => naira((int)val("SELECT COALESCE(SUM(i.unit_price*i.quantity),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.type='digital' AND o.$sold")),
        'Physical sales' => naira((int)val("SELECT COALESCE(SUM(i.unit_price*i.quantity),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.type='physical' AND o.$sold")),
        'Subscribers' => val('SELECT COUNT(*) FROM subscribers'),
    ],
    'low' => all('SELECT title, stock FROM products WHERE type = \'physical\' AND is_published = 1 AND stock <= 5 ORDER BY stock LIMIT 20'),
    'months' => all("SELECT SUBSTR(paid_at,1,7) AS month, SUM(total) AS total FROM orders WHERE $sold GROUP BY SUBSTR(paid_at,1,7) ORDER BY month DESC LIMIT 12"),
    'best' => all('SELECT title, sales_count FROM products WHERE sales_count > 0 ORDER BY sales_count DESC LIMIT 5'),
    'recent' => all("SELECT id, total, status, paid_at FROM orders WHERE $sold ORDER BY paid_at DESC LIMIT 10"),
]);
