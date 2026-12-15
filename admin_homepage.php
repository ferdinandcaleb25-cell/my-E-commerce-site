<?php $local = fn($v) => $v ? (new DateTime($v, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Lagos'))->format('Y-m-d\TH:i') : ''; ?>
<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php' ?>
  <h2>Look and WhatsApp</h2>
  <form method="post"><?= csrf() ?><input type="hidden" name="do" value="settings">
    <?= field('gradient_from', 'Gradient start', setting('gradient_from'), 'color') ?><?= field('gradient_to', 'Gradient end', setting('gradient_to'), 'color') ?>
    <?= field('hero_position', 'Hero photo position', setting('hero_position') ?: 'center', 'select', ['center' => 'Centre', 'left' => 'Left', 'right' => 'Right', 'top' => 'Top']) ?>
    <?= field('animations', 'Animations on', setting('animations') === '1', 'checkbox') ?>
    <?= field('whatsapp_number', 'WhatsApp number, e.g. 2348012345678 (empty hides the button)', setting('whatsapp_number')) ?>
    <?= field('whatsapp_message', 'Default message', setting('whatsapp_message')) ?><button>Save</button></form>
  <h2>Hero slides and promotions</h2>
  <?php foreach ($banners as $b): ?>
    <details class="panel"><summary><?= $b ? e($b['heading']) . ($b['is_published'] ? ' (live)' : ' (draft)') : 'Add a new slide' ?></summary>
    <form method="post" enctype="multipart/form-data"><?= csrf() ?><input type="hidden" name="do" value="banner"><input type="hidden" name="id" value="<?= (int)($b['id'] ?? 0) ?>">
      <?= field('kind', 'Where', $b['kind'] ?? 'hero', 'select', ['hero' => 'Hero', 'promo' => 'Promotion']) ?>
      <?= field('heading', 'Heading', $b['heading'] ?? '') ?><?= field('description', 'Description', $b['description'] ?? '') ?>
      <?= field('discount_text', 'Discount message', $b['discount_text'] ?? '') ?>
      <?= field('button_text', 'Button text', $b['button_text'] ?? '') ?><?= field('button_link', 'Button link, e.g. /shop', $b['button_link'] ?? '') ?>
      <?php if (!empty($b['image'])): ?><img class="preview" src="/uploads/<?= e($b['image']) ?>" alt="Current desktop image"><?php endif ?>
      <?= field('image', 'Desktop image', '', 'file') ?><?= field('mobile_image', 'Mobile image', '', 'file') ?>
      <?= field('starts_at', 'Start (Lagos time)', $local($b['starts_at'] ?? null), 'datetime-local') ?><?= field('ends_at', 'End', $local($b['ends_at'] ?? null), 'datetime-local') ?>
      <?= field('sort_order', 'Order', $b['sort_order'] ?? 0, 'number') ?><?= field('is_published', 'Published', $b['is_published'] ?? 0, 'checkbox') ?>
      <button>Save slide</button><?php if ($b): ?> <button class="ghost" name="delete" value="1">Delete</button><?php endif ?>
    </form></details>
  <?php endforeach ?>
  <h2>Sections</h2>
  <?php foreach ($sections as $s): ?><form method="post" class="panel inline"><?= csrf() ?><input type="hidden" name="do" value="section"><input type="hidden" name="skey" value="<?= e($s['skey']) ?>">
    <?= field('title', $s['skey'], $s['title']) ?><?= field('sort_order', 'Order', $s['sort_order'], 'number') ?><?= field('is_enabled', 'Show', $s['is_enabled'], 'checkbox') ?><button>Save</button></form><?php endforeach ?>
  <h2>Testimonials (real ones only, with permission)</h2>
  <?php foreach ($testimonials as $t): ?><form method="post" class="panel"><?= csrf() ?><input type="hidden" name="do" value="testimonial"><input type="hidden" name="id" value="<?= (int)($t['id'] ?? 0) ?>">
    <?= field('name', 'Customer name', $t['name'] ?? '') ?><?= field('quote', 'Their words', $t['quote'] ?? '') ?><?= field('is_published', 'Published', $t['is_published'] ?? 0, 'checkbox') ?>
    <button><?= $t ? 'Save' : 'Add' ?></button><?php if ($t): ?> <button class="ghost" name="delete" value="1">Delete</button><?php endif ?></form><?php endforeach ?>
</div>
