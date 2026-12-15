<?php
if ($path === '/checkout/callback') {
    $ref = input('reference', 80);
    try { $state = confirm_payment($ref); } catch (Throwable $ex) { error_log((string)$ex); $state = 'pending'; }
    $text = ['paid' => ['Payment confirmed', user() ? 'Your order is in your account.' : 'Check your email to set a password and reach your order.'],
        'pending' => ['Payment not confirmed yet', 'If you paid, it will update automatically. Check your email shortly.'],
        'mismatch' => ['Payment needs review', 'The amount did not match. Please contact support.'],
        'unknown' => ['Payment not found', 'Check your account or contact support.']][$state];
    if ($state === 'paid') unset($_SESSION['cart']);
    view('message', ['title' => $text[0], 'text' => $text[1], 'link' => ['/account', 'Go to my account']]);
    exit;
}
if ($method !== 'POST') redirect('/cart');
$u = user();
if (!allow('checkout', 8, 600, $u ? (string)$u['id'] : '')) redirect('/cart', 'Too many attempts. Wait a few minutes.', true);
$address = ['full_name' => input('full_name', 100), 'phone' => input('phone', 30), 'street' => input('street', 200), 'city' => input('city', 80)];
if (!$u) { // guest checkout
    $email = strtolower(input('email', 190));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || input('name') === '') redirect('/cart', 'Enter your name and a valid email.', true);
    $u = row('SELECT * FROM users WHERE email = ?', [$email]);
    if ($u && $u['verified_at']) redirect('/login?next=/cart', 'Please log in to buy with that email.');
    if (!$u) {
        $id = insert('users', ['name' => input('name', 100), 'email' => $email, 'phone' => input('phone', 30), 'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), 'created_at' => now()]);
        $u = row('SELECT * FROM users WHERE id = ?', [$id]);
    }
}
try {
    $order = create_order((int)$u['id'], $_SESSION['cart'] ?? [], (int)input('zone'), $address, input('coupon', 40),
        user() !== null && input('use_points') === '1', input('gift', 20));
} catch (RuleError $ex) { redirect('/cart', $ex->getMessage(), true); }
if (user() && input('save_address') === '1' && !in_array('', $address, true)
    && !val('SELECT 1 FROM addresses WHERE user_id = ? AND street = ? AND city = ?', [$u['id'], $address['street'], $address['city']]))
    insert('addresses', $address + ['user_id' => $u['id']]);
$ref = 'SH-' . bin2hex(random_bytes(16));
insert('payments', ['reference' => $ref, 'order_id' => $order['id'], 'amount' => $order['total'], 'created_at' => now()]);
if ($order['total'] === 0) { // fully covered by points or a gift card: nothing to send to Paystack
    if (fulfil_payment($ref, 0, 'NGN')) after_payment($order['id']);
    redirect('/checkout/callback?reference=' . $ref);
}
try {
    $pay = paystack('/transaction/initialize', ['email' => $u['email'], 'amount' => $order['total'], 'currency' => 'NGN',
        'reference' => $ref, 'callback_url' => config('site_url') . '/checkout/callback']);
} catch (Throwable $ex) { error_log((string)$ex); redirect('/cart', 'Paystack is unavailable. Please try again.', true); }
header('Location: ' . $pay['authorization_url'], true, 303);
