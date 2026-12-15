<?php /* home */ ?>
<?php
// Starting photo: Sanket Mishra on Unsplash (Unsplash License). Upload your own in Admin > Homepage to replace it.
const LIBRARY_PHOTO = 'https://images.unsplash.com/photo-1681927819878-8911f99b4d45?auto=format&fit=crop&q=75';
$slides = $hero ?: [['heading' => 'Everything You Need to Learn, Grow & Succeed.',
    'description' => 'Discover books, educational resources, digital products and practical learning tools designed to help you achieve more.',
    'button_text' => 'Explore Products', 'button_link' => '/shop', 'discount_text' => null, 'image' => null, 'mobile_image' => null]];
$carousel = function (array $slides, bool $isHero) {
    $style = 'background:linear-gradient(135deg,' . e(setting('gradient_from')) . ',' . e(setting('gradient_to')) . ')'; ?>
<section class="carousel <?= $isHero ? 'hero' : 'promo' ?>" style="<?= $style ?>">
  <?php foreach ($slides as $i => $s):
    $desktop = $s['image'] ? '/uploads/' . $s['image'] : ($isHero ? LIBRARY_PHOTO . '&w=1920' : '');
    $mobile = $s['mobile_image'] ? '/uploads/' . $s['mobile_image'] : (!$s['image'] && $isHero ? LIBRARY_PHOTO . '&w=800&h=1000' : ''); ?>
  <div class="slide<?= $i ? '' : ' active' ?><?= $desktop ? ' photo' : '' ?>">
    <?php if ($desktop): ?><picture class="backdrop"><?php if ($mobile): ?><source media="(max-width:700px)" srcset="<?= e($mobile) ?>"><?php endif ?><img src="<?= e($desktop) ?>" alt="" style="object-position:<?= e(setting('hero_position') ?: 'center') ?>"></picture><?php endif ?>
    <div class="wrap copy">
      <?php if ($s['discount_text']): ?><p class="pill"><?= e($s['discount_text']) ?></p><?php endif ?>
      <?php $h = $isHero && !$i ? 'h1' : 'h2' ?><<?= $h ?> class="headline"><?= e($s['heading']) ?></<?= $h ?>>
      <p><?= e($s['description']) ?></p>
      <p class="buttons">
        <?php if ($s['button_text'] && $s['button_link']): ?><a class="button accent" href="<?= e($s['button_link']) ?>"><?= e($s['button_text']) ?> ↗</a><?php endif ?>
        <?php if ($isHero): ?><a class="button outline" href="/shop?type=digital">Start Learning</a><?php endif ?>
      </p>
      <?php if ($isHero): ?><p class="note">No account needed to buy.</p><?php endif ?>
    </div>
  </div>
  <?php endforeach ?>
  <?php if (count($slides) > 1): ?><div class="controls"><button data-step="-1" aria-label="Previous slide">‹</button><button data-step="1" aria-label="Next slide">›</button></div><?php endif ?>
</section>
<?php };
$carousel($slides, true);
?>
<nav class="wrap levels" aria-label="Shop by class or exam"><?php foreach (LEVELS as $l): ?><a href="/shop?level=<?= urlencode($l) ?>"><?= e($l) ?></a><?php endforeach ?></nav>
<section class="wrap block intro">
  <h2>Built for students, made for results</h2>
  <p class="lead">Everything you need to study, in one place.</p>
  <?php if ($stats): ?><div class="stats"><?php foreach ($stats as $label => $n): ?><p><strong><?= e($n) ?></strong><span><?= e($label) ?></span></p><?php endforeach ?></div><?php endif ?>
  <ul class="trust"><li><?= icon('shield') ?> Secure payment with Paystack</li><li><?= icon('download') ?> Downloads in your account after payment</li><li><?= icon('chat') ?> Reviews from verified buyers only</li></ul>
</section>
<div class="wrap">
<?php foreach ($sections as $sec): $k = $sec['skey'];
  if ($k === 'why' || $k === 'newsletter') continue;
  $days = setting('countdown_date') ? (int)ceil((strtotime(setting('countdown_date') . ' 00:00:00 +01:00') - time()) / 86400) : -1;
  if (($k === 'countdown' && (!setting('countdown_label') || $days < 0)) || ($k === 'free' && !$freebies)) continue;
  if ((isset($rails[$k]) && !$rails[$k]) || ($k === 'promos' && !$promos) || ($k === 'testimonials' && !$testimonials)) continue; ?>
  <section class="block">
    <h2><?= e($sec['title']) ?></h2>
    <?php if (isset($rails[$k])): ?><div class="grid"><?php foreach ($rails[$k] as $p) require __DIR__ . '/card.php' ?></div>
    <?php elseif ($k === 'countdown'): ?><p class="panel countdown"><strong><?= $days ?></strong> day<?= $days === 1 ? '' : 's' ?> to <?= e(setting('countdown_label')) ?> <a class="button accent" href="<?= e(setting('countdown_link')) ?>">Start revising</a></p>
    <?php elseif ($k === 'free'): ?><div class="three"><?php foreach ($freebies as $f): ?><p class="panel"><strong><?= e($f['title']) ?></strong><br><a href="/free">Get it free</a></p><?php endforeach ?></div>
    <?php elseif ($k === 'promos'): $carousel($promos, false) ?>
    <?php elseif ($k === 'categories'): ?><div class="categories"><?php foreach ($categories as $c): ?><a class="tile" href="/shop?category=<?= e($c['slug']) ?>"><?php if ($c['image']): ?><img src="/uploads/<?= e($c['image']) ?>" alt="" loading="lazy"><?php endif ?><span><?= e($c['name']) ?></span></a><?php endforeach ?></div>
    <?php elseif ($k === 'why'): ?><div class="three"><p class="panel">Secure payment with Paystack</p><p class="panel">Digital files available in your account</p><p class="panel">Delivery fees shown before you pay</p></div>
    <?php elseif ($k === 'testimonials'): ?><div class="three"><?php foreach ($testimonials as $t): ?><blockquote class="panel">“<?= e($t['quote']) ?>”<br><strong><?= e($t['name']) ?></strong></blockquote><?php endforeach ?></div>
    <?php elseif ($k === 'newsletter'): ?><form method="post" action="/newsletter" class="inline"><?= csrf() ?><input type="email" name="email" placeholder="Your email" aria-label="Email" required><button>Subscribe</button></form>
    <?php elseif ($k === 'faq'): ?>
      <details class="panel"><summary>How do I get a digital product?</summary><p>After your payment is confirmed it appears in your account, ready to download.</p></details>
      <details class="panel"><summary>How much is delivery?</summary><p>It depends on your state and delivery method. You see the fee before paying.</p></details>
      <details class="panel"><summary>Which payment methods work?</summary><p>Cards, bank transfer and other methods offered by Paystack.</p></details>
    <?php endif ?>
  </section>
<?php endforeach ?>
</div>
