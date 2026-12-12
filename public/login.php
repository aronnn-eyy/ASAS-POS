<?php
require_once __DIR__ . '/../app/bootstrap.php';
if (user()) redirect('pos.php');
require_once APP_PATH . '/pin.php';
pin_ready();
$err = '';
// PIN only. The password form is kept for first-time setup and recovery: login.php?password
$mode = (isset($_GET['password']) || isset($_POST['username']) || !q1("SELECT id FROM users WHERE pin IS NOT NULL AND active=1 LIMIT 1")) ? 'pw' : 'pin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($mode === 'pin') {
        if (!pin_attempt()) $err = 'Too many tries. Wait 5 minutes and try again.';
        elseif ($u = pin_user((string)($_POST['pin'] ?? ''))) {
            pin_attempt(true);
            session_regenerate_id(true);
            audit('login_ok', $u['username'] . ' (pin)');
            $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role']];
            redirect('pos.php');
        } else { audit('login_failed', 'pin'); usleep(400000); $err = 'Wrong PIN.'; }
    } else {
    $u = q1("SELECT * FROM users WHERE username=? AND active=1", [trim($_POST['username'] ?? '')]);
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        audit('login_ok', $u['username']);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role']];
        redirect('pos.php');
    }
    audit('login_failed', trim($_POST['username'] ?? ''));
    usleep(400000);
    $err = 'Wrong username or password.';
    }
}
?><!doctype html><html lang="en" data-theme="light"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,minimum-scale=1,user-scalable=no">
<title>Sign in · <?= e($CFG['pos_name']) ?></title>
<link rel="icon" type="image/png" href="assets/img/mark-clear.png">
<meta name="theme-color" content="#f7f9ff">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="assets/img/icons/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="32x32" href="assets/img/icons/favicon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="assets/img/icons/favicon-16.png">
<meta name="application-name" content="ASAS POS">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="ASAS POS">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="format-detection" content="telephone=no">
<link rel="stylesheet" href="assets/css/app.css?v=sclear2-20261212">
</head><body class="pin-only">
<div class="clock-top">
  <div class="clock-card">
    <span id="clockDate"><?= date('l, M j, Y') ?></span>
    <time id="clockTime" data-tz="<?= e($CFG['timezone']) ?>" data-now="<?= (int)round(microtime(true) * 1000) ?>"><?= date('g:i:s A') ?></time>
  </div>
</div>
<?php
// Sample items for the sign-in stock board: [icon, name, category, sold, available]
$board = [
  ['☕','Iced Americano','Cold coffee · 16 oz',48,12],['☕','Caffe Latte','Hot coffee · 12 oz',41,19],['☕','Cappuccino','Hot coffee · 8 oz',36,24],
  ['🥤','Spanish Latte','Iced coffee · 16 oz',52,3],['🍯','Caramel Macchiato','Iced coffee · 16 oz',33,17],['🍵','Matcha Latte','Green tea · 12 oz',27,23],
  ['🥤','Mocha Frappe','Blended · 16 oz',39,0],['🍫','Hot Chocolate','Non-coffee · 12 oz',18,32],['🥐','Butter Croissant','Fresh baked · 1 pc',44,6],
  ['🧁','Blueberry Muffin','Fresh baked · 1 pc',29,21],['🥪','Chicken Sandwich','Grilled · with fries',22,18],['🍞','Banana Bread','Homemade · 1 slice',31,9],
  ['🍰','Cheesecake Slice','New York style · 1 slice',25,5],['🍪','Choc Chip Cookie','Chewy · 1 pc',58,42],
];
$rows = '';
foreach ($board as [$ico, $nm, $cat, $sold, $left]) {
  $tot = max(1, $sold + $left); $pct = (int)round($sold / $tot * 100);
  $st = $left === 0 ? 'out' : ($left <= 5 ? 'low' : 'ok');
  $lbl = $left === 0 ? 'Sold out' : ($left <= 5 ? 'Low stock' : 'In stock');
  $rows .= '<li class="sb-row ' . $st . '">'
    . '<span class="sb-name"><b>' . e($nm) . '</b><small>' . e($cat) . '</small></span>'
    . '<span class="sb-num">' . $sold . '</span>'
    . '<span class="sb-num sb-left">' . $left . '</span></li>';
}
?>
<aside class="stock-board" aria-hidden="true">
  <div class="sb-head">Item Stock</div>
  <div class="sb-win"><ul class="sb-track"><?= $rows . $rows ?></ul></div>
