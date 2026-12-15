<?php
if ($method === 'POST') {
    $email = strtolower(input('email', 190));
    if (input('name') === '' || input('details') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !allow('request', 5, 3600))
        redirect('/schools', 'Fill in every field with a valid email, or try again later.', true);
    insert('requests', ['kind' => 'bulk', 'name' => input('name', 100), 'email' => $email, 'details' => mb_substr('Phone: ' . input('phone', 30) . '. ' . input('details', 900), 0, 1000), 'created_at' => now()]);
    redirect('/schools', 'Thank you. We will email you a quote.');
}
view('schools', ['title' => 'Bulk orders for schools']);
