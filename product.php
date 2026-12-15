<?php
require __DIR__ . '/fields.php';
$u = require_role(CATALOGUE);
$id = (int)input('id');
$p = $id ? row('SELECT * FROM products WHERE id = ?', [$id]) ?? not_found() : null;
$back = $id ? "/admin/product?id=$id" : '/admin/product';

if ($method === 'POST') {
    if (input('do') === 'delete') {
        if (!in_array($u['role'], MANAGERS, true)) redirect($back, 'Only an administrator can delete products.', true);
        if (val('SELECT 1 FROM order_items WHERE product_id = ?', [$id])) redirect($back, 'This product has orders. Unpublish it instead.', true);
        q('DELETE FROM products WHERE id = ?', [$id]);
        redirect('/admin/products', 'Deleted.');
    }
    if (str_starts_with(input('do'), 'lesson') && $p) {
        if (input('do') === 'lesson-delete') q('DELETE FROM lessons WHERE id = ? AND product_id = ?', [(int)input('lesson'), $id]);
        elseif (input('lesson_title') === '' || (input('video_url') !== '' && !video_embed(input('video_url', 255))))
            redirect($back, 'Enter a lesson title and a YouTube, Vimeo or Bunny video link.', true);
        else insert('lessons', ['product_id' => $id, 'title' => input('lesson_title', 200), 'video_url' => input('video_url', 255), 'notes' => input('notes', 5000), 'sort_order' => (int)input('lesson_order')]);
        redirect($back, 'Lessons updated.');
    }
    if (input('do') === 'remove-image') { q('DELETE FROM product_images WHERE id = ? AND product_id = ?', [(int)input('image_id'), $id]); redirect($back, 'Picture removed.'); }
    try {
        $price = (int)round((float)input('price') * 100);
        $sale = input('sale_price') === '' ? null : (int)round((float)input('sale_price') * 100);
        if (input('title') === '' || $price < 1) throw new RuleError('Enter a title and a price.');
        if ($sale !== null && ($sale < 1 || $sale >= $price)) throw new RuleError('The discount price must be lower than the price.');
        $data = ['title' => input('title', 200), 'slug' => slugify(input('slug') ?: input('title')),
            'type' => input('type') === 'physical' ? 'physical' : 'digital', 'category_id' => (int)input('category_id') ?: null,
            'author' => input('author', 150), 'description' => input('description', 10000), 'keywords' => input('keywords', 500),
            'level' => in_array(input('level'), LEVELS, true) ? input('level') : null, 'cost' => max(0, (int)round((float)input('cost') * 100)),
            'is_service' => (int)(input('is_service') === '1'), 'gift_value' => max(0, (int)round((float)input('gift_value') * 100)),
            'price' => $price, 'sale_price' => $sale, 'stock' => max(0, (int)input('stock')),
            'is_published' => (int)(input('is_published') === '1'), 'is_featured' => (int)(input('is_featured') === '1'), 'is_bestseller' => (int)(input('is_bestseller') === '1')];
        if (val('SELECT 1 FROM products WHERE slug = ? AND id <> ?', [$data['slug'], $id])) $data['slug'] .= '-' . bin2hex(random_bytes(3));
        if ($image = save_upload('image', UPLOADS, IMAGE_TYPES, 5)) $data['image'] = $image;
        $file = save_upload('file', PRIVATE_FILES, FILE_TYPES, 100);
        if ($preview = save_upload('preview', UPLOADS, ['application/pdf' => 'pdf'], 10)) $data['preview'] = $preview;
        $extra = save_upload('extra_image', UPLOADS, IMAGE_TYPES, 5);
        $inside = [];
        foreach (is_array($_POST['bundle'] ?? null) ? $_POST['bundle'] : [] as $b)
            if (val("SELECT 1 FROM products WHERE id = ? AND type = 'digital' AND is_bundle = 0 AND is_service = 0 AND gift_value = 0 AND seller_id IS NULL AND id <> ?", [(int)$b, $id])) $inside[] = (int)$b;
        $data['is_bundle'] = (int)($data['type'] === 'digital' && $inside);
        $hasFile = $file || $data['is_bundle'] || ($id && (val('SELECT 1 FROM product_files WHERE product_id = ?', [$id]) || val('SELECT 1 FROM lessons WHERE product_id = ?', [$id])));
        if ($data['gift_value'] && !in_array($u['role'], MANAGERS, true)) throw new RuleError('Only an administrator can create gift cards.');
        if ($data['gift_value'] && ($data['gift_value'] > ($sale ?? $price) || $data['type'] !== 'digital')) throw new RuleError('A gift card must be digital and cannot be worth more than its price.');
        if ($data['type'] === 'digital' && $data['is_published'] && !$hasFile && !$data['is_service'] && !$data['gift_value']) throw new RuleError('Before publishing a digital product, add a file, a lesson or bundle items.');
        if ($id) update('products', $data, 'id', $id);
        else $id = insert('products', $data + ['created_at' => now()]);
        if ($data['type'] === 'physical' && $data['stock'] > 0 && $data['is_published']) {
            foreach (all('SELECT email FROM stock_alerts WHERE product_id = ? LIMIT 90', [$id]) as $w) {
                send_mail($w['email'], 'Back in stock', "{$data['title']} is available again:\n" . config('site_url') . "/product/{$data['slug']}");
                q('DELETE FROM stock_alerts WHERE product_id = ? AND email = ?', [$id, $w['email']]);
            }
        }
        if ($extra) insert('product_images', ['product_id' => $id, 'filename' => $extra]);
        q('DELETE FROM bundle_items WHERE bundle_id = ?', [$id]);
        if ($data['is_bundle']) foreach (array_unique($inside) as $b) insert('bundle_items', ['bundle_id' => $id, 'product_id' => $b]);
        if ($file) insert('product_files', ['product_id' => $id, 'label' => input('file_label', 100) ?: $data['title'], 'filename' => $file]);
    } catch (RuleError $ex) { redirect($back, $ex->getMessage(), true); }
    redirect("/admin/product?id=$id", 'Saved.');
}
$categories = [0 => 'None'];
foreach (all('SELECT * FROM categories ORDER BY sort_order') as $c) $categories[$c['id']] = $c['name'];
admin_view('product', ['title' => $p['title'] ?? 'Add a product', 'p' => $p, 'categories' => $categories,
    'files' => $p ? all('SELECT * FROM product_files WHERE product_id = ?', [$id]) : [],
    'images' => all('SELECT * FROM product_images WHERE product_id = ?', [$id]),
    'lessons' => all('SELECT * FROM lessons WHERE product_id = ? ORDER BY sort_order, id', [$id]),
    'inside' => array_column(all('SELECT product_id FROM bundle_items WHERE bundle_id = ?', [$id]), 'product_id'),
    'choices' => all("SELECT id, title FROM products WHERE type = 'digital' AND is_bundle = 0 AND is_service = 0 AND gift_value = 0 AND seller_id IS NULL AND id <> ? ORDER BY title", [$id])]);