</aside>
<main>
  <div class="brand-name">
    <img class="bn-logo" src="assets/img/logo-clear.png" alt="ASAS Development">
    <span class="bn-main"><span class="bn-a">ASAS</span> <span class="bn-p">POS</span></span>
    <span class="bn-sub"><i></i><em>Point of Sale</em><i></i></span>
  </div>
  <section class="pin-card">
    <h1 class="sr">Sign in to <?= e($CFG['pos_name']) ?></h1>
    <p class="net-hint" id="netHint" role="status" hidden></p>
    <?php if ($err): ?><div class="flash err" role="alert"><?= e($err) ?></div><?php endif; ?>
<?php if ($mode === 'pin'): ?>
    <form method="post" id="pinForm">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="pin" id="pinValue">
      <p class="enter"><span aria-hidden="true">&gt;</span> ENTER YOUR PIN</p>
      <div class="pin-boxes" aria-live="polite"><i></i><i></i><i></i><i></i><i></i><i></i></div>
      <div class="pin-pad">
        <?php foreach ([1,2,3,4,5,6,7,8,9] as $n): ?><button type="button" data-k="<?= $n ?>"><?= $n ?></button><?php endforeach; ?>
        <button type="button" class="alt" data-k="show" aria-label="Show or hide PIN">
          <svg class="eye-off" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.9 17.9A10.5 10.5 0 0 1 12 19.5c-6 0-9.5-7.5-9.5-7.5a17.6 17.6 0 0 1 4.1-5.1M9.9 4.6A9.5 9.5 0 0 1 12 4.5c6 0 9.5 7.5 9.5 7.5a17.7 17.7 0 0 1-2.2 3.2M1 1l22 22M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
          <svg class="eye-on" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 12S5 4.5 12 4.5 22.5 12 22.5 12 19 19.5 12 19.5 1.5 12 1.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
        <button type="button" data-k="0">0</button>
        <button type="button" class="alt" data-k="del" aria-label="Delete">⌫</button>
      </div>
    </form>
<?php else: ?>
    <form method="post" class="auth-card">
      <p class="mut">Sign in with your password, then set a PIN under Staff.</p>
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <label>Username<input class="in" name="username" autocomplete="username" required autofocus></label>
      <label>Password<input class="in" type="password" name="password" autocomplete="current-password" required></label>
      <button class="btn pri lg">Sign in</button>
    </form>
<?php endif; ?>
    <p class="auth-note">Authorised staff only</p>
  </section>
</main>
<footer class="pos-foot">
  <span class="secure"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>Secure POS Access</span>
  <span class="store-name"><b><?= e(setting('store_name', '') ?: $CFG['pos_name']) ?></b><?php if (setting('address', '') !== ''): ?><small><?= e(setting('address')) ?></small><?php endif; ?></span>
  <span class="ver"><div class="net" id="netState" data-state="online" role="status" aria-live="polite"><i aria-hidden="true"></i><b>Online</b></div><span><span class="nm"><?= e($CFG['pos_name']) ?> · </span>v<?= e($CFG['pos_version']) ?></span></span>
</footer>
<script src="assets/js/nocopy.js"></script>
<script src="assets/js/lockdown.js?v=nozoom1"></script>
<script src="assets/js/stockboard.js"></script>
<script src="assets/js/status.js"></script>
<script src="assets/js/pwa.js?v=pwa1"></script>
<?php if ($mode === 'pin'): ?><script src="assets/js/pin.js"></script><?php endif; ?>
</body></html>
