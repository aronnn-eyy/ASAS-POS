<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_role(['admin', 'manager']);
$from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
$w = "o.status='paid' AND DATE(o.created_at) BETWEEN ? AND ?"; $p = [$from, $to];
$sum = q1("SELECT COUNT(*) n, COALESCE(SUM(o.subtotal),0) gross, COALESCE(SUM(o.discount),0) disc, COALESCE(SUM(o.tax),0) tax, COALESCE(SUM(o.total),0) net FROM orders o WHERE $w", $p);
$daily = qa("SELECT DATE(o.created_at) d, COUNT(*) n, SUM(o.discount) disc, SUM(o.tax) tax, SUM(o.total) net FROM orders o WHERE $w GROUP BY DATE(o.created_at) ORDER BY d DESC", $p);
if (isset($_GET['export'])) {
    header('Content-Type: text/csv'); header("Content-Disposition: attachment; filename=sales_{$from}_to_{$to}.csv");
    $f = fopen('php://output', 'w'); fputcsv($f, ['Date', 'Orders', 'Discounts', 'Tax', 'Net sales']);
    foreach ($daily as $d) fputcsv($f, [$d['d'], $d['n'], $d['disc'], $d['tax'], $d['net']]);
    exit;
}
$pay = qa("SELECT o.method, COUNT(*) n, SUM(o.total) s FROM orders o WHERE $w GROUP BY o.method ORDER BY s DESC", $p);
$typ = qa("SELECT o.order_type t, COUNT(*) n, SUM(o.total) s FROM orders o WHERE $w GROUP BY o.order_type ORDER BY s DESC", $p);
$cat = qa("SELECT COALESCE(c.name,'Uncategorised') name, SUM(oi.qty) q, SUM(oi.total) s FROM order_items oi JOIN orders o ON o.id=oi.order_id LEFT JOIN products pr ON pr.id=oi.product_id LEFT JOIN categories c ON c.id=pr.category_id WHERE $w GROUP BY name ORDER BY s DESC", $p);
$top = qa("SELECT oi.name, SUM(oi.qty) q, SUM(oi.total) s, SUM((oi.price-oi.cost)*oi.qty) m FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE $w GROUP BY oi.name ORDER BY s DESC LIMIT 10", $p);
$title = 'Reports'; $page = 'reports';
require APP_PATH . '/views/header.php';
?>
<section class="panel"><form class="bar" method="get">
  <label>From<input class="in" type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To<input class="in" type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn pri">Update</button>
  <a class="btn" href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=1">Export CSV</a>
  <a class="btn" href="?from=<?= date('Y-m-d') ?>&to=<?= date('Y-m-d') ?>">Today</a>
  <a class="btn" href="?from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-d') ?>">This month</a>
</form></section>
<div class="stats" style="margin-top:16px">
  <div class="stat hero"><span>Net sales</span><b><?= money($sum['net']) ?></b></div>
  <div class="stat"><span>Orders</span><b><?= (int)$sum['n'] ?></b></div>
  <div class="stat"><span>Gross before discounts</span><b><?= money($sum['gross']) ?></b></div>
  <div class="stat"><span>Discounts given</span><b><?= money($sum['disc']) ?></b></div>
  <div class="stat"><span><?= e(setting('tax_label', 'Tax')) ?> collected</span><b><?= money($sum['tax']) ?></b></div>
</div>
<div class="cols">
  <section class="panel"><div class="ph"><h2>Top products</h2></div>
    <?php if (!$top): ?><p class="empty">No sales in this range.</p><?php else: ?><div class="wrap-x"><table class="tbl"><thead><tr><th>Product</th><th class="r">Qty</th><th class="r">Sales</th><th class="r">Margin</th></tr></thead><tbody>
    <?php foreach ($top as $t): ?><tr><td><?= e($t['name']) ?></td><td class="r num"><?= (int)$t['q'] ?></td><td class="r num"><?= money($t['s']) ?></td><td class="r num"><?= money($t['m']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <section class="panel"><div class="ph"><h2>By category</h2></div>
    <?php $cm = max(1, (float)($cat[0]['s'] ?? 1)); ?><ul class="rank"><?php foreach ($cat as $c): ?><li><span><?= e($c['name']) ?> <small class="mut"><?= (int)$c['q'] ?> items</small></span><b class="num"><?= money($c['s']) ?></b><div class="meter"><i style="width:<?= round($c['s'] / $cm * 100) ?>%"></i></div></li><?php endforeach; ?></ul>
    <?php if (!$cat): ?><p class="empty">Nothing yet.</p><?php endif; ?>
  </section>
</div>
<div class="cols" style="margin-top:16px">
  <section class="panel"><div class="ph"><h2>Daily sales</h2></div>
    <?php if (!$daily): ?><p class="empty">No sales in this range.</p><?php else: ?><div class="wrap-x"><table class="tbl stack"><thead><tr><th>Date</th><th class="r">Orders</th><th class="r">Discounts</th><th class="r">Net sales</th></tr></thead><tbody>
    <?php foreach ($daily as $d): ?><tr><td data-label="Date"><?= e(date('D, M j', strtotime($d['d']))) ?></td><td data-label="Orders" class="r num"><?= (int)$d['n'] ?></td><td data-label="Discounts" class="r num"><?= money($d['disc']) ?></td><td data-label="Net sales" class="r num"><b><?= money($d['net']) ?></b></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <section class="panel"><div class="ph"><h2>Payments and order types</h2></div>
    <ul class="rank"><?php foreach ($pay as $m): ?><li><span><?= e(['cash' => 'Cash', 'card' => 'Card', 'ewallet' => 'E-wallet'][$m['method']] ?? $m['method']) ?> <small class="mut"><?= (int)$m['n'] ?> orders</small></span><b class="num"><?= money($m['s']) ?></b></li><?php endforeach; ?>
    <?php foreach ($typ as $t): ?><li><span><?= e(type_label($t['t'])) ?> <small class="mut"><?= (int)$t['n'] ?> orders</small></span><b class="num"><?= money($t['s']) ?></b></li><?php endforeach; ?></ul>
    <?php if (!$pay): ?><p class="empty">Nothing yet.</p><?php endif; ?>
  </section>
</div>
<?php require APP_PATH . '/views/footer.php';
