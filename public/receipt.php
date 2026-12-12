<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$o = q1("SELECT o.*,u.name cashier,t.name tbl FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN dining_tables t ON t.id=o.table_id WHERE o.id=?", [$id]);
if (!$o) { http_response_code(404); exit('Order not found.'); }
$items = qa("SELECT * FROM order_items WHERE order_id=?", [$id]);
$m = pay_methods();
$incl = setting('tax_inclusive', '1') === '1';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt <?= e($o['order_no']) ?></title>
<style>
body{margin:0;background:#eef0f4;font:13px/1.4 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;color:#111}
.r{width:302px;max-width:100%;margin:12px auto;background:#fff;padding:18px 16px 22px}
.c{text-align:center}h1{font-size:17px;margin:0 0 2px}hr{border:0;border-top:1px dashed #888;margin:9px 0}
.row{display:flex;justify-content:space-between;gap:8px}.it{margin:3px 0}.it .row span:first-child{flex:1}.sm{color:#555;font-size:12px}
.g{font-size:16px;font-weight:700}.rp{text-align:center;font-weight:700;letter-spacing:.04em;border:2px dashed #111;padding:3px;margin:6px 0}.v{color:#b00;font-weight:700;text-align:center;border:2px solid #b00;padding:3px;margin:6px 0}
.pb{display:block;margin:0 auto 14px;padding:9px 22px;border:0;border-radius:8px;background:#0678d9;color:#fff;font:600 14px system-ui,sans-serif;cursor:pointer}
@media print{body{background:#fff}.r{margin:0;width:100%;padding:0}.pb{display:none}@page{margin:4mm}}
</style></head><body>
<div class="r">
  <div class="c"><h1><?= e(setting('store_name')) ?></h1><div class="sm"><?= e(setting('address')) ?><br><?= e(setting('phone')) ?></div></div><hr>
  <?php if ($o['status'] === 'void'): ?><div class="v">VOIDED</div><?php endif; ?>
  <?php $copy = max(0, (int)($o['print_count'] ?? 0) - 1); if ($copy > 0 && $o['status'] !== 'void'): ?><div class="rp">RE-PRINT (<?= $copy ?>)</div><?php endif; ?>
  <div class="row"><span>Order</span><span><?= e($o['order_no']) ?></span></div>
  <div class="row"><span>Date</span><span><?= e(date('M j, Y g:i A', strtotime($o['created_at']))) ?></span></div>
  <div class="row"><span>Cashier</span><span><?= e($o['cashier'] ?? '-') ?></span></div>
  <div class="row"><span>Type</span><span><?= e(type_label($o['order_type'])) ?><?= $o['tbl'] ? ' · ' . e($o['tbl']) : '' ?></span></div>
  <?php if ($o['note']): ?><div class="sm">Remarks: <?= e($o['note']) ?></div><?php endif; ?><hr>
  <?php foreach ($items as $i): ?>
    <div class="it"><div class="row"><span><?= e($i['name']) ?></span><span><?= money($i['total']) ?></span></div><div class="sm"><?= (int)$i['qty'] ?> × <?= money($i['price']) ?></div><?php $ml = mods_list($i['mods'] ?? ''); if ($ml): ?><div class="sm">» <?= e(implode(', ', $ml)) ?></div><?php endif; ?><?php $idd = round($i['price'] * $i['qty'] - $i['total'], 2); if ($idd > 0): ?><div class="sm">Item discount -<?= money($idd) ?></div><?php endif; ?></div>
  <?php endforeach; ?><hr>
  <div class="row"><span>Subtotal</span><span><?= money($o['subtotal']) ?></span></div>
  <?php $dp = disc_presets()[$o['disc_code'] ?? ''] ?? null; $dlabel = $dp ? $dp[0] : (($o['disc_code'] ?? '') === 'gov' ? 'Government' : (($o['disc_code'] ?? '') ?: ''));
  $itemD = 0; foreach ($items as $i) $itemD += max(0, round($i['price'] * $i['qty'] - $i['total'], 2)); $billD = round($o['discount'] - $itemD, 2); ?>
  <?php if ($itemD > 0): ?><div class="row"><span>Item discount</span><span>-<?= money($itemD) ?></span></div><?php endif; ?>
  <?php if ((float)($o['vat_exempt'] ?? 0) > 0): ?><div class="row"><span><?= e(setting('tax_label', 'Tax')) ?> exemption</span><span>-<?= money($o['vat_exempt']) ?></span></div><?php endif; ?>
  <?php if ($billD > 0): ?><div class="row"><span><?php $plainPct = $dlabel && preg_match('/%\s*off$/i', $dlabel); ?><?= $plainPct ? e(preg_replace('/\s*off$/i', '', $dlabel)) . ' Discount' : ($dlabel ? e($dlabel) . ' discount' : 'Discount') ?><?= (!$plainPct && $o['disc_type'] === 'pct') ? ' (' . (float)$o['disc_val'] . '%)' : '' ?></span><span>-<?= money($billD) ?></span></div><?php endif; ?>
  <?php if (!$incl): ?><div class="row"><span><?= e(setting('tax_label', 'Tax')) ?> (<?= e(setting('tax_rate')) ?>%)</span><span><?= money($o['tax']) ?></span></div><?php endif; ?>
  <div class="row g"><span>TOTAL</span><span><?= money($o['total']) ?></span></div>
  <?php if ($incl): ?><div class="row sm"><span><?= e(setting('tax_label', 'Tax')) ?> included (<?= e(setting('tax_rate')) ?>%)</span><span><?= money($o['tax']) ?></span></div><?php endif; ?>
  <?php if ($o['method']): ?><hr><?php if ($o['method'] === 'multi'): foreach (pay_lines((int)$o['id']) as $pl): ?><div class="row"><span><?= e(pay_label($pl['method'])) ?></span><span><?= money($pl['amount']) ?></span></div><?php endforeach; else: ?><div class="row"><span><?= e(pay_label($o['method'])) ?></span><span><?= money($o['paid']) ?></span></div><?php endif; ?>
  <?php if ($o['change_amt'] > 0): ?><div class="row"><span>Change</span><span><?= money($o['change_amt']) ?></span></div><?php endif; endif; ?>
  <?php if (!empty($o['disc_code']) && !empty($dp[3])): ?><hr><div class="sm"><b><?= e($dlabel) ?> discount</b><br><?php $people = json_decode((string)($o['disc_details'] ?? ''), true); if (is_array($people) && $people): foreach ($people as $idx => $person): ?><br><b>Person <?= (int)$idx + 1 ?></b><br>Name: <?= e($person['name'] ?? '') ?><br>ID No.: <?= e($person['id'] ?? '') ?><br>Address: <?= e($person['address'] ?? '') ?><br><?php endforeach; else: ?>Name: <?= e($o['disc_name'] ?? '') ?><br>ID No.: <?= e($o['disc_id'] ?? '') ?><br><?php endif; ?><br>Signature: ________________</div><?php endif; ?>
  <hr><div class="c sm"><?= nl2br(e(setting('receipt_footer'))) ?></div>
</div>
<button class="pb" id="pb">Print receipt</button>
<script nonce="<?= csp_nonce() ?>">document.getElementById('pb').addEventListener('click',()=>print());<?php if (isset($_GET['print'])): ?>addEventListener('load',()=>print());<?php endif; ?></script>
<script src="assets/js/lockdown.js?v=20261212b"></script></body></html>
