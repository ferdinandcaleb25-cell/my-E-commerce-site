<?php
if ($method === 'POST') {
    $email = strtolower(input('email', 190));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !allow('newsletter', 5, 3600)) redirect('/', 'Enter a valid email, or try again later.', true);
    if (!val('SELECT 1 FROM subscribers WHERE email = ?', [$email])) insert('subscribers', ['email' => $email, 'created_at' => now()]);
    redirect('/', 'You are subscribed.');
}
redirect('/');
