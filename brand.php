<?php
require __DIR__ . '/fields.php';
require_role(MANAGERS);
const TEXTS = ['name' => 'Business name', 'tagline' => 'Tagline', 'description' => 'Website description', 'footer_text' => 'Footer description',
    'email' => 'Business email', 'phone' => 'Business phone', 'address' => 'Business address', 'copyright' => 'Copyright line',
    'announcement' => 'Announcement message'];
const COLOURS = ['primary' => 'Primary colour', 'navy' => 'Secondary (dark) colour', 'accent' => 'Accent colour', 'background' => 'Background colour', 'announcement_color' => 'Announcement bar colour'];
const PICTURES = ['logo' => 'Logo for light backgrounds', 'logo_dark' => 'Logo for dark backgrounds', 'favicon' => 'Favicon (square PNG)'];
if ($method === 'POST') {
    try {
        $new = [];
        foreach (TEXTS as $k => $label) $new[$k] = input($k, 300);
        foreach (COLOURS as $k => $label) if (preg_match('/^#[0-9a-f]{6}$/i', input($k))) $new[$k] = input($k);
        foreach (['heading_font', 'body_font'] as $k) if (in_array(input($k), FONTS, true)) $new[$k] = input($k);
        foreach ([...array_keys(SOCIALS), 'announcement_link'] as $k) {
            $link = input($k, 255);
            $inside = $k === 'announcement_link' && safe_path($link, '') !== '';
            if ($link !== '' && !str_starts_with($link, 'https://') && !$inside) throw new RuleError('Links must start with https://');
            $new[$k] = $link;
        }
        $new['announcement_on'] = input('announcement_on') === '1' ? '1' : '0';
        foreach (PICTURES as $k => $label) {
            if ($file = save_upload($k, UPLOADS, IMAGE_TYPES, 2)) $new[$k] = $file;
            elseif (input("remove_$k") === '1') $new[$k] = '';
        }
        foreach ($new as $k => $v) save_setting("brand_$k", $v);
    } catch (RuleError $ex) { redirect('/admin/brand', $ex->getMessage(), true); }
    redirect('/admin/brand', 'Brand saved.');
}
admin_view('brand', ['title' => 'Brand and website identity']);
