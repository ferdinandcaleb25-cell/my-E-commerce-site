<?php
$u = require_user();
if ($method === 'POST') {
    if (input('do') === 'address-delete') q('DELETE FROM addresses WHERE id = ? AND user_id = ?', [(int)input('address'), $u['id']]);
    if (input('do') === 'profile' && input('name') !== '') update('users', ['name' => input('name', 100), 'phone' => input('phone', 30)], 'id', $u['id']);
    if (input('do') === 'ticket' && input('subject') !== '' && input('message') !== '')
        insert('tickets', ['user_id' => $u['id'], 'subject' => input('subject', 150), 'message' => input('message', 2000)]);
    redirect('/account', 'Saved.');
}
view('account', ['points' => points_balance((int)$u['id']),
    'addresses' => all('SELECT * FROM addresses WHERE user_id = ?', [$u['id']]),
    'gifts' => array_map(fn($g) => $g + ['left' => gift_balance($g['code'])], all('SELECT g.* FROM gift_cards g JOIN orders o ON o.id = g.order_id WHERE o.user_id = ?', [$u['id']])),
    'title' => 'My account', 'u' => $u,
    'files' => all('SELECT f.id, f.label, p.title FROM product_access a JOIN products p ON p.id = a.product_id JOIN product_files f ON f.product_id = p.id WHERE a.user_id = ? ORDER BY p.title', [$u['id']]),
    'courses' => all('SELECT p.id, p.title, (SELECT COUNT(*) FROM lessons l WHERE l.product_id = p.id) AS total,
        (SELECT COUNT(*) FROM lesson_progress g JOIN lessons l ON l.id = g.lesson_id WHERE l.product_id = p.id AND g.user_id = a.user_id) AS done
        FROM product_access a JOIN products p ON p.id = a.product_id WHERE a.user_id = ? AND EXISTS (SELECT 1 FROM lessons l WHERE l.product_id = p.id)', [$u['id']]),
    'orders' => all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$u['id']]),
    'wishes' => all('SELECT p.title, p.slug FROM wishlists w JOIN products p ON p.id = w.product_id WHERE w.user_id = ?', [$u['id']]),
    'tickets' => all('SELECT * FROM tickets WHERE user_id = ? ORDER BY id DESC', [$u['id']]),
]);
