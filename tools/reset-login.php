<?php
// ASAS POS sign-in doctor. Command line only (never runs from the browser).
//
//   php tools/reset-login.php                         show every account and why sign-in may fail
//   php tools/reset-login.php admin --pin=123456      set a 6-digit PIN for "admin"
//   php tools/reset-login.php admin --password=admin123 --pin=123456 [--role=admin|manager|cashier]
//                                                     (creates the account if it does not exist yet)
//   php tools/reset-login.php admin --password=admin123
//   php tools/reset-login.php --unlock                clear the "too many tries" lock
//
// XAMPP on Windows:  C:\xampp\php\php.exe tools\reset-login.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require_once __DIR__ . '/../app/bootstrap.php';
require_once APP_PATH . '/pin.php';
pin_ready();

$user = null; $pin = null; $pass = null; $role = null; $unlock = false;
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--unlock') $unlock = true;
    elseif (str_starts_with($a, '--pin=')) $pin = substr($a, 6);
    elseif (str_starts_with($a, '--password=')) $pass = substr($a, 11);
    elseif (str_starts_with($a, '--role=')) $role = substr($a, 7);
    elseif ($a[0] !== '-') $user = $a;
}
$lock = APP_PATH . '/../storage/logs/pin-lock.json';
$changed = false;

if ($user !== null && ($pin !== null || $pass !== null)) {
    $u = q1("SELECT * FROM users WHERE username=?", [$user]);
    if (!$u) {
        if ($pass === null) exit("No account named \"$user\". To create it, also pass --password=... (and optionally --pin=... --role=admin).\n");
        if (strlen($pass) < 6) exit("Password must be at least 6 characters.\n");
        $role = $role ?? ($user === 'admin' ? 'admin' : (in_array($user, ['manager', 'cashier'], true) ? $user : 'cashier'));
        if (!in_array($role, ['admin', 'manager', 'cashier'], true)) exit("Role must be admin, manager or cashier.\n");
        db()->prepare("INSERT INTO users (name,username,password,role,active) VALUES (?,?,?,?,1)")
            ->execute([ucfirst($user), $user, password_hash($pass, PASSWORD_DEFAULT), $role]);
        $u = q1("SELECT * FROM users WHERE username=?", [$user]);
        echo "Account \"$user\" created as $role.\n";
        $pass = null; // already stored
    }
    if ($pin !== null) {
        if (!preg_match('/^\d{6}$/', $pin)) exit("PIN must be exactly 6 digits.\n");
        if (pin_user($pin, (int)$u['id'])) exit("Another account already uses that PIN. Pick a different one.\n");
        db()->prepare("UPDATE users SET pin=? WHERE id=?")->execute([password_hash($pin, PASSWORD_DEFAULT), $u['id']]);
        echo "PIN set for $user.\n";
    }
    if ($pass !== null) {
        if (strlen($pass) < 6) exit("Password must be at least 6 characters.\n");
        db()->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
        echo "Password set for $user.\n";
    }
    db()->prepare("UPDATE users SET active=1 WHERE id=?")->execute([$u['id']]);
    $changed = true;
}
if ($unlock || $changed) { if (is_file($lock)) @unlink($lock); echo "Sign-in lock cleared.\n"; }

echo "\nAccounts\n--------\n";
$rows = qa("SELECT username, role, active, pin IS NOT NULL AS has_pin FROM users ORDER BY id");
foreach ($rows as $r) printf("%-14s %-8s %-9s %s\n", $r['username'], $r['role'], $r['active'] ? 'active' : 'DISABLED', $r['has_pin'] ? 'PIN set' : 'no PIN');
$anyPin = (bool)q1("SELECT id FROM users WHERE pin IS NOT NULL AND active=1 LIMIT 1");
echo "\nSign-in screen: " . ($anyPin
    ? "PIN keypad (an active account has a PIN). Password form: open login.php?password\n"
    : "username + password form (no active account has a PIN yet)\n");
echo "Database: " . (int)q1("SELECT COUNT(*) c FROM products")['c'] . " products, " . (int)q1("SELECT COUNT(*) c FROM settings")['c'] . " settings.\n";
echo is_file($lock) ? "Lock file present: run with --unlock if you are locked out.\n" : "No sign-in lock active.\n";
