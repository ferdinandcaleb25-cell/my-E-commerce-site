<?php
$email = strtolower(input('email', 190));
if (!hash_equals(unsubscribe_signature($email), input('sig', 64))) not_found();
if ($method === 'POST') { q('DELETE FROM subscribers WHERE email = ?', [$email]); redirect('/', 'You have been removed from our emails.'); }
view('unsubscribe', ['title' => 'Unsubscribe', 'email' => $email, 'sig' => input('sig', 64)]);
