<?php
$bare = $bare ?? false; // true before the database tables exist
$count = array_sum($_SESSION['cart'] ?? []);
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$name = brand('name');
$full = ($title ?? $name) . ' | ' . $name;
$desc = $description ?? brand('description');
$colour = fn(string $k) => preg_match('/^#[0-9a-f]{6}$/i', brand($k)) ? brand($k) : BRAND_DEFAULTS[$k];
$font = fn(string $k) => in_array(brand($k), FONTS, true) ? brand($k) : BRAND_DEFAULTS[$k];
$fontUrl = 'https://fonts.googleapis.com/css2?family=' . urlencode($font('heading_font')) . ':wght@700&family=' . urlencode($font('body_font')) . ':wght@400;600&display=swap';
$logo = function (string $file) use ($name) {
    if ($file !== '') { echo '<img class="brand-logo" src="/uploads/' . e($file) . '" alt="">'; return; }
    echo '<svg width="38" height="38" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="11" style="fill:var(--blue)"/><path d="M8 14c5-2 9-1 12 2 3-3 7-4 12-2v15c-5-2-9-1-12 2-3-3-7-4-12-2z" fill="#fff"/><circle cx="20" cy="8.5" r="3" style="fill:var(--yellow)"/></svg>';
};
$wa = $bare ? '' : setting('whatsapp_number');
?>
<!doctype html>
<html lang="en-NG">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e(config('site_url') . '/uploads/' . $ogImage) ?>"><?php endif ?>
<?php if (!empty($canonical)): ?><link rel="canonical" href="<?= e(config('site_url') . $canonical) ?>"><?php endif ?>
<?php if (brand('favicon')): ?><link rel="icon" href="/uploads/<?= e(brand('favicon')) ?>"><?php endif ?>
<link rel="stylesheet" href="<?= e($fontUrl) ?>">
<link rel="stylesheet" href="/assets/style.css">
<style>:root{--blue:<?= $colour('primary') ?>;--navy:<?= $colour('navy') ?>;--yellow:<?= $colour('accent') ?>;--bg:<?= $colour('background') ?>;--head:'<?= $font('heading_font') ?>';--text:'<?= $font('body_font') ?>'}</style>
<script src="/assets/app.js" defer></script>
</head>
<body class="<?= !$bare && setting('animations') === '1' ? 'animate' : '' ?>">
<?php if (setting('brand_announcement_on') === '1' && brand('announcement')): $link = brand('announcement_link'); ?>
<p class="announce" style="background:<?= $colour('announcement_color') ?>"><?php if ($link): ?><a href="<?= e($link) ?>"><?= e(brand('announcement')) ?></a><?php else: echo e(brand('announcement')); endif ?></p>
<?php endif ?>
<?php $card = fn(string $href, string $ic, string $t, string $d) => '<a class="menu-card" href="' . e($href) . '"><span class="chip">' . icon($ic) . '</span><span><strong>' . e($t) . '</strong><small>' . e($d) . '</small></span></a>'; ?>
<header class="top">
  <div class="wrap bar">
    <a class="logo light" href="/"><?php $logo(brand('logo_dark') ?: brand('logo')) ?> <span><?= e($name) ?></span></a>
    <form class="search" action="/shop" role="search"><input name="q" placeholder="Search products" aria-label="Search products" list="suggestions" autocomplete="off"><datalist id="suggestions"></datalist></form>
    <a class="cart-link" href="/cart">Cart<?php if ($count): ?> <span class="badge"><?= (int)$count ?></span><?php endif ?></a>
    <button class="menu-button" aria-expanded="false" aria-controls="menu" aria-label="Menu"><span></span><span></span><span></span></button>
    <nav id="menu" aria-label="Main">
      <details class="group"><summary>Products</summary><div class="drop">
        <?= $card('/shop?type=physical', 'book', 'Books & materials', 'Books, stationery and study items.') ?>
        <?= $card('/shop?type=digital', 'download', 'Digital downloads', 'Notes and templates after payment.') ?>
        <?= $card('/practice', 'test', 'Practice tests', 'Timed questions with instant scores.') ?>
        <?= $card('/planner', 'calendar', 'Study planner', 'A week-by-week plan for your exam.') ?>
      </div></details>
      <details class="group"><summary>Company</summary><div class="drop plain">
        <?php if (!$bare) foreach (all("SELECT slug, title FROM pages WHERE is_published = 1 AND slug IN ('about','contact')") as $pg): ?><a href="/page/<?= e($pg['slug']) ?>"><?= e($pg['title']) ?></a><?php endforeach ?>
        <a href="/schools">School bulk orders</a><a href="/sell">Sell with us</a><a href="/opportunities">Scholarships and internships</a>
      </div></details>
      <a href="/shop">Shop</a><a href="/free">Free</a><a href="/articles">Blog</a>
      <?php if (!$bare && user()): ?><a href="/account">My account</a><?php else: ?><a href="/login">Log in</a><?php endif ?>
      <a class="button accent menu-cta" href="/shop">Start shopping ↗</a>
    </nav>
  </div>
</header>
<?php if ($flash): ?><p class="flash <?= $flash[1] ? 'error' : '' ?> wrap" role="status"><?= e($flash[0]) ?></p><?php endif ?>
<main><?= $content ?></main>
<footer>
  <div class="wrap">
    <h2 class="foot-title"><?= e(brand('footer_text') ?: brand('tagline')) ?></h2>
    <?php if (!$bare): ?><form class="subscribe" method="post" action="/newsletter"><?= csrf() ?><input type="email" name="email" placeholder="Your email" aria-label="Email" required><button class="accent">Subscribe ↗</button></form><?php endif ?>
    <div class="cols">
      <div><h3>Products</h3><a href="/shop">Shop</a><a href="/practice">Practice tests</a><a href="/free">Free downloads</a><a href="/planner">Study planner</a><a href="/request">Request a book</a></div>
      <div><h3>Company</h3><a href="/articles">Study tips</a><a href="/opportunities">Scholarships and internships</a><a href="/schools">School bulk orders</a><a href="/sell">Sell with us</a><a href="/refer">Invite friends</a><a href="/account">My account</a></div>
      <?php $legal = $bare ? [] : all('SELECT slug, title FROM pages WHERE is_published = 1'); if ($legal): ?><div><h3>Information</h3><?php foreach ($legal as $pg): ?><a href="/page/<?= e($pg['slug']) ?>"><?= e($pg['title']) ?></a><?php endforeach ?></div><?php endif ?>
    </div>
    <p class="socials"><?php foreach (SOCIALS as $k => $label) if (brand($k)): ?><a href="<?= e(brand($k)) ?>" target="_blank" rel="noopener"><?= e($label) ?></a><?php endif ?></p>
    <p class="logo light"><?php $logo(brand('logo_dark') ?: brand('logo')) ?> <?= e($name) ?></p>
    <p><?php foreach (['email', 'phone', 'address'] as $k) if (brand($k)) echo e(brand($k)) . '<br>' ?></p>
    <p class="copyright"><?= e(brand('copyright') ?: '© ' . gmdate('Y') . ' ' . $name . '. All rights reserved.') ?></p>
  </div>
</footer>
<?php if ($wa !== ''): ?><a class="whatsapp" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp" href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode(setting('whatsapp_message')) ?>"><?= icon('chat') ?></a><?php endif ?>
</body>
</html>
