<?php
require_once dirname(__DIR__) . '/bootstrap.php';
require_login();
$u = user();
$nav = [
    ['index.php',    'dashboard', 'Dashboard', 'home',    ['admin', 'manager']],
    ['pos.php',      'pos',       'Register',  'cart',    ['admin', 'manager', 'cashier']],
    ['products.php', 'products',  'Products',  'box',     ['admin', 'manager']],
    ['orders.php',   'orders',    'Orders',    'file',    ['admin', 'manager', 'cashier']],
    ['reports.php',  'reports',   'Reports',   'chart',   ['admin', 'manager']],
    ['users.php',    'users',     'Staff',     'users',   ['admin']],
    ['settings.php', 'settings',  'Settings',  'cog',     ['admin']],
    ['security.php', 'security',  'Security',  'shield',  ['admin']],
];
$flash = flash();
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#23272e">
<title><?= e($title ?? 'ASAS POS') ?> · ASAS POS</title>
<link rel="icon" type="image/png" href="assets/img/mark-clear.png">
<link rel="stylesheet" href="assets/css/app.css?v=eod-20261214c">
<script nonce="<?= csp_nonce() ?>">document.documentElement.dataset.theme=localStorage.getItem('theme')||(matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light')</script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<?php
$sym = [
 'home'=>'<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
 'cart'=>'<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
 'box'=>'<path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
 'file'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>',
 'chart'=>'<path d="M18 20V10M12 20V4M6 20v-6"/>',
 'users'=>'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
 'cog'=>'<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
 'out'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
 'search'=>'<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
 'plus'=>'<path d="M12 5v14M5 12h14"/>',
 'trash'=>'<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>',
 'x'=>'<path d="M18 6 6 18M6 6l12 12"/>',
 'moon'=>'<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
 'print'=>'<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/>',
 'pause'=>'<path d="M6 4h4v16H6zM14 4h4v16h-4z"/>',
 'edit'=>'<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
 'check'=>'<path d="M20 6 9 17l-5-5"/>',
 'shield'=>'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
 'folder'=>'<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
 'headset'=>'<path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M21 16v2a4 4 0 0 1-4 4h-5"/>',
 'bag'=>'<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
];
foreach ($sym as $id => $p) echo "<symbol id=\"i-$id\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\">$p</symbol>";
?>
</defs></svg>
<div class="app">
<div class="main">
<header class="top">
  <div class="top-l">
    <?php $brandTag = in_array($page ?? '', ['pos', 'eod'], true) ? 'span' : 'a'; ?><<?= $brandTag ?> class="top-brand"<?= $brandTag === 'a' ? ' href="pos.php"' : '' ?> title="<?= e(setting('store_name', '') ?: 'ASAS POS') ?>"><img src="assets/img/mark-clear.png" alt="ASAS"><span class="tb-name"><span class="tb-a">ASAS</span> <span class="tb-p">POS</span></span></<?= $brandTag ?>>
    <?php if (in_array($page ?? '', ['pos', 'eod'], true)): ?>
    <?php if (($page ?? '') === 'eod'): ?>
    <a class="hbtn exit top-exit" href="pos.php" id="backPosBtn" title="Back to the register">
      <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span class="hb-t"><small>Leave report</small><b>Back to POS</b></span>
    </a>
    <?php else: ?>
    <button type="button" class="hbtn exit top-exit" id="exitBtn" title="Exit (sign out)">
      <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
      <span class="hb-t"><small>Sign out</small><b>Exit</b></span>
    </button>
    <?php endif; ?>
    <?php if (($page ?? '') === 'eod'): ?><h1 class="top-title"><?= e($title ?? '') ?></h1><?php endif; ?>
    <?php else: ?>
    <h1 class="top-title"><?= e($title ?? '') ?></h1>
    <?php endif; ?>
  </div>
  <div class="top-r">
    <?php if (!in_array($page ?? '', ['pos', 'eod'], true)): ?><a class="btn" href="pos.php"><?= icon('cart') ?> Register</a><?php endif; ?>
    <?php if (($page ?? '') === 'eod'): ?>
    <?php /* Same navbar as the register. Order Type and Transaction History cannot be used here, so they are disabled. */ ?>
    <button type="button" class="hbtn" disabled aria-disabled="true" title="Not available on the End of Day page">
      <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
      <span class="hb-t"><small>Order Type</small><b>Dine-in</b></span>
      <svg class="hb-c" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>
    <button type="button" class="hbtn hist" disabled aria-disabled="true" title="Not available on the End of Day page">
      <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
      <span class="hb-t"><small>Register</small><b>Take Order</b></span>
    </button>
    <button type="button" class="hbtn hist" disabled aria-disabled="true" title="Not available on the End of Day page">
      <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
      <span class="hb-t"><small>View</small><b>Transaction History</b></span>
    </button>
    <?php endif; ?>
    <?php if (($page ?? '') === 'pos'): ?>
    <div class="ot" id="otWrap">
      <button type="button" class="hbtn" id="otBtn" aria-haspopup="true" aria-expanded="false" title="Order Type">
        <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        <span class="hb-t"><small>Order Type</small><b id="otLabel">Dine-in</b></span>
        <svg class="hb-c" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
      </button>
      <div class="ot-menu" id="otMenu" hidden>
        <div class="ot-h">Order Type</div>
        <div class="ot-opts" id="otOpts"></div>
        <label class="ot-tbl" id="otTblWrap" hidden><span>Table</span><select id="otTable" class="in"></select></label>
      </div>
    </div>
    <button type="button" class="hbtn hist" id="takeBtn" title="Take Order (back to the register)" aria-pressed="true">
      <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
      <span class="hb-t"><small>Register</small><b>Take Order</b></span>
    </button>
    <button type="button" class="hbtn hist" id="histBtn" title="View Transaction History" aria-pressed="false">
      <svg class="hb-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
      <span class="hb-t"><small>View</small><b>Transaction History</b></span>
    </button>
    <?php endif; ?>
    <span class="who"><b><?= e($u['name']) ?></b><small><?= e(['admin'=>'Admin','manager'=>'Manager','cashier'=>'Cashier'][$u['role']] ?? ucfirst($u['role'])) ?> &middot; <span id="clock" class="clock"></span></small></span>
    <button type="button" class="icon-btn support-btn" id="supportBtn" title="Support Team" aria-label="Support Team"><?= icon('headset') ?></button>
  </div>
</header>
<main class="content">
<?php if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
