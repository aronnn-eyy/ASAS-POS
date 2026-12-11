<?php
// Security layer: folder guards, hardened sessions, security headers,
// safe file serving/uploading, and a private audit log.
if (!defined('POS_APP')) { http_response_code(403); exit('Forbidden'); }

/* ------------------------------------------------------------------ *
 *  Folder guards
 * ------------------------------------------------------------------ */

const GUARD_HTACCESS = "# Private folder: nothing in here may be requested from the browser.\n"
    . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
    . "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";

/** Folders that must never be reachable over HTTP. Each gets a deny-all .htaccess, a blank index.html and a probe file. */
function guard_private_dirs(): array {
    return [
        'app'        => APP_PATH,
        'database'   => DB_PATH,
        'storage'    => STORAGE_PATH,
        'storage/uploads'    => UPLOAD_PATH,
        'storage/logs'       => LOG_PATH,
        'storage/quarantine' => QUARANTINE_PATH,
    ];
}

/** Public folders: listing must be off and scripts must not run from assets. */
function guard_public_dirs(): array {
    return [
        'public'        => PUBLIC_PATH,
        'public/assets' => PUBLIC_PATH . '/assets',
    ];
}

/**
 * Make sure every private folder exists and carries its guard files.
 * Safe to run repeatedly. Returns a list of what had to be (re)created.
 */
function guard_ensure_folders(): array {
    $fixed = [];
    foreach (guard_private_dirs() as $label => $dir) {
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) { $fixed[] = "$label/ could not be created"; continue; }
        if (!is_file("$dir/.htaccess") && @file_put_contents("$dir/.htaccess", GUARD_HTACCESS) !== false) $fixed[] = "$label/.htaccess";
        if (!is_file("$dir/index.html") && @file_put_contents("$dir/index.html", '') !== false)       $fixed[] = "$label/index.html";
        // Sentinel the Security page requests from the browser: it must come back 403/404, never 200.
        if (!is_file("$dir/probe.txt")  && @file_put_contents("$dir/probe.txt", "private-folder-probe\n") !== false) $fixed[] = "$label/probe.txt";
    }
    $assets = PUBLIC_PATH . '/assets';
    foreach ([$assets, "$assets/css", "$assets/js", "$assets/img"] as $d) {
        if (is_dir($d) && !is_file("$d/index.html") && @file_put_contents("$d/index.html", '') !== false) $fixed[] = str_replace(ROOT_PATH . '/', '', $d) . '/index.html';
    }
    if (is_dir($assets) && !is_file("$assets/.htaccess")) {
        $deny = "# Static files only: never execute or serve scripts from here.\n"
              . "Options -Indexes\nDirectoryIndex index.html\n"
              . "<FilesMatch \"\\.(php[0-9]?|phtml|phar|pl|py|cgi|sh|asp|aspx|jsp)$\">\n"
              . "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n"
              . "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n"
              . "</FilesMatch>\n";
        if (@file_put_contents("$assets/.htaccess", $deny) !== false) $fixed[] = 'public/assets/.htaccess';
    }
    return $fixed;
}

/* ------------------------------------------------------------------ *
 *  Paths and file names
 * ------------------------------------------------------------------ */

/** Resolve $rel inside $base. Returns the real path, or null if it escapes $base (../, symlinks, NUL bytes) or does not exist. */
function safe_path(string $base, string $rel): ?string {
    $root = realpath($base);
    if ($root === false || $rel === '' || strpos($rel, "\0") !== false) return null;
    $full = realpath($root . DIRECTORY_SEPARATOR . $rel);
    if ($full === false) return null;
    $prefix = rtrim($root, '/\\') . DIRECTORY_SEPARATOR;
    return strncmp($full, $prefix, strlen($prefix)) === 0 ? $full : null;
}

/** The only file names the app ever creates in storage/uploads. */
function is_stored_image_name(string $n): bool {
    return (bool)preg_match('/^[a-f0-9]{16,48}\.(jpg|png|webp)$/', $n);
}

function image_url(?string $name): string {
    return ($name && is_stored_image_name($name)) ? 'media.php?f=' . rawurlencode($name) : '';
}

/* ------------------------------------------------------------------ *
 *  Uploads
 * ------------------------------------------------------------------ */

