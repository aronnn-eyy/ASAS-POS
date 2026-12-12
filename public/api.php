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

/* Temporary order file: the unsettled cart of the signed-in cashier is kept in storage/drafts/u<ID>.txt (JSON text)
   so a page refresh / closed tab does not lose it. It is deleted when the order is paid, held, cleared or after 24 hours. */
function draft_file(): string { return STORAGE_PATH . '/drafts/u' . (int)user()['id'] . '.txt'; }
function draft_dir_ready(): bool {
    $d = STORAGE_PATH . '/drafts';
    if (!is_dir($d) && !@mkdir($d, 0775, true)) return false;
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "# Private folder: nothing in here may be requested from the browser.\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
    if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    return is_writable($d);
}
/* An order being punched in the register has status 'open' and already owns its order number. A cashier has at most one open order.
   Open orders that are cleared / abandoned are marked VOID (not deleted) so the order number sequence keeps no silent gaps. */
function void_user_open(string $reason, int $keep = 0): void {
    if (!open_status()) return;
    $hasTimes = history_cols(); $hasReason = void_reason_col();
    foreach (qa("SELECT id FROM orders WHERE status='open' AND user_id=?", [(int)user()['id']]) as $r) {
        if ((int)$r['id'] === $keep) continue;
        $set = "status='void'"; $v = [];
        if ($hasTimes) { $set .= ',voided_at=?,voided_by=?'; array_push($v, date('Y-m-d H:i:s'), user()['id']); }
        if ($hasReason) { $set .= ',void_reason=?'; $v[] = cut($reason, 200); }
        $v[] = (int)$r['id'];
        db()->prepare("UPDATE orders SET $set WHERE id=? AND status='open'")->execute($v);
    }
}

function draft_clean($d): array {
    $d = is_array($d) ? $d : [];
    $cart = [];
    foreach (array_slice((array)($d['cart'] ?? []), 0, 200) as $l) {
        if (!is_array($l)) continue;
        $id = (int)($l['id'] ?? 0); if (!$id) continue;
        $row = ['id' => $id, 'qty' => max(1, min(9999, (int)($l['qty'] ?? 1)))];
        $dv = (float)($l['disc']['v'] ?? 0);
        if ($dv > 0) $row['disc'] = ['t' => (($l['disc']['t'] ?? '') === 'pct') ? 'pct' : 'amt', 'v' => $dv];
        $mm = [];
        foreach ((array)($l['mods'] ?? []) as $mx) { $mx = cut(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)$mx)), 40); if ($mx !== '' && !in_array($mx, $mm, true)) $mm[] = $mx; if (count($mm) >= 10) break; }
        if ($mm) $row['mods'] = $mm;
        $cart[] = $row;
    }
    $people = [];
    foreach (array_slice((array)($d['discPeople'] ?? []), 0, 20) as $p) {
        if (!is_array($p)) continue;
        $people[] = ['name' => cut(trim((string)($p['name'] ?? '')), 80), 'id' => cut(trim((string)($p['id'] ?? '')), 60), 'address' => cut(trim((string)($p['address'] ?? '')), 180)];
    }
    return [
        'cart' => $cart,
        'type' => in_array($d['type'] ?? '', order_types(), true) ? $d['type'] : 'walkin',
        'table' => cut(trim((string)($d['table'] ?? '')), 10),
        'discT' => ($d['discT'] ?? '') === 'pct' ? 'pct' : 'amt',
        'discV' => max(0, (float)($d['discV'] ?? 0)),
        'discK' => cut(strtolower(trim((string)($d['discK'] ?? 'reg'))), 16),
        'discId' => cut(trim((string)($d['discId'] ?? '')), 60),
        'discName' => cut(trim((string)($d['discName'] ?? '')), 80),
        'discAddress' => cut(trim((string)($d['discAddress'] ?? '')), 180),
        'discPeople' => $people,
        'note' => cut(trim((string)($d['note'] ?? '')), 250),
        'startedAt' => max(0, (int)($d['startedAt'] ?? 0)),
        'orderId' => max(0, (int)($d['orderId'] ?? 0)),
    ];
}

