<?php
require __DIR__ . '/fields.php';
require_role(SUPPORT);
if ($method === 'POST') {
    $id = (int)input('id');
    if (input('do') === 'review') input('delete') ? q('DELETE FROM reviews WHERE id = ?', [$id]) : update('reviews', ['is_approved' => 1], 'id', $id);
    elseif (input('reply') !== '') update('tickets', ['reply' => input('reply'), 'status' => 'closed'], 'id', $id);
    redirect('/admin/inbox', 'Saved.');
}
admin_view('inbox', ['title' => 'Inbox',
    'reviews' => all('SELECT r.*, p.title FROM reviews r JOIN products p ON p.id = r.product_id WHERE r.is_approved = 0'),
    'tickets' => all("SELECT t.*, u.email FROM tickets t JOIN users u ON u.id = t.user_id WHERE t.status = 'open'")]);