/**
 * Validate and store a product photo. Returns the stored file name.
 * The image is decoded and re-encoded with GD when available, which strips
 * EXIF/metadata and any code hidden after the image data.
 */
function store_product_image(array $f, int $maxBytes): string {
    $bad = 'Image must be a JPG, PNG or WebP under ' . round($maxBytes / 1048576, 1) . ' MB.';
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err !== UPLOAD_ERR_OK) {
        throw new Exception(in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? $bad
            : ($err === UPLOAD_ERR_PARTIAL ? 'The upload was interrupted. Please try again.' : 'The image could not be uploaded.'));
    }
    $tmp = (string)($f['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) throw new Exception('Invalid upload.');
    $size = @filesize($tmp);
    if ($size === false || $size < 1 || $size > $maxBytes) throw new Exception($bad);

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    $info = @getimagesize($tmp);
    $kind = $info ? ([IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null) : null;
    if (!$ext || !$kind || $kind !== $ext) { audit('upload_rejected', "mime=$mime"); throw new Exception($bad); }
    [$w, $h] = $info;
    if ($w < 1 || $h < 1 || $w * $h > 16000000) throw new Exception('That image has too many pixels. Please use one under 16 megapixels.');

    if (!is_dir(UPLOAD_PATH) && !@mkdir(UPLOAD_PATH, 0750, true)) throw new Exception('The uploads folder is missing and could not be created.');
    if (!is_writable(UPLOAD_PATH)) throw new Exception('The uploads folder is not writable. Check folder permissions on storage/uploads.');

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = UPLOAD_PATH . '/' . $name;
    $done = false;

    if (extension_loaded('gd')) {
        $src = match ($ext) {
            'jpg'  => @imagecreatefromjpeg($tmp),
            'png'  => @imagecreatefrompng($tmp),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        };
        if ($src) {
            if ($ext === 'jpg' && function_exists('exif_read_data')) {          // keep phone photos upright after re-encoding
                $o = (int)(@exif_read_data($tmp)['Orientation'] ?? 1);
                $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
                if ($deg && ($r = imagerotate($src, $deg, 0))) { imagedestroy($src); $src = $r; $w = imagesx($src); $h = imagesy($src); }
            }
            $max = 1600;
            if ($w > $max || $h > $max) {
                $r = min($max / $w, $max / $h); $nw = max(1, (int)round($w * $r)); $nh = max(1, (int)round($h * $r));
                $dst = imagecreatetruecolor($nw, $nh);
                if ($ext !== 'jpg') { imagealphablending($dst, false); imagesavealpha($dst, true); imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127)); }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($src); $src = $dst;
            } elseif ($ext !== 'jpg') { imagealphablending($src, false); imagesavealpha($src, true); }
            $done = match ($ext) {
                'jpg'  => @imagejpeg($src, $dest, 88),
                'png'  => @imagepng($src, $dest, 6),
                'webp' => function_exists('imagewebp') && @imagewebp($src, $dest, 85),
            };
            imagedestroy($src);
            if (!$done && is_file($dest)) @unlink($dest);
        }
    }
    if (!$done && !@move_uploaded_file($tmp, $dest)) throw new Exception('The image could not be saved.');
    @chmod($dest, 0640);
    audit('upload_ok', $name);
    return $name;
}

function delete_stored_image(?string $name): void {
    if (!$name || !is_stored_image_name($name)) return;
    $p = safe_path(UPLOAD_PATH, $name);
    if ($p && is_file($p) && @unlink($p)) audit('upload_deleted', $name);
}

/** Inspect storage/uploads. Orphans = valid images no product points to (and older than 10 min). Suspicious = anything else. */
function storage_scan(): array {
    $used = array_flip(array_column(qa("SELECT image FROM products WHERE image IS NOT NULL AND image<>''"), 'image'));
    $res = ['images' => 0, 'bytes' => 0, 'orphans' => [], 'suspicious' => [], 'missing' => 0];
    $skip = ['.htaccess' => 1, 'index.html' => 1, 'probe.txt' => 1];
    $fi = new finfo(FILEINFO_MIME_TYPE);
    foreach (@scandir(UPLOAD_PATH) ?: [] as $n) {
        if ($n === '.' || $n === '..' || isset($skip[$n])) continue;
        $p = UPLOAD_PATH . '/' . $n;
        if (is_link($p) || is_dir($p) || !is_stored_image_name($n) || !in_array($fi->file($p), ['image/jpeg', 'image/png', 'image/webp'], true)) { $res['suspicious'][] = $n; continue; }
        $res['images']++; $res['bytes'] += (int)filesize($p);
        if (!isset($used[$n]) && filemtime($p) < time() - 600) $res['orphans'][] = $n;
    }
    foreach ($used as $n => $_) if (!is_file(UPLOAD_PATH . '/' . $n)) $res['missing']++;
    return $res;
}

