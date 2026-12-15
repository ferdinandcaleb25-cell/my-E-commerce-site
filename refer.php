<?php
if (input('code') !== '') {  // a friend arriving through a shared link
    $_SESSION['ref'] = input('code', 16);
    redirect('/register', 'Create your account to get started.');
}
$u = require_user();
if (!$u['ref_code']) { $u['ref_code'] = bin2hex(random_bytes(6)); update('users', ['ref_code' => $u['ref_code']], 'id', $u['id']); }
view('refer', ['title' => 'Invite friends', 'link' => config('site_url') . '/refer?code=' . $u['ref_code'],
    'friends' => (int)val('SELECT COUNT(*) FROM users WHERE referred_by = ?', [$u['id']]),
    'coupons' => all('SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.coupon_id = c.id AND o.status <> \'cancelled\') AS used FROM coupons c WHERE owner_id = ?', [$u['id']])]);
