<?php
// Transaction History: list, totals and CSV exports (loaded by public/api.php).
if (!defined('POS_APP')) { http_response_code(403); exit('Forbidden'); }

/* SELECT columns + JOIN for the order / payment / void times. Falls back to created_at if the columns could not be added. */
function history_time_sql(): array {
    $vr = void_reason_col() ? 'o.void_reason' : 'NULL void_reason';
    if (!history_cols())
        return ["o.created_at ordered_at, IF(o.status IN ('held','open'), NULL, o.created_at) paid_at, NULL voided_at, NULL voided_by_name, NULL void_reason", ''];
    return ["COALESCE(o.ordered_at, o.created_at) ordered_at, IF(o.status IN ('held','open'), NULL, COALESCE(o.paid_at, o.created_at)) paid_at, o.voided_at, vu.name voided_by_name, $vr",
            'LEFT JOIN users vu ON vu.id=o.voided_by'];
}

/* WHERE clause shared by the list, the totals and the exports. */
function history_where(): array {
    $filter = strtolower(trim((string)($_GET['filter'] ?? 'all')));
    $range  = (string)($_GET['range'] ?? 'all');
    $method = (string)($_GET['method'] ?? '');
    $w = '1=1'; $p = [];
    if ($filter === 'paid' || $filter === 'history') $w .= " AND o.status='paid'";
    elseif ($filter === 'held') $w .= " AND o.status='held'";
    elseif ($filter === 'open') $w .= " AND o.status='open'";
    elseif ($filter === 'active') $w .= " AND o.status IN ('held','open')";
    elseif ($filter === 'void') $w .= " AND o.status='void' AND EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id=o.id AND oi.qty>0)";   // voided with items
    elseif ($filter === 'void_empty') $w .= " AND o.status='void' AND NOT EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id=o.id AND oi.qty>0)";   // voided while empty (no items)
    elseif ($filter === 'empty') $w .= " AND o.status<>'void' AND (o.total<=0 OR NOT EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id=o.id AND oi.qty>0))";

    $valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d) ? (string)$d : '';
    $today = date('Y-m-d'); $from = ''; $to = '';
    if ($range === 'today') $from = $to = $today;
    elseif ($range === 'yesterday') $from = $to = date('Y-m-d', strtotime('-1 day'));
    elseif ($range === '7d') { $from = date('Y-m-d', strtotime('-6 days')); $to = $today; }
    elseif ($range === 'month') { $from = date('Y-m-01'); $to = $today; }
    elseif ($range === 'custom') { $from = $valid($_GET['from'] ?? ''); $to = $valid($_GET['to'] ?? ''); }
    // dates apply to the transaction date; unpaid (held) orders use the order date
    $day = history_cols() ? 'DATE(COALESCE(o.paid_at, o.ordered_at, o.created_at))' : 'DATE(o.created_at)';
    if ($from !== '') { $w .= " AND $day>=?"; $p[] = $from; }
    if ($to !== '')   { $w .= " AND $day<=?"; $p[] = $to; }

    if ($method === 'multi') $w .= " AND o.method='multi'";
    elseif (isset(pay_methods()[$method])) {   // includes split bills that used this payment type
        if (pay_lines_table()) { $w .= " AND (o.method=? OR EXISTS (SELECT 1 FROM order_payments op WHERE op.order_id=o.id AND op.method=?))"; array_push($p, $method, $method); }
        else { $w .= " AND o.method=?"; $p[] = $method; }
    }
    // order type (Dine In / Take Out / Delivery / GrabFood / Foodpanda): works with every status filter, including Hold
    $otype = (string)($_GET['otype'] ?? '');
    if ($otype !== '' && in_array($otype, order_types(), true)) { $w .= " AND o.order_type=?"; $p[] = $otype; }
    // search: order no., cashier, table, remarks, item name or exact amount
    $q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 60));
    if ($q !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $w .= " AND (o.order_no LIKE ? OR o.note LIKE ?"
            . " OR EXISTS (SELECT 1 FROM users su WHERE su.id=o.user_id AND su.name LIKE ?)"
            . " OR EXISTS (SELECT 1 FROM dining_tables st WHERE st.id=o.table_id AND st.name LIKE ?)"
            . " OR EXISTS (SELECT 1 FROM order_items si WHERE si.order_id=o.id AND si.name LIKE ?)";
        array_push($p, $like, $like, $like, $like, $like);
        $num = str_replace(',', '', ltrim($q, '₱'));
        if (is_numeric($num)) { $w .= " OR o.total=?"; $p[] = (float)$num; }
        $w .= ")";
    }
    if (!can_manage()) { $w .= " AND o.user_id=?"; $p[] = user()['id']; }   // cashiers see their own sales only
    return [$w, $p];
}