/** Move a suspicious file out of uploads into storage/quarantine under a neutral name. */
function quarantine_file(string $name): bool {
    $p = safe_path(UPLOAD_PATH, $name);
    if (!$p || $name === '.htaccess' || $name === 'index.html' || $name === 'probe.txt') return false;
    if (!is_dir(QUARANTINE_PATH) && !@mkdir(QUARANTINE_PATH, 0750, true)) return false;
    $to = QUARANTINE_PATH . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.quarantined';
    $ok = @rename($p, $to);
    if ($ok) audit('quarantined', $name);
    return $ok;
}

/* ------------------------------------------------------------------ *
 *  Audit log (storage/logs/security.log)
 * ------------------------------------------------------------------ */

function audit(string $event, string $detail = ''): void {
    $u = $_SESSION['user']['id'] ?? '-';
    $clean = static fn(string $s, int $n): string => substr(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s), 0, $n);
    $line = date('c') . "\t" . ($_SERVER['REMOTE_ADDR'] ?? '-') . "\tuser=$u\t" . $clean($event, 40) . "\t" . $clean($detail, 200) . "\n";
    $f = LOG_PATH . '/security.log';
    if (!is_dir(LOG_PATH)) @mkdir(LOG_PATH, 0750, true);
    if (@filesize($f) > 1048576) @rename($f, $f . '.1');                     // simple rotation at 1 MB
    @file_put_contents($f, $line, FILE_APPEND | LOCK_EX);
}

function audit_tail(int $n = 40): array {
    $f = LOG_PATH . '/security.log';
    if (!is_file($f)) return [];
    $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_reverse(array_slice($lines, -$n));
}

/** Log a server-side problem privately instead of showing it to the visitor. */
function app_log(Throwable $e, string $where = ''): void { audit('error', trim($where . ' ' . get_class($e) . ': ' . $e->getMessage())); }

/* ------------------------------------------------------------------ *
 *  Request hardening: transport, headers, session
 * ------------------------------------------------------------------ */

function is_https(): bool {
    global $CFG;
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    if (($_SERVER['SERVER_PORT'] ?? '') == 443) return true;
    return !empty($CFG['trust_proxy']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Per-request nonce so only our own inline <script> tags run. */
function csp_nonce(): string { static $n; return $n ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='); }

function guard_boot(array $cfg): void {
    // Errors go to storage/logs/php-errors.log, never to the visitor (unless debug is on).
    ini_set('display_errors', !empty($cfg['debug']) ? '1' : '0');
    ini_set('log_errors', '1');
    if (is_dir(LOG_PATH) || @mkdir(LOG_PATH, 0750, true)) ini_set('error_log', LOG_PATH . '/php-errors.log');

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cache-Control: no-store');                                   // signed-in pages must not be reusable after sign-out
        if (is_https()) header('Strict-Transport-Security: max-age=31536000');
        if ($cfg['csp'] ?? true) {
            header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . csp_nonce() . "'; style-src 'self' 'unsafe-inline'; "
                . "img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-src 'self'; frame-ancestors 'self'; "
                . "object-src 'none'; base-uri 'self'; form-action 'self'");
        }
    }

    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        session_name('apos');
        session_start();
    }

    // Idle timeout: a till left unattended signs itself out.
    $idle = (int)($cfg['session_idle'] ?? 28800);
    if (isset($_SESSION['user']) && $idle > 0 && time() - (int)($_SESSION['_seen'] ?? time()) > $idle) {
        audit('session_expired', 'idle');
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['_seen'] = time();

    // Re-check folder guards at most once an hour per session.
    if (PHP_SAPI !== 'cli' && (int)($_SESSION['_guard'] ?? 0) < time() - 3600) {
        if (guard_ensure_folders()) audit('guard_repaired', 'folder guard files were recreated');
        $_SESSION['_guard'] = time();
    }
}
