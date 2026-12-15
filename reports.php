<?php
require __DIR__ . '/fields.php';
require_role(MANAGERS);
$paid = "status IN ('paid','processing','shipped','delivered')";
$months = [];
foreach (all("SELECT * FROM orders WHERE $paid AND paid_at >= ?", [now(-400 * 86400)]) as $o) {
    $m = substr($o['paid_at'], 0, 7);
    $months[$m] ??= ['month' => $m, 'orders' => 0, 'sales' => 0, 'delivery' => 0, 'credit' => 0, 'cost' => 0, 'sellers' => 0, 'profit' => 0];
    $sales = $o['subtotal'] - $o['discount']; $credit = $o['points_used'] * 100 + $o['gift_used']; $cost = 0; $share = 0;
    foreach (all('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]) as $i) {
        $cost += $i['unit_cost'] * $i['quantity'];
        if ($i['seller_id']) $share += intdiv(intdiv($i['unit_price'] * $i['quantity'] * $sales, max(1, $o['subtotal'])) * (100 - $i['commission']), 100);
    }
    foreach (['orders' => 1, 'sales' => $sales, 'delivery' => $o['shipping'], 'credit' => $credit, 'cost' => $cost, 'sellers' => $share, 'profit' => $sales - $credit - $cost - $share] as $k => $v) $months[$m][$k] += $v;
}
krsort($months);
if (input('csv') === '1') {
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="sales.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Month', 'Orders', 'Sales', 'Delivery fees', 'Points and gift cards used', 'Product cost', 'Seller share', 'Estimated profit'], ',', '"', '');
    foreach ($months as $r) fputcsv($out, [$r['month'], $r['orders'], ...array_map(fn($v) => $v / 100, array_values(array_slice($r, 2)))], ',', '"', '');
    exit;
}
$since = gmdate('Y-m-d', time() - 30 * 86400);
$hits = fn(string $where, array $a) => (int)val("SELECT COALESCE(SUM(hits),0) FROM visits WHERE day >= ? AND $where", [$since, ...$a]);
admin_view('reports', ['title' => 'Reports', 'months' => $months,
    'funnel' => ['All page views' => $hits('path <> ?', ['']), 'Product page views' => $hits('path LIKE ?', ['/product/%']), 'Cart views' => $hits('path = ?', ['/cart']),
        'Orders started' => (int)val('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [$since]), 'Orders paid' => (int)val('SELECT COUNT(*) FROM orders WHERE paid_at >= ?', [$since])],
    'top' => all('SELECT path, SUM(hits) AS hits FROM visits WHERE day >= ? GROUP BY path ORDER BY hits DESC LIMIT 15', [$since])]);
