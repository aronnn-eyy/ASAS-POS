<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_role(['admin']);
$pdo = db();
require_once APP_PATH . '/pin.php';
pin_ready();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? '', ['admin', 'manager', 'cashier'], true) ? $_POST['role'] : 'cashier';
        $act = isset($_POST['active']) ? 1 : 0;
        if ($name === '' || $un === '') throw new Exception('Name and username are required.');
        $pin = trim($_POST['pin'] ?? '');
        if ($pin !== '' && !preg_match('/^\d{6}$/', $pin)) throw new Exception('PIN must be exactly 6 digits.');
        if ($pin !== '' && pin_user($pin, $id)) throw new Exception('Choose a different PIN.');
        if ($id === user()['id']) { $role = 'admin'; $act = 1; }
        if ($id) {
            $pdo->prepare("UPDATE users SET name=?,username=?,role=?,active=? WHERE id=?")->execute([$name, $un, $role, $act, $id]);
            if ($pw !== '') { if (strlen($pw) < 6) throw new Exception('Password needs at least 6 characters.'); $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]); }
        } else {
            if (strlen($pw) < 6) throw new Exception('Password needs at least 6 characters.');
            $pdo->prepare("INSERT INTO users (name,username,password,role,active) VALUES (?,?,?,?,?)")->execute([$name, $un, password_hash($pw, PASSWORD_DEFAULT), $role, $act]);
        }
        if ($pin !== '') $pdo->prepare("UPDATE users SET pin=? WHERE username=?")->execute([password_hash($pin, PASSWORD_DEFAULT), $un]);
        flash('Staff account saved.');
    } catch (PDOException $e) { flash($e->getCode() == 23000 ? 'That username is taken.' : 'Database error.', 'err'); }
    catch (Exception $e) { flash($e->getMessage(), 'err'); }
    redirect('users.php');
}
$list = qa("SELECT id,name,username,role,active FROM users ORDER BY role,name");
$title = 'Staff'; $page = 'users';
require APP_PATH . '/views/header.php';
?>
<section class="panel"><div class="ph"><h2>Accounts</h2><button class="btn pri" data-new="mUser" data-title="Add staff"><?= icon('plus') ?> Add staff</button></div>
<div class="wrap-x"><table class="tbl stack"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $u): ?><tr>
  <td data-label="Name"><b><?= e($u['name']) ?></b></td><td data-label="Username"><?= e($u['username']) ?></td>
  <td data-label="Role"><span class="pill"><?= e(ucfirst($u['role'])) ?></span></td>
  <td data-label="Status"><span class="pill <?= $u['active'] ? 'ok' : 'bad' ?>"><?= $u['active'] ? 'Active' : 'Disabled' ?></span></td>
  <td class="acts-c"><div class="acts"><button class="btn sm" data-edit="<?= e(json_encode($u)) ?>" data-target="mUser" data-title="Edit staff"><?= icon('edit') ?> Edit</button></div></td>
</tr><?php endforeach; ?></tbody></table></div>
<p class="mut" style="margin-bottom:0">Admins manage everything. Managers handle products, reports and voids. Cashiers use the register and see their own orders.</p></section>
<div class="modal" id="mUser"><div class="sheet"><form method="post">
  <div class="sheet-h"><h2 data-title>Add staff</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="id">
  <div class="fg"><label class="wide">Full name<input class="in" name="name" required></label>
  <label>Username<input class="in" name="username" required autocomplete="off"></label>
  <label>Role<select class="in" name="role"><option value="cashier">Cashier</option><option value="manager">Manager</option><option value="admin">Admin</option></select></label>
  <label class="wide">Password <small>(leave blank to keep the current one)</small><input class="in" type="password" name="password" autocomplete="new-password"></label>
  <label class="wide">6-digit PIN <small>(leave blank to keep the current one)</small><input class="in" type="password" name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password"></label>
  <label class="chk"><input type="checkbox" name="active" data-default checked> Can sign in</label></div>
  <div class="sheet-f"><button type="button" class="btn" data-close>Cancel</button><button class="btn pri">Save</button></div>
</form></div></div>
<?php require APP_PATH . '/views/footer.php';
