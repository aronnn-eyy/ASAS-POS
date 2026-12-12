<?php
// One-time installer. It locks itself (storage/installed.lock) as soon as the install succeeds.
define('POS_APP', true);
require_once __DIR__ . '/../app/paths.php';
$CFG = require APP_PATH . '/config.php';
require_once APP_PATH . '/guard.php';
date_default_timezone_set($CFG['timezone']);
guard_boot($CFG);

$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$msg = ''; $ok = false; $already = false; $locked = is_file(INSTALL_LOCK);
$tok = $_SESSION['inst'] ??= bin2hex(random_bytes(16));

if ($locked) {
    http_response_code(403);
} else {
    try {
        $pdo = new PDO("mysql:host={$CFG['db_host']};port={$CFG['db_port']};charset=utf8mb4", $CFG['db_user'], $CFG['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $name = str_replace('`', '', $CFG['db_name']);
        $has = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=" . $pdo->quote($name) . " AND table_name='users'")->fetchColumn();
        if ($has) { $pdo->exec("USE `$name`"); $already = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() > 0; }
        if ($already) { @file_put_contents(INSTALL_LOCK, date('c') . " (existing install)\n"); audit('installer_locked', 'existing install detected'); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already) {
            if (!hash_equals($tok, (string)($_POST['t'] ?? ''))) throw new Exception('Session token expired. Reload the page and try again.');
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");
            foreach (preg_split('/;\s*[\r\n]+/', file_get_contents(DB_PATH . '/schema.sql')) as $sql) { if (trim($sql) !== '') $pdo->exec($sql); }
            $ins = $pdo->prepare("INSERT INTO users (name,username,password,role) VALUES (?,?,?,?)");
            foreach ([['Store Admin', 'admin', 'admin123', 'admin'], ['Floor Manager', 'manager', 'manager123', 'manager'], ['Cashier One', 'cashier', 'cashier123', 'cashier']] as [$n, $u, $p, $r])
                $ins->execute([$n, $u, password_hash($p, PASSWORD_DEFAULT), $r]);
            guard_ensure_folders();
            @file_put_contents(INSTALL_LOCK, date('c') . "\n");
            audit('installed', $name);
            $ok = true;
        }
    } catch (Throwable $e) { app_log($e, 'install'); $msg = $local ? $e->getMessage() : 'See storage/logs/security.log for details.'; }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install ASAS POS</title>
<link rel="icon" type="image/png" href="assets/img/mark-clear.png">
<link rel="stylesheet" href="assets/css/app.css"></head><body class="auth-page"><main class="auth one">
<div class="auth-card">
<img class="auth-logo" src="assets/img/logo-clear.png" alt="ASAS Development"><h1>Install ASAS POS</h1>
<?php if ($locked): ?>
  <div class="flash err">The installer is locked.</div><p class="mut">This site is already installed. Delete <code>public/install.php</code>. To reinstall on purpose, delete <code>storage/installed.lock</code> first.</p><a class="btn pri lg" href="login.php">Go to sign in</a>
<?php elseif ($msg): ?><div class="flash err">Could not connect or install: <?= htmlspecialchars($msg) ?><br>Make sure Apache and MySQL are running in XAMPP and check <code>app/config.php</code>.</div><?php endif; ?>
<?php if ($ok): ?>
  <div class="flash ok">Installed. Database <b><?= htmlspecialchars($CFG['db_name']) ?></b> is ready.</div>
  <p>Sign in with <code>admin / admin123</code>, <code>manager / manager123</code> or <code>cashier / cashier123</code>, then change the passwords under Staff.</p>
  <p class="mut">The installer is now locked. Delete <code>public/install.php</code> as well.</p><a class="btn pri lg" href="login.php">Go to sign in</a>
<?php elseif ($already): ?>
  <div class="flash ok">Already installed.</div><p class="mut">The installer is now locked. Delete <code>public/install.php</code>.</p><a class="btn pri lg" href="login.php">Go to sign in</a>
<?php elseif (!$msg && !$locked): ?>
  <p>This creates the <b><?= htmlspecialchars($CFG['db_name']) ?></b> database, tables, sample F&amp;B and retail products, and three starter accounts.</p>
  <form method="post"><input type="hidden" name="t" value="<?= htmlspecialchars($tok) ?>"><button class="btn pri lg">Create database</button></form>
<?php endif; ?>
</div><script src="assets/js/lockdown.js?v=20261212b"></script></main></body></html>
