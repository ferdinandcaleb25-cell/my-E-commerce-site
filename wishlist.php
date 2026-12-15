<?php
if ($method !== 'POST') redirect('/account');
if (!user()) redirect('/login', 'Log in to save products.');
$key = [user()['id'], (int)input('id')];
if (val('SELECT 1 FROM wishlists WHERE user_id = ? AND product_id = ?', $key)) q('DELETE FROM wishlists WHERE user_id = ? AND product_id = ?', $key);
elseif (val('SELECT 1 FROM products WHERE id = ?', [$key[1]])) insert('wishlists', ['user_id' => $key[0], 'product_id' => $key[1]]);
redirect('/account', 'Wishlist updated.');
