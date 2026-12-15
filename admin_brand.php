<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php' ?>
  <h1><?= e($title) ?></h1>
  <div class="brand-preview" aria-label="Preview">
    <p class="preview-bar"></p>
    <div class="preview-body"><h2 class="preview-name"></h2><p class="preview-tagline"></p><span class="preview-button">Explore Products</span></div>
  </div>
  <p><small>The preview updates as you type. Nothing changes on the website until you press Publish.</small></p>
  <form method="post" enctype="multipart/form-data" id="brand-form"><?= csrf() ?>
    <?php foreach (TEXTS as $k => $label) echo field($k, $label, brand($k)) ?>
    <?= field('announcement_link', 'Announcement link, e.g. /shop', brand('announcement_link')) ?>
    <?= field('announcement_on', 'Show announcement bar', setting('brand_announcement_on') === '1', 'checkbox') ?>
    <?php foreach (COLOURS as $k => $label) echo field($k, $label, brand($k), 'color') ?>
    <?= field('heading_font', 'Heading font', brand('heading_font'), 'select', array_combine(FONTS, FONTS)) ?>
    <?= field('body_font', 'Body font', brand('body_font'), 'select', array_combine(FONTS, FONTS)) ?>
    <?php foreach (PICTURES as $k => $label): ?>
      <?php if (brand($k)): ?><p><img class="preview" src="/uploads/<?= e(brand($k)) ?>" alt="Current <?= e($label) ?>"></p><?= field("remove_$k", 'Remove this image', false, 'checkbox') ?><?php endif ?>
      <?= field($k, $label, '', 'file') ?>
    <?php endforeach ?>
    <?php foreach (SOCIALS as $k => $label) echo field($k, "$label link", brand($k)) ?>
    <button>Publish</button>
  </form>
  <p>WhatsApp number and message are under <a href="/admin/homepage">Homepage</a>.</p>
</div>
