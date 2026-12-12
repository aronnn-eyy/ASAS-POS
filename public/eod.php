<?php
// End of Day (EOD): one day's sales, payments and cash to count, then sign out.
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
// EOD needs a PIN check first (api.php?action=eod_pin) so the report shows who closed the day. Valid for 2 hours.
$eodAuth = $_SESSION['eod_auth'] ?? null;
if (!is_array($eodAuth) || (int)($eodAuth['uid'] ?? 0) < 1 || time() - (int)($eodAuth['at'] ?? 0) > 7200) { unset($_SESSION['eod_auth']); redirect('pos.php?eod=pin'); }
require_once APP_PATH . '/history.php';

// Two reports share this page:
//  - End of Day (manager / owner only): the whole store, any date.
//  - End my shift (every other staff member): only their own sales, today only.
$authRole = (string)(q1("SELECT role FROM users WHERE id=?", [(int)$eodAuth['uid']])['role'] ?? '');
$isEod    = in_array($authRole, ['admin', 'manager'], true) && ($eodAuth['mode'] ?? 'eod') === 'eod';
if (!$isEod && !in_array($authRole, ['admin', 'manager', 'cashier'], true)) { unset($_SESSION['eod_auth']); redirect('pos.php'); }
$shiftUid = (int)$eodAuth['uid'];

