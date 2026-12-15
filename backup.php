<?php
/* Daily backup. cPanel > Cron Jobs:  php /home/YOURNAME/public_html/scripts/backup.php  */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/backup.php';
echo write_backup(ROOT . '/storage/backups'), PHP_EOL;
$files = glob(ROOT . '/storage/backups/backup-*');
sort($files);
foreach (array_slice($files, 0, -7) as $old) unlink($old); // keep the newest seven
