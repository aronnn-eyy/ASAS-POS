<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
$isAdmin = user()['role'] === 'admin';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['admin']);
    csrf_check(); $a = $_POST['a'] ?? '';
    if ($a === 'save') {
        $keys = ['store_name', 'address', 'phone', 'currency', 'tax_rate', 'tax_label', 'receipt_footer', 'low_stock', 'service_rate'];
        $vals = array_intersect_key($_POST, array_flip($keys));
        $vals['tax_rate'] = (string)max(0, min(100, (float)($vals['tax_rate'] ?? 0)));
        $vals['service_rate'] = (string)max(0, min(100, (float)($vals['service_rate'] ?? 0)));
        $vals['low_stock'] = (string)max(0, (int)($vals['low_stock'] ?? 5));
        $vals['tax_inclusive'] = ($_POST['tax_inclusive'] ?? '1') === '1' ? '1' : '0';
        $vals['mode'] = (($_POST['mode'] ?? '') === 'retail') ? 'retail' : 'qsr';
        $st = $pdo->prepare("INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)");
        foreach ($vals as $k => $v) $st->execute([$k, trim((string)$v)]);
        flash('Settings saved.');
    } elseif ($a === 'disc_save') {
        $st = $pdo->prepare("INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)");
        foreach (disc_presets() as $k => $p) {
            $st->execute(["disc_$k", (string)max(0, min(100, (float)($_POST["rate_$k"] ?? 0)))]);
            $st->execute(["disc_{$k}_vx", isset($_POST["vx_$k"]) ? '1' : '0']);
        }
        flash('Discount settings saved.');
    } elseif ($a === 'tbl_add' && trim($_POST['name'] ?? '') !== '') {
        $pdo->prepare("INSERT INTO dining_tables (name) VALUES (?)")->execute([trim($_POST['name'])]); flash('Table added.');
    } elseif ($a === 'tbl_del') {
        $pdo->prepare("DELETE FROM dining_tables WHERE id=?")->execute([(int)$_POST['id']]); flash('Table removed.');
    }
    redirect('settings.php');
}
$tables = qa("SELECT * FROM dining_tables ORDER BY id");
$s = settings();
$title = 'Settings'; $page = 'settings';
require APP_PATH . '/views/header.php';
?>
<section class="panel menu-panel"><div class="ph"><h2>Menu</h2></div>
<div class="menu-grid">
<?php foreach ($nav as [$href, $key, $label, $ic, $roles]): if ($key === 'settings' || !in_array($u['role'], $roles, true)) continue; ?>
  <a class="menu-btn<?= $key === 'pos' ? ' pri' : '' ?>" href="<?= $href ?>"><?= icon($ic) ?><span><?= e($label) ?></span></a>
<?php endforeach; ?>
  <a class="menu-btn out" href="logout.php"><?= icon('out') ?><span>Sign out</span></a>
</div></section>
<?php if ($isAdmin): ?>
<div class="cols">
<section class="panel"><div class="ph"><h2>Store</h2></div>
<form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="save">
<div class="fg">
  <label class="wide">Store name<input class="in" name="store_name" value="<?= e($s['store_name'] ?? '') ?>" required></label>
  <label class="wide">Address<input class="in" name="address" value="<?= e($s['address'] ?? '') ?>"></label>
  <label>Phone<input class="in" name="phone" value="<?= e($s['phone'] ?? '') ?>"></label>
  <label>Currency symbol<input class="in" name="currency" value="<?= e($s['currency'] ?? '₱') ?>" maxlength="4"></label>
  <label>Business type<select class="in" name="mode"><?php $curMode = ($s['mode'] ?? 'qsr') === 'retail' ? 'retail' : 'qsr'; foreach (['qsr' => 'Quick service (start screen: Dine In, Take Out, Delivery, Food Panda, Grab Food)', 'retail' => 'Retail only (walk-in, barcode)'] as $k => $v): ?><option value="<?= $k ?>" <?= $curMode === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  <label>Low-stock alert at<input class="in" type="number" min="0" name="low_stock" value="<?= e($s['low_stock'] ?? 5) ?>"></label>
  <label>Tax name<input class="in" name="tax_label" value="<?= e($s['tax_label'] ?? 'VAT') ?>"></label>
  <label>Tax rate (%)<input class="in" type="number" step="0.01" min="0" max="100" name="tax_rate" value="<?= e($s['tax_rate'] ?? 0) ?>"></label>
  <label>Service charge (%)<input class="in" type="number" step="0.01" min="0" max="100" name="service_rate" value="<?= e($s['service_rate'] ?? 0) ?>"></label>
  <label class="wide">Prices<select class="in" name="tax_inclusive"><option value="1" <?= ($s['tax_inclusive'] ?? '1') === '1' ? 'selected' : '' ?>>Include tax (tax is shown inside the total)</option><option value="0" <?= ($s['tax_inclusive'] ?? '1') === '0' ? 'selected' : '' ?>>Exclude tax (tax is added at checkout)</option></select></label>
  <label class="wide">Receipt footer<textarea class="in" name="receipt_footer" rows="2"><?= e($s['receipt_footer'] ?? '') ?></textarea></label>