$date = ($isEod && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date'] ?? ''))) ? (string)$_GET['date'] : date('Y-m-d');
$day  = history_cols() ? 'DATE(COALESCE(o.paid_at, o.ordered_at, o.created_at))' : 'DATE(o.created_at)';
$tm   = history_cols() ? 'COALESCE(o.paid_at, o.ordered_at, o.created_at)' : 'o.created_at';
$own  = $isEod ? '' : ' AND o.user_id=' . $shiftUid;   // End my shift: their own sales only
$w = "$day=?$own"; $p = [$date];

$sum  = q1("SELECT COUNT(*) n, COALESCE(SUM(o.subtotal),0) gross, COALESCE(SUM(o.discount),0) disc, COALESCE(SUM(o.tax),0) tax, COALESCE(SUM(o.total),0) net, MIN($tm) first_at, MAX($tm) last_at FROM orders o WHERE o.status='paid' AND $w", $p);
$void = q1("SELECT COUNT(*) n, COALESCE(SUM(o.total),0) s FROM orders o WHERE o.status='void' AND $w", $p);
$held = q1("SELECT COUNT(*) n, COALESCE(SUM(o.total),0) s FROM orders o WHERE o.status='held'$own");
$all  = qa("SELECT o.id,o.method,o.total,o.change_amt FROM orders o WHERE o.status='paid' AND $w", $p);
$lines = history_split_lines(array_column(array_filter($all, fn($o) => $o['method'] === 'multi'), 'id'));
$pay = [];
foreach ($all as $o) foreach (history_net_by_method($o, $lines[$o['id']] ?? []) as $m => $a) $pay[$m] = round(($pay[$m] ?? 0) + $a, 2);
arsort($pay);
$typ  = qa("SELECT o.order_type t, COUNT(*) n, SUM(o.total) s FROM orders o WHERE o.status='paid' AND $w GROUP BY o.order_type ORDER BY s DESC", $p);
$cash = qa("SELECT COALESCE(u.name,'-') name, COUNT(*) n, SUM(o.total) s FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.status='paid' AND $w GROUP BY o.user_id, u.name ORDER BY s DESC", $p);
$top  = qa("SELECT oi.name, COALESCE(MAX(c.name),'Uncategorized') cat, SUM(oi.qty) q, SUM(oi.total) s, COUNT(DISTINCT oi.order_id) n FROM order_items oi JOIN orders o ON o.id=oi.order_id LEFT JOIN products pr ON pr.id=oi.product_id LEFT JOIN categories c ON c.id=pr.category_id WHERE o.status='paid' AND $w GROUP BY oi.name ORDER BY s DESC, oi.name", $p);   // every item sold; the table pages 10 rows at a time
$cashExpected = (float)($pay['cash'] ?? 0);
$when = fn($v) => $v ? date('g:i A', strtotime($v)) : '-';

// Transaction list for the day (same fields and look as Transaction History)
[$tCols, $tJoin] = history_time_sql();
$orders = qa("SELECT o.id,o.order_no,o.order_type,o.status,o.method,o.total,t.name tbl,u.name cashier,"
    . "(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n,$tCols "
    . "FROM orders o LEFT JOIN dining_tables t ON t.id=o.table_id LEFT JOIN users u ON u.id=o.user_id $tJoin "
    . "WHERE o.status IN ('paid','void') AND $w ORDER BY o.id DESC", $p);
$oLines = history_split_lines(array_column(array_filter($orders, fn($o) => $o['method'] === 'multi'), 'id'));
$payTxt = function (array $o) use ($oLines): string {
    if (!$o['method']) return '';
    if ($o['method'] === 'multi' && !empty($oLines[$o['id']])) return implode(' + ', array_map(fn($l) => pay_label((string)$l['method']), $oLines[$o['id']]));
    return pay_label((string)$o['method']);
};
$long  = fn($v) => $v ? date('M j, Y, g:i A', strtotime($v)) : '';
$short = fn($v) => $v ? date('M j, g:i A', strtotime($v)) : '';
$nPaid = count(array_filter($orders, fn($o) => $o['status'] === 'paid'));
$nVoid = count($orders) - $nPaid;
$payTotal = array_sum($pay);
$units  = (int)(q1("SELECT COALESCE(SUM(oi.qty),0) q FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND $w", $p)['q'] ?? 0);
$avg    = (int)$sum['n'] > 0 ? (float)$sum['net'] / (int)$sum['n'] : 0;
$discPc = (float)$sum['gross'] > 0 ? (float)$sum['disc'] / (float)$sum['gross'] * 100 : 0;
$hours = [];   // paid sales per hour, from the list above
foreach ($orders as $o) if ($o['status'] === 'paid' && $o['paid_at']) { $h = (int)date('G', strtotime($o['paid_at'])); $hours[$h]['s'] = ($hours[$h]['s'] ?? 0) + (float)$o['total']; $hours[$h]['n'] = ($hours[$h]['n'] ?? 0) + 1; }
$hFrom = $hours ? min(array_keys($hours)) : 0; $hTo = $hours ? max(array_keys($hours)) : 0;
if ($hours && $hTo - $hFrom < 5) $hTo = min(23, $hFrom + 5);
$hMax = $hours ? max(array_column($hours, 's')) : 0; $peak = null;
foreach ($hours as $hh => $hv) if ($hv['s'] === $hMax) { $peak = $hh; break; }
$hr12 = fn($h) => date('g A', mktime((int)$h, 0, 0));
$typTotal = array_sum(array_column($typ, 's')); $topMax = $top ? max(array_column($top, 's')) : 0; $topTotal = array_sum(array_column($top, 's'));

$payKeys = function (array $o) use ($oLines): array {
    if (!$o['method']) return [];
    if ($o['method'] === 'multi' && !empty($oLines[$o['id']])) return array_values(array_unique(array_map(fn($l) => (string)$l['method'], $oLines[$o['id']])));
    return [(string)$o['method']];
};
$ts    = fn($v) => $v ? (int)strtotime($v) : 0;
$cnt   = fn(int $n, string $w) => $n . ' ' . $w . ($n === 1 ? '' : 's');
$nTop  = count($top); $nPay = count($pay); $nTyp = count($typ); $nCash = count($cash);
$ico = [
 'tx'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>',
 'hr'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'pay'  => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
 'cash' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/>',
 'item' => '<path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
 'type' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
 'user' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
];
$secHead = function (string $icon, string $name, string $sub, string $badge = '') use ($ico): string {
    return '<div class="ph eod-sh"><span class="eod-ic ic-' . $icon . '"><svg viewBox="0 0 24 24" aria-hidden="true">' . $ico[$icon] . '</svg></span>'
         . '<div class="eod-st"><h2>' . e($name) . ($badge !== '' ? ' <span class="eod-n">' . e($badge) . '</span>' : '') . '</h2><small>' . e($sub) . '</small></div></div>';
};


// ---- Printable reports: End of Shift (X Reading, signed-in cashier only) and End of Day (whole store) ----
$buildRpt = function (?int $uid) use ($day, $tm, $date): array {
    $own = $uid ? ' AND o.user_id=' . (int)$uid : '';
    $w = "$day=?$own"; $p = [$date];
    $s = q1("SELECT COUNT(*) n, COALESCE(SUM(o.subtotal),0) gross, COALESCE(SUM(o.discount),0) disc, COALESCE(SUM(o.tax),0) tax, COALESCE(SUM(o.total),0) net, MIN(o.order_no) first_no, MAX(o.order_no) last_no, MIN($tm) first_at, MAX($tm) last_at FROM orders o WHERE o.status='paid' AND $w", $p);
    $v = q1("SELECT COUNT(*) n, COALESCE(SUM(o.total),0) s FROM orders o WHERE o.status='void' AND $w", $p);
    $all = qa("SELECT o.id,o.method,o.total,o.change_amt FROM orders o WHERE o.status='paid' AND $w", $p);
    $ln = history_split_lines(array_column(array_filter($all, fn($o) => $o['method'] === 'multi'), 'id'));
    $pay = [];
    foreach ($all as $o) foreach (history_net_by_method($o, $ln[$o['id']] ?? []) as $m => $a) $pay[$m] = round(($pay[$m] ?? 0) + $a, 2);
    arsort($pay);
    $typ  = qa("SELECT o.order_type t, COUNT(*) n, SUM(o.total) s FROM orders o WHERE o.status='paid' AND $w GROUP BY o.order_type ORDER BY s DESC", $p);
    $cash = qa("SELECT COALESCE(u.name,'-') name, COUNT(*) n, SUM(o.total) s FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.status='paid' AND $w GROUP BY o.user_id, u.name ORDER BY s DESC", $p);
    $u = (int)(q1("SELECT COALESCE(SUM(oi.qty),0) q FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='paid' AND $w", $p)['q'] ?? 0);
    return ['s' => $s, 'v' => $v, 'pay' => $pay, 'typ' => $typ, 'cash' => $cash, 'u' => $u];
};
$rptHtml = function (string $kind, array $d, string $who) use ($date, $when): string {
    $store = setting('store_name', '') ?: 'ASAS POS';
    $isX   = $kind === 'shift';
    $row   = fn(string $l, string $v, string $c = '') => '<div class="rp-r' . ($c ? ' ' . $c : '') . '"><span>' . e($l) . '</span><b>' . e($v) . '</b></div>';
    $hd    = fn(string $t) => '<div class="rp-h">' . e($t) . '</div>';
    $s = $d['s']; $v = $d['v'];
    $h  = '<div class="rp-paper" data-kind="' . e($kind) . '">';
    $h .= '<div class="rp-t"><b>' . e($store) . '</b><span>' . ($isX ? 'X READING' : 'Z READING') . '</span><small>' . ($isX ? 'End of Shift report' : 'End of Day report &middot; whole store') . '</small></div>';
    $h .= '<div class="rp-sep"></div>';
    $h .= $row('Business date', date('D, M j, Y', strtotime($date)));
    $h .= $row($isX ? 'Cashier' : 'Closed by', $who);
    $h .= $row('Printed', date('M j, Y g:i A'));
    if ((int)$s['n'] > 0) {
        $h .= $row('First sale', $when($s['first_at']) . ' · ' . $s['first_no']);
        $h .= $row('Last sale', $when($s['last_at']) . ' · ' . $s['last_no']);
    }
    $h .= '<div class="rp-sep"></div>' . $hd('SALES SUMMARY');
    $h .= $row('Paid transactions', (string)(int)$s['n']);
    $h .= $row('Items sold', (string)$d['u']);
    $h .= $row('Gross sales', money($s['gross']));
    $h .= $row('Less discounts', '-' . money($s['disc']));
    $h .= $row('NET SALES', money($s['net']), 'rp-big');
    $h .= $row(setting('tax_label', 'Tax') . ' included', money($s['tax']));
    $h .= $row('Voided (' . (int)$v['n'] . ')', money($v['s']));
    $h .= '<div class="rp-sep"></div>' . $hd('PAYMENTS');
    if (!$d['pay']) $h .= $row('No paid sales', '-');
    foreach ($d['pay'] as $k => $a) $h .= $row(pay_label((string)$k), money($a));
    $h .= $row('TOTAL', money(array_sum($d['pay'])), 'rp-big');
    if ($d['typ']) {
        $h .= '<div class="rp-sep"></div>' . $hd('ORDER TYPES');
        foreach ($d['typ'] as $t) $h .= $row(type_label((string)$t['t']) . ' (' . (int)$t['n'] . ')', money($t['s']));
    }
    if (!$isX && $d['cash']) {
        $h .= '<div class="rp-sep"></div>' . $hd('CASHIERS');
        foreach ($d['cash'] as $c) $h .= $row($c['name'] . ' (' . (int)$c['n'] . ')', money($c['s']));
    }
    $exp = (float)($d['pay']['cash'] ?? 0);
    $h .= '<div class="rp-sep"></div>' . $hd('CASH DRAWER');
    $h .= $row('Expected cash', money($exp));
    $h .= '<div class="rp-r"><span>Cash counted</span><b data-rp="counted">__________</b></div>';
    $h .= '<div class="rp-r"><span>Over / short</span><b data-rp="var" data-exp="' . e((string)$exp) . '" data-cur="' . e(setting('currency', '₱')) . '">__________</b></div>';
    $h .= '<div class="rp-sep"></div>';
    $h .= '<div class="rp-sign"><div><i></i><small>' . ($isX ? 'Cashier' : 'Prepared by') . '</small></div><div><i></i><small>' . ($isX ? 'Supervisor' : 'Checked by') . '</small></div></div>';
    $h .= '<p class="rp-note">' . ($isX ? 'X READING &middot; interim shift totals. Sales are not reset.' : 'Z READING &middot; end of day totals for the business date above.') . '</p>';
    return $h . '</div>';
};
$rptShift = $rptHtml('shift', $buildRpt($shiftUid), (string)$eodAuth['name']);
$rptDay   = $isEod ? $rptHtml('day', $buildRpt(null), (string)$eodAuth['name']) : '';

$title = $isEod ? 'End of Day' : 'End my shift'; $page = 'eod'; $bodyClass = 'eod-page';
require APP_PATH . '/views/header.php';
?>
<div class="eod" data-cur="<?= e(setting('currency', '₱')) ?>" data-held="<?= (int)$held['n'] ?>">

<div class="eod-head">
  <div class="eod-ht">
    <h2 class="eod-h"><?= $isEod ? 'End of Day report' : 'End my shift' ?> &middot; <?= e(date('D, M j, Y', strtotime($date))) ?></h2>
    <p class="eod-by"><?= $isEod ? 'Closed by' : 'Shift of' ?> <b><?= e((string)$eodAuth['name']) ?></b> &middot; PIN verified <?= e(date('g:i A', (int)$eodAuth['at'])) ?><?php if (!$isEod): ?> &middot; Your sales only<?php endif; ?><?php if ((int)$sum['n'] > 0): ?> &middot; First sale <?= e($when($sum['first_at'])) ?> &middot; Last sale <?= e($when($sum['last_at'])) ?><?php endif; ?></p>
  </div>
  <form class="hist-tools no-print eod-bar" method="get" id="eodForm">
    <?php if ($isEod): ?>
    <input class="in" type="date" name="date" value="<?= e($date) ?>" max="<?= e(date('Y-m-d')) ?>" aria-label="Business date">
    <button class="btn sm pri">Show</button>
    <a class="btn sm" href="?date=<?= e(date('Y-m-d')) ?>">Today</a>
    <a class="btn sm" href="?date=<?= e(date('Y-m-d', strtotime('-1 day'))) ?>">Yesterday</a>
    <?php endif; ?>
    <button type="button" class="btn sm rpt-btn shift" data-rpt="shift" title="Print the X Reading for your shift"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>End of Shift</button>
    <?php if ($isEod): ?><button type="button" class="btn sm rpt-btn day" data-rpt="day" title="Print the End of Day report"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>End of Day</button><?php endif; ?>
    <button type="button" class="btn sm" id="eodPrint"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>Print</button>
  </form>
</div>

<?php if ((int)$held['n'] > 0): ?>
<p class="eod-warn" role="alert"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/></svg><span><?= (int)$held['n'] ?> open / held order<?= (int)$held['n'] === 1 ? '' : 's' ?> (<?= money($held['s']) ?>) not settled yet. Settle or discard <?= (int)$held['n'] === 1 ? 'it' : 'them' ?> in the register before closing the day.</span></p>
<?php endif; ?>

<div class="stats eod-stats">
  <div class="stat hero"><span>Net sales</span><b><?= money($sum['net']) ?></b><small>Avg <?= money($avg) ?> per order</small></div>
  <div class="stat go" data-status="paid" tabindex="0" role="button" title="Show the paid orders"><span>Paid orders</span><b><?= (int)$sum['n'] ?></b><small class="mut"><?= $units ?> item<?= $units === 1 ? '' : 's' ?> sold</small></div>
  <div class="stat"><span>Gross before discounts</span><b><?= money($sum['gross']) ?></b></div>
  <div class="stat"><span>Discounts given</span><b><?= money($sum['disc']) ?></b><small class="mut"><?= number_format($discPc, 1) ?>% of gross</small></div>
  <div class="stat"><span><?= e(setting('tax_label', 'Tax')) ?> included</span><b><?= money($sum['tax']) ?></b></div>
  <div class="stat go" data-status="void" tabindex="0" role="button" title="Show the voided orders"><span>Voided</span><b><?= money($void['s']) ?></b><small class="mut"><?= (int)$void['n'] ?> order<?= (int)$void['n'] === 1 ? '' : 's' ?></small></div>
</div>

<div class="print-only eod-ph"><b><?= e(setting('store_name', '') ?: 'ASAS POS') ?></b><span><?= $isEod ? 'End of Day report' : 'Shift report' ?> &middot; <?= e(date('D, M j, Y', strtotime($date))) ?> &middot; <?= e((string)$eodAuth['name']) ?></span></div>

<nav class="eod-nav no-print" id="eodNav" aria-label="Report sections">
  <a href="#sec-tx" data-sec="sec-tx"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['tx'] ?></svg>Transactions<span><?= count($orders) ?></span></a>
  <a href="#sec-hr" data-sec="sec-hr"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['hr'] ?></svg>Sales by hour</a>
  <a href="#sec-pay" data-sec="sec-pay"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['pay'] ?></svg>Payments<span><?= $nPay ?></span></a>
  <a href="#sec-cash" data-sec="sec-cash"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['cash'] ?></svg>Cash drawer</a>
  <a href="#sec-items" data-sec="sec-items"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['item'] ?></svg>Ordered items<span><?= $nTop ?></span></a>
  <a href="#sec-type" data-sec="sec-type"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['type'] ?></svg>Order types<span><?= $nTyp ?></span></a>
  <?php if ($isEod): ?><a href="#sec-staff" data-sec="sec-staff"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['user'] ?></svg>Cashiers<span><?= $nCash ?></span></a><?php endif; ?>
  <div class="eod-xfn" id="eodXfTop" hidden></div>
</nav>

<div class="eod-grid">

  <!-- 1. TRANSACTIONS -->
  <section class="panel eod-card full eod-tx" id="sec-tx">
    <?= $secHead('tx', 'Transactions', 'Every paid and voided order of the day. Click a payment, order type, cashier or hour below to filter this list.', (string)count($orders)) ?>
    <div class="eod-txh">
      <div class="hist-filters" id="eodFilters">
        <button type="button" class="hist-filter on" data-hf="all"><span class="hf-label">All</span><span class="hf-n"><?= count($orders) ?></span></button>
        <button type="button" class="hist-filter" data-hf="paid"><span class="hf-label">Paid</span><span class="hf-n"><?= $nPaid ?></span></button>
        <button type="button" class="hist-filter hf-void" data-hf="void"><span class="hf-dot" aria-hidden="true"></span><span class="hf-label">Void</span><span class="hf-n"><?= $nVoid ?></span></button>
      </div>
      <span class="hp-count"><b id="eodCount"><?= count($orders) ?></b> <span id="eodCountL">transaction<?= count($orders) === 1 ? '' : 's' ?></span></span>
      <span class="hist-view no-print" role="group" aria-label="View" id="eodView">
        <button type="button" data-hv="tiles" class="on" aria-pressed="true"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>Tiles</button>
        <button type="button" data-hv="details" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>Details</button>
      </span>
    </div>
    <div class="eod-xf no-print" id="eodXf" hidden></div>
    <?php if (!$orders): ?><p class="empty">No transactions on this date.</p><?php else: ?>
    <div class="dt" data-dt="tx" data-filter="3,5,6" data-ph="Search order no., cashier, payment, type">
      <div class="eod-tiles" id="eodTiles">
      <?php foreach ($orders as $o): $meta = implode(' · ', array_filter([type_label((string)$o['order_type']), $o['tbl'] ? 'Table ' . $o['tbl'] : '', (int)$o['n'] . ' item' . ((int)$o['n'] === 1 ? '' : 's'), (string)$o['cashier']])); ?>
        <div class="hist-row<?= $o['status'] === 'void' ? ' void' : '' ?>" data-id="<?= (int)$o['id'] ?>">
          <div class="hist-main">
            <b class="hist-no"><?= e($o['order_no']) ?><?= $o['status'] === 'void' ? ' <span class="pill bad">Void</span>' : '' ?></b>
            <span class="hist-meta mut"><?= e($meta) ?></span>
          </div>
          <div class="hist-side">
            <b class="hist-amt"><?= money($o['total']) ?></b>
            <span class="hist-pay<?= $o['method'] ? '' : ' none' ?>"><?= e($payTxt($o) ?: 'Unpaid') ?></span>
          </div>
          <div class="hist-dates">
            <span><small>Date Ordered</small><?= e($long($o['ordered_at'])) ?></span>
            <span><small>Date Transacted</small><?= e($long($o['paid_at']) ?: 'Not yet paid') ?></span>
            <?php if ($o['status'] === 'void' && $o['voided_at']): ?><span class="v"><small>Voided</small><?= e($long($o['voided_at'])) ?><?= $o['voided_by_name'] ? ' by ' . e($o['voided_by_name']) : '' ?></span><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      </div>
      <div class="eod-details dt-scroll" id="eodDetails" hidden>
      <table class="hist-tbl dt-tbl"><thead><tr><th data-lock>Order No</th><th data-t="n">Date Ordered</th><th data-t="n">Date Transacted</th><th>Type</th><th class="r" data-t="n">Items</th><th>Cashier</th><th>Payment</th><th>Status</th><th class="r" data-t="n">Total</th></tr></thead><tbody>
      <?php foreach ($orders as $o): $hr = ($o['status'] === 'paid' && $o['paid_at']) ? (string)(int)date('G', strtotime($o['paid_at'])) : ''; ?>
        <tr class="hist-tr <?= e($o['status']) ?>" data-id="<?= (int)$o['id'] ?>" data-st="<?= e($o['status']) ?>" data-amt="<?= e((string)$o['total']) ?>" data-pay="<?= e(implode('|', $payKeys($o))) ?>" data-type="<?= e((string)$o['order_type']) ?>" data-cashier="<?= e((string)$o['cashier']) ?>" data-hr="<?= e($hr) ?>" data-q="<?= e(strtolower($o['order_no'] . ' ' . $o['cashier'] . ' ' . $payTxt($o) . ' ' . type_label((string)$o['order_type']) . ' ' . $o['status'])) ?>">
          <td><b><?= e($o['order_no']) ?></b></td>
          <td data-v="<?= $ts($o['ordered_at']) ?>"><?= e($short($o['ordered_at'])) ?></td>
          <td data-v="<?= $ts($o['paid_at']) ?>"><?= e($short($o['paid_at']) ?: '—') ?><?php if ($o['status'] === 'void' && $o['voided_at']): ?><small class="v">Voided <?= e($short($o['voided_at'])) ?></small><?php endif; ?></td>
          <td data-f="<?= e(type_label((string)$o['order_type'])) ?>"><?= e(type_label((string)$o['order_type']) . ($o['tbl'] ? ' · ' . $o['tbl'] : '')) ?></td>
          <td class="r" data-v="<?= (int)$o['n'] ?>"><?= (int)$o['n'] ?></td>
          <td class="cs" data-f="<?= e((string)($o['cashier'] ?: '-')) ?>"><?= e($o['cashier'] ?: '-') ?></td>
          <td data-f="<?= e($payTxt($o) ?: 'Unpaid') ?>"><?= e($payTxt($o) ?: '—') ?></td>
          <td data-f="<?= $o['status'] === 'void' ? 'Void' : 'Paid' ?>"><span class="st st-<?= $o['status'] === 'void' ? 'void' : 'paid' ?>"><?= $o['status'] === 'void' ? 'Void' : 'Paid' ?></span></td>
          <td class="r" data-v="<?= e((string)$o['total']) ?>"><b><?= money($o['total']) ?></b></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
      </div>
    </div>
    <div class="eod-txf"><span>Paid <b id="eodPaidSum">-</b></span><span class="v">Void <b id="eodVoidSum">-</b></span></div>
    <?php endif; ?>
  </section>

  <!-- 2. SALES BY HOUR -->
  <section class="panel eod-card full eod-hrs" id="sec-hr">
    <?= $secHead('hr', 'Sales by hour', $hours ? 'Click an hour to list only the transactions paid in that hour.' : 'No paid sales on this date.') ?>
    <?php if ($hours): ?><div class="eod-hpk"><span class="pill">Peak <?= e($hr12($peak)) ?> &middot; <?= money($hMax) ?></span></div>
    <div class="hchart" role="group" aria-label="Sales per hour">
      <?php for ($h = $hFrom; $h <= $hTo; $h++): $v = $hours[$h]['s'] ?? 0; $n = $hours[$h]['n'] ?? 0; $pc = $hMax > 0 ? ($v > 0 ? max(4, round($v / $hMax * 100)) : 0) : 0; ?>
      <button type="button" class="hc<?= $h === $peak ? ' pk' : '' ?>"<?= $v > 0 ? ' data-xf="hr" data-xv="' . $h . '" data-xl="' . e($hr12($h)) . '"' : ' disabled' ?> title="<?= e($hr12($h)) ?>: <?= e(money($v)) ?> (<?= (int)$n ?> order<?= (int)$n === 1 ? '' : 's' ?>)">
        <span class="hc-v"><?= $v > 0 ? e(number_format($v, 0)) : '' ?></span>
        <span class="hc-bar"><i style="height:<?= $pc ?>%"></i></span>
        <span class="hc-l"><?= e($hr12($h)) ?></span>
      </button>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- 3. PAYMENTS -->
  <section class="panel eod-card" id="sec-pay">
    <?= $secHead('pay', 'Payments', 'Money kept per payment type. Click a row to filter the transactions.', (string)$nPay) ?>
    <?php if (!$pay): ?><p class="empty">No paid sales on this date.</p><?php else: ?>
    <div class="dt" data-dt="pay" data-filter="0" data-ph="Search payment type">
      <div class="dt-scroll"><table class="tbl dt-tbl"><thead><tr><th data-lock>Payment type</th><th class="r" data-t="n">Share</th><th class="r" data-t="n">Amount</th></tr></thead><tbody>
      <?php foreach ($pay as $k => $v): $sh = $payTotal > 0 ? $v / $payTotal * 100 : 0; ?>
        <tr class="dt-click" data-xf="pay" data-xv="<?= e((string)$k) ?>" data-xl="<?= e(pay_label((string)$k)) ?>" title="Click to filter the transactions"><td data-f="<?= e(pay_label((string)$k)) ?>"><?= e(pay_label((string)$k)) ?><span class="bar-m"><i style="width:<?= round($sh) ?>%"></i></span></td><td class="r mut" data-v="<?= round($sh, 2) ?>"><?= number_format($sh, 1) ?>%</td><td class="r" data-v="<?= e((string)$v) ?>"><?= money($v) ?></td></tr>
      <?php endforeach; ?>
      </tbody><tfoot><tr class="eod-tot"><td>TOTAL<span class="dt-fl"></span></td><td class="r" data-sum="pct">100%</td><td class="r" data-sum="money"><?= money($payTotal) ?></td></tr></tfoot></table></div>
    </div>
    <?php endif; ?>
  </section>

  <!-- 4. CASH DRAWER -->
  <section class="panel eod-card" id="sec-cash">
    <?= $secHead('cash', 'Cash drawer', 'Count the cash in the drawer and see if it is over or short.') ?>
    <table class="tbl"><tbody>
      <tr><td>Cash sales (change already taken out)</td><td class="r"><?= money($cashExpected) ?></td></tr>
      <tr><td>Cash counted</td><td class="r"><input class="in eod-in" id="cashCount" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00" aria-label="Cash counted"></td></tr>
      <tr class="eod-tot" id="cashBox"><td id="cashLbl">Over / short</td><td class="r" id="cashVar" data-exp="<?= e((string)$cashExpected) ?>" data-cur="<?= e(setting('currency', '₱')) ?>">-</td></tr>
    </tbody></table>
    <details class="cd-count no-print" id="cashDenoms">
      <summary>Count by bills and coins</summary>
      <div class="den-grid">
        <?php foreach ([1000, 500, 200, 100, 50, 20, 10, 5, 1, 0.25] as $d): ?>
        <label class="den"><span><?= e(setting('currency', '₱')) ?><?= e((string)$d) ?></span><input class="in" type="number" min="0" step="1" inputmode="numeric" placeholder="0" data-d="<?= e((string)$d) ?>" aria-label="<?= e((string)$d) ?> count"></label>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn sm" id="cashReset">Clear</button>
    </details>
    <p class="mut cd-note">Type the cash you counted. It is not saved.</p>
  </section>

  <!-- 5. ORDERED ITEMS (all items, 10 rows per page) -->
  <section class="panel eod-card full" id="sec-items">
    <?= $secHead('item', 'Ordered items', 'Everything sold on this date, best sellers first.', (string)$nTop) ?>
    <?php if (!$top): ?><p class="empty">Nothing sold.</p><?php else: ?>
    <div class="dt" data-dt="items" data-filter="2" data-ph="Search item or category">
      <div class="dt-scroll"><table class="tbl dt-tbl"><thead><tr><th class="rk" data-t="n" data-lock>#</th><th>Item</th><th>Category</th><th class="r" data-t="n">Orders</th><th class="r" data-t="n">Qty</th><th class="r" data-t="n">Amount</th><th class="r" data-t="n">Share</th></tr></thead><tbody>
      <?php $rk = 0; foreach ($top as $t): $rk++; $sh = $topTotal > 0 ? $t['s'] / $topTotal * 100 : 0; ?>
        <tr><td class="rk" data-v="<?= $rk ?>"><?= $rk ?></td><td><?= e($t['name']) ?><span class="bar-m"><i style="width:<?= $topMax > 0 ? round($t['s'] / $topMax * 100) : 0 ?>%"></i></span></td><td data-f="<?= e((string)$t['cat']) ?>"><?= e((string)$t['cat']) ?></td><td class="r" data-v="<?= (int)$t['n'] ?>"><?= (int)$t['n'] ?></td><td class="r" data-v="<?= (int)$t['q'] ?>"><?= (int)$t['q'] ?></td><td class="r" data-v="<?= e((string)$t['s']) ?>"><?= money($t['s']) ?></td><td class="r mut" data-v="<?= round($sh, 2) ?>"><?= number_format($sh, 1) ?>%</td></tr>
      <?php endforeach; ?>
      </tbody><tfoot><tr class="eod-tot"><td></td><td>TOTAL<span class="dt-fl"></span></td><td></td><td></td><td class="r" data-sum="int"><?= (int)array_sum(array_column($top, 'q')) ?></td><td class="r" data-sum="money"><?= money($topTotal) ?></td><td class="r" data-sum="pct">100%</td></tr></tfoot></table></div>
    </div>
    <?php endif; ?>
  </section>

  <!-- 6. ORDER TYPES -->
  <section class="panel eod-card<?= $isEod ? '' : ' full' ?>" id="sec-type">
    <?= $secHead('type', 'Order types', 'Dine In, Take Out, Delivery, Foodpanda, GrabFood and Walk-in. Click a row to filter the transactions.', (string)$nTyp) ?>
    <?php if (!$typ): ?><p class="empty">Nothing yet.</p><?php else: ?>
    <div class="dt" data-dt="types" data-filter="0" data-ph="Search order type">
      <div class="dt-scroll"><table class="tbl dt-tbl"><thead><tr><th data-lock>Order type</th><th class="r" data-t="n">Orders</th><th class="r" data-t="n">Share</th><th class="r" data-t="n">Amount</th></tr></thead><tbody>
      <?php foreach ($typ as $t): $sh = $typTotal > 0 ? $t['s'] / $typTotal * 100 : 0; ?>
        <tr class="dt-click" data-xf="type" data-xv="<?= e((string)$t['t']) ?>" data-xl="<?= e(type_label((string)$t['t'])) ?>" title="Click to filter the transactions"><td data-f="<?= e(type_label((string)$t['t'])) ?>"><?= e(type_label((string)$t['t'])) ?><span class="bar-m"><i style="width:<?= round($sh) ?>%"></i></span></td><td class="r" data-v="<?= (int)$t['n'] ?>"><?= (int)$t['n'] ?></td><td class="r mut" data-v="<?= round($sh, 2) ?>"><?= number_format($sh, 1) ?>%</td><td class="r" data-v="<?= e((string)$t['s']) ?>"><?= money($t['s']) ?></td></tr>
      <?php endforeach; ?>
      </tbody><tfoot><tr class="eod-tot"><td>TOTAL<span class="dt-fl"></span></td><td class="r" data-sum="int"><?= (int)array_sum(array_column($typ, 'n')) ?></td><td class="r" data-sum="pct">100%</td><td class="r" data-sum="money"><?= money($typTotal) ?></td></tr></tfoot></table></div>
    </div>
    <?php endif; ?>
  </section>

  <!-- 7. CASHIERS (End of Day only) -->
  <?php if ($isEod): ?>
  <section class="panel eod-card" id="sec-staff">
    <?= $secHead('user', 'Cashiers', 'Sales per cashier. Click a row to filter the transactions.', (string)$nCash) ?>
    <?php if (!$cash): ?><p class="empty">Nothing yet.</p><?php else: ?>
    <div class="dt" data-dt="cashiers" data-filter="0" data-ph="Search cashier">
      <div class="dt-scroll"><table class="tbl dt-tbl"><thead><tr><th data-lock>Cashier</th><th class="r" data-t="n">Orders</th><th class="r" data-t="n">Share</th><th class="r" data-t="n">Amount</th></tr></thead><tbody>
      <?php foreach ($cash as $c): $sh = $typTotal > 0 ? $c['s'] / $typTotal * 100 : 0; ?>
        <tr class="dt-click" data-xf="cashier" data-xv="<?= e((string)$c['name']) ?>" data-xl="<?= e((string)$c['name']) ?>" title="Click to filter the transactions"><td data-f="<?= e((string)$c['name']) ?>"><?= e($c['name']) ?><span class="bar-m"><i style="width:<?= round($sh) ?>%"></i></span></td><td class="r" data-v="<?= (int)$c['n'] ?>"><?= (int)$c['n'] ?></td><td class="r mut" data-v="<?= round($sh, 2) ?>"><?= number_format($sh, 1) ?>%</td><td class="r" data-v="<?= e((string)$c['s']) ?>"><?= money($c['s']) ?></td></tr>
      <?php endforeach; ?>
      </tbody><tfoot><tr class="eod-tot"><td>TOTAL<span class="dt-fl"></span></td><td class="r" data-sum="int"><?= (int)array_sum(array_column($cash, 'n')) ?></td><td class="r" data-sum="pct">100%</td><td class="r" data-sum="money"><?= money(array_sum(array_column($cash, 's'))) ?></td></tr></tfoot></table></div>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

</div>
</div>

<template id="tplShift"><?= $rptShift ?></template>
<?php if ($isEod): ?><template id="tplDay"><?= $rptDay ?></template><?php endif; ?>
<div class="modal" id="rptModal"><div class="sheet rpt-sheet">
  <div class="rpt-prev" id="rptBody"></div>
  <span class="sr" id="rptTitle">Report</span>
  <div class="rpt-act">
    <button type="button" class="btn" data-close id="rptCancelBtn">Cancel</button>
    <button type="button" class="btn" id="rptPrintBtn">Print Report</button>
    <button type="button" class="btn pri" id="rptProceedBtn">Proceed</button>
  </div>
</div></div>

<div class="modal" id="exitModal"><div class="sheet" style="width:min(440px,100%)">
  <div class="exit-opts" id="exitOpts">
    <a class="exit-opt" href="pos.php"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg><span><b>Back to register</b><small>Leave the End of Day report</small></span></a>
    <a class="exit-opt" href="logout.php"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><span><b>Exit to PIN</b><small>Sign out and go to the PIN screen</small></span></a>
    <button type="button" class="exit-opt" data-ex="restart"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg><span><b>Restart POS</b><small>Reload this page</small></span></button>
    <button type="button" class="exit-opt exit-cancel" data-close><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg><span><b>Cancel</b><small>Close this menu and stay on the <?= $isEod ? 'report' : 'shift report' ?></small></span></button>
  </div>
</div></div>

<?php $extraJs = '<script src="assets/js/eod.js?v=20261218b"></script>';
require APP_PATH . '/views/footer.php';