if ($a === 'draft_load') {
    $f = draft_file(); $d = null;
    if (is_file($f)) {
        $j = json_decode((string)@file_get_contents($f), true);
        if (is_array($j) && (time() - (int)($j['saved_at'] ?? 0)) < 86400) $d = $j; else @unlink($f);
    }
    void_user_open('Abandoned: the unsettled order was not continued', (int)($d['orderId'] ?? 0));
    out(['draft' => $d]);
}
if ($a === 'draft_save') {
    $c = draft_clean($body['draft'] ?? null);
    if (!$c['cart']) { @unlink(draft_file()); out([]); }
    if (!draft_dir_ready()) fail('Cannot create the temporary order file. Check write permission on the storage folder.', 500);
    $c['saved_at'] = time();
    if (@file_put_contents(draft_file(), json_encode($c, JSON_UNESCAPED_UNICODE), LOCK_EX) === false) fail('Cannot write the temporary order file.', 500);
    out([]);
}
if ($a === 'draft_clear') { @unlink(draft_file()); void_user_open('Order cleared before payment'); out([]); }

/* End of Day gate: the person closing the day enters their 6-digit PIN so the EOD report records who did it. */
if ($a === 'eod_pin') {
    // mode 'eod'   = End of Day report for the whole store: only a manager or the owner (admin) may open it.
    // mode 'shift' = End my shift: any staff member, limited to their own sales, PIN must be their own.
    require_once APP_PATH . '/pin.php';
    pin_ready();
    $mode = (($body['mode'] ?? 'shift') === 'eod') ? 'eod' : 'shift';
    $isMgr = fn($role) => in_array($role, ['admin', 'manager'], true);
    if (!q1("SELECT id FROM users WHERE pin IS NOT NULL AND active=1 LIMIT 1")) {   // no PINs set up yet: fall back to the signed-in user
        if ($mode === 'eod' && !can_manage()) { audit('eod_denied', 'not a manager (no pins)'); fail('Only a manager or the owner can run End of Day. Use End my shift instead.', 403); }
        $_SESSION['eod_auth'] = ['uid' => (int)user()['id'], 'name' => (string)(user()['name'] ?? user()['username'] ?? ''), 'at' => time(), 'mode' => $mode];
        audit($mode === 'eod' ? 'eod_open' : 'shift_end_open', 'no pins configured');
        out(['skip' => true, 'mode' => $mode]);
    }
    if (!pin_attempt()) { audit('eod_pin_locked', 'too many tries'); fail('Too many tries. Wait 5 minutes and try again.', 429); }
    $u = pin_user((string)($body['pin'] ?? ''));
    if (!$u) { audit('eod_pin_failed', 'wrong pin'); usleep(400000); fail('Wrong PIN. Try again.', 401); }
    if ($mode === 'eod' && !$isMgr($u['role'] ?? '')) { audit('eod_denied', ($u['username'] ?? '') . ' is not a manager'); fail('Only a manager or the owner can run End of Day.', 403); }
    if ($mode === 'shift' && (int)$u['id'] !== (int)user()['id']) { audit('shift_pin_mismatch', ($u['username'] ?? '') . ' pin on another account'); fail('That PIN is not yours. Enter your own PIN to end your shift.', 403); }
    pin_attempt(true);
    $_SESSION['eod_auth'] = ['uid' => (int)$u['id'], 'name' => (string)($u['name'] ?: $u['username']), 'at' => time(), 'mode' => $mode];
    audit($mode === 'eod' ? 'eod_open' : 'shift_end_open', ($u['username'] ?? '') . ' (pin)');
    out(['name' => $_SESSION['eod_auth']['name'], 'mode' => $mode]);
}

