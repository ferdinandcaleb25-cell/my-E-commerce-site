<?php
$site = config('site_url');
if ($path === '/robots.txt') {
    header('Content-Type: text/plain');
    exit("User-agent: *\nDisallow: /admin\nDisallow: /account\nDisallow: /cart\nSitemap: $site/sitemap.xml\n");
}
header('Content-Type: application/xml');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach (['/', '/shop', '/practice', '/free', '/opportunities', '/request', '/articles', '/schools'] as $u) echo '<url><loc>' . e($site . $u) . '</loc></url>';
foreach (all('SELECT slug FROM products WHERE is_published = 1') as $p) echo '<url><loc>' . e("$site/product/{$p['slug']}") . '</loc></url>';
echo '</urlset>';
