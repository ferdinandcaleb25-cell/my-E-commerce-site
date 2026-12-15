<?php
require __DIR__ . '/fields.php';
require_role(CATALOGUE);
admin_view('products', ['title' => 'Products', 'products' => all('SELECT * FROM products ORDER BY id DESC LIMIT 500')]);
