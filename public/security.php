<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_role(['admin']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['a'] ?? '';
    if ($a === 'repair') {
        $fx = guard_ensure_folders(); audit('guard_repair', count($fx) . ' item(s)');
        flash($fx ? 'Recreated: ' . implode(', ', $fx) : 'All folder guards were already in place.');
    } elseif ($a === 'clean') {
        $n = 0; foreach (storage_scan()['orphans'] as $f) { delete_stored_image($f); $n++; }
        flash($n ? "Removed $n unused photo(s)." : 'No unused photos to remove.');
    } elseif ($a === 'quarantine') {
        $n = 0; foreach (storage_scan()['suspicious'] as $f) if (quarantine_file($f)) $n++;
        flash($n ? "Moved $n suspicious file(s) to storage/quarantine." : 'Nothing to quarantine.');
    }
    redirect('security.php');
}

/* ---- environment checks ---- */
$checks = [];
$add = function (string $label, string $st, string $detail) use (&$checks) { $checks[] = [$label, $st, $detail]; };

$installer = is_file(PUBLIC_PATH . '/install.php');
$add('Installer', !$installer ? 'ok' : (is_file(INSTALL_LOCK) ? 'warn' : 'bad'),
     !$installer ? 'install.php has been removed.' : (is_file(INSTALL_LOCK) ? 'Locked, but still on disk. Delete public/install.php.' : 'Still active. Delete public/install.php.'));

$defaults = [];
foreach (['admin' => 'admin123', 'manager' => 'manager123', 'cashier' => 'cashier123'] as $un => $pw) {
    $u = q1("SELECT password FROM users WHERE username=? AND active=1", [$un]);
    if ($u && password_verify($pw, $u['password'])) $defaults[] = $un;
}
$add('Starter passwords', $defaults ? 'bad' : 'ok', $defaults ? 'Still unchanged for: ' . implode(', ', $defaults) . '. Change them under Staff.' : 'No starter passwords in use.');

$add('Encrypted connection', is_https() ? 'ok' : 'warn', is_https() ? 'This page was served over HTTPS.' : 'Plain HTTP. Fine on a closed local network; use HTTPS if the POS is reachable from the internet.');
$add('Error display', ini_get('display_errors') ? 'warn' : 'ok', ini_get('display_errors') ? 'PHP errors are shown on screen (debug mode).' : 'Errors go to storage/logs/php-errors.log, not the screen.');
$sc = session_get_cookie_params();
$add('Session cookie', $sc['httponly'] ? 'ok' : 'bad', 'HttpOnly' . ($sc['httponly'] ? ' on' : ' off') . ', SameSite=' . ($sc['samesite'] ?: 'none') . ', Secure ' . ($sc['secure'] ? 'on' : 'off (needs HTTPS)') . '. Idle sign-out after ' . round(((int)$CFG['session_idle']) / 3600, 1) . ' h.');
$add('Photo handling', extension_loaded('fileinfo') ? (extension_loaded('gd') ? 'ok' : 'warn') : 'bad',
     !extension_loaded('fileinfo') ? 'The fileinfo extension is missing; uploads will be refused.' : (extension_loaded('gd') ? 'Uploads are type-checked and re-encoded (metadata and hidden payloads stripped).' : 'GD is not enabled, so photos are validated but stored as uploaded. Enable extension=gd in php.ini.'));
if (DIRECTORY_SEPARATOR === '/') {
    $w = (fileperms(APP_PATH . '/config.php') & 0002) !== 0;
    $add('Config file permissions', $w ? 'bad' : 'ok', $w ? 'app/config.php is world-writable. Run chmod 640 app/config.php.' : 'Not world-writable.');
}
$rootNoPw = $CFG['db_user'] === 'root' && $CFG['db_pass'] === '';
$add('Database account', $rootNoPw ? 'warn' : 'ok', $rootNoPw ? 'Using root with no password (XAMPP default). OK locally; create a dedicated database user before going online.' : 'Dedicated credentials in use.');

/* ---- folder guards ---- */
$dirs = [];
foreach (guard_private_dirs() as $label => $dir) {
    $ok = is_dir($dir);
    $dirs[] = [$label . '/', $ok, $ok && is_file("$dir/.htaccess"), $ok && is_file("$dir/index.html"), $ok && (strpos($label, 'storage') === 0 ? is_writable($dir) : true)];
}
$pubAssets = is_file(PUBLIC_PATH . '/assets/.htaccess');

/* ---- storage ---- */
$st = storage_scan();
$log = audit_tail(40);

$viaPublic = strpos($_SERVER['REQUEST_URI'] ?? '', '/public/') !== false;
$pre = $viaPublic ? '../' : '';
$probes = [];
foreach (array_keys(guard_private_dirs()) as $l) $probes[] = [$pre . $l . '/probe.txt', 'file'];
$probes[] = [$pre . 'app/config.php', 'file'];
$probes[] = [$pre . 'database/schema.sql', 'file'];
$probes[] = ['assets/css/', 'listing'];

