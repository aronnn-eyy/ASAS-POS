<?php
// Application bootstrap: paths, security layer, session, database helpers.
define('POS_APP', true);
require_once __DIR__ . '/paths.php';

// This folder is private. If a web server ever executes a file from here directly, stop.
if (PHP_SAPI !== 'cli' && !empty($_SERVER['SCRIPT_FILENAME'])) {
    $self = str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME']));
    $here = str_replace('\\', '/', (string)realpath(APP_PATH)) . '/';
    if ($self !== '' && strncasecmp($self, $here, strlen($here)) === 0) { http_response_code(403); exit('Forbidden'); }
}

$CFG = require APP_PATH . '/config.php';
date_default_timezone_set($CFG['timezone']);
require_once APP_PATH . '/guard.php';
guard_boot($CFG);   // security headers, hardened session, idle timeout, folder guard self-check

function db(): PDO {
    static $pdo; global $CFG;
    if (!$pdo) {
        try {
            $pdo = new PDO("mysql:host={$CFG['db_host']};port={$CFG['db_port']};dbname={$CFG['db_name']};charset=utf8mb4",
                $CFG['db_user'], $CFG['db_pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            $pdo->exec("SET time_zone='" . date('P') . "'");
        } catch (PDOException $e) {
            app_log($e, 'db-connect');
            http_response_code(500);
            exit('<h2 style="font-family:sans-serif">Database not ready</h2><p style="font-family:sans-serif">Start MySQL in XAMPP, check <code>config.php</code>, then run <a href="install.php">install.php</a>.</p>');
        }
    }
    return $pdo;
}
function qa(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function q1(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetch() ?: []; }
function settings(): array { static $s; if ($s === null) { $s = []; foreach (db()->query("SELECT k,v FROM settings") as $r) $s[$r['k']] = $r['v'];
    // Sample store shows until the owner saves their own under Settings > Store
    global $CFG;
    if (in_array(trim($s['store_name'] ?? ''), ['', 'My Store'], true)) $s['store_name'] = $CFG['sample_store_name'] ?? 'ASAS Coffee Shop';
    if (in_array(trim($s['address'] ?? ''), ['', '123 Main Street, Quezon City'], true)) $s['address'] = $CFG['sample_store_address'] ?? 'Quezon City, Philippines';
  } return $s; }
function setting(string $k, $d = '') { return settings()[$k] ?? $d; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return setting('currency', '₱') . number_format((float)$n, 2); }
function icon(string $n): string { return '<svg class="i" aria-hidden="true"><use href="#i-' . $n . '"/></svg>'; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? '';
    if (!hash_equals(csrf(), (string)$t)) { audit('csrf_failed', $_SERVER['SCRIPT_NAME'] ?? ''); http_response_code(403); exit('Session token expired. Go back, reload the page and try again.'); }
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function redirect(string $u): void { header("Location: $u"); exit; }
function require_login(): void { if (!user()) redirect('login.php'); }
function require_role(array $roles): void { require_login(); if (!in_array(user()['role'], $roles, true)) { audit('forbidden', ($_SERVER['SCRIPT_NAME'] ?? '') . ' role=' . user()['role']); http_response_code(403); exit('You do not have access to this page.'); } }
function can_manage(): bool { return user() && in_array(user()['role'], ['admin', 'manager'], true); }
function flash(?string $m = null, string $t = 'ok') {
    if ($m !== null) { $_SESSION['flash'] = [$m, $t]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function order_types(): array { return ['dine_in', 'takeaway', 'walkin', 'delivery', 'foodpanda', 'grabfood']; }
function type_label(string $t): string { return ['dine_in' => 'Dine In', 'takeaway' => 'Take Out', 'walkin' => 'Walk-in', 'delivery' => 'Delivery', 'foodpanda' => 'Foodpanda', 'grabfood' => 'GrabFood'][$t] ?? $t; }
/* orders.order_type used to be ENUM('dine_in','takeaway','walkin'); widen it the first time Delivery / Foodpanda / GrabFood is needed. */
function order_type_cols(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try {
        $c = db()->query("SHOW COLUMNS FROM orders LIKE 'order_type'")->fetch();
        if ($c && stripos((string)($c['Type'] ?? ''), 'enum') === 0) db()->exec("ALTER TABLE orders MODIFY order_type VARCHAR(20) NOT NULL DEFAULT 'walkin'");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
/* Discount types: code => [label, default rate %, VAT-exempt?]. Rates/VAT flag can be changed in Settings > Discounts.
   Rate 0 means "cashier types the %". Senior, PWD and NAAC default to the statutory 20% + VAT exemption. */
function disc_presets(): array {
    /* [label, rate %, VAT-exempt (1/0), needs customer name + ID (1/0)] */
    $d = ['naac' => ['NAAC', 20, 1, 1], 'pwd' => ['PWD', 20, 1, 1], 'senior' => ['Senior', 20, 1, 1], 'memc' => ['MEMC', 0, 0, 1],
          'p10' => ['10% Off', 10, 0, 0], 'p15' => ['15% Off', 15, 0, 0], 'p20' => ['20% Off', 20, 0, 0]];
    foreach ($d as $k => &$v) {
        $r = setting("disc_$k", ''); if ($r !== '') $v[1] = max(0, min(100, (float)$r));
        $x = setting("disc_{$k}_vx", ''); if ($x !== '') $v[2] = $x === '1' ? 1 : 0;
    }
    unset($v);
    foreach (['p10', 'p15', 'p20'] as $k)   // plain percent discounts: the label follows the rate set in Settings
        $d[$k][0] = $d[$k][1] > 0 ? rtrim(rtrim(number_format($d[$k][1], 2, '.', ''), '0'), '.') . '% Off' : 'Custom % Off';
    return $d;
}
/* Payment methods offered on the register (key stored in orders.method => label shown). */
function pay_methods(): array {
    return ['cash' => 'Cash', 'card' => 'Card', 'ewallet' => 'E-wallet', 'gcash' => 'GCash', 'maya' => 'Maya',
            'foodpanda' => 'Foodpanda', 'grab' => 'GrabFood', 'atome' => 'Atome', 'bpi' => 'BPI', 'bdo' => 'BDO'];
}
/* Label for a stored orders.method / payment line ('multi' = settled with several payment types). */
function pay_label(?string $k): string {
    $m = pay_methods() + ['multi' => 'Multiple'];
    return $m[(string)$k] ?? ucfirst((string)$k);
}
/* Table holding the lines of a multiple payment. Created on first use (DDL commits, so call it before a transaction). */
function pay_lines_table(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS order_payments (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, method VARCHAR(20) NOT NULL, amount DECIMAL(12,2) NOT NULL, KEY (order_id))");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function pay_lines(int $orderId): array {
    try { return qa("SELECT method, amount FROM order_payments WHERE order_id=? ORDER BY id", [$orderId]); }
    catch (Throwable $e) { return []; }
}
/* orders.method used to be ENUM('cash','card','ewallet'); widen it the first time a new method is needed. */
function pay_method_cols(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try {
        $c = db()->query("SHOW COLUMNS FROM orders LIKE 'method'")->fetch();
        if ($c && stripos((string)($c['Type'] ?? ''), 'enum') === 0) db()->exec("ALTER TABLE orders MODIFY method VARCHAR(20) NULL");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
/* Adds the discount columns to orders the first time they are needed. Returns false if the database user may not ALTER. */
function disc_cols(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try {
        if (!db()->query("SHOW COLUMNS FROM orders LIKE 'disc_code'")->fetch())
            db()->exec("ALTER TABLE orders ADD COLUMN disc_code VARCHAR(16) NULL, ADD COLUMN disc_id VARCHAR(60) NULL, ADD COLUMN disc_name VARCHAR(80) NULL, ADD COLUMN vat_exempt DECIMAL(12,2) NOT NULL DEFAULT 0");
        if (!db()->query("SHOW COLUMNS FROM orders LIKE 'disc_details'")->fetch())
            db()->exec("ALTER TABLE orders ADD COLUMN disc_details LONGTEXT NULL");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
/* Transaction History times: when the order was taken, when it was paid, and who voided it and when.
   Added automatically; older sales are filled from created_at (their real order time was never stored). */
function history_cols(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try {
        if (!db()->query("SHOW COLUMNS FROM orders LIKE 'ordered_at'")->fetch()) {
            db()->exec("ALTER TABLE orders ADD COLUMN ordered_at DATETIME NULL, ADD COLUMN paid_at DATETIME NULL, ADD COLUMN voided_at DATETIME NULL, ADD COLUMN voided_by INT NULL");
            db()->exec("UPDATE orders SET ordered_at=created_at, paid_at=IF(status='held', NULL, created_at)");
        }
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function void_reason_col(): bool {   // orders.void_reason: why a transaction was voided, added automatically
    static $ok = null; if ($ok !== null) return $ok;
    try {
        if (!db()->query("SHOW COLUMNS FROM orders LIKE 'void_reason'")->fetch())
            db()->exec("ALTER TABLE orders ADD COLUMN void_reason VARCHAR(255) NULL");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function open_status(): bool {   // orders.status gets the 'open' value (an order being punched in the register), added automatically
    static $ok = null; if ($ok !== null) return $ok;
    try {
        $c = db()->query("SHOW COLUMNS FROM orders LIKE 'status'")->fetch();
        if ($c && stripos((string)($c['Type'] ?? ''), "'open'") === false)
            db()->exec("ALTER TABLE orders MODIFY COLUMN status ENUM('paid','held','void','open') NOT NULL DEFAULT 'paid'");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function print_cols(): bool {   // orders.print_count / last_printed_*: receipt print counter (RE-PRINT label), added automatically
    static $ok = null; if ($ok !== null) return $ok;
    try {
        if (!db()->query("SHOW COLUMNS FROM orders LIKE 'print_count'")->fetch())
            db()->exec("ALTER TABLE orders ADD COLUMN print_count INT NOT NULL DEFAULT 0, ADD COLUMN last_printed_at DATETIME NULL, ADD COLUMN last_printed_by INT NULL");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function cat_cols(): bool {   // categories.parent_id (sub-category -> main category), categories.main_label (heading over a main category's own items) and categories.for_product_id (main item that reveals a sub category), added automatically
    static $ok = null; if ($ok !== null) return $ok;
    try {
        if (!db()->query("SHOW COLUMNS FROM categories LIKE 'parent_id'")->fetch())
            db()->exec("ALTER TABLE categories ADD COLUMN parent_id INT NULL, ADD INDEX idx_cat_parent (parent_id)");
        if (!db()->query("SHOW COLUMNS FROM categories LIKE 'main_label'")->fetch())
            db()->exec("ALTER TABLE categories ADD COLUMN main_label VARCHAR(40) NULL");
        if (!db()->query("SHOW COLUMNS FROM categories LIKE 'for_product_id'")->fetch())   // sub category shown only while this main item is selected on the register
            db()->exec("ALTER TABLE categories ADD COLUMN for_product_id INT NULL");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function mods_col(): bool {   // order_items.mods: per-item modifier notes (JSON list), added automatically
    static $ok = null; if ($ok !== null) return $ok;
    try {
        if (!db()->query("SHOW COLUMNS FROM order_items LIKE 'mods'")->fetch())
            db()->exec("ALTER TABLE order_items ADD COLUMN mods TEXT NULL");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function mods_list($json): array {
    $a = json_decode((string)$json, true);
    return is_array($a) ? array_values(array_filter(array_map('strval', $a), fn($x) => $x !== '')) : [];
}
function cut(string $s, int $n): string { return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); }
