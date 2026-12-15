<?php
declare(strict_types=1);
date_default_timezone_set('UTC');
define('ROOT', dirname(__DIR__));
$file = getenv('STUDENTHUB_CONFIG') ?: ROOT . '/config.php';
if (!is_file($file)) { http_response_code(500); exit('Setup needed: copy config.sample.php to config.php and fill it in.'); }
$GLOBALS['config'] = require $file;
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function config(string $key): string { return (string)($GLOBALS['config'][$key] ?? ''); }

require ROOT . '/app/db.php';
require ROOT . '/app/helpers.php';
require ROOT . '/app/services.php';
require ROOT . '/app/orders.php';
