<?php
/* Cancels unpaid orders after 2 hours and returns their reserved stock. */
function release_expired_orders(): void {
    transaction(function () {
        foreach (all(lock("SELECT id FROM orders WHERE status = 'pending' AND created_at < ?"), [now(-7200)]) as $o) {
            foreach (all("SELECT product_id, quantity FROM order_items WHERE order_id = ? AND type = 'physical'", [$o['id']]) as $i)
                q('UPDATE products SET stock = stock + ? WHERE id = ?', [$i['quantity'], $i['product_id']]);
            update('orders', ['status' => 'cancelled'], 'id', $o['id']);
        }
    });
}

/* The only way to create an order. Prices come from the database, never from the browser.
   $cart is [product_id => quantity]. */
function create_order(int $userId, array $cart, int $zoneId = 0, array $address = [], string $coupon = '', bool $usePoints = false, string $gift = ''): array {
    release_expired_orders();
    if (!$cart || count($cart) > 30) throw new RuleError('Your cart is empty or too large.');
    ksort($cart);
    return transaction(function () use ($userId, $cart, $zoneId, $address, $coupon, $usePoints, $gift) {
        row(lock('SELECT id FROM users WHERE id = ?'), [$userId]); // one checkout at a time per buyer, so points cannot be spent twice
        $buyingGift = false;
        $c = null;
        if ($coupon !== '') { // lock the coupon first so two buyers cannot both take the last use
            $c = row(lock('SELECT * FROM coupons WHERE code = ?'), [strtoupper($coupon)]);
            if (!$c || !$c['is_active'] || ($c['owner_id'] && (int)$c['owner_id'] !== $userId)) throw new RuleError('That coupon cannot be used.');
            $live = "SELECT COUNT(*) FROM orders WHERE coupon_id = ? AND status <> 'cancelled'";
            if (($c['max_uses'] !== null && val($live, [$c['id']]) >= $c['max_uses']) || val("$live AND user_id = ?", [$c['id'], $userId]))
                throw new RuleError('That coupon cannot be used.');
        }
        $subtotal = 0; $physical = false; $items = [];
        foreach ($cart as $pid => $qty) {
            $qty = (int)$qty;
            if ($qty < 1 || $qty > 20) throw new RuleError('Invalid quantity.');
            $p = row(lock('SELECT * FROM products WHERE id = ? AND is_published = 1'), [(int)$pid]);
            if (!$p) throw new RuleError('A product in your cart is no longer available.');
            if ($p['type'] === 'physical') {
                $physical = true;
                if (q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$qty, $p['id'], $qty])->rowCount() !== 1)
                    throw new RuleError("Not enough stock for {$p['title']}.");
            } else {
                if ($qty !== 1) throw new RuleError("You only need one copy of {$p['title']}.");
                if ($p['gift_value']) $buyingGift = true;
                if (!$p['gift_value'] && !$p['is_service'] && val('SELECT 1 FROM product_access WHERE user_id = ? AND product_id = ?', [$userId, $p['id']]))
                    throw new RuleError("You already own {$p['title']}.");
            }
            $price = (int)($p['sale_price'] ?: $p['price']);
            $items[] = ['product_id' => $p['id'], 'title' => $p['title'], 'type' => $p['type'], 'unit_price' => $price, 'quantity' => $qty,
                'unit_cost' => (int)$p['cost'], 'seller_id' => $p['seller_id'], 'commission' => $p['seller_id'] ? (int)val('SELECT commission FROM sellers WHERE user_id = ?', [$p['seller_id']]) : 0];
            $subtotal += $price * $qty;
        }
        $shipping = 0; $shipTo = null;
        if ($physical) {
            $z = row('SELECT * FROM shipping_zones WHERE id = ? AND is_active = 1', [$zoneId]);
            if (!$z) throw new RuleError('Choose a delivery option.');
            foreach (['full_name', 'phone', 'street', 'city'] as $k)
                if (trim($address[$k] ?? '') === '') throw new RuleError('Complete your delivery address.');
            $shipping = (int)$z['fee'];
            $shipTo = mb_substr("{$address['full_name']}, {$address['phone']}, {$address['street']}, {$address['city']}, {$z['state']} ({$z['method']})", 0, 600);
        }
        $discount = $c ? intdiv($subtotal * (int)$c['percent_off'], 100) : 0;
        $total = $subtotal - $discount + $shipping;
        // Store credit cannot buy more store credit. A part-payment must leave nothing, or at least N100 for Paystack.
        if ($buyingGift && ($c || $usePoints || $gift !== '')) throw new RuleError('Gift cards are paid in full, without coupons or credit.');
        $credit = fn(int $have, int $due) => $have >= $due ? $due : max(0, min($have, $due - 10000));
        $points = $usePoints ? intdiv($credit(points_balance($userId) * 100, $total), 100) : 0;
        $total -= $points * 100;
        $giftUsed = 0; $gift = strtoupper($gift);
        if ($gift !== '') {
            $card = row(lock('SELECT * FROM gift_cards WHERE code = ? AND is_active = 1'), [$gift]);
            if (!$card || ($balance = gift_balance($gift)) < 1) throw new RuleError('That gift card cannot be used.');
            $giftUsed = $credit($balance, $total);
            $total -= $giftUsed;
        }
        $id = insert('orders', ['user_id' => $userId, 'subtotal' => $subtotal, 'discount' => $discount, 'shipping' => $shipping,
            'total' => $total, 'points_used' => $points, 'gift_code' => $giftUsed ? $gift : null, 'gift_used' => $giftUsed, 'coupon_id' => $c['id'] ?? null, 'ship_to' => $shipTo, 'created_at' => now()]);
        foreach ($items as $i) insert('order_items', ['order_id' => $id] + $i);
        return ['id' => $id, 'total' => $total];
    });
}

