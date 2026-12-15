<?php
function http_json(string $url, string $key, ?array $body = null): array {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $key", 'Content-Type: application/json']]);
    if ($body !== null) curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body)]);
    $raw = curl_exec($c);
    $status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    $json = is_string($raw) ? json_decode($raw, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($json)) throw new RuntimeException("Request to $url failed ($status)");
    return $json;
}
function paystack(string $path, ?array $body = null): array {
    $base = config('paystack_url') ?: 'https://api.paystack.co'; // 'paystack_url' is set only by tests
    $r = http_json($base . $path, config('paystack_secret'), $body);
    if (empty($r['status'])) throw new RuntimeException($r['message'] ?? 'Paystack error');
    return $r['data'];
}
function valid_signature(string $raw, string $signature): bool {
    $key = config('paystack_secret');
    return $key !== '' && hash_equals(hash_hmac('sha512', $raw, $key), $signature);
}
/* Never throws: a failed email must not undo a payment. Without a Resend key, emails go to storage/logs/mail.log. */
function send_mail(string $to, string $subject, string $text): void {
    if (config('resend_key') === '') {
        error_log("TO: $to | $subject | " . str_replace("\n", ' ', $text) . "\n", 3, config('mail_log') ?: ROOT . '/storage/logs/mail.log');
        return;
    }
    try {
        http_json('https://api.resend.com/emails', config('resend_key'), [
            'from' => config('mail_from'), 'to' => $to, 'subject' => $subject,
            'html' => '<div style="font-family:Arial;max-width:560px;margin:auto;color:' . e(brand('navy')) . '">'
                . '<div style="background:' . e(brand('navy')) . ';color:#fff;padding:18px;font-size:20px">'
                . ((brand('logo_dark') ?: brand('logo')) ? '<img src="' . e(config('site_url') . '/uploads/' . (brand('logo_dark') ?: brand('logo'))) . '" alt="" height="36"> ' : '') . '<b>' . e(brand('name')) . '</b></div>'
                . '<div style="padding:18px;line-height:1.6">' . nl2br(e($text)) . '</div>'
                . '<div style="background:' . e(brand('accent')) . ';padding:12px">' . e(brand('tagline')) . '</div></div>',
        ]);
    } catch (Throwable $ex) { error_log('Email failed: ' . $ex->getMessage()); }
}
/* One-time links for email confirmation and password reset. Only a hash is stored. */
function make_token(int $userId, string $purpose, int $seconds): string {
    $token = bin2hex(random_bytes(32));
    q('DELETE FROM tokens WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
    insert('tokens', ['token_hash' => hash('sha256', $token), 'user_id' => $userId, 'purpose' => $purpose, 'expires_at' => now($seconds)]);
    return $token;
}
function token_user(string $token, string $purpose): ?int {
    $id = val('SELECT user_id FROM tokens WHERE token_hash = ? AND purpose = ? AND expires_at > ?', [hash('sha256', $token), $purpose, now()]);
    return $id === null ? null : (int)$id;
}
/* Download links expire after 5 minutes and only work for the logged-in owner. */
function download_signature(int $fileId, int $userId, int $expires): string {
    if (strlen(config('app_key')) < 16) throw new RuntimeException('Set app_key in config.php');
    return hash_hmac('sha256', "$fileId.$userId.$expires", config('app_key'));
}
function unsubscribe_signature(string $email): string {
    if (strlen(config('app_key')) < 16) throw new RuntimeException('Set app_key in config.php');
    return hash_hmac('sha256', "unsubscribe.$email", config('app_key'));
}
