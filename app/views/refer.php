<div class="wrap block narrow-page"><h1>Invite friends</h1>
<p>When a friend you invite makes their first purchase, you get a <?= (int)setting('referral_percent') ?>% coupon.</p>
<p class="panel"><?= e($link) ?></p><p><a class="button" href="https://wa.me/?text=<?= rawurlencode('Join me on ' . brand('name') . ': ' . $link) ?>" target="_blank" rel="noopener">Share on WhatsApp</a></p>
<p>Friends joined: <?= (int)$friends ?></p>
<?php foreach ($coupons as $c): ?><p class="panel"><strong><?= e($c['code']) ?></strong> · <?= (int)$c['percent_off'] ?>% off · <?= $c['used'] ? 'used' : 'ready to use' ?></p><?php endforeach ?></div>