/* Call ONLY with data verified by Paystack. Safe to repeat: returns true just once. */
function fulfil_payment(string $reference, int $amount, string $currency): bool {
    return transaction(function () use ($reference, $amount, $currency) {
        $pay = row(lock('SELECT * FROM payments WHERE reference = ?'), [$reference]);
        if (!$pay || $pay['status'] === 'success') return false;
        if ($currency !== 'NGN' || $amount !== (int)$pay['amount']) {
            update('payments', ['status' => 'mismatch'], 'reference', $reference);
            return false;
        }
        update('payments', ['status' => 'success'], 'reference', $reference);
        $o = row(lock('SELECT * FROM orders WHERE id = ?'), [$pay['order_id']]);
        if (!in_array($o['status'], ['pending', 'cancelled'], true)) {
            update('orders', ['attention' => "Paid twice: refund $reference"], 'id', $o['id']);
            return false;
        }
        $items = all('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]);
        $problems = [];
        foreach ($items as $i) {
            if ($i['type'] === 'physical') {
                // money arrived after the reservation expired: take the stock again if we can
                if ($o['status'] === 'cancelled' && q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
                    [$i['quantity'], $i['product_id'], $i['quantity']])->rowCount() !== 1) $problems[] = "Out of stock: {$i['title']}";
            } else {
                $kind = row('SELECT is_service, gift_value FROM products WHERE id = ?', [$i['product_id']]);
                if ($kind['gift_value']) insert('gift_cards', ['code' => 'GC-' . strtoupper(bin2hex(random_bytes(6))), 'order_id' => $o['id'], 'amount' => $kind['gift_value']]);
                if ($kind['gift_value'] || $kind['is_service']) { q('UPDATE products SET sales_count = sales_count + 1 WHERE id = ?', [$i['product_id']]); continue; }
                // a bundle unlocks itself and everything inside it
                $ids = array_column(all('SELECT product_id FROM bundle_items WHERE bundle_id = ?', [$i['product_id']]), 'product_id');
                foreach ([$i['product_id'], ...$ids] as $pid)
                    if (!val('SELECT 1 FROM product_access WHERE user_id = ? AND product_id = ?', [$o['user_id'], $pid]))
                        insert('product_access', ['user_id' => $o['user_id'], 'product_id' => $pid, 'order_id' => $o['id']]);
            }
            q('UPDATE products SET sales_count = sales_count + ? WHERE id = ?', [$i['quantity'], $i['product_id']]);
        }
        if ($o['status'] === 'cancelled' && ($o['points_used'] || $o['gift_used'])) $problems[] = 'Paid late: check the points or gift card balance used';
        // points on money actually paid; none for buying gift cards
        $earn = intdiv((int)$o['total'], 10000) * max(0, (int)setting('points_per_100'));
        if ($earn && !val('SELECT 1 FROM gift_cards WHERE order_id = ?', [$o['id']])) insert('points', ['order_id' => $o['id'], 'user_id' => $o['user_id'], 'points' => $earn]);
        reward_referrer((int)$o['user_id'], (int)$o['id']);
        update('orders', ['status' => 'paid', 'paid_at' => now(), 'attention' => $problems ? mb_substr(implode('; ', $problems), 0, 300) : null], 'id', $o['id']);
        return true;
    });
}

/* Asks Paystack directly. Used by both the webhook and the return page. */
function confirm_payment(string $reference): string {
    $pay = row('SELECT p.*, u.email FROM payments p JOIN orders o ON o.id = p.order_id JOIN users u ON u.id = o.user_id WHERE p.reference = ?', [$reference]);
    if (!$pay) return 'unknown';
    if ($pay['status'] === 'success') return 'paid';
    $tx = paystack('/transaction/verify/' . rawurlencode($reference));
    if (($tx['status'] ?? '') !== 'success') return 'pending';
    $requested = (int)($tx['requested_amount'] ?? $tx['amount']);
    $amount = (int)$tx['amount'] >= $requested ? $requested : (int)$tx['amount'];
    if (fulfil_payment($reference, $amount, (string)$tx['currency'])) { after_payment((int)$pay['order_id']); return 'paid'; }
    return val('SELECT status FROM payments WHERE reference = ?', [$reference]) === 'success' ? 'paid' : 'mismatch';
}

