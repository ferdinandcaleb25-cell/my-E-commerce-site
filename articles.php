<?php
require __DIR__ . '/fields.php';
require_role(CATALOGUE);
if ($method === 'POST') {
    $id = (int)input('id');
    if (input('delete') !== '') q('DELETE FROM articles WHERE id = ?', [$id]);
    else {
        if (input('title') === '') redirect('/admin/articles', 'Enter a title.', true);
        $data = ['title' => input('title', 200), 'body' => input('body', 30000), 'is_published' => (int)(input('is_published') === '1')];
        if ($id) update('articles', $data, 'id', $id);
        else insert('articles', $data + ['slug' => slugify(input('title')) . '-' . bin2hex(random_bytes(2)), 'created_at' => now()]);
    }
    redirect('/admin/articles', 'Saved.');
}
admin_view('articles', ['title' => 'Articles', 'articles' => [null, ...all('SELECT * FROM articles ORDER BY id DESC')]]);
