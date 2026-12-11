<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
if (user()['role'] === 'cashier') redirect('pos.php');
$title = 'Dashboard'; $page = 'dashboard';
$today = q1("SELECT COUNT(*) n, COALESCE(SUM(total),0) s FROM orders WHERE status='paid' AND DATE(created_at)=CURDATE()");
$yest  = q1("SELECT COALESCE(SUM(total),0) s FROM orders WHERE status='paid' AND DATE(created_at)=CURDATE()-INTERVAL 1 DAY");
$items = q1("SELECT COALESCE(SUM(oi.qty),0) n, COALESCE(SUM((oi.price-oi.cost)*oi.qty),0) m FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND DATE(o.created_at)=CURDATE()");
$avg = $today['n'] ? $today['s'] / $today['n'] : 0;
$delta = $yest['s'] > 0 ? round(($today['s'] - $yest['s']) / $yest['s'] * 100) : null;
$rows = array_column(qa("SELECT DATE(created_at) d, SUM(total) s FROM orders WHERE status='paid' AND created_at>=CURDATE()-INTERVAL 6 DAY GROUP BY DATE(created_at)"), 's', 'd');
$days = []; $max = 1;
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $v = (float)($rows[$d] ?? 0); $days[] = [$d, $v]; $max = max($max, $v); }
$top = qa("SELECT oi.name, SUM(oi.qty) q, SUM(oi.total) s FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND o.created_at>=CURDATE()-INTERVAL 6 DAY GROUP BY oi.name ORDER BY q DESC LIMIT 6");
$topMax = max(1, (int)($top[0]['q'] ?? 1));
$low = qa("SELECT name,stock,icon FROM products WHERE active=1 AND track_stock=1 AND stock<=? ORDER BY stock LIMIT 8", [(int)setting('low_stock', 5)]);
$recent = qa("SELECT id,order_no,order_type,total,method,created_at FROM orders WHERE status='paid' ORDER BY id DESC LIMIT 6");
require APP_PATH . '/views/header.php';
?>
<div class="stats">
  <div class="stat hero"><span>Sales today</span><b><?= money($today['s']) ?></b><?php if ($delta !== null): ?><span class="delta"><?= $delta >= 0 ? '▲' : '▼' ?> <?= abs($delta) ?>% vs yesterday</span><?php endif; ?></div>
  <div class="stat"><span>Orders</span><b><?= (int)$today['n'] ?></b></div>
  <div class="stat"><span>Average order</span><b><?= money($avg) ?></b></div>
  <div class="stat"><span>Items sold</span><b><?= (int)$items['n'] ?></b></div>
  <div class="stat"><span>Gross margin</span><b><?= money($items['m']) ?></b></div>
</div>
<div class="cols">
  <section class="panel"><div class="ph"><h2>Last 7 days</h2><a class="btn sm" href="reports.php">Full report</a></div>
    <div class="bars"><?php foreach ($days as [$d, $v]): ?><div class="<?= $d === date('Y-m-d') ? 'today' : '' ?>"><em><?= $v > 0 ? number_format($v, 0) : '' ?></em><i style="height:<?= max(2, round($v / $max * 100)) ?>%"></i><?= date('D', strtotime($d)) ?></div><?php endforeach; ?></div>
  </section>
  <section class="panel"><div class="ph"><h2>Best sellers</h2></div>
    <?php if (!$top): ?><p class="empty">No sales yet this week. Open the register to ring up the first order.</p><?php else: ?>
    <ul class="rank"><?php foreach ($top as $t): ?><li><span><?= e($t['name']) ?></span><b><?= (int)$t['q'] ?> sold</b><div class="meter"><i style="width:<?= round($t['q'] / $topMax * 100) ?>%"></i></div></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
<div class="cols" style="margin-top:16px">
  <section class="panel"><div class="ph"><h2>Recent orders</h2><a class="btn sm" href="orders.php">All orders</a></div>
    <?php if (!$recent): ?><p class="empty">No orders yet.</p><?php else: ?><div class="wrap-x"><table class="tbl stack"><thead><tr><th>Order</th><th>Type</th><th>Paid by</th><th class="r">Total</th></tr></thead><tbody>
    <?php foreach ($recent as $r): ?><tr><td data-label="Order"><a href="orders.php?q=<?= e($r['order_no']) ?>"><b><?= e($r['order_no']) ?></b></a><br><small class="mut"><?= e(date('g:i A', strtotime($r['created_at']))) ?></small></td><td data-label="Type"><?= e(type_label($r['order_type'])) ?></td><td data-label="Paid by"><?= e(ucfirst($r['method'])) ?></td><td data-label="Total" class="r num"><b><?= money($r['total']) ?></b></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <section class="panel"><div class="ph"><h2>Low stock</h2><a class="btn sm" href="products.php">Restock</a></div>
    <?php if (!$low): ?><p class="empty">Every tracked item is above <?= (int)setting('low_stock', 5) ?> units.</p><?php else: ?><ul class="rank">
    <?php foreach ($low as $l): ?><li><span><?= e($l['icon']) ?> <?= e($l['name']) ?></span><span class="pill <?= $l['stock'] <= 0 ? 'bad' : 'warn' ?>"><?= (int)$l['stock'] ?> left</span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
<?php require APP_PATH . '/views/footer.php';