if ($a === 'products') {
    $hasSub = cat_cols();
    out([
        'products' => qa("SELECT id,category_id,sku,barcode,name,price,stock,track_stock,icon,image FROM products WHERE active=1 ORDER BY name"),
        'categories' => qa($hasSub ? "SELECT id,name,parent_id,main_label,for_product_id FROM categories ORDER BY name" : "SELECT id,name FROM categories ORDER BY name"),
        'tables' => qa("SELECT id,name FROM dining_tables ORDER BY id"),
    ]);
}
if ($a === 'held') {
    out(['held' => qa("SELECT o.id,o.order_no,o.order_type,o.total,o.created_at,t.name tbl,(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n FROM orders o LEFT JOIN dining_tables t ON t.id=o.table_id WHERE o.status='held' ORDER BY o.id DESC")]);
}
require APP_PATH . '/history.php';
if ($a === 'history') history_list();
if ($a === 'history_export') history_export();
if ($a === 'history_report') history_report();
if ($a === 'print_receipt') {
    /* Receipt printed from Transaction History: the first print is the original; every further print must be
       confirmed (reprint=true) and is labelled RE-PRINT (n) on the receipt. */
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request.', 405);
    $id = (int)($body['id'] ?? 0);
    $reprint = !empty($body['reprint']);
    if (!print_cols()) fail('Receipt printing needs a small database update. Import database/add-print-columns.sql in phpMyAdmin, then try again.');
    try {
        $pdo->beginTransaction();
        $o = q1("SELECT order_no,status,user_id,print_count FROM orders WHERE id=? FOR UPDATE", [$id]);
        if (!$o) { $pdo->rollBack(); fail('Transaction not found.', 404); }
        if (!can_manage() && (int)$o['user_id'] !== (int)user()['id']) { $pdo->rollBack(); fail('Not allowed.', 403); }
        if ($o['status'] === 'void') { $pdo->rollBack(); fail('This transaction is voided. A voided receipt cannot be printed.'); }
        if ($o['status'] !== 'paid') { $pdo->rollBack(); fail('Open / held orders have no receipt yet. Complete the payment first.'); }
        $n = (int)$o['print_count'];
        if ($n > 0 && !$reprint) { $pdo->rollBack(); fail('This receipt was already printed ' . $n . ' time' . ($n === 1 ? '' : 's') . '. Confirm to print it again as RE-PRINT (' . $n . ').', 409); }
        $pdo->prepare("UPDATE orders SET print_count=print_count+1, last_printed_at=?, last_printed_by=? WHERE id=?")->execute([date('Y-m-d H:i:s'), user()['id'], $id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        app_log($e, 'print');
        fail('Could not record the print. Details were saved to the private log.', 500);
    }
    audit($n > 0 ? 'receipt_reprint' : 'receipt_print', $o['order_no'] . ' copy ' . $n);
    out(['id' => $id, 'order_no' => $o['order_no'], 'copy' => $n]);   // copy 0 = original, 1 = RE-PRINT (1), ...
}
if ($a === 'void_open') {   // an unsettled receipt voided in the register: nothing is saved, only the audit log keeps the reason
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request.', 405);
    $reason = cut(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)($body['reason'] ?? ''))), 200);
    if ($reason === '') fail('Enter the reason for voiding.');
    $isEmpty = (int)($body['count'] ?? 0) === 0;   // an empty open transaction (order type picked, no items): recorded as VOID EMPTY
    audit($isEmpty ? 'empty_void_open' : 'receipt_void_open', (int)($body['count'] ?? 0) . ' items ' . round((float)($body['total'] ?? 0), 2) . ' reason: ' . $reason);
    void_user_open(($isEmpty ? 'Empty transaction voided: ' : 'Receipt voided: ') . $reason);   // the open order keeps its number and is marked VOID with the reason
    out([]);
}
if ($a === 'void_order') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request.', 405);
    if (!can_manage()) { audit('void_denied', 'not a manager'); fail('Only a manager or the owner can void a transaction.', 403); }
    $id = (int)($body['id'] ?? 0);
    $reason = cut(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)($body['reason'] ?? ''))), 200);
    if ($reason === '') fail('Enter the reason for voiding.');
    open_status();
    $hasTimes = history_cols();   // before the transaction: ALTER TABLE commits implicitly
    $hasReason = void_reason_col();
    try {
        $pdo->beginTransaction();
        $o = q1("SELECT order_no,status,total FROM orders WHERE id=? FOR UPDATE", [$id]);
        if (!$o) { $pdo->rollBack(); fail('Transaction not found.', 404); }
        if ($o['status'] === 'void') { $pdo->rollBack(); fail('This transaction is already voided.'); }
        if (!in_array($o['status'], ['paid', 'held', 'open'], true)) { $pdo->rollBack(); fail('Only a paid, held or open transaction can be voided.'); }
        if ($hasTimes) $pdo->prepare("UPDATE orders SET status='void', voided_at=?, voided_by=? WHERE id=?")->execute([date('Y-m-d H:i:s'), user()['id'], $id]);
        else $pdo->prepare("UPDATE orders SET status='void' WHERE id=?")->execute([$id]);
        if ($hasReason) $pdo->prepare("UPDATE orders SET void_reason=? WHERE id=?")->execute([$reason, $id]);
        if ($o['status'] === 'paid')   // a held order never took stock, so only paid sales return it
            $pdo->prepare("UPDATE products p JOIN order_items oi ON oi.product_id=p.id SET p.stock=p.stock+oi.qty WHERE oi.order_id=? AND p.track_stock=1")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        app_log($e, 'void');
        fail('Could not void this transaction. Details were saved to the private log.', 500);
    }
    audit('order_void', $o['order_no'] . ' ' . $o['total'] . ' reason: ' . $reason);
    out(['id' => $id, 'order_no' => $o['order_no']]);
}
if ($a === 'order_detail') {
    $id = (int)($_GET['id'] ?? 0);
    [$timeSel, $timeJoin] = history_time_sql();
    $pSel = print_cols() ? 'o.print_count,o.last_printed_at,' : '';
    $o = q1("SELECT o.id,o.order_no,o.order_type,o.total,o.subtotal,o.discount,o.tax,o.status,o.method,o.paid,o.change_amt,o.note,o.created_at,$pSel$timeSel,u.name cashier,t.name tbl FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN dining_tables t ON t.id=o.table_id $timeJoin WHERE o.id=?", [$id]);
    if (!$o) fail('Order not found.', 404);
    if (!can_manage() && (int)(q1("SELECT user_id FROM orders WHERE id=?", [$id])['user_id'] ?? 0) !== (int)user()['id']) fail('Not allowed.', 403);
    $items = qa("SELECT id,product_id,name,price,qty,total" . (mods_col() ? ",mods" : "") . " FROM order_items WHERE order_id=? ORDER BY id", [$id]);
    if (($o['method'] ?? '') === 'multi') $o['payments'] = pay_lines($id);
    out(['order' => $o, 'items' => $items]);
}
if ($a === 'resume') {
    open_status();
    $id = (int)($_GET['id'] ?? 0);
    $ageSql = history_cols() ? ',TIMESTAMPDIFF(SECOND, COALESCE(ordered_at, created_at), NOW()) age' : ',TIMESTAMPDIFF(SECOND, created_at, NOW()) age';
    $o = q1("SELECT id,order_no,order_type,table_id,disc_type,disc_val,note$ageSql" . (disc_cols() ? ',disc_code,disc_id,disc_name,disc_details' : '') . " FROM orders WHERE id=? AND status='held'", [$id]);
    if (!$o) fail('Held order not found.', 404);
    $items = qa("SELECT product_id id, qty, price, total" . (mods_col() ? ",mods" : "") . " FROM order_items WHERE order_id=?", [$id]);
    // the held order goes back to OPEN and keeps its order number (it is no longer deleted and re-created)
    $pdo->prepare("UPDATE orders SET status='open', user_id=? WHERE id=? AND status='held'")->execute([user()['id'], $id]);
    out(['order' => $o, 'items' => $items]);
}
if ($a === 'delete_held') {
    $pdo->prepare("DELETE FROM orders WHERE id=? AND status='held'")->execute([(int)($body['id'] ?? 0)]);
    out([]);
}
if ($a === 'checkout' || $a === 'hold' || $a === 'open_save') {
    $mode = $a === 'hold' ? 'held' : ($a === 'open_save' ? 'open' : 'paid');
    $hold = $mode !== 'paid';   // held and open orders take no payment and no stock
    open_status();
    $hasDisc = disc_cols();   // before the transaction: ALTER TABLE commits implicitly
    $hasMods = mods_col();
    $hasTimes = history_cols();
    $hasTypes = order_type_cols();   // also before the transaction
    // seconds since the first item was added (sent as an age so the till's clock setting does not matter)
    $age = min(30 * 86400, max(0, (int)($body['order_age'] ?? 0)));
    $reqMethod = $hold ? 'cash' : (string)($body['method'] ?? 'cash');
    $isMulti = $reqMethod === 'multi';
    if (!in_array($reqMethod, ['cash', 'card', 'ewallet'], true) && ($isMulti || isset(pay_methods()[$reqMethod])) && (!pay_method_cols() || ($isMulti && !pay_lines_table())))
        fail('This payment method needs a small database update. Import database/add-payment-methods.sql in phpMyAdmin, then try again.');
    $qty = []; $ld = []; $md = [];
    foreach ($body['items'] ?? [] as $i) {
        $id = (int)($i['id'] ?? 0); $q = max(1, (int)($i['qty'] ?? 1)); if ($id) $qty[$id] = ($qty[$id] ?? 0) + $q;
        $iv = max(0, (float)($i['idv'] ?? 0));   // item discount: taken off this line only
        if ($id && $iv > 0) $ld[$id] = ['t' => ($i['idt'] ?? '') === 'pct' ? 'pct' : 'amt', 'v' => $iv];
        if ($id && !empty($i['mods']) && is_array($i['mods'])) {   // item modifiers: plain text notes, max 10 x 40 chars
            $mm = [];
            foreach ($i['mods'] as $mx) { $mx = cut(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)$mx)), 40); if ($mx !== '' && !in_array($mx, $mm, true)) $mm[] = $mx; if (count($mm) >= 10) break; }
            if ($mm) $md[$id] = $mm;
        }
    }
    if (!$qty && $mode !== 'open') fail('The cart is empty.');   // an OPEN order may be empty: it is created as soon as the order type is picked
    $type = in_array($body['order_type'] ?? '', order_types(), true) ? $body['order_type'] : 'walkin';
    if (!$hasTypes && !in_array($type, ['dine_in', 'takeaway', 'walkin'], true))
        fail('Delivery, Foodpanda and GrabFood need a small database update. Import database/add-order-types.sql in phpMyAdmin, then try again.');
    $tableId = $type === 'dine_in' && !empty($body['table_id']) ? (int)$body['table_id'] : null;
    $dt = ($body['disc_type'] ?? 'amt') === 'pct' ? 'pct' : 'amt';
    $dv = max(0, (float)($body['disc_val'] ?? 0));
    if ($dt === 'pct') $dv = min($dv, 100);
    $note = cut(trim((string)($body['note'] ?? '')), 250) ?: null;
    $code = strtolower(trim((string)($body['disc_code'] ?? '')));
    $pr = disc_presets()[$code] ?? null;
    $did = cut(trim((string)($body['disc_id'] ?? '')), 60);
    $dname = cut(trim((string)($body['disc_name'] ?? '')), 80);
    $details = []; foreach (($body['disc_details'] ?? []) as $person) { if (!is_array($person)) continue; $name = cut(trim((string)($person['name'] ?? '')),80); $pid = cut(trim((string)($person['id'] ?? '')),60); $address = cut(trim((string)($person['address'] ?? '')),180); if ($name !== '' || $pid !== '' || $address !== '') $details[] = ['name'=>$name,'id'=>$pid,'address'=>$address]; }
    if ($pr && !empty($pr[3]) && !$hold && (!$details || count(array_filter($details, fn($p) => $p['name'] !== '' && $p['id'] !== '')) !== count($details))) fail('Enter a name and ID number for every Senior / PWD person.');
    if ($code !== '' && !$pr) fail('Unknown discount type.');
    if ($pr) {
        if (!$hasDisc) fail('Discount types need a small database update. Import database/add-discount-types.sql in phpMyAdmin, then try again.');
        if (!empty($pr[3]) && !$hold && !$details) fail('Enter details for at least one ' . $pr[0] . ' customer.');
        $dt = 'pct'; $dv = $pr[1] > 0 ? (float)$pr[1] : min($dv, 100);   // a set rate always comes from Settings, never from the browser
    }
    try {
        $pdo->beginTransaction();
        $ids = array_keys($qty);
        $prods = [];
        if ($ids) {   // an empty open order has no products to look up
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare("SELECT * FROM products WHERE id IN ($in) AND active=1 FOR UPDATE");
            $st->execute($ids);
            foreach ($st as $p) $prods[$p['id']] = $p;
        }
        $sub = 0; $itemD = 0; $lines = [];
        foreach ($qty as $id => $q) {
            $p = $prods[$id] ?? null;
            if (!$p) throw new Exception('A product in the cart is no longer available.');
            if (!$hold && $p['track_stock'] && $p['stock'] < $q) throw new Exception("Not enough stock for {$p['name']} ({$p['stock']} left).");
            $lt = round($p['price'] * $q, 2); $sub += $lt;
            $di = 0.0;
            if (isset($ld[$id])) { $di = $ld[$id]['t'] === 'pct' ? round($lt * min($ld[$id]['v'], 100) / 100, 2) : $ld[$id]['v']; $di = round(min(max($di, 0), $lt), 2); }
            $itemD += $di; $lines[] = [$p, $q, round($lt - $di, 2), isset($md[$id]) ? json_encode($md[$id], JSON_UNESCAPED_UNICODE) : null];   // line total is stored after its item discount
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
        $method = null; $paid = 0; $change = 0; $payLines = [];
        if (!$hold) {
            $method = $body['method'] ?? 'cash';
            if ($method === 'multi') {
                foreach (($body['payments'] ?? []) as $pl) {
                    $pm = (string)($pl['method'] ?? ''); $pa = round((float)($pl['amount'] ?? 0), 2);
                    if (!isset(pay_methods()[$pm]) || $pa <= 0) throw new Exception('Check the payment lines.');
                    $payLines[] = [$pm, $pa];
                }
                if (!$payLines) throw new Exception('Add at least one payment.');
                $paid = round(array_sum(array_column($payLines, 1)), 2);
                if ($paid + 0.001 < $total) throw new Exception('Amount received is less than the total.');
                $change = round($paid - $total, 2);
                $cashIn = array_sum(array_map(fn($l) => $l[0] === 'cash' ? $l[1] : 0, $payLines));
                if ($change > $cashIn + 0.001) throw new Exception('Only cash can be more than the amount due. Reduce the other payments.');
            } else {
                if (!isset(pay_methods()[$method])) throw new Exception('Choose a payment method.');
                $paid = $method === 'cash' ? round((float)($body['paid'] ?? 0), 2) : $total;
                if ($paid + 0.001 < $total) throw new Exception('Amount received is less than the total.');
                $change = round($paid - $total, 2);
            }
        }
        $cols = 'order_no,user_id,order_type,table_id,subtotal,disc_type,disc_val,discount,tax,total,paid,change_amt,method,status,note';
        $ph = '?,?,?,?,?,?,?,?,?,?,?,?,?,?,?';
        $vals = [uniqid('T'), user()['id'], $type, $tableId, $sub, $dt, $dv, $disc, $tax, $total, $paid, $change, $method, $mode, $note];
        if ($hasDisc) { $cols .= ',disc_code,disc_id,disc_name,vat_exempt,disc_details'; $ph .= ',?,?,?,?,?'; array_push($vals, $pr ? $code : null, $pr && $did !== '' ? $did : null, $pr && $dname !== '' ? $dname : null, $vex, $pr && $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null); }
        if ($hasTimes) { $cols .= ',ordered_at,paid_at'; $ph .= ',?,?'; array_push($vals, date('Y-m-d H:i:s', time() - $age), $hold ? null : date('Y-m-d H:i:s')); }
        // The order already opened in the register (same cashier) is updated and keeps its order number; otherwise a new one is created.
        $ex = [];
        $exId = (int)($body['order_id'] ?? 0);
        if ($exId) $ex = q1("SELECT id,order_no FROM orders WHERE id=? AND status='open' AND user_id=? FOR UPDATE", [$exId, user()['id']]);
        if ($ex) {
            $oid = (int)$ex['id']; $no = $ex['order_no'];
            $set = []; $uv = [];
            foreach (explode(',', $cols) as $i => $c) { if ($c === 'order_no' || $c === 'ordered_at') continue; $set[] = "$c=?"; $uv[] = $vals[$i]; }
            $uv[] = $oid;
            $pdo->prepare("UPDATE orders SET " . implode(',', $set) . " WHERE id=?")->execute($uv);
            $pdo->prepare("DELETE FROM order_items WHERE order_id=?")->execute([$oid]);
            try { $pdo->prepare("DELETE FROM order_payments WHERE order_id=?")->execute([$oid]); } catch (Throwable $e) { /* split-payment table not installed yet */ }
        } else {
            $pdo->prepare("INSERT INTO orders ($cols) VALUES ($ph)")->execute($vals);
            $oid = (int)$pdo->lastInsertId();
            $no = 'S' . date('ymd') . '-' . str_pad((string)$oid, 5, '0', STR_PAD_LEFT);   // one unique number for the whole life of the order (open > hold > paid)
            $pdo->prepare("UPDATE orders SET order_no=? WHERE id=?")->execute([$no, $oid]);
        }
        $ii = $pdo->prepare($hasMods ? "INSERT INTO order_items (order_id,product_id,name,price,cost,qty,total,mods) VALUES (?,?,?,?,?,?,?,?)" : "INSERT INTO order_items (order_id,product_id,name,price,cost,qty,total) VALUES (?,?,?,?,?,?,?)");
        $sd = $pdo->prepare("UPDATE products SET stock=stock-? WHERE id=? AND track_stock=1");
        foreach ($lines as [$p, $q, $lt, $mj]) {
            $ii->execute($hasMods ? [$oid, $p['id'], $p['name'], $p['price'], $p['cost'], $q, $lt, $mj] : [$oid, $p['id'], $p['name'], $p['price'], $p['cost'], $q, $lt]);
            if (!$hold) $sd->execute([$q, $p['id']]);
        }
        foreach ($payLines as [$pm, $pa]) $pdo->prepare("INSERT INTO order_payments (order_id,method,amount) VALUES (?,?,?)")->execute([$oid, $pm, $pa]);
        $pdo->commit();
        if ($mode === 'open' && !$ex) void_user_open('Replaced by a newer open order', $oid);   // a cashier keeps one open order only
        out(['id' => $oid, 'order_no' => $no, 'total' => $total, 'change' => $change]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail($e->getMessage());
    }
}
fail('Unknown action.', 404);
