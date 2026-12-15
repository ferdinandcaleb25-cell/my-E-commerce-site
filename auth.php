<?php
$next = safe_path(input('next'));
if ($path === '/logout') {
    if ($method === 'POST') { $_SESSION = []; session_regenerate_id(true); }
    redirect('/');
}
if ($path === '/verify') {
    // A button (POST) confirms, so email scanners that open links cannot use up the token.
    $token = input('token', 64);
    if ($method === 'POST') {
        $id = token_user($token, 'verify') ?? redirect('/login', 'That link is invalid or has expired. Register again to get a new one.', true);
        update('users', ['verified_at' => now()], 'id', $id);
        q("DELETE FROM tokens WHERE user_id = ? AND purpose = 'verify'", [$id]);
        redirect('/login', 'Email confirmed. You can log in.');
    }
    view('auth', ['title' => 'Confirm your email', 'mode' => 'verify', 'token' => $token, 'next' => $next]);
    exit;
}
if ($method === 'POST') {
    if (!allow('auth', 10, 600)) redirect($path, 'Too many attempts. Wait a few minutes.', true);
    $email = strtolower(input('email', 190));
    $password = (string)($_POST['password'] ?? '');
    $strong = strlen($password) >= 8 && strlen($password) <= 72;
    if ($path === '/register') {
        $name = input('name', 100);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$strong) redirect('/register', 'Enter your name, a valid email and a password of 8+ characters.', true);
        $existing = row('SELECT * FROM users WHERE email = ?', [$email]);
        $data = ['name' => $name, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)];
        $referrer = val('SELECT id FROM users WHERE ref_code = ? AND verified_at IS NOT NULL', [$_SESSION['ref'] ?? '-']);
        if (!$existing) $id = insert('users', $data + ['email' => $email, 'referred_by' => $referrer, 'created_at' => now()]);
        elseif (!$existing['verified_at'] && val('SELECT 1 FROM orders WHERE user_id = ? AND paid_at IS NOT NULL', [$existing['id']])) {
            // a guest buyer: never change their password here, email them a link instead
            send_mail($email, 'Set your password', "Set your password:\n" . config('site_url') . '/reset?token=' . make_token((int)$existing['id'], 'reset', 3600));
            $id = null;
        }
        elseif (!$existing['verified_at']) { $id = (int)$existing['id']; update('users', $data, 'id', $id); }
        else $id = null; // say nothing, so strangers cannot discover who has an account
        if ($id) send_mail($email, 'Confirm your email', "Welcome to " . brand('name') . "! Confirm your email:\n" . config('site_url') . '/verify?token=' . make_token($id, 'verify', 86400));
        redirect('/login', 'Check your email to confirm your account.');
    }
    if ($path === '/login') {
        $u = row('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$u || !password_verify($password, $u['password_hash']) || !$u['verified_at'])
            redirect('/login?next=' . urlencode($next), 'Wrong email or password, or your email is not yet confirmed.', true);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        redirect($next);
    }
    if ($path === '/forgot') {
        $u = row('SELECT id FROM users WHERE email = ?', [$email]);
        if ($u) send_mail($email, 'Reset your password', "Reset your password (valid for 1 hour):\n" . config('site_url') . '/reset?token=' . make_token((int)$u['id'], 'reset', 3600));
        redirect('/forgot', 'If that email has an account, a reset link is on its way.');
    }
    if ($path === '/reset') {
        $token = input('token', 64);
        $id = token_user($token, 'reset') ?? redirect('/forgot', 'That link has expired. Request a new one.', true);
        if (!$strong) redirect('/reset?token=' . urlencode($token), 'Use at least 8 characters.', true);
        update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'verified_at' => now()], 'id', $id);
        q('DELETE FROM tokens WHERE user_id = ?', [$id]);
        redirect('/login', 'Password changed. Log in with it.');
    }
}
$titles = ['/register' => 'Create your account', '/login' => 'Log in', '/forgot' => 'Reset your password', '/reset' => 'Choose a new password'];
view('auth', ['title' => $titles[$path], 'mode' => ltrim($path, '/'), 'token' => input('token', 64), 'next' => $next]);
