<?php
require __DIR__ . '/fields.php';
require_role(MANAGERS);
if ($method === 'POST') {
    $do = input('do'); $id = (int)input('id'); $delete = input('delete') !== '';
    try {
        if ($do === 'category') {
            if ($delete) q('DELETE FROM categories WHERE id = ?', [$id]);
            elseif (input('name') !== '') {
                $data = ['name' => input('name', 100), 'sort_order' => (int)input('sort_order')];
                if ($f = save_upload('image', UPLOADS, IMAGE_TYPES, 5)) $data['image'] = $f;
                $id ? update('categories', $data, 'id', $id) : insert('categories', $data + ['slug' => slugify($data['name'])]);
            }
        } elseif ($do === 'zone') {
            if ($delete) q('DELETE FROM shipping_zones WHERE id = ?', [$id]);
            elseif (input('state') !== '' && input('method') !== '' && is_numeric(input('fee'))) {
                $data = ['state' => input('state', 60), 'method' => input('method', 60), 'fee' => max(0, (int)round((float)input('fee') * 100)), 'is_active' => (int)(input('is_active') === '1')];
                $id ? update('shipping_zones', $data, 'id', $id) : insert('shipping_zones', $data);
            } else throw new RuleError('Enter the state, method and fee.');
        } elseif ($do === 'coupon') {
            if ($delete) q('DELETE FROM coupons WHERE id = ?', [$id]);
            else {
                $pct = (int)input('percent_off');
                if (input('code') === '' || $pct < 1 || $pct > 90) throw new RuleError('Enter a code and a discount from 1 to 90 percent.');
                $data = ['code' => strtoupper(input('code', 40)), 'percent_off' => $pct, 'max_uses' => (int)input('max_uses') ?: null, 'is_active' => (int)(input('is_active') === '1')];
                $id ? update('coupons', $data, 'id', $id) : insert('coupons', $data);
            }
        }
    } catch (RuleError $ex) { redirect('/admin/store', $ex->getMessage(), true); }
    catch (PDOException $ex) { redirect('/admin/store', 'Could not save. That name or code may already exist.', true); }
    redirect('/admin/store', 'Saved.');
}
admin_view('store', ['title' => 'Store setup', 'categories' => [null, ...all('SELECT * FROM categories ORDER BY sort_order')],
    'zones' => [null, ...all('SELECT * FROM shipping_zones ORDER BY state')], 'coupons' => [null, ...all('SELECT * FROM coupons')],
    'customers' => all('SELECT name, email, created_at FROM users ORDER BY id DESC LIMIT 100')]);
