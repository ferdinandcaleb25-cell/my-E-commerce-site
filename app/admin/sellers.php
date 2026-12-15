<?php
require __DIR__ . '/fields.php';
require_role(MANAGERS);
if ($method === 'POST') {
    $do = input('do'); $id = (int)input('id');
    if ($do === 'seller' && in_array(input('status'), ['pending', 'approved', 'suspended'], true)) {
        update('sellers', ['status' => input('status'), 'commission' => max(0, min(90, (int)input('commission')))], 'user_id', $id);
        if (input('status') === 'suspended') q('UPDATE products SET is_published = 0 WHERE seller_id = ?', [$id]);
    } elseif ($do === 'payout') {
        $amount = (int)round((float)input('amount') * 100);
        transaction(function () use ($id, $amount) {
            row(lock('SELECT * FROM sellers WHERE user_id = ?'), [$id]);
            if ($amount < 1 || $amount > seller_balance($id)['owed']) throw new RuleError('Enter an amount no larger than what is owed.');
            insert('payouts', ['seller_id' => $id, 'amount' => $amount, 'note' => input('note', 200), 'created_at' => now()]);
        });
    } elseif ($do === 'request') update('requests', ['is_done' => 1], 'id', $id);
    redirect('/admin/sellers', 'Saved.');
}
$sellers = all('SELECT s.*, u.email, u.phone FROM sellers s JOIN users u ON u.id = s.user_id');
foreach ($sellers as &$x) $x['balance'] = seller_balance((int)$x['user_id']);
unset($x);
admin_view('sellers', ['title' => 'Sellers and requests', 'sellers' => $sellers, 'requests' => all('SELECT * FROM requests WHERE is_done = 0 ORDER BY id DESC')]);
