<?php
$u = require_user();
$pid = (int)input('id');
$p = row('SELECT p.* FROM products p JOIN product_access a ON a.product_id = p.id WHERE p.id = ? AND a.user_id = ?', [$pid, $u['id']]) ?? not_found();
if ($method === 'POST') {
    $lid = (int)input('lesson');
    if (val('SELECT 1 FROM lessons WHERE id = ? AND product_id = ?', [$lid, $pid]) && !val('SELECT 1 FROM lesson_progress WHERE user_id = ? AND lesson_id = ?', [$u['id'], $lid]))
        insert('lesson_progress', ['user_id' => $u['id'], 'lesson_id' => $lid]);
    redirect("/learn?id=$pid", 'Progress saved.');
}
view('learn', ['title' => $p['title'],
    'lessons' => all('SELECT l.*, (SELECT COUNT(*) FROM lesson_progress g WHERE g.lesson_id = l.id AND g.user_id = ?) AS done FROM lessons l WHERE l.product_id = ? ORDER BY l.sort_order, l.id', [$u['id'], $pid])]);
