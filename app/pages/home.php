<?php
$sections = all('SELECT * FROM sections WHERE is_enabled = 1 ORDER BY sort_order');
$banners = all('SELECT * FROM banners WHERE is_published = 1 AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?) ORDER BY sort_order', [now(), now()]);
$base = product_query() . ' WHERE p.is_published = 1';
/* Real figures only, counted from the store. A card is left out while its number is zero. */
$rating = row('SELECT COUNT(*) AS n, AVG(rating) AS a FROM reviews WHERE is_approved = 1');
$stats = array_filter([
    'Products in the shop' => (int)val('SELECT COUNT(*) FROM products WHERE is_published = 1'),
    'Practice questions' => (int)val('SELECT COUNT(*) FROM questions q JOIN quizzes z ON z.id = q.quiz_id WHERE z.is_published = 1'),
    'Free downloads' => (int)val('SELECT COUNT(*) FROM freebies WHERE is_published = 1'),
    'Average buyer rating' => $rating['n'] >= 5 ? number_format((float)$rating['a'], 1) . '★' : 0,
]);
view('home', [
    'stats' => $stats,
    'title' => brand('tagline'),
    'sections' => $sections,
    'freebies' => all('SELECT * FROM freebies WHERE is_published = 1 ORDER BY id DESC LIMIT 3'),
    'hero' => array_values(array_filter($banners, fn($b) => $b['kind'] === 'hero')),
    'promos' => array_values(array_filter($banners, fn($b) => $b['kind'] === 'promo')),
    'categories' => all('SELECT * FROM categories ORDER BY sort_order'),
    'testimonials' => all('SELECT * FROM testimonials WHERE is_published = 1 LIMIT 6'),
    'rails' => [
        'featured' => all("$base AND p.is_featured = 1 LIMIT 8"),
        'bestsellers' => all("$base AND p.is_bestseller = 1 LIMIT 8"),
        'deals' => all("$base AND p.sale_price IS NOT NULL LIMIT 8"),
        'new' => all("$base ORDER BY p.created_at DESC, p.id DESC LIMIT 8"),
    ],
]);
