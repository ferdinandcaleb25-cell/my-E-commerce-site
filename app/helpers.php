<?php
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function naira(int $kobo): string { return '₦' . number_format($kobo / 100, $kobo % 100 ? 2 : 0); }
function now(int $offset = 0): string { return gmdate('Y-m-d H:i:s', time() + $offset); }
function slugify(string $s): string { return substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-'), 0, 80) ?: 'item'; }
function input(string $k, int $max = 2000): string {
    $v = $_POST[$k] ?? $_GET[$k] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
/* Only allow redirects inside this site. */
function safe_path(string $p, string $fallback = '/account'): string {
    return preg_match('#^/(?![/\\\\])[^\\\\\s]*$#', $p) ? $p : $fallback;
}
function redirect(string $path, string $message = '', bool $error = false): never {
    if ($message !== '') $_SESSION['flash'] = [$message, $error];
    header('Location: ' . $path, true, 303);
    exit;
}
function not_found(): never { http_response_code(404); view('message', ['title' => 'Page not found', 'text' => 'That page does not exist.']); exit; }

function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '-', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419); exit('Your session expired. Go back, refresh the page and try again.');
    }
}
function user(): ?array {
    static $u = false;
    if ($u === false) $u = isset($_SESSION['uid']) ? row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]) : null;
    return $u;
}
function require_user(): array {
    return user() ?? redirect('/login?next=' . urlencode($_SERVER['REQUEST_URI']));
}
const MANAGERS = ['super_admin', 'administrator'];
const CATALOGUE = ['super_admin', 'administrator', 'product_manager'];
const SUPPORT = ['super_admin', 'administrator', 'support'];
const STAFF = ['super_admin', 'administrator', 'product_manager', 'support'];
/* Call at the top of EVERY admin page. */
function require_role(array $roles): array {
    $u = require_user();
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); view('message', ['title' => 'Not allowed', 'text' => 'Your account cannot open this page.']); exit; }
    return $u;
}
function setting(string $key): string {
    try { return (string)val('SELECT value FROM settings WHERE skey = ?', [$key]); }
    catch (PDOException $e) { return ''; } // before setup has created the tables
}
function save_setting(string $key, string $value): void {
    val('SELECT 1 FROM settings WHERE skey = ?', [$key]) ? q('UPDATE settings SET value = ? WHERE skey = ?', [$value, $key])
        : insert('settings', ['skey' => $key, 'value' => $value]);
}
/* Everything about the brand is edited in Admin > Brand. These are only the starting values. */
const BRAND_DEFAULTS = ['name' => 'Student Hub', 'tagline' => 'Learn. Discover. Achieve.',
    'description' => 'Books, educational resources, digital products and learning tools.',
    'primary' => '#0047AB', 'navy' => '#03245A', 'accent' => '#CC4700', 'background' => '#EDF2FA',
    'heading_font' => 'Plus Jakarta Sans', 'body_font' => 'Inter', 'announcement_color' => '#FFE3D1'];
const FONTS = ['Plus Jakarta Sans', 'Inter', 'Poppins', 'Montserrat', 'Merriweather', 'Lora', 'Nunito'];
const SOCIALS = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X (Twitter)', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'];
function brand(string $key): string { return setting("brand_$key") ?: (BRAND_DEFAULTS[$key] ?? ''); }
function allow(string $action, int $max, int $seconds, string $who = ''): bool {
    $key = $action . ':' . ($who ?: ($_SERVER['REMOTE_ADDR'] ?? 'local'));
    q('DELETE FROM rate_limits WHERE skey = ? AND created_at < ?', [$key, time() - $seconds]);
    if ((int)val('SELECT COUNT(*) FROM rate_limits WHERE skey = ?', [$key]) >= $max) return false;
    insert('rate_limits', ['skey' => $key, 'created_at' => time()]);
    return true;
}
function view(string $name, array $data = []): void {
    extract($data);
    if ($name !== 'message' && !($bare ?? false)) count_visit();
    ob_start();
    require ROOT . "/app/views/$name.php";
    $content = ob_get_clean();
    require ROOT . '/app/views/layout.php';
}
/* Saves an upload under a random name. The type is read from the file's contents, not its name. */
function save_upload(string $field, string $folder, array $types, int $maxMb): ?string {
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > $maxMb * 1048576) throw new RuleError("Upload failed. The limit is {$maxMb}MB.");
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) throw new RuleError('That file type is not allowed.');
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($f['tmp_name'], "$folder/$name")) throw new RuleError('Could not save the file. Check folder permissions.');
    return $name;
}
const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const FILE_TYPES = ['application/pdf' => 'pdf', 'application/zip' => 'zip', 'application/epub+zip' => 'epub',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx'];
/* A problem with a safe message to show the visitor. */
class RuleError extends RuntimeException {}

function send_file(string $filename, string $label): void {
    $full = ROOT . '/storage/private/' . basename($filename);
    if (!is_file($full)) not_found();
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . slugify($label) . '.' . pathinfo($full, PATHINFO_EXTENSION) . '"');
    header('Content-Length: ' . filesize($full));
    header('Cache-Control: private, no-store');
    session_write_close();
    readfile($full);
}

const LEVELS = ['Primary', 'JSS', 'SS1-SS3', 'JAMB', 'WAEC', 'NECO', '100 Level', '200 Level', '300 Level and above', 'Professional'];
/* Counts page views per day. No names, IP addresses or cookies are stored. */
function count_visit(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || (user() && in_array(user()['role'], STAFF, true))) return;
    $path = substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', 0, 100);
    if (str_starts_with($path, '/admin')) return;
    $k = [gmdate('Y-m-d'), $path];
    if (q('UPDATE visits SET hits = hits + 1 WHERE day = ? AND path = ?', $k)->rowCount() === 0)
        try { q('INSERT INTO visits (day, path) VALUES (?, ?)', $k); } catch (PDOException $e) { /* another visitor added it first */ }
}
/* Simple line icons drawn for this site. */
function icon(string $name): string {
    $paths = ['book' => '<path d="M4 5c3-1 6 0 8 2 2-2 5-3 8-2v13c-3-1-6 0-8 2-2-2-5-3-8-2zM12 7v13"/>',
        'download' => '<path d="M12 4v11m-4-4 4 4 4-4M5 20h14"/>', 'test' => '<path d="M7 4h10v17H7zM10 2h4v4h-4zM9.5 13l2 2 3.5-4"/>',
        'calendar' => '<path d="M4 6h16v15H4zM4 10h16M8 3v5M16 3v5M8 14h3M13 17h3"/>', 'chat' => '<path d="M4 5h16v12H9l-5 4zM8 9h8M8 13h5"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM8.500 12l2.5 2.5 4.500-5"/>'];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}
