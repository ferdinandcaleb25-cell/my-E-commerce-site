<?php
require __DIR__ . '/fields.php';
require_role(SUPPORT);
const NEXT_STATUS = ['paid' => ['processing', 'shipped', 'refunded'], 'processing' => ['shipped', 'refunded'],
    'shipped' => ['delivered', 'refunded'], 'delivered' => ['refunded']];
if ($method === 'POST') {
    $o = row('SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [(int)input('id')]) ?? not_found();
    $status = input('status');
    if ($status !== '' && !in_array($status, NEXT_STATUS[$o['status']] ?? [], true)) redirect('/admin/orders', "Cannot change {$o['status']} to $status.", true);
    $data = array_filter(['status' => $status, 'tracking' => input('tracking', 150)]);
    if ($data) {
        transaction(function () use ($o, $data, $status) {
            update('orders', $data, 'id', $o['id']);
            if ($status === 'refunded') {
                q('DELETE FROM product_access WHERE order_id = ?', [$o['id']]);
                q('DELETE FROM points WHERE order_id = ?', [$o['id']]);
                q('UPDATE gift_cards SET is_active = 0 WHERE order_id = ?', [$o['id']]);
            }
        });
        send_mail($o['email'], "Order #{$o['id']} update", 'Status: ' . ($status ?: $o['status']) . "\n" . input('tracking', 150));
    }
    redirect('/admin/orders', 'Order updated.');
}
$orders = all('SELECT o.*, u.email, u.name, u.phone FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 100');
foreach ($orders as &$o) $o['items'] = all('SELECT title, quantity FROM order_items WHERE order_id = ?', [$o['id']]);
unset($o);
admin_view('orders', ['title' => 'Orders', 'orders' => $orders]);
