<?php
if ($method === 'POST') {
    $email = strtolower(input('email', 190));
    if (input('name') === '' || input('details') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !allow('request', 5, 3600))
        redirect('/request', 'Fill in every field with a valid email, or try again later.', true);
    insert('requests', ['name' => input('name', 100), 'email' => $email, 'details' => input('details', 1000), 'created_at' => now()]);
    redirect('/request', 'Thank you. We will reply by email if we can get it.');
}
view('request', ['title' => 'Request a book or material']);
