<?php
require __DIR__ . '/fields.php';
require_role(MANAGERS);
$toUtc = fn(string $v) => $v === '' ? null : (new DateTime($v, new DateTimeZone('Africa/Lagos')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
if ($method === 'POST') {
    $do = input('do'); $id = (int)input('id');
    try {
        if ($do === 'settings') {
            $new = ['animations' => input('animations') === '1' ? '1' : '0',
                'whatsapp_number' => preg_replace('/\D/', '', input('whatsapp_number', 20)), 'whatsapp_message' => input('whatsapp_message', 300)];
            foreach (['gradient_from', 'gradient_to'] as $k) if (preg_match('/^#[0-9a-f]{6}$/i', input($k))) $new[$k] = input($k);
            $new['hero_position'] = in_array(input('hero_position'), ['left', 'center', 'right', 'top'], true) ? input('hero_position') : 'center';
            foreach ($new as $k => $v) save_setting($k, $v);
        } elseif ($do === 'section') {
            update('sections', ['title' => input('title', 100), 'sort_order' => (int)input('sort_order'), 'is_enabled' => (int)(input('is_enabled') === '1')], 'skey', input('skey'));
        } elseif ($do === 'banner') {
            if (input('delete')) q('DELETE FROM banners WHERE id = ?', [$id]);
            else {
                $link = input('button_link', 255);
                if ($link !== '' && !str_starts_with($link, 'https://') && safe_path($link, '') === '') throw new RuleError('Button link must start with / or https://');
                if (input('heading') === '') throw new RuleError('Enter a heading.');
                $data = ['kind' => input('kind') === 'promo' ? 'promo' : 'hero', 'heading' => input('heading', 200), 'description' => input('description', 500),
                    'discount_text' => input('discount_text', 80), 'button_text' => input('button_text', 60), 'button_link' => $link,
                    'starts_at' => $toUtc(input('starts_at')), 'ends_at' => $toUtc(input('ends_at')),
                    'sort_order' => (int)input('sort_order'), 'is_published' => (int)(input('is_published') === '1')];
                foreach (['image', 'mobile_image'] as $k) if ($f = save_upload($k, UPLOADS, IMAGE_TYPES, 5)) $data[$k] = $f;
                $id ? update('banners', $data, 'id', $id) : insert('banners', $data);
            }
        } elseif ($do === 'testimonial') {
            $data = ['name' => input('name', 100), 'quote' => input('quote', 500), 'is_published' => (int)(input('is_published') === '1')];
            if (input('delete')) q('DELETE FROM testimonials WHERE id = ?', [$id]);
            elseif ($data['name'] !== '' && $data['quote'] !== '') $id ? update('testimonials', $data, 'id', $id) : insert('testimonials', $data);
        }
    } catch (RuleError $ex) { redirect('/admin/homepage', $ex->getMessage(), true); }
    redirect('/admin/homepage', 'Saved.');
}
admin_view('homepage', ['title' => 'Homepage', 'banners' => [null, ...all('SELECT * FROM banners ORDER BY sort_order')],
    'sections' => all('SELECT * FROM sections ORDER BY sort_order'), 'testimonials' => [null, ...all('SELECT * FROM testimonials')]]);
