<div class="wrap block">
  <h1>Shop</h1>
  <form class="filters" method="get" action="/shop"><label>Class or exam<select name="level"><option value="">All</option><?php foreach (LEVELS as $l): ?><option <?= input('level') === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></label>
    <input name="q" value="<?= e(input('q', 80)) ?>" placeholder="Title, author, subject or keyword" aria-label="Search">
    <select name="category" aria-label="Category"><option value="">All categories</option><?php foreach ($categories as $c): ?><option value="<?= e($c['slug']) ?>" <?= input('category') === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select>
    <?php foreach (['type' => ['' => 'All types', 'digital' => 'Digital', 'physical' => 'Physical'], 'sort' => ['newest' => 'Newest', 'popular' => 'Popular', 'rating' => 'Top rated', 'low' => 'Price: low to high', 'high' => 'Price: high to low']] as $name => $options): ?>
      <select name="<?= $name ?>" aria-label="<?= ucfirst($name) ?>"><?php foreach ($options as $v => $label): ?><option value="<?= $v ?>" <?= input($name) === $v ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select>
    <?php endforeach ?>
    <input type="number" name="min" min="0" value="<?= e(input('min')) ?>" placeholder="Min ₦" aria-label="Minimum price">
    <input type="number" name="max" min="0" value="<?= e(input('max')) ?>" placeholder="Max ₦" aria-label="Maximum price">
    <button>Apply</button>
  </form>
  <p><?= (int)$count ?> product<?= $count === 1 ? '' : 's' ?></p>
  <div class="grid"><?php foreach ($products as $p) require __DIR__ . '/card.php' ?></div>
  <p class="buttons">
    <?php if ($page > 1): ?><a class="button ghost" href="/shop?<?= e(http_build_query(['page' => $page - 1] + $_GET)) ?>">Previous</a><?php endif ?>
    <?php if ($page < $pages): ?><a class="button ghost" href="/shop?<?= e(http_build_query(['page' => $page + 1] + $_GET)) ?>">Next</a><?php endif ?>
  </p>
</div>
