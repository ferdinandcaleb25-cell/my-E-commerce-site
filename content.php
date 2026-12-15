<?php
require __DIR__ . '/fields.php';
require_role(MANAGERS);
if ($method === 'POST') {
    $do = input('do'); $id = (int)input('id'); $delete = input('delete') !== '';
    try {
        if ($do === 'page') update('pages', ['title' => input('title', 100), 'body' => input('body', 20000), 'is_published' => (int)(input('is_published') === '1')], 'slug', input('slug'));
        elseif ($do === 'growth') {
            $link = input('countdown_link', 255);
            if (safe_path($link, '') === '') throw new RuleError('The countdown link must start with /');
            save_setting('countdown_label', input('countdown_label', 80)); save_setting('countdown_date', input('countdown_date', 10));
            save_setting('countdown_link', $link); save_setting('referral_percent', (string)max(0, min(90, (int)input('referral_percent'))));
        } elseif ($do === 'freebie') {
            if ($delete) q('DELETE FROM freebies WHERE id = ?', [$id]);
            else {
                $data = ['title' => input('title', 150), 'description' => input('description', 500), 'is_published' => (int)(input('is_published') === '1')];
                if ($file = save_upload('file', PRIVATE_FILES, FILE_TYPES, 50)) $data['filename'] = $file;
                if ($data['title'] === '' || (!$id && !$file)) throw new RuleError('A free download needs a title and a file.');
                $id ? update('freebies', $data, 'id', $id) : insert('freebies', $data);
            }
        } elseif ($do === 'opportunity') {
            if ($delete) q('DELETE FROM opportunities WHERE id = ?', [$id]);
            else {
                if (input('title') === '' || !str_starts_with(input('link', 255), 'https://')) throw new RuleError('Enter a title and the official https:// link.');
                $data = ['kind' => input('kind') === 'internship' ? 'internship' : 'scholarship', 'title' => input('title', 200), 'organisation' => input('organisation', 150),
                    'summary' => input('summary', 1000), 'link' => input('link', 255), 'deadline' => input('deadline', 10) ?: null, 'is_published' => (int)(input('is_published') === '1')];
                $id ? update('opportunities', $data, 'id', $id) : insert('opportunities', $data);
            }
        }
    } catch (RuleError $ex) { redirect('/admin/content', $ex->getMessage(), true); }
    redirect('/admin/content', 'Saved.');
}
admin_view('content', ['title' => 'Content', 'pages' => all('SELECT * FROM pages'), 'freebies' => [null, ...all('SELECT * FROM freebies')],
    'opps' => [null, ...all('SELECT * FROM opportunities ORDER BY id DESC')]]);
