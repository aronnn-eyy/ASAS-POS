<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_role(['admin', 'manager']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['a'] ?? '';
    try {
        if ($a === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? ''); if ($name === '') throw new Exception('Product name is required.');
            $img = null;
            if (!empty($_FILES['image']['name'])) $img = store_product_image($_FILES['image'], (int)$CFG['upload_max']);
            $f = [$name, ($_POST['category_id'] ?? '') ?: null, trim($_POST['sku'] ?? '') ?: null, trim($_POST['barcode'] ?? '') ?: null,
                max(0, (float)$_POST['price']), max(0, (float)$_POST['cost']), (int)$_POST['stock'], isset($_POST['track_stock']) ? 1 : 0,
                trim($_POST['icon'] ?? '') ?: '🛒', isset($_POST['active']) ? 1 : 0];
            if ($id) {
                $pdo->prepare("UPDATE products SET name=?,category_id=?,sku=?,barcode=?,price=?,cost=?,stock=?,track_stock=?,icon=?,active=? WHERE id=?")->execute([...$f, $id]);
                if ($img) {
                    $old = q1("SELECT image FROM products WHERE id=?", [$id])['image'] ?? null;
                    $pdo->prepare("UPDATE products SET image=? WHERE id=?")->execute([$img, $id]);
                    delete_stored_image($old);   // don't leave the replaced photo behind
                }
            } else {
                $pdo->prepare("INSERT INTO products (name,category_id,sku,barcode,price,cost,stock,track_stock,icon,active,image) VALUES (?,?,?,?,?,?,?,?,?,?,?)")->execute([...$f, $img]);
            }
            flash('Product saved.');
        } elseif ($a === 'delete') {
            $pdo->prepare("UPDATE products SET active=0 WHERE id=?")->execute([(int)$_POST['id']]);
            flash('Product hidden from the register. Past sales keep their history.');
        } elseif ($a === 'cat_add' && trim($_POST['name'] ?? '') !== '') {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([trim($_POST['name'])]); flash('Category added.');
        } elseif ($a === 'cat_del') {
            $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([(int)$_POST['id']]); flash('Category removed. Its products are now uncategorised.');
        }
    } catch (PDOException $e) { flash($e->getCode() == 23000 ? 'That SKU is already used by another product.' : 'Database error. Details were saved to the private log.', 'err'); if ($e->getCode() != 23000) app_log($e, 'products'); }
    catch (Exception $e) { flash($e->getMessage(), 'err'); }
    redirect('products.php' . (!empty($_POST['back']) ? '?' . $_POST['back'] : ''));
}
$q = trim($_GET['q'] ?? ''); $c = (int)($_GET['c'] ?? 0); $show = $_GET['s'] ?? 'active';
$sql = "SELECT p.*,c.name cat FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=" . ($show === 'hidden' ? 0 : 1); $par = [];
if ($q !== '') { $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)"; $par = ["%$q%", "%$q%", "%$q%"]; }
if ($c) { $sql .= " AND p.category_id=?"; $par[] = $c; }
$list = qa($sql . " ORDER BY p.name LIMIT 500", $par);
$cats = qa("SELECT c.*,(SELECT COUNT(*) FROM products WHERE category_id=c.id AND active=1) n FROM categories c ORDER BY name");
$low = (int)setting('low_stock', 5);
$title = 'Products'; $page = 'products';
require APP_PATH . '/views/header.php';
?>
<section class="panel">
  <form class="bar" method="get">
    <label class="grow">Search<input class="in" name="q" value="<?= e($q) ?>" placeholder="Name, SKU or barcode"></label>
    <label>Category<select class="in" name="c"><option value="0">All</option><?php foreach ($cats as $k): ?><option value="<?= $k['id'] ?>" <?= $c == $k['id'] ? 'selected' : '' ?>><?= e($k['name']) ?></option><?php endforeach; ?></select></label>
    <label>Show<select class="in" name="s"><option value="active">Active</option><option value="hidden" <?= $show === 'hidden' ? 'selected' : '' ?>>Hidden</option></select></label>
    <button class="btn">Filter</button>
    <button type="button" class="btn pri" data-new="mProd" data-title="Add product"><?= icon('plus') ?> Add product</button>
    <button type="button" class="btn" data-open="mCats">Categories</button>
  </form>
  <?php if (!$list): ?><p class="empty">No products found. Add your first product to see it on the register.</p><?php else: ?>
  <div class="wrap-x"><table class="tbl stack"><thead><tr><th>Product</th><th>Category</th><th class="r">Price</th><th class="r">Cost</th><th class="r">Stock</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $p): $pj = $p; unset($pj['created_at']); ?>
    <tr>
      <td data-label="Product"><div class="pcell"><span class="thumb"><?= $p['image'] ? '<img src="' . e(image_url($p['image'])) . '" alt="">' : e($p['icon']) ?></span><span><?= e($p['name']) ?><small><?= e($p['sku'] ?: '') ?><?= $p['barcode'] ? ' · ' . e($p['barcode']) : '' ?></small></span></div></td>
      <td data-label="Category"><?= e($p['cat'] ?? '-') ?></td>
      <td data-label="Price" class="r num"><?= money($p['price']) ?></td>
      <td data-label="Cost" class="r num"><?= money($p['cost']) ?></td>
      <td data-label="Stock" class="r"><?php if (!$p['track_stock']): ?><span class="pill">Made to order</span><?php else: ?><span class="pill <?= $p['stock'] <= 0 ? 'bad' : ($p['stock'] <= $low ? 'warn' : 'ok') ?>"><?= (int)$p['stock'] ?></span><?php endif; ?></td>
      <td class="acts-c"><div class="acts">
        <button class="btn sm" data-edit="<?= e(json_encode($pj)) ?>" data-target="mProd" data-title="Edit product"><?= icon('edit') ?> Edit</button>
        <?php if ($p['active']): ?><form method="post" data-confirm="Hide this product from the register?"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['QUERY_STRING']) ?>"><button class="btn sm danger"><?= icon('trash') ?></button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>

