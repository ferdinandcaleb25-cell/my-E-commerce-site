<?php
$u = require_user();
$id = (int)input('file');
if (in_array($u['role'], CATALOGUE, true) && input('review') === '1') {
    $f = row('SELECT * FROM product_files WHERE id = ?', [$id]) ?? not_found();
    send_file($f['filename'], $f['label']);
    exit;
}
$f = row('SELECT f.* FROM product_files f JOIN product_access a ON a.product_id = f.product_id WHERE f.id = ? AND a.user_id = ?', [$id, $u['id']]) ?? not_found();
$expires = (int)input('expires');
if (!$expires) { // step 1: make a short-lived signed link
    $expires = time() + 300;
    redirect("/download?file=$id&expires=$expires&sig=" . download_signature($id, (int)$u['id'], $expires));
}
if ($expires < time() || !hash_equals(download_signature($id, (int)$u['id'], $expires), input('sig', 64))) redirect('/account', 'That download link expired. Click download again.', true);
if (!allow('download', 20, 3600, (string)$u['id'])) redirect('/account', 'Too many downloads. Try again later.', true);
$full = ROOT . '/storage/private/' . basename($f['filename']);
if (!is_file($full)) redirect('/account', 'The file is missing. Please contact support.', true);
insert('downloads', ['user_id' => $u['id'], 'file_id' => $id, 'created_at' => now()]);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . slugify($f['label']) . '.' . pathinfo($full, PATHINFO_EXTENSION) . '"');
header('Content-Length: ' . filesize($full));
header('Cache-Control: private, no-store');
session_write_close();
readfile($full);
