<?php
require __DIR__ . '/fields.php';
require_once ROOT . '/app/backup.php';
require_role(['super_admin']);
if ($method === 'POST') {
    $file = write_backup(ROOT . '/storage/backups');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    header('Content-Length: ' . filesize($file));
    session_write_close(); readfile($file); unlink($file);
    exit;
}
admin_view('backup', ['title' => 'Backup']);