<div class="modal" id="mProd"><div class="sheet wide"><form method="post" enctype="multipart/form-data">
  <div class="sheet-h"><h2 data-title>Add product</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="save"><input type="hidden" name="id"><input type="hidden" name="back" value="<?= e($_SERVER['QUERY_STRING']) ?>">
  <div class="fg">
    <label class="wide">Name<input class="in" name="name" required maxlength="120"></label>
    <label>Category<select class="in" name="category_id"><option value="">Uncategorised</option><?php foreach ($cats as $k): ?><option value="<?= $k['id'] ?>"><?= e($k['name']) ?></option><?php endforeach; ?></select></label>
    <label>Emoji icon<input class="in" name="icon" maxlength="8" placeholder="🛒"></label>
    <label>Price<input class="in" type="number" step="0.01" min="0" name="price" required inputmode="decimal"></label>
    <label>Cost<input class="in" type="number" step="0.01" min="0" name="cost" value="0" inputmode="decimal"></label>
    <label>SKU<input class="in" name="sku" maxlength="40"></label>
    <label>Barcode<input class="in" name="barcode" maxlength="60" inputmode="numeric"></label>
    <label>Stock on hand<input class="in" type="number" min="0" name="stock" value="0" inputmode="numeric"></label>
    <label>Photo (optional)<input class="in" type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
    <label class="chk"><input type="checkbox" name="track_stock" data-default checked> Track stock (turn off for made-to-order dishes)</label>
    <label class="chk"><input type="checkbox" name="active" data-default checked> Show on register</label>
  </div>
  <div class="sheet-f"><button type="button" class="btn" data-close>Cancel</button><button class="btn pri">Save product</button></div>
</form></div></div>

<div class="modal" id="mCats"><div class="sheet">
  <div class="sheet-h"><h2>Categories</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <form method="post" class="bar"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="cat_add"><input class="in grow" name="name" placeholder="New category name" required><button class="btn pri">Add</button></form>
  <?php foreach ($cats as $k): ?><div class="held-item"><span><b><?= e($k['name']) ?></b> <small class="mut"><?= (int)$k['n'] ?> products</small></span>
    <form method="post" data-confirm="Delete this category? Its products stay but become uncategorised."><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="cat_del"><input type="hidden" name="id" value="<?= $k['id'] ?>"><button class="btn sm danger"><?= icon('trash') ?></button></form></div><?php endforeach; ?>
</div></div>
<?php require APP_PATH . '/views/footer.php';
