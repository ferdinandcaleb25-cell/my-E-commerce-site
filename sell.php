<?php
$u = require_user();
$seller = row('SELECT * FROM sellers WHERE user_id = ?', [$u['id']]);
if ($method === 'POST') {
    try {
        if (!$seller) {
            if (input('shop_name') === '' || input('about') === '' || input('agree') !== '1') throw new RuleError('Fill in every field and accept the rule.');
            insert('sellers', ['user_id' => $u['id'], 'shop_name' => input('shop_name', 100), 'about' => input('about', 1000)]);
            redirect('/sell', 'Application sent.');
        }
        if ($seller['status'] !== 'approved') throw new RuleError('Your application is not approved yet.');
        $price = (int)round((float)input('price') * 100);
        if (input('title') === '' || $price < 10000) throw new RuleError('Enter a title and a price of at least ₦100.');
        if (!allow('submit', 10, 86400, (string)$u['id'])) throw new RuleError('Daily limit reached.');
        $type = input('type') === 'physical' ? 'physical' : 'digital';
        $image = save_upload('image', ROOT . '/public/uploads', IMAGE_TYPES, 5);
        $file = $type === 'digital' ? save_upload('file', ROOT . '/storage/private', FILE_TYPES, 100) : null;
        if ($type === 'digital' && !$file) throw new RuleError('Upload the file buyers will receive.');
        $id = insert('products', ['type' => $type, 'title' => input('title', 200), 'slug' => slugify(input('title')) . '-' . bin2hex(random_bytes(3)),
            'author' => $seller['shop_name'], 'description' => input('description', 5000), 'price' => $price, 'stock' => max(0, (int)input('stock')),
            'image' => $image, 'seller_id' => $u['id'], 'created_at' => now()]);
        if ($file) insert('product_files', ['product_id' => $id, 'label' => input('title', 100), 'filename' => $file]);
        redirect('/sell', 'Submitted. It goes live after we check it.');
    } catch (RuleError $ex) { redirect('/sell', $ex->getMessage(), true); }
}
view('sell', ['title' => 'Sell with us', 'seller' => $seller, 'balance' => seller_balance((int)$u['id']),
    'products' => all('SELECT * FROM products WHERE seller_id = ? ORDER BY id DESC', [$u['id']])]);
