<?php
$sign = fn(int $id, int $exp) => hash_hmac('sha256', "free.$id.$exp", config('app_key'));
if ($method === 'POST') {
    $email = strtolower(input('email', 190));
    $f = row('SELECT * FROM freebies WHERE id = ? AND is_published = 1', [(int)input('id')]) ?? not_found();
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !allow('free', 5, 3600)) redirect('/free', 'Enter a valid email, or try again later.', true);
    if (!val('SELECT 1 FROM subscribers WHERE email = ?', [$email])) insert('subscribers', ['email' => $email, 'created_at' => now()]);
    $exp = time() + 86400;
    send_mail($email, "Your free download: {$f['title']}", "Download it here (valid for 24 hours):\n" . config('site_url') . "/free?get={$f['id']}&expires=$exp&sig=" . $sign((int)$f['id'], $exp));
    redirect('/free', 'Check your email for the download link.');
}
if (input('get') !== '') {
    $id = (int)input('get'); $exp = (int)input('expires');
    if ($exp < time() || strlen(config('app_key')) < 16 || !hash_equals($sign($id, $exp), input('sig', 64))) redirect('/free', 'That link has expired. Request it again.', true);
    $f = row('SELECT * FROM freebies WHERE id = ? AND is_published = 1', [$id]) ?? not_found();
    send_file($f['filename'], $f['title']);
    exit;
}
view('free', ['title' => 'Free downloads', 'items' => all('SELECT * FROM freebies WHERE is_published = 1 ORDER BY id DESC')]);
