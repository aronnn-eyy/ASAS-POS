<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_role(['admin', 'manager']);
$pdo = db();
cat_cols();
function link_item(int $parent, $pid): ?int {   // the main item that reveals a sub category: must be an active item of that main category
    $pid = (int)$pid; if (!$parent || !$pid) return null;
    return q1("SELECT id FROM products WHERE id=? AND category_id=? AND active=1", [$pid, $parent]) ? $pid : null;
}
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
            $parent = (int)($_POST['parent_id'] ?? 0);
            if ($parent && !q1("SELECT id FROM categories WHERE id=? AND parent_id IS NULL", [$parent])) throw new Exception('Pick a main category as the parent. A sub category cannot have its own sub categories.');
            $pdo->prepare("INSERT INTO categories (name,parent_id,for_product_id) VALUES (?,?,?)")->execute([cut(trim($_POST['name']), 60), $parent ?: null, $parent ? link_item($parent, $_POST['for_product_id'] ?? 0) : null]);
            flash($parent ? 'Sub category added.' : 'Main category added.');
        } elseif ($a === 'cat_save') {
            $id = (int)($_POST['id'] ?? 0); $name = cut(trim($_POST['name'] ?? ''), 60);
            if (!$id || $name === '') throw new Exception('Category name is required.');
            $me = q1("SELECT id,parent_id FROM categories WHERE id=?", [$id]); if (!$me) throw new Exception('Category not found.');
            $label = cut(trim($_POST['main_label'] ?? ''), 40);
            if (($me['parent_id'] ?? null) === null) $pdo->prepare("UPDATE categories SET name=?, main_label=? WHERE id=?")->execute([$name, $label !== '' ? $label : null, $id]);
            else $pdo->prepare("UPDATE categories SET name=?, for_product_id=? WHERE id=?")->execute([$name, link_item((int)$me['parent_id'], $_POST['for_product_id'] ?? 0), $id]);
            flash('Category saved.');
        } elseif ($a === 'cat_del') {
            $id = (int)$_POST['id'];
            $kids = (int)(q1("SELECT COUNT(*) n FROM categories WHERE parent_id=?", [$id])['n'] ?? 0);
            $pdo->prepare("UPDATE categories SET parent_id=NULL WHERE parent_id=?")->execute([$id]);   // its sub categories are kept, as main categories
            $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
            flash('Category removed. Its products are now uncategorised.' . ($kids ? ' Its ' . $kids . ' sub categor' . ($kids === 1 ? 'y' : 'ies') . ' became main categories.' : ''));
        }
    } catch (PDOException $e) { flash($e->getCode() == 23000 ? 'That SKU is already used by another product.' : 'Database error. Details were saved to the private log.', 'err'); if ($e->getCode() != 23000) app_log($e, 'products'); }
    catch (Exception $e) { flash($e->getMessage(), 'err'); }
    redirect('products.php' . (!empty($_POST['back']) ? '?' . $_POST['back'] : ''));
}
$q = trim($_GET['q'] ?? ''); $c = (int)($_GET['c'] ?? 0); $show = $_GET['s'] ?? 'active';
$sql = "SELECT p.*,IF(pc.name IS NULL,c.name,CONCAT(pc.name,' › ',c.name)) cat FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id WHERE p.active=" . ($show === 'hidden' ? 0 : 1); $par = [];
if ($q !== '') { $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)"; $par = ["%$q%", "%$q%", "%$q%"]; }
if ($c) { $sql .= " AND (p.category_id=? OR p.category_id IN (SELECT id FROM categories WHERE parent_id=?))"; array_push($par, $c, $c); }
$list = qa($sql . " ORDER BY p.name LIMIT 500", $par);
$cats = qa("SELECT c.*,(SELECT COUNT(*) FROM products WHERE category_id=c.id AND active=1) n FROM categories c ORDER BY name");
$mains = array_values(array_filter($cats, fn($k) => ($k['parent_id'] ?? null) === null));
$subsOf = []; foreach ($cats as $k) if (($k['parent_id'] ?? null) !== null) $subsOf[(int)$k['parent_id']][] = $k;
$itemsOf = []; foreach (qa("SELECT id,name,category_id FROM products WHERE active=1 ORDER BY name") as $pi) $itemsOf[(int)$pi['category_id']][] = $pi;
$catOpts = [];   // flat, ordered "Main" then "Main › Sub" labels for the pickers
foreach ($mains as $m) { $catOpts[] = [$m['id'], $m['name']]; foreach ($subsOf[(int)$m['id']] ?? [] as $sc) $catOpts[] = [$sc['id'], $m['name'] . ' › ' . $sc['name']]; }
$known = array_column($catOpts, 0); foreach ($cats as $k) if (!in_array($k['id'], $known)) $catOpts[] = [$k['id'], $k['name']];   // orphans, just in case
$low = (int)setting('low_stock', 5);
$title = 'Products'; $page = 'products';
require APP_PATH . '/views/header.php';
?>
<section class="panel">
  <form class="bar" method="get">
    <label class="grow">Search<input class="in" name="q" value="<?= e($q) ?>" placeholder="Name, SKU or barcode"></label>
    <label>Category<select class="in" name="c"><option value="0">All</option><?php foreach ($catOpts as $k): ?><option value="<?= $k[0] ?>" <?= $c == $k[0] ? 'selected' : '' ?>><?= e($k[1]) ?></option><?php endforeach; ?></select></label>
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
    <label>Category<select class="in" name="category_id"><option value="">Uncategorised</option><?php foreach ($catOpts as $k): ?><option value="<?= $k[0] ?>"><?= e($k[1]) ?></option><?php endforeach; ?></select></label>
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

