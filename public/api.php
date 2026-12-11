<?php
require_once __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
function out(array $a): void { echo json_encode($a + ['ok' => true]); exit; }
function fail(string $m, int $c = 400): void { http_response_code($c); echo json_encode(['ok' => false, 'error' => $m]); exit; }
if (!user()) fail('Session expired. Sign in again.', 401);
$a = $_GET['action'] ?? '';
$body = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf(), $_SERVER['HTTP_X_CSRF'] ?? '')) { audit('csrf_failed', 'api'); fail('Session token expired. Reload the page.', 403); }
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
}
$pdo = db();

if ($a === 'products') {
    out([
        'products' => qa("SELECT id,category_id,sku,barcode,name,price,stock,track_stock,icon,image FROM products WHERE active=1 ORDER BY name"),
        'categories' => qa("SELECT id,name FROM categories ORDER BY name"),
        'tables' => qa("SELECT id,name FROM dining_tables ORDER BY id"),
    ]);
}
if ($a === 'held') {
    out(['held' => qa("SELECT o.id,o.order_no,o.order_type,o.total,o.created_at,t.name tbl,(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n FROM orders o LEFT JOIN dining_tables t ON t.id=o.table_id WHERE o.status='held' ORDER BY o.id DESC")]);
}
if ($a === 'history') {
    $lim = min(50, max(5, (int)($_GET['limit'] ?? 24)));
    $filter = strtolower(trim((string)($_GET['filter'] ?? 'all')));
    $sql = "SELECT o.id,o.order_no,o.order_type,o.total,o.status,o.method,o.created_at,u.name cashier,t.name tbl,(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN dining_tables t ON t.id=o.table_id WHERE 1=1";
    $par = [];
    if ($filter === 'paid' || $filter === 'history') {
        $sql .= " AND o.status='paid'";
    } elseif ($filter === 'held' || $filter === 'open' || $filter === 'active') {
        $sql .= " AND o.status='held'";
    } elseif ($filter === 'void') {
        $sql .= " AND o.status='void'";
    } elseif ($filter === 'empty') {
        $sql .= " AND (o.total<=0 OR NOT EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id=o.id AND oi.qty>0))";
    }
    // else 'all' — paid + held + void
    if (!can_manage()) { $sql .= " AND o.user_id=?"; $par[] = user()['id']; }
    $sql .= " ORDER BY o.id DESC LIMIT $lim";
    out(['orders' => qa($sql, $par), 'filter' => $filter]);
}
if ($a === 'order_detail') {
    $id = (int)($_GET['id'] ?? 0);
    $o = q1("SELECT o.id,o.order_no,o.order_type,o.total,o.subtotal,o.discount,o.tax,o.status,o.method,o.paid,o.change_amt,o.note,o.created_at,u.name cashier,t.name tbl FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN dining_tables t ON t.id=o.table_id WHERE o.id=?", [$id]);
    if (!$o) fail('Order not found.', 404);
    if (!can_manage() && (int)(q1("SELECT user_id FROM orders WHERE id=?", [$id])['user_id'] ?? 0) !== (int)user()['id']) fail('Not allowed.', 403);
    $items = qa("SELECT id,product_id,name,price,qty,total FROM order_items WHERE order_id=? ORDER BY id", [$id]);
    out(['order' => $o, 'items' => $items]);
}
if ($a === 'resume') {
    $id = (int)($_GET['id'] ?? 0);
    $o = q1("SELECT order_type,table_id,disc_type,disc_val,note" . (disc_cols() ? ',disc_code,disc_id,disc_name' : '') . " FROM orders WHERE id=? AND status='held'", [$id]);
    if (!$o) fail('Held order not found.', 404);
    $items = qa("SELECT product_id id, qty, price, total FROM order_items WHERE order_id=?", [$id]);
    $pdo->prepare("DELETE FROM orders WHERE id=?")->execute([$id]);
    out(['order' => $o, 'items' => $items]);
}
if ($a === 'delete_held') {
    $pdo->prepare("DELETE FROM orders WHERE id=? AND status='held'")->execute([(int)($body['id'] ?? 0)]);
    out([]);
}
if ($a === 'checkout' || $a === 'hold') {
    $hold = $a === 'hold';
    $hasDisc = disc_cols();   // before the transaction: ALTER TABLE commits implicitly
    $qty = []; $ld = [];
    foreach ($body['items'] ?? [] as $i) {
        $id = (int)($i['id'] ?? 0); $q = max(1, (int)($i['qty'] ?? 1)); if ($id) $qty[$id] = ($qty[$id] ?? 0) + $q;
        $iv = max(0, (float)($i['idv'] ?? 0));   // item discount: taken off this line only
        if ($id && $iv > 0) $ld[$id] = ['t' => ($i['idt'] ?? '') === 'pct' ? 'pct' : 'amt', 'v' => $iv];
    }
    if (!$qty) fail('The cart is empty.');
    $type = in_array($body['order_type'] ?? '', ['dine_in', 'takeaway', 'walkin'], true) ? $body['order_type'] : 'walkin';
    $tableId = $type === 'dine_in' && !empty($body['table_id']) ? (int)$body['table_id'] : null;
    $dt = ($body['disc_type'] ?? 'amt') === 'pct' ? 'pct' : 'amt';
    $dv = max(0, (float)($body['disc_val'] ?? 0));
    if ($dt === 'pct') $dv = min($dv, 100);
    $note = cut(trim((string)($body['note'] ?? '')), 250) ?: null;
    $code = strtolower(trim((string)($body['disc_code'] ?? '')));
    $pr = disc_presets()[$code] ?? null;
    $did = cut(trim((string)($body['disc_id'] ?? '')), 60);
    $dname = cut(trim((string)($body['disc_name'] ?? '')), 80);
    if ($code !== '' && !$pr) fail('Unknown discount type.');
    if ($pr) {
        if (!$hasDisc) fail('Discount types need a small database update. Import database/add-discount-types.sql in phpMyAdmin, then try again.');
        if (!$hold && $did === '') fail('Enter the ID number for the ' . $pr[0] . ' discount.');
        $dt = 'pct'; $dv = $pr[1] > 0 ? (float)$pr[1] : min($dv, 100);   // a set rate always comes from Settings, never from the browser
    }
    try {
        $pdo->beginTransaction();
        $ids = array_keys($qty);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT * FROM products WHERE id IN ($in) AND active=1 FOR UPDATE");
        $st->execute($ids);
        $prods = [];
        foreach ($st as $p) $prods[$p['id']] = $p;
        $sub = 0; $itemD = 0; $lines = [];
        foreach ($qty as $id => $q) {
            $p = $prods[$id] ?? null;
            if (!$p) throw new Exception('A product in the cart is no longer available.');
            if (!$hold && $p['track_stock'] && $p['stock'] < $q) throw new Exception("Not enough stock for {$p['name']} ({$p['stock']} left).");
            $lt = round($p['price'] * $q, 2); $sub += $lt;
            $di = 0.0;
            if (isset($ld[$id])) { $di = $ld[$id]['t'] === 'pct' ? round($lt * min($ld[$id]['v'], 100) / 100, 2) : $ld[$id]['v']; $di = round(min(max($di, 0), $lt), 2); }
            $itemD += $di; $lines[] = [$p, $q, round($lt - $di, 2)];   // line total is stored after its item discount
        }
        $sub = round($sub, 2); $itemD = round($itemD, 2); $subN = round($sub - $itemD, 2);   // $subN: what the bill discount and VAT apply to
        $rate = (float)setting('tax_rate', 0);
        $incl = setting('tax_inclusive', '1') === '1';
        $vex = 0.0;
        if ($pr && $pr[2]) {
            // VAT-exempt discount (Senior / PWD / NAAC): take VAT out first, then discount the VAT-free amount
            $vbase = $incl ? round($subN / (1 + $rate / 100), 2) : $subN;
            $vex = round($subN - $vbase, 2);
            $disc = round(min(round($vbase * $dv / 100, 2), $vbase), 2);
            $tax = 0.0; $total = round($vbase - $disc, 2);
        } else {
            $disc = $dt === 'pct' ? round($subN * $dv / 100, 2) : $dv;
            $disc = round(min($disc, $subN), 2);
            $base = $subN - $disc;
            if ($incl) { $total = round($base, 2); $tax = round($base - $base / (1 + $rate / 100), 2); }
            else { $tax = round($base * $rate / 100, 2); $total = round($base + $tax, 2); }
        }
        $disc = round($disc + $itemD, 2);   // Discount row = item discounts + bill discount
        $method = null; $paid = 0; $change = 0;
        if (!$hold) {
            $method = $body['method'] ?? 'cash';
            if (!in_array($method, ['cash', 'card', 'ewallet'], true)) throw new Exception('Choose a payment method.');
            $paid = $method === 'cash' ? round((float)($body['paid'] ?? 0), 2) : $total;
            if ($paid + 0.001 < $total) throw new Exception('Amount received is less than the total.');
            $change = round($paid - $total, 2);
        }
        $cols = 'order_no,user_id,order_type,table_id,subtotal,disc_type,disc_val,discount,tax,total,paid,change_amt,method,status,note';
        $ph = '?,?,?,?,?,?,?,?,?,?,?,?,?,?,?';
        $vals = [uniqid('T'), user()['id'], $type, $tableId, $sub, $dt, $dv, $disc, $tax, $total, $paid, $change, $method, $hold ? 'held' : 'paid', $note];
        if ($hasDisc) { $cols .= ',disc_code,disc_id,disc_name,vat_exempt'; $ph .= ',?,?,?,?'; array_push($vals, $pr ? $code : null, $pr && $did !== '' ? $did : null, $pr && $dname !== '' ? $dname : null, $vex); }
        $pdo->prepare("INSERT INTO orders ($cols) VALUES ($ph)")->execute($vals);
        $oid = (int)$pdo->lastInsertId();
        $no = ($hold ? 'H' : 'S') . date('ymd') . '-' . str_pad((string)$oid, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("UPDATE orders SET order_no=? WHERE id=?")->execute([$no, $oid]);
        $ii = $pdo->prepare("INSERT INTO order_items (order_id,product_id,name,price,cost,qty,total) VALUES (?,?,?,?,?,?,?)");
        $sd = $pdo->prepare("UPDATE products SET stock=stock-? WHERE id=? AND track_stock=1");
        foreach ($lines as [$p, $q, $lt]) {
            $ii->execute([$oid, $p['id'], $p['name'], $p['price'], $p['cost'], $q, $lt]);
            if (!$hold) $sd->execute([$q, $p['id']]);
        }
        $pdo->commit();
        out(['id' => $oid, 'order_no' => $no, 'total' => $total, 'change' => $change]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail($e->getMessage());
    }
}
fail('Unknown action.', 404);
