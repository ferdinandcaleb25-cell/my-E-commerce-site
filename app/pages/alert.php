<?php
$p = row('SELECT id, slug FROM products WHERE id = ? AND is_published = 1', [(int)input('id')]) ?? not_found();
$email = strtolower(input('email', 190));
if ($method !== 'POST' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !allow('alert', 5, 3600)) redirect("/product/{$p['slug']}", 'Enter a valid email, or try again later.', true);
if (!val('SELECT 1 FROM stock_alerts WHERE product_id = ? AND email = ?', [$p['id'], $email])) insert('stock_alerts', ['product_id' => $p['id'], 'email' => $email]);
redirect("/product/{$p['slug']}", 'We will email you once when it is back.');
