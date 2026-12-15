<?php
$u = require_user();
$o = row('SELECT o.*, u.name, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND o.paid_at IS NOT NULL', [(int)input('id')]) ?? not_found();
if ((int)$o['user_id'] !== (int)$u['id'] && !in_array($u['role'], SUPPORT, true)) not_found();
view('receipt', ['title' => "Receipt #{$o['id']}", 'o' => $o, 'items' => all('SELECT * FROM order_items WHERE order_id = ?', [$o['id']])]);
