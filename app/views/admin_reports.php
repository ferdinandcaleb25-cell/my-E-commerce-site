<div class="wrap block"><?php require __DIR__ . '/admin_nav.php' ?>
<h2>Monthly sales and estimated profit</h2><p>Profit is estimated: it uses the product costs you entered and leaves out Paystack fees, delivery costs and other expenses.</p>
<div class="scroll"><table class="table"><tr><th>Month</th><th>Orders</th><th>Sales</th><th>Delivery fees</th><th>Credit used</th><th>Cost</th><th>Sellers</th><th>Profit</th></tr>
<?php foreach ($months as $m): ?><tr><td><?= e($m['month']) ?></td><td><?= (int)$m['orders'] ?></td><?php foreach (['sales', 'delivery', 'credit', 'cost', 'sellers', 'profit'] as $k): ?><td><?= naira($m[$k]) ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<p><a href="/admin/reports?csv=1">Download as spreadsheet (CSV)</a></p>
<h2>Visitors, last 30 days</h2><?php foreach ($funnel as $k => $v): ?><p><?= e($k) ?>: <strong><?= (int)$v ?></strong></p><?php endforeach ?>
<h2>Most viewed pages</h2><?php foreach ($top as $t): ?><p><?= e($t['path']) ?>: <?= (int)$t['hits'] ?></p><?php endforeach ?></div>