/* order id => [[method, amount received], ...] for split ("Multiple") payments */
function history_split_lines(array $ids): array {
    $out = [];
    if (!$ids || !pay_lines_table()) return $out;
    foreach (array_chunk($ids, 1000) as $c) {
        $in = implode(',', array_fill(0, count($c), '?'));
        foreach (qa("SELECT order_id, method, amount FROM order_payments WHERE order_id IN ($in) ORDER BY id", $c) as $r)
            $out[$r['order_id']][] = ['method' => $r['method'], 'amount' => (float)$r['amount']];
    }
    return $out;
}

/* Money actually kept per payment type for one paid order (change comes out of cash). */
function history_net_by_method(array $o, array $lines): array {
    if ($o['method'] !== 'multi') return [(string)$o['method'] => (float)$o['total']];
    $n = [];
    foreach ($lines as $l) $n[$l['method']] = ($n[$l['method']] ?? 0) + $l['amount'];
    if ((float)$o['change_amt'] > 0 && isset($n['cash'])) $n['cash'] -= (float)$o['change_amt'];
    return $n;
}

function history_list(): void {
    open_status();   // adds the 'open' status value on first use
    $lim = min(200, max(5, (int)($_GET['limit'] ?? 100)));
    [$timeSel, $timeJoin] = history_time_sql();
    [$w, $p] = history_where();
    $orders = qa("SELECT o.id,o.order_no,o.order_type,o.total,o.status,o.method,o.created_at,$timeSel,u.name cashier,t.name tbl,(SELECT COALESCE(SUM(qty),0) FROM order_items WHERE order_id=o.id) n
        FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN dining_tables t ON t.id=o.table_id $timeJoin WHERE $w ORDER BY COALESCE(" . (history_cols() ? 'o.paid_at, o.ordered_at, ' : '') . "o.created_at) DESC, o.id DESC LIMIT $lim", $p);
    $lines = history_split_lines(array_column(array_filter($orders, fn($o) => $o['method'] === 'multi'), 'id'));
    foreach ($orders as &$o) if ($o['method'] === 'multi') $o['payments'] = $lines[$o['id']] ?? [];
    unset($o);

    // totals cover every matching transaction, not only the rows shown
    $all = qa("SELECT o.id,o.status,o.method,o.total,o.change_amt FROM orders o WHERE $w", $p);
    $lines = history_split_lines(array_column(array_filter($all, fn($o) => $o['method'] === 'multi' && $o['status'] === 'paid'), 'id'));
    $sum = ['count' => count($all), 'paid_n' => 0, 'paid' => 0.0, 'void_n' => 0, 'void' => 0.0, 'held_n' => 0, 'held' => 0.0, 'open_n' => 0, 'open' => 0.0, 'methods' => []];
    foreach ($all as $o) {
        $k = $o['status']; $sum[$k . '_n']++; $sum[$k] += (float)$o['total'];
        if ($k !== 'paid') continue;
        foreach (history_net_by_method($o, $lines[$o['id']] ?? []) as $m => $amt) $sum['methods'][$m] = round(($sum['methods'][$m] ?? 0) + $amt, 2);
    }
    arsort($sum['methods']);
    out(['orders' => $orders, 'summary' => $sum]);
}

/* Reports shown on the Transaction History page (paid sales only; same date / payment / search filters as the list). */
function history_report(): void {
    $_GET['filter'] = 'paid';
    [$w, $p] = history_where();
    $day = history_cols() ? 'COALESCE(o.paid_at, o.ordered_at, o.created_at)' : 'o.created_at';
    $sum = q1("SELECT COUNT(*) n, COALESCE(SUM(o.subtotal),0) gross, COALESCE(SUM(o.discount),0) disc, COALESCE(SUM(o.tax),0) tax, COALESCE(SUM(o.total),0) net FROM orders o WHERE $w", $p);
    $all = qa("SELECT o.id,o.status,o.method,o.total,o.change_amt FROM orders o WHERE $w", $p);
    $lines = history_split_lines(array_column(array_filter($all, fn($o) => $o['method'] === 'multi'), 'id'));
    $pay = [];
    foreach ($all as $o) foreach (history_net_by_method($o, $lines[$o['id']] ?? []) as $m => $amt) $pay[$m] = round(($pay[$m] ?? 0) + $amt, 2);
    arsort($pay);
    $typ = qa("SELECT o.order_type t, COUNT(*) n, SUM(o.total) s FROM orders o WHERE $w GROUP BY o.order_type ORDER BY s DESC", $p);
    $top = qa("SELECT oi.name, SUM(oi.qty) q, SUM(oi.total) s FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE $w GROUP BY oi.name ORDER BY s DESC LIMIT 300", $p);
    $cat = qa("SELECT COALESCE(c.name,'Uncategorised') name, SUM(oi.qty) q, SUM(oi.total) s FROM order_items oi JOIN orders o ON o.id=oi.order_id LEFT JOIN products pr ON pr.id=oi.product_id LEFT JOIN categories c ON c.id=pr.category_id WHERE $w GROUP BY name ORDER BY s DESC LIMIT 50", $p);
    $hrs = qa("SELECT HOUR($day) h, COUNT(*) n, SUM(o.total) s FROM orders o WHERE $w GROUP BY HOUR($day) ORDER BY h", $p);
    $cash = qa("SELECT COALESCE(u.name,'-') name, COUNT(*) n, SUM(o.total) s FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE $w GROUP BY o.user_id, u.name ORDER BY s DESC LIMIT 50", $p);
    out(['report' => [
        'sum' => ['n' => (int)$sum['n'], 'gross' => (float)$sum['gross'], 'disc' => (float)$sum['disc'], 'tax' => (float)$sum['tax'], 'net' => (float)$sum['net']],
        'pay' => $pay, 'types' => $typ, 'top' => $top, 'cats' => $cat, 'hours' => $hrs, 'cashiers' => $cash,
    ]]);
}

/* A cell that starts with = + - @ would run as a formula in Excel: store typed text as text. */
function csv_text($v): string { $v = (string)$v; return $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v; }

function history_export(): void {
    if (!can_manage()) fail('Only an admin or manager can export.', 403);
    $items = ($_GET['what'] ?? '') === 'items';
    [$timeSel, $timeJoin] = history_time_sql();
    [$w, $p] = history_where();
    $orders = qa("SELECT o.*,$timeSel,u.name cashier,t.name tbl FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN dining_tables t ON t.id=o.table_id $timeJoin WHERE $w ORDER BY o.id", $p);
    $byOrder = [];
    foreach (array_chunk(array_column($orders, 'id'), 1000) as $c) {
        $in = implode(',', array_fill(0, count($c), '?'));
        foreach (qa("SELECT oi.*, ca.name category, pr.sku FROM order_items oi LEFT JOIN products pr ON pr.id=oi.product_id LEFT JOIN categories ca ON ca.id=pr.category_id WHERE oi.order_id IN ($in) ORDER BY oi.id", $c) as $r)
            $byOrder[$r['order_id']][] = $r;
    }
    $split = history_split_lines(array_column($orders, 'id'));
    $d = fn($v) => $v ? date('Y-m-d', strtotime($v)) : '';
    $h = fn($v) => $v ? date('H:i:s', strtotime($v)) : '';
    $n = fn($v) => number_format((float)$v, 2, '.', '');
    $status = ['paid' => 'Paid', 'held' => 'Held', 'open' => 'Open', 'void' => 'Void'];

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . ($items ? 'items' : 'transactions') . '_' . date('Ymd_His') . '.csv');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");   // lets Excel read ñ and other non-English letters correctly
    $put = fn(array $row) => fputcsv($f, $row, ',', '"', '');

    if ($items) {
        $put(['Order No', 'Status', 'Date Ordered', 'Time Ordered', 'Date Transacted', 'Time Transacted', 'Cashier', 'Order Type', 'SKU', 'Item', 'Category', 'Modifiers', 'Qty', 'Unit Price', 'Item Discount', 'Line Total', 'Unit Cost', 'Line Cost']);
        foreach ($orders as $o) foreach ($byOrder[$o['id']] ?? [] as $i)
            $put([$o['order_no'], $status[$o['status']] ?? $o['status'], $d($o['ordered_at']), $h($o['ordered_at']), $d($o['paid_at']), $h($o['paid_at']), csv_text($o['cashier']), type_label($o['order_type']),
                csv_text($i['sku']), csv_text($i['name']), csv_text($i['category'] ?? 'Uncategorised'), csv_text(implode(', ', mods_list($i['mods'] ?? ''))), (int)$i['qty'], $n($i['price']),
                $n(max(0, $i['price'] * $i['qty'] - $i['total'])), $n($i['total']), $n($i['cost']), $n($i['cost'] * $i['qty'])]);
        exit;
    }

    $tax = setting('tax_label', 'VAT');
    $methods = pay_methods();
    $put(array_merge(['Order No', 'Status', 'Date Ordered', 'Time Ordered', 'Date Transacted', 'Time Transacted', 'Cashier', 'Order Type', 'Table', 'Items Qty', 'Items',
        'Gross Sales', 'Item Discount', 'Bill Discount', 'Discount Type', 'Discount Customer', 'Discount ID No', "Vatable Sales", "$tax Amount", "$tax-Exempt Sales", "$tax Removed", 'Total',
        'Payment Method'], array_values($methods), ['Amount Tendered', 'Change', 'Date Voided', 'Time Voided', 'Voided By', 'Void Reason', 'Remarks', 'Cost', 'Gross Profit']));
    foreach ($orders as $o) {
        $rows = $byOrder[$o['id']] ?? [];
        $qty = 0; $itemD = 0.0; $cost = 0.0; $names = [];
        foreach ($rows as $i) { $qty += (int)$i['qty']; $itemD += max(0, round($i['price'] * $i['qty'] - $i['total'], 2)); $cost += $i['cost'] * $i['qty']; $names[] = $i['qty'] . 'x ' . $i['name']; }
        $code = (string)($o['disc_code'] ?? '');
        $exempt = $code !== '' && (float)$o['tax'] == 0.0 && !empty(disc_presets()[$code][2]);
        $people = json_decode((string)($o['disc_details'] ?? ''), true);
        $people = is_array($people) && $people ? $people : [['name' => $o['disc_name'] ?? '', 'id' => $o['disc_id'] ?? '']];
        $net = $o['status'] === 'paid' ? history_net_by_method($o, $split[$o['id']] ?? []) : [];
        $pm = '';
        if ($o['method']) $pm = $o['method'] === 'multi' ? implode(' + ', array_map(fn($l) => pay_label($l['method']), $split[$o['id']] ?? [])) : pay_label($o['method']);
        $row = [$o['order_no'], $status[$o['status']] ?? $o['status'], $d($o['ordered_at']), $h($o['ordered_at']), $d($o['paid_at']), $h($o['paid_at']), csv_text($o['cashier']), type_label($o['order_type']), csv_text($o['tbl']),
            $qty, csv_text(implode('; ', $names)), $n($o['subtotal']), $n($itemD), $n($o['discount'] - $itemD), $code !== '' ? (disc_presets()[$code][0] ?? $code) : '',
            csv_text(implode('; ', array_filter(array_column($people, 'name')))), csv_text(implode('; ', array_filter(array_column($people, 'id')))),
            $n($exempt ? 0 : $o['total'] - $o['tax']), $n($o['tax']), $n($exempt ? $o['subtotal'] - $itemD - ($o['vat_exempt'] ?? 0) : 0), $n($o['vat_exempt'] ?? 0), $n($o['total']), $pm];
        foreach (array_keys($methods) as $k) $row[] = $n($net[$k] ?? 0);
        // profit: sales without tax, less item cost (paid sales only)
        array_push($row, $n($o['paid']), $n($o['change_amt']), $d($o['voided_at']), $h($o['voided_at']), csv_text($o['voided_by_name']), csv_text($o['void_reason'] ?? ''), csv_text($o['note']), $n($cost), $o['status'] === 'paid' ? $n($o['total'] - $o['tax'] - $cost) : '0.00');
        $put($row);
    }
    exit;
}
