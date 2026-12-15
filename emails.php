<?php
require __DIR__ . '/fields.php';
require_role(MANAGERS);
if ($method === 'POST') {
    if (input('do') === 'save') {
        if (input('subject') === '' || input('body') === '') redirect('/admin/emails', 'Enter a subject and message.', true);
        save_setting('campaign_subject', input('subject', 150)); save_setting('campaign_body', input('body', 5000));
        save_setting('campaign_id', bin2hex(random_bytes(8)));
        redirect('/admin/emails', 'Saved. Now press Send.');
    }
    $cid = setting('campaign_id');
    if ($cid === '') redirect('/admin/emails', 'Save a message first.', true);
    $batch = all('SELECT email FROM subscribers WHERE last_campaign IS NULL OR last_campaign <> ? LIMIT 90', [$cid]);
    foreach ($batch as $s) {
        send_mail($s['email'], setting('campaign_subject'), setting('campaign_body') . "\n\nUnsubscribe: " . config('site_url') . '/unsubscribe?email=' . urlencode($s['email']) . '&sig=' . unsubscribe_signature($s['email']));
        q('UPDATE subscribers SET last_campaign = ? WHERE email = ?', [$cid, $s['email']]);
    }
    redirect('/admin/emails', count($batch) . ' emails handed to the email service.');
}
$news = array_map(fn($p) => "{$p['title']} - " . naira((int)($p['sale_price'] ?: $p['price'])) . "\n" . config('site_url') . "/product/{$p['slug']}",
    all('SELECT * FROM products WHERE is_published = 1 ORDER BY id DESC LIMIT 5'));
admin_view('emails', ['title' => 'Emails', 'subject' => setting('campaign_subject') ?: 'New this week at ' . brand('name'),
    'body' => setting('campaign_body') ?: "Here is what is new:\n\n" . implode("\n\n", $news),
    'waiting' => (int)val('SELECT COUNT(*) FROM subscribers WHERE last_campaign IS NULL OR last_campaign <> ?', [setting('campaign_id') ?: '-'])]);