$title = 'Security'; $page = 'security';
require APP_PATH . '/views/header.php';
$pill = fn(string $s, string $t) => '<span class="pill ' . $s . '">' . e($t) . '</span>';
$tick = fn(bool $b) => $pill($b ? 'ok' : 'bad', $b ? 'Yes' : 'No');
?>
<div class="cols">
<section class="panel"><div class="ph"><h2>Checks</h2></div>
  <div class="wrap-x"><table class="tbl stack"><tbody>
  <?php foreach ($checks as [$l, $s, $d]): ?>
    <tr><td data-label="Check"><b><?= e($l) ?></b></td><td data-label="Status"><?= $pill($s, ['ok' => 'OK', 'warn' => 'Review', 'bad' => 'Fix'][$s]) ?></td><td data-label="Details"><small class="mut"><?= e($d) ?></small></td></tr>
  <?php endforeach; ?></tbody></table></div>
</section>

<section class="panel"><div class="ph"><h2>Folder guards</h2>
  <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="repair"><button class="btn sm"><?= icon('folder') ?> Repair folder guards</button></form></div>
  <div class="wrap-x"><table class="tbl stack"><thead><tr><th>Private folder</th><th>Exists</th><th>Deny-all rule</th><th>Blank index</th><th>Writable</th></tr></thead><tbody>
  <?php foreach ($dirs as [$n, $ex, $ht, $ix, $wr]): ?>
    <tr><td data-label="Folder"><code><?= e($n) ?></code></td><td data-label="Exists"><?= $tick($ex) ?></td><td data-label="Deny-all rule"><?= $tick($ht) ?></td><td data-label="Blank index"><?= $tick($ix) ?></td><td data-label="Writable"><?= $tick($wr) ?></td></tr>
  <?php endforeach; ?>
    <tr><td data-label="Folder"><code>public/assets/</code></td><td data-label="Exists"><?= $tick(is_dir(PUBLIC_PATH . '/assets')) ?></td><td data-label="Deny-all rule"><?= $pill($pubAssets ? 'ok' : 'bad', $pubAssets ? 'No scripts' : 'Missing') ?></td><td data-label="Blank index">&nbsp;</td><td data-label="Writable">&nbsp;</td></tr>
  </tbody></table></div>
</section>
</div>

<section class="panel" style="margin-top:16px"><div class="ph"><h2>Live exposure test</h2></div>
  <p class="mut">Your browser requests each private path the way an outsider would (no sign-in). Every line should say <b>Blocked</b>.</p>
  <div class="wrap-x" id="probes" data-targets="<?= e(json_encode($probes)) ?>"><table class="tbl"><tbody>
  <?php foreach ($probes as [$path, $kind]): ?>
    <tr data-path="<?= e($path) ?>" data-kind="<?= e($kind) ?>"><td><code><?= e($path) ?></code></td><td class="r"><span class="pill">Checking…</span></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <p class="mut" id="probeSummary"></p>
</section>

<div class="cols" style="margin-top:16px">
<section class="panel"><div class="ph"><h2>Photo storage</h2></div>
  <p class="mut"><b><?= (int)$st['images'] ?></b> photo(s), <?= e(number_format($st['bytes'] / 1048576, 2)) ?> MB in <code>storage/uploads/</code>.
  <?php if ($st['missing']): ?><br><?= (int)$st['missing'] ?> product(s) point to a photo that is no longer on disk.<?php endif; ?></p>
  <div class="acts">
    <form method="post" data-confirm="Delete <?= count($st['orphans']) ?> photo(s) no product uses?"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="clean"><button class="btn sm" <?= $st['orphans'] ? '' : 'disabled' ?>><?= icon('trash') ?> Remove <?= count($st['orphans']) ?> unused</button></form>
    <form method="post" data-confirm="Move <?= count($st['suspicious']) ?> suspicious file(s) out of uploads?"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="quarantine"><button class="btn sm danger" <?= $st['suspicious'] ? '' : 'disabled' ?>>Quarantine <?= count($st['suspicious']) ?> suspicious</button></form>
  </div>
  <?php if ($st['suspicious']): ?><p class="mut">Unexpected files: <?= e(implode(', ', array_slice($st['suspicious'], 0, 8))) ?><?= count($st['suspicious']) > 8 ? '…' : '' ?></p><?php endif; ?>
</section>

<section class="panel"><div class="ph"><h2>Recent security events</h2></div>
  <?php if (!$log): ?><p class="empty">Nothing logged yet.</p><?php else: ?>
  <div class="wrap-x"><table class="tbl"><thead><tr><th>When</th><th>Event</th><th>Detail</th></tr></thead><tbody>
  <?php foreach ($log as $line): $c = explode("\t", $line) + array_fill(0, 5, ''); $warn = in_array($c[3], ['login_failed', 'forbidden', 'upload_rejected', 'media_bad_name', 'quarantined', 'csrf_failed', 'session_expired', 'error'], true); ?>
    <tr><td><small><?= e(date('M j, g:i A', strtotime($c[0]) ?: 0)) ?></small></td><td><?= $pill($warn ? 'warn' : '', $c[3]) ?></td><td><small class="mut"><?= e($c[4]) ?> · <?= e($c[1]) ?> · <?= e($c[2]) ?></small></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
</div>
<?php $extraJs = '<script src="assets/js/security.js"></script>'; require APP_PATH . '/views/footer.php';
