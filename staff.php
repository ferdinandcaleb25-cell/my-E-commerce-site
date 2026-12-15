<?php
require __DIR__ . '/fields.php';
$me = require_role(['super_admin']);
$roles = ['administrator' => 'Administrator', 'product_manager' => 'Product manager', 'support' => 'Support', 'customer' => 'Remove staff access'];
if ($method === 'POST') {
    $email = strtolower(input('email', 190)); $role = input('role');
    if (!isset($roles[$role]) || !filter_var($email, FILTER_VALIDATE_EMAIL)) redirect('/admin/staff', 'Enter a valid email and role.', true);
    $u = row('SELECT * FROM users WHERE email = ?', [$email]);
    if ($u && $u['role'] === 'super_admin') redirect('/admin/staff', 'The owner account cannot be changed here.', true);
    if (!$u || !$u['verified_at']) { // only the owner of the inbox can set the password
        $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
        if ($u) update('users', ['password_hash' => $hash], 'id', $u['id']);
        $id = $u ? (int)$u['id'] : insert('users', ['name' => input('name', 100) ?: 'Staff', 'email' => $email, 'password_hash' => $hash, 'created_at' => now()]);
        if ($role !== 'customer') send_mail($email, 'You have been added as staff', "Set your password:\n" . config('site_url') . '/reset?token=' . make_token($id, 'reset', 7 * 86400));
    } else $id = (int)$u['id'];
    update('users', ['role' => $role], 'id', $id);
    redirect('/admin/staff', 'Saved.');
}
admin_view('staff', ['title' => 'Staff', 'roles' => $roles, 'staff' => all("SELECT * FROM users WHERE role <> 'customer'")]);
