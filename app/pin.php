<?php
if (!defined('POS_APP')) { http_response_code(403); exit('Forbidden'); }

// Adds the PIN column to an existing database the first time it is needed.
function pin_ready(): void {
    if (!q1("SHOW COLUMNS FROM users LIKE 'pin'")) db()->exec("ALTER TABLE users ADD pin VARCHAR(255) NULL AFTER password");
}
// The active account that owns this PIN. PINs are unique, so no username is needed.
function pin_user(string $pin, int $skip = 0): array {
    if (!preg_match('/^\d{6}$/', $pin)) return [];
    foreach (qa("SELECT * FROM users WHERE pin IS NOT NULL AND active=1 AND id<>?", [$skip]) as $u) if (password_verify($pin, $u['pin'])) return $u;
    return [];
}
// 5 tries per 5 minutes per address. Returns false when locked.
function pin_attempt(bool $reset = false): bool {
    $f = fopen(__DIR__ . '/../storage/logs/pin-lock.json', 'c+');
    if (!$f || !flock($f, LOCK_EX)) return false;
    $all = json_decode((string)stream_get_contents($f), true) ?: [];
    $k = md5($_SERVER['REMOTE_ADDR'] ?? '');
    $hits = array_values(array_filter($all[$k] ?? [], fn($t) => $t > time() - 300));
    $ok = count($hits) < 5;
    if ($reset) unset($all[$k]); else { if ($ok) $hits[] = time(); $all[$k] = $hits; }
    ftruncate($f, 0); rewind($f); fwrite($f, json_encode($all)); fclose($f);
    return $ok;
}