/* Products with category name and approved-review figures, for listings. */
function product_query(): string {
    return "SELECT p.*, c.name AS category,
      (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS rating_count,
      (SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS rating_avg
      FROM products p LEFT JOIN categories c ON c.id = p.category_id";
}

/* A friend's FIRST paid order earns the referrer a one-time coupon that only they can use. */
function reward_referrer(int $buyerId, int $orderId): void {
    $percent = min(90, (int)setting('referral_percent'));
    $referrer = val('SELECT referred_by FROM users WHERE id = ?', [$buyerId]);
    if ($percent < 1 || !$referrer || val('SELECT 1 FROM orders WHERE user_id = ? AND id <> ? AND paid_at IS NOT NULL', [$buyerId, $orderId])) return;
    insert('coupons', ['code' => 'REF-' . strtoupper(bin2hex(random_bytes(4))), 'percent_off' => $percent, 'max_uses' => 1, 'owner_id' => $referrer]);
}
/* A seller earns their share of what the buyer actually paid for their items (after coupons, excluding delivery). */
function seller_balance(int $sellerId): array {
    $earned = 0;
    foreach (all("SELECT i.unit_price * i.quantity AS line, i.commission, o.subtotal, o.discount FROM order_items i JOIN orders o ON o.id = i.order_id
                  WHERE i.seller_id = ? AND o.status IN ('paid','processing','shipped','delivered')", [$sellerId]) as $r) {
        $net = intdiv($r['line'] * ($r['subtotal'] - $r['discount']), max(1, $r['subtotal']));
        $earned += intdiv($net * (100 - $r['commission']), 100);
    }
    $paid = (int)val('SELECT COALESCE(SUM(amount),0) FROM payouts WHERE seller_id = ?', [$sellerId]);
    return ['earned' => $earned, 'paid' => $paid, 'owed' => $earned - $paid];
}
/* Only videos from these players can be embedded. Returns '' for anything else. */
function video_embed(string $url): string {
    if (preg_match('#^https://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{11})#', $url, $m)) return "https://www.youtube-nocookie.com/embed/{$m[1]}";
    if (preg_match('#^https://vimeo\.com/(\d+)(?:/(\w+))?#', $url, $m)) return "https://player.vimeo.com/video/{$m[1]}" . (isset($m[2]) ? "?h={$m[2]}" : '');
    if (preg_match('#^https://iframe\.mediadelivery\.net/embed/[\w/-]+$#', $url)) return $url;
    return '';
}

const NOT_COUNTED = "('cancelled','refunded')"; // credit spent on these orders is given back
function points_balance(int $userId): int {
    return max(0, (int)val('SELECT COALESCE(SUM(points),0) FROM points WHERE user_id = ?', [$userId])
        - (int)val('SELECT COALESCE(SUM(points_used),0) FROM orders WHERE user_id = ? AND status NOT IN ' . NOT_COUNTED, [$userId]));
}
function gift_balance(string $code): int {
    $amount = (int)val('SELECT amount FROM gift_cards WHERE code = ? AND is_active = 1', [$code]);
    return max(0, $amount - (int)val('SELECT COALESCE(SUM(gift_used),0) FROM orders WHERE gift_code = ? AND status NOT IN ' . NOT_COUNTED, [$code]));
}
/* Emails sent once, after a payment is confirmed. */
function after_payment(int $orderId): void {
    $o = row('SELECT o.*, u.email, u.verified_at FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [$orderId]);
    send_mail($o['email'], 'Payment received', "We received your payment for order #$orderId (" . naira((int)$o['total']) . ").\nOrders, receipts and downloads: " . config('site_url') . '/account');
    foreach (all('SELECT code, amount FROM gift_cards WHERE order_id = ?', [$orderId]) as $g)
        send_mail($o['email'], 'Your gift card', 'Gift card worth ' . naira((int)$g['amount']) . ": {$g['code']}\nEnter it at checkout on " . config('site_url') . "\nAnyone with this code can use it, so share it only with the person it is for.");
    if (!$o['verified_at']) { // guest checkout: only the owner of this inbox can set the password
        update('users', ['password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)], 'id', $o['user_id']);
        send_mail($o['email'], 'Set your password', "Set a password to reach your order (valid for 7 days):\n" . config('site_url') . '/reset?token=' . make_token((int)$o['user_id'], 'reset', 7 * 86400)
            . "\nAfter that, use 'Forgot password' on the login page.");
    }
    $low = all('SELECT p.title, p.stock FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ? AND p.type = \'physical\' AND p.stock <= 5', [$orderId]);
    if ($low && brand('email')) send_mail(brand('email'), 'Low stock', implode("\n", array_map(fn($p) => "{$p['title']}: {$p['stock']} left", $low)));
}
