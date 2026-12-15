<?php
header('Content-Type: application/json');
$t = str_replace(['%', '_'], '', input('q', 60));
echo json_encode(mb_strlen($t) < 2 ? [] : array_column(all('SELECT title FROM products WHERE is_published = 1 AND title LIKE ? ORDER BY sales_count DESC LIMIT 6', ["%$t%"]), 'title'));
