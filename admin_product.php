<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php' ?>
  <h1><?= e($title) ?></h1>
  <form method="post" enctype="multipart/form-data"><?= csrf() ?>
    <?= field('title', 'Title', $p['title'] ?? '') ?>
    <?= field('type', 'Type', $p['type'] ?? 'digital', 'select', ['digital' => 'Digital', 'physical' => 'Physical']) ?>
    <?= field('category_id', 'Category', $p['category_id'] ?? 0, 'select', $categories) ?>
    <?= field('author', 'Author or creator', $p['author'] ?? '') ?>
    <?= field('keywords', 'Keywords, subject, course code', $p['keywords'] ?? '') ?>
    <?= field('price', 'Price (₦)', $p ? $p['price'] / 100 : '', 'number') ?>
    <?= field('sale_price', 'Discount price (₦, optional)', !empty($p['sale_price']) ? $p['sale_price'] / 100 : '', 'number') ?>
    <?= field('stock', 'Stock (physical only)', $p['stock'] ?? 0, 'number') ?>
    <?= field('description', 'Description', $p['description'] ?? '', 'textarea') ?>
    <?= field('image', 'Product image (JPG, PNG, WebP, up to 5MB)', '', 'file') ?>
    <?php foreach ($files as $f): ?><p class="panel">Digital file: <?= e($f['label']) ?> · <a href="/download?file=<?= (int)$f['id'] ?>&review=1">Open to check</a></p><?php endforeach ?>
    <?= field('file', 'Add digital file (PDF, ZIP, EPUB, DOCX, XLSX)', '', 'file') ?>
    <?= field('file_label', 'File name shown to buyers') ?>
    <?= field('level', 'Class or exam', $p['level'] ?? '', 'select', ['' => 'Any'] + array_combine(LEVELS, LEVELS)) ?>
    <?= field('cost', 'What it costs you (₦, for profit reports)', ($p['cost'] ?? 0) / 100, 'number') ?>
    <?= field('is_service', 'This is a service (CV review, tutoring). Choose Digital; no file needed', $p['is_service'] ?? 0, 'checkbox') ?>
    <?= field('gift_value', 'Gift card value (₦). Leave 0 for ordinary products', ($p['gift_value'] ?? 0) / 100, 'number') ?>
    <?= field('extra_image', 'Add another picture', '', 'file') ?>
    <?= field('preview', 'Free sample preview (PDF, public)', '', 'file') ?>
    <?php if ($choices): ?><fieldset class="panel"><legend>Make this a bundle (digital products included)</legend>
      <?php foreach ($choices as $c): ?><label class="check"><input type="checkbox" name="bundle[]" value="<?= (int)$c['id'] ?>" <?= in_array($c['id'], $inside) ? 'checked' : '' ?>> <?= e($c['title']) ?></label><?php endforeach ?></fieldset><?php endif ?>
    <?= field('is_published', 'Published', $p['is_published'] ?? 0, 'checkbox') ?>
    <?= field('is_featured', 'Featured', $p['is_featured'] ?? 0, 'checkbox') ?>
    <?= field('is_bestseller', 'Best seller', $p['is_bestseller'] ?? 0, 'checkbox') ?>
    <button>Save product</button>
  </form>
  <?php foreach ($images as $i): ?><form method="post" class="inline"><?= csrf() ?><img class="preview" src="/uploads/<?= e($i['filename']) ?>" alt=""><input type="hidden" name="image_id" value="<?= (int)$i['id'] ?>"><button class="ghost" name="do" value="remove-image">Remove picture</button></form><?php endforeach ?>
  <?php if ($p && $p['type'] === 'digital'): ?><h2>Video course lessons</h2>
    <?php foreach ($lessons as $l): ?><form method="post" class="panel inline"><?= csrf() ?><input type="hidden" name="lesson" value="<?= (int)$l['id'] ?>"><span><?= (int)$l['sort_order'] ?>. <?= e($l['title']) ?></span><button class="ghost" name="do" value="lesson-delete">Delete</button></form><?php endforeach ?>
    <form method="post"><?= csrf() ?><?= field('lesson_title', 'Lesson title') ?><?= field('video_url', 'Video link (YouTube unlisted, Vimeo or Bunny)') ?><?= field('notes', 'Lesson notes', '', 'textarea') ?><?= field('lesson_order', 'Order', count($lessons) + 1, 'number') ?><button name="do" value="lesson">Add lesson</button></form><?php endif ?>
  <?php if ($p): ?><form method="post"><?= csrf() ?><button class="ghost" name="do" value="delete">Delete product</button></form><?php endif ?>
</div>