</div>
<div class="sheet-f"><button class="btn pri">Save settings</button></div></form></section>
<section class="panel"><div class="ph"><h2>Dining tables</h2></div>
<form method="post" class="bar"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="tbl_add"><input class="in grow" name="name" placeholder="Table name, e.g. T7 or Patio 2" required><button class="btn pri">Add</button></form>
<?php foreach ($tables as $t): ?><div class="held-item"><b><?= e($t['name']) ?></b><form method="post" data-confirm="Remove this table?"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="tbl_del"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn sm danger"><?= icon('trash') ?></button></form></div><?php endforeach; ?>
<?php if (!$tables): ?><p class="empty">No tables yet. Dine-in orders will skip table selection.</p><?php endif; ?>
</section></div>
<section class="panel"><div class="ph"><h2>Discounts</h2></div>
<form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="disc_save">
<p class="mut" style="margin:0 0 12px">Cashiers pick one of these on the register. A rate above 0 is fixed; a rate of 0 lets the cashier type the percent. &quot;VAT-exempt&quot; takes the VAT out first and then applies the discount (the Senior, PWD and NAAC rule).</p>
<div class="wrap-x"><table class="tbl"><thead><tr><th>Type</th><th class="r">Rate (%)</th><th>VAT-exempt</th></tr></thead><tbody>
<?php foreach (disc_presets() as $k => $p): ?>
<tr><td><b><?= e($p[0]) ?></b></td><td class="r"><input class="in" style="max-width:110px;text-align:right" type="number" step="0.01" min="0" max="100" name="rate_<?= e($k) ?>" value="<?= e((float)$p[1]) ?>"></td><td><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="vx_<?= e($k) ?>" value="1" <?= $p[2] ? 'checked' : '' ?>> Remove VAT first</label></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="sheet-f"><button class="btn pri">Save discounts</button></div></form></section>
<section class="panel" id="pwaPanel"><div class="ph"><h2>App (PWA)</h2></div>
<p class="mut" style="margin:0 0 12px">Install ASAS POS as an app on this device. It opens full-screen with the ASAS logo as its icon and shortcuts (Register, Orders, Dashboard, Reports). These options apply to <b>this device only</b>.</p>
<div class="held-item"><b>Install status</b><span id="pwaInstalled">Checking&hellip;</span></div>
<div class="held-item"><b>Offline engine</b><span id="pwaSw">Checking&hellip;</span></div>
<div class="held-item"><b>Connection</b><span id="pwaNet">Checking&hellip;</span></div>
<div class="held-item"><b>Keep screen awake</b><button type="button" class="btn sm" id="pwaWake" aria-pressed="false">Off</button></div>
<div class="sheet-f">
  <button type="button" class="btn" id="pwaClear">Clear app cache</button>
  <button type="button" class="btn" id="pwaCheck">Check for updates</button>
  <button type="button" class="btn pri" id="pwaInstall" hidden>Install app</button>
</div>
<p class="mut" style="margin:12px 0 0;font-size:13px">Pages and sales are never stored on the device: the register always talks to the POS server, so prices, stock and sign-in stay current and secure. Installing needs HTTPS or <code>localhost</code>.</p>
</section>
<script src="assets/js/pwa-settings.js?v=pwa1"></script>
<?php endif; ?>
<?php require APP_PATH . '/views/footer.php';
