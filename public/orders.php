<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['a'] ?? '') === 'void' && can_manage()) {
    csrf_check();
    $hasTimes = history_cols();   // before the transaction: ALTER TABLE commits implicitly
    try {
        $pdo->beginTransaction();
        $id = (int)$_POST['id'];
        $o = q1("SELECT status FROM orders WHERE id=? FOR UPDATE", [$id]);
        if (($o['status'] ?? '') === 'paid') {
            if ($hasTimes) $pdo->prepare("UPDATE orders SET status='void', voided_at=?, voided_by=? WHERE id=?")->execute([date('Y-m-d H:i:s'), user()['id'], $id]);
            else $pdo->prepare("UPDATE orders SET status='void' WHERE id=?")->execute([$id]);
            $pdo->prepare("UPDATE products p JOIN order_items oi ON oi.product_id=p.id SET p.stock=p.stock+oi.qty WHERE oi.order_id=? AND p.track_stock=1")->execute([$id]);
            flash('Order voided and stock returned.');
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); app_log($e, 'void'); flash('Could not void this order. Details were saved to the private log.', 'err'); }
    redirect('orders.php?' . ($_POST['back'] ?? ''));
}
$from = $_GET['from'] ?? date('Y-m-d'); $to = $_GET['to'] ?? date('Y-m-d'); $s = $_GET['s'] ?? ''; $q = trim($_GET['q'] ?? '');
$sql = "SELECT o.*,u.name cashier,t.name tbl,(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN dining_tables t ON t.id=o.table_id WHERE o.status<>'held'";
$par = [];
if ($q !== '') { $sql .= " AND o.order_no LIKE ?"; $par[] = "%$q%"; } else { $sql .= " AND DATE(o.created_at) BETWEEN ? AND ?"; array_push($par, $from, $to); }
if (in_array($s, ['paid', 'void'], true)) { $sql .= " AND o.status=?"; $par[] = $s; }
if (!can_manage()) { $sql .= " AND o.user_id=?"; $par[] = user()['id']; }
$list = qa($sql . " ORDER BY o.id DESC LIMIT 300", $par);
$sum = array_sum(array_map(fn($o) => $o['status'] === 'paid' ? $o['total'] : 0, $list));
$title = 'Orders'; $page = 'orders';
require APP_PATH . '/views/header.php';
?>
<section class="panel">
  <form class="bar" method="get">
    <label>From<input class="in" type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To<input class="in" type="date" name="to" value="<?= e($to) ?>"></label>
    <label>Status<select class="in" name="s"><option value="">All</option><option value="paid" <?= $s === 'paid' ? 'selected' : '' ?>>Paid</option><option value="void" <?= $s === 'void' ? 'selected' : '' ?>>Voided</option></select></label>
    <label class="grow">Order number<input class="in" name="q" value="<?= e($q) ?>" placeholder="e.g. S261211-00012"></label>
    <button class="btn pri">Search</button>
  </form>
  <p class="mut"><?= count($list) ?> orders · <b class="num"><?= money($sum) ?></b> paid</p>
  <?php if (!$list): ?><p class="empty">No orders in this range.</p><?php else: ?>
  <div class="wrap-x"><table class="tbl stack"><thead><tr><th>Order</th><th>Type</th><th>Cashier</th><th>Payment</th><th class="r">Total</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $o): ?>
    <tr>
      <td data-label="Order"><b><?= e($o['order_no']) ?></b> <?= $o['status'] === 'void' ? '<span class="pill bad">Void</span>' : '' ?><?= in_array($o['status'], ['held', 'open'], true) ? '<span class="pill warn">' . ucfirst($o['status']) . '</span>' : '' ?><br><small class="mut"><?= e(date('M j, g:i A', strtotime($o['created_at']))) ?> · <?= (int)$o['n'] ?> items</small></td>
      <td data-label="Type"><?= e(type_label($o['order_type'])) ?><?= $o['tbl'] ? ' · ' . e($o['tbl']) : '' ?></td>
      <td data-label="Cashier"><?= e($o['cashier'] ?? '-') ?></td>
      <td data-label="Payment"><?= e(pay_label($o['method'])) ?></td>
      <td data-label="Total" class="r num"><b><?= money($o['total']) ?></b></td>
      <td class="acts-c"><div class="acts">
        <button class="btn sm" data-rcpt="<?= $o['id'] ?>"><?= icon('print') ?> Receipt</button>
        <?php if (can_manage() && $o['status'] === 'paid'): ?><form method="post" data-confirm="Void this order and return the items to stock?"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="void"><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['QUERY_STRING']) ?>"><button class="btn sm danger">Void</button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<div class="modal" id="rcpt"><div class="sheet"><div class="sheet-h"><h2>Receipt</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div><iframe class="rframe" id="rf" title="Receipt"></iframe>
<div class="sheet-f"><button class="btn pri" id="rfPrint"><?= icon('print') ?> Print</button></div></div></div>
<?php $extraJs = '<script nonce="' . csp_nonce() . '">document.addEventListener("click",e=>{const b=e.target.closest("[data-rcpt]");if(b){document.getElementById("rf").src="receipt.php?id="+b.dataset.rcpt;openModal("rcpt")}});document.getElementById("rfPrint").addEventListener("click",()=>document.getElementById("rf").contentWindow.print())</script>';
require APP_PATH . '/views/footer.php';
