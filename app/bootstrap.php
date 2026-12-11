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
function type_label(string $t): string { return ['dine_in' => 'Dine-in', 'takeaway' => 'Takeaway', 'walkin' => 'Walk-in'][$t] ?? $t; }
/* Discount types: code => [label, default rate %, VAT-exempt?]. Rates/VAT flag can be changed in Settings > Discounts.
   Rate 0 means "cashier types the %". Senior, PWD and NAAC default to the statutory 20% + VAT exemption. */
function disc_presets(): array {
    $d = ['naac' => ['NAAC', 20, 1], 'pwd' => ['PWD', 20, 1], 'senior' => ['Senior', 20, 1], 'memc' => ['MEMC', 0, 0]];
    foreach ($d as $k => &$v) {
        $r = setting("disc_$k", ''); if ($r !== '') $v[1] = max(0, min(100, (float)$r));
        $x = setting("disc_{$k}_vx", ''); if ($x !== '') $v[2] = $x === '1' ? 1 : 0;
    }
    return $d;
}
/* Adds the discount columns to orders the first time they are needed. Returns false if the database user may not ALTER. */
function disc_cols(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try {
        if (!db()->query("SHOW COLUMNS FROM orders LIKE 'disc_code'")->fetch())
            db()->exec("ALTER TABLE orders ADD COLUMN disc_code VARCHAR(16) NULL, ADD COLUMN disc_id VARCHAR(60) NULL, ADD COLUMN disc_name VARCHAR(80) NULL, ADD COLUMN vat_exempt DECIMAL(12,2) NOT NULL DEFAULT 0");
        return $ok = true;
    } catch (Throwable $e) { return $ok = false; }
}
function cut(string $s, int $n): string { return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); }
