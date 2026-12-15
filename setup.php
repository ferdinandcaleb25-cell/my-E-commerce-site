<?php
/* Creates the tables and the first administrator. Stops working once an admin exists. */
try { $done = val("SELECT COUNT(*) FROM users WHERE role = 'super_admin'"); } catch (PDOException $ex) { $done = null; }
if ($done) not_found();
if ($method === 'POST') {
    if (!allow_setup()) redirect('/setup', 'Wrong setup key, or setup_key in config.php is shorter than 12 characters.', true);
    $email = strtolower(input('email', 190));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) redirect('/setup', 'Enter a valid email and a password of at least 10 characters.', true);
    if ($done === null) foreach (array_filter(array_map('trim', explode(";\n", preg_replace('/^--.*$/m', '', file_get_contents(ROOT . '/database/schema.sql'))))) as $sql) db()->exec($sql);
    insert('users', ['name' => 'Admin', 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'super_admin', 'verified_at' => now(), 'created_at' => now()]);
    redirect('/login', 'Setup complete. Log in with your new account.');
}
view('auth', ['title' => 'Set up your store', 'mode' => 'setup', 'token' => '', 'next' => '/admin', 'bare' => $done === null]);

function allow_setup(): bool {
    return strlen(config('setup_key')) >= 12 && hash_equals(config('setup_key'), (string)($_POST['setup_key'] ?? ''));
}