<div class="modal" id="mCats"><div class="sheet wide">
  <div class="sheet-h"><h2>Categories</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <p class="mut cat-help">A <b>main category</b> is a chip on the register (Beverages, Meals...). A <b>sub category</b> sits under a main category and appears under its items on the register (for example &ldquo;Types of coffee&rdquo; linked to the Coffee item under Beverages). Link it to one item (such as Caffe Latte) and it shows only while that item is selected; leave it on &ldquo;always show&rdquo; to show it for the whole category.</p>
  <form method="post" class="bar cat-add"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="cat_add">
    <input class="in grow" name="name" placeholder="New category name" maxlength="60" required>
    <select class="in" name="parent_id" aria-label="Category level"><option value="0">Main category</option><?php foreach ($mains as $m): ?><option value="<?= $m['id'] ?>">Sub category of: <?= e($m['name']) ?></option><?php endforeach; ?></select>
    <select class="in" name="for_product_id" aria-label="Shows when this item is selected"><option value="0">Sub category: always show</option><?php foreach ($mains as $m): if (empty($itemsOf[(int)$m['id']])) continue; ?><optgroup label="<?= e($m['name']) ?>: show only when selected"><?php foreach ($itemsOf[(int)$m['id']] as $it): ?><option value="<?= $it['id'] ?>"><?= e($it['name']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select>
    <button class="btn pri">Add</button></form>
  <?php foreach ($mains as $m): ?>
    <div class="cat-group">
      <?php $rows = array_merge([$m], $subsOf[(int)$m['id']] ?? []); foreach ($rows as $k): $isSub = ($k['parent_id'] ?? null) !== null; ?>
      <div class="held-item cat-row<?= $isSub ? ' is-sub' : ' is-main' ?>">
        <form method="post" class="cat-edit"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="cat_save"><input type="hidden" name="id" value="<?= $k['id'] ?>">
          <span class="cat-tag"><?= $isSub ? 'Sub' : 'Main' ?></span>
          <input class="in" name="name" value="<?= e($k['name']) ?>" maxlength="60" required aria-label="Category name">
          <?php if (!$isSub): ?><input class="in cat-lbl" name="main_label" value="<?= e($k['main_label'] ?? '') ?>" maxlength="40" placeholder="Heading: Main Dish" aria-label="Heading shown above this category's own items"><?php endif; ?>
          <?php if ($isSub): ?><select class="in cat-lbl" name="for_product_id" aria-label="Shows when this item is selected"><option value="0">Always show</option><?php foreach ($itemsOf[(int)$k['parent_id']] ?? [] as $it): ?><option value="<?= $it['id'] ?>" <?= (int)($k['for_product_id'] ?? 0) === (int)$it['id'] ? 'selected' : '' ?>>Only when &ldquo;<?= e($it['name']) ?>&rdquo; is selected</option><?php endforeach; ?></select><?php endif; ?>
          <small class="mut"><?= (int)$k['n'] ?> item<?= (int)$k['n'] === 1 ? '' : 's' ?></small>
          <button class="btn sm">Save</button></form>
        <form method="post" data-confirm="<?= $isSub ? 'Delete this sub category?' : 'Delete this main category? Its sub categories are kept as main categories.' ?> Its items stay but become uncategorised."><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="a" value="cat_del"><input type="hidden" name="id" value="<?= $k['id'] ?>"><button class="btn sm danger" aria-label="Delete category"><?= icon('trash') ?></button></form>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div></div>
<?php require APP_PATH . '/views/footer.php';
