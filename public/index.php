<?php
/* Front controller: every request comes through here. */
if (PHP_SAPI === 'cli-server') { // local testing: let PHP serve real files (CSS, images)
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !str_ends_with($f, '.php')) return false;
}
require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://images.unsplash.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://iframe.mediadelivery.net");

$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($path === '/paystack/webhook' && $method === 'POST') { require ROOT . '/app/pages/webhook.php'; exit; }

    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => str_starts_with(config('site_url'), 'https://'), 'path' => '/']);
    ini_set('session.use_strict_mode', '1');
    session_start();
    if ($method === 'POST') check_csrf();

    $routes = [
        '/' => 'home', '/shop' => 'shop', '/cart' => 'cart', '/wishlist' => 'wishlist', '/newsletter' => 'newsletter',
        '/register' => 'auth', '/login' => 'auth', '/logout' => 'auth', '/verify' => 'auth', '/forgot' => 'auth', '/reset' => 'auth',
        '/checkout' => 'checkout', '/checkout/callback' => 'checkout', '/account' => 'account', '/download' => 'download',
        '/free' => 'free', '/practice' => 'practice', '/learn' => 'learn', '/opportunities' => 'opportunities',
        '/request' => 'request', '/sell' => 'sell', '/refer' => 'refer', '/setup' => 'setup',
        '/receipt' => 'receipt', '/suggest' => 'suggest', '/alert' => 'alert', '/articles' => 'articles', '/planner' => 'planner',
        '/schools' => 'schools', '/unsubscribe' => 'unsubscribe', '/sitemap.xml' => 'seo', '/robots.txt' => 'seo',
    ];
    if (isset($routes[$path])) require ROOT . "/app/pages/{$routes[$path]}.php";
    elseif (preg_match('#^/product/([a-z0-9-]+)$#', $path, $m)) { $slug = $m[1]; require ROOT . '/app/pages/product.php'; }
    elseif (preg_match('#^/articles/([a-z0-9-]+)$#', $path, $m)) { $slug = $m[1]; require ROOT . '/app/pages/articles.php'; }
    elseif (preg_match('#^/page/([a-z]+)$#', $path, $m)) { $slug = $m[1]; require ROOT . '/app/pages/page.php'; }
    elseif (preg_match('#^/admin(?:/(products|product|orders|homepage|brand|store|inbox|content|quizzes|sellers|reports|articles|emails|staff|backup))?$#', $path, $m)) {
        $page = $m[1] ?? 'overview';
        require ROOT . "/app/admin/$page.php";
    } else not_found();
} catch (RuleError $e) {
    redirect(safe_path($path, '/'), $e->getMessage(), true);
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo 'Something went wrong. Please try again.';
}
