<?php
require __DIR__ . '/_layout.php';
$db = db();
$error = null;
$row = ['id' => 0, 'title' => '', 'slug' => '', 'format' => '', 'price' => '', 'description' => '', 'image' => '', 'shipping' => 0, 'active' => 1, 'sort' => 0, 'file' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('products.php'); }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'delete' && $id) {
        $db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        flash('Product deleted.'); redirect('products.php');
    }
    if ($action === 'toggle' && $id) {
        $db->prepare('UPDATE products SET active = 1 - active WHERE id = ?')->execute([$id]);
        flash('Product visibility changed.'); redirect('products.php');
    }
    if ($action === 'save') {
        $row = [
            'id' => $id, 'title' => trim((string) $_POST['title']), 'format' => trim((string) $_POST['format']),
            'price' => trim((string) $_POST['price']), 'description' => trim((string) $_POST['description']),
            'slug' => trim((string) $_POST['slug']), 'shipping' => isset($_POST['shipping']) ? 1 : 0,
            'active' => isset($_POST['active']) ? 1 : 0, 'sort' => (int) ($_POST['sort'] ?? 0), 'image' => '',
        ];
        try {
            $old = $id ? $db->query("SELECT image FROM products WHERE id = $id")->fetchColumn() : null;
            $oldFile = $id ? $db->query("SELECT file FROM products WHERE id = $id")->fetchColumn() : null;
            $pence = (int) round((float) str_replace(',', '', $row['price']) * 100);
            if ($row['title'] === '' || $row['format'] === '' || $pence <= 0) throw new RuntimeException('Enter a title, a format and a price above zero.');
            $slug = $row['slug'] !== '' ? slugify($row['slug']) : slugify($row['title'] . '-' . $row['format']);
            $image = upload_image('image', $old ?: null);
            $row['image'] = (string) $image;
            $file = upload_ebook('ebook_file', $oldFile ?: null);
            if ($id) {
                $db->prepare('UPDATE products SET slug=?, title=?, format=?, price=?, description=?, image=?, shipping=?, active=?, sort=?, file=? WHERE id=?')
                   ->execute([$slug, $row['title'], $row['format'], $pence, $row['description'], $image, $row['shipping'], $row['active'], $row['sort'], $file, $id]);
            } else {
                $db->prepare('INSERT INTO products (slug,title,format,price,description,image,shipping,active,sort,file) VALUES (?,?,?,?,?,?,?,?,?,?)')
                   ->execute([$slug, $row['title'], $row['format'], $pence, $row['description'], $image, $row['shipping'], $row['active'], $row['sort'], $file]);
            }
            flash('Product saved.'); redirect('products.php');
        } catch (PDOException $e) {
            $error = str_contains($e->getMessage(), 'UNIQUE') ? 'Another product already uses this web address (slug). Change the slug.' : 'Could not save the product.';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}

if ($error === null && isset($_GET['edit'])) {
    $st = $db->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $found = $st->fetch();
    if ($found) { $row = $found; $row['price'] = number_format($found['price'] / 100, 2, '.', ''); }
}
$editing = isset($_GET['new']) || $error !== null || (isset($_GET['edit']) && $row['id']);

admin_start('Products', 'products.php');
if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif;

if ($editing): ?>
<div class="card-box mb-4">
  <h2 class="h5 mb-3"><?= $row['id'] ? 'Edit product' : 'Add product' ?></h2>
  <form method="post" enctype="multipart/form-data" action="products.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
    <div class="row g-3">
      <div class="col-md-8"><label class="form-label">Title</label><input class="form-control" name="title" value="<?= h($row['title']) ?>" required></div>
      <div class="col-md-4"><label class="form-label">Format (e.g. Paperback, eBook)</label><input class="form-control" name="format" value="<?= h($row['format']) ?>" required></div>
      <div class="col-md-3"><label class="form-label">Price ($)</label><input class="form-control" name="price" inputmode="decimal" value="<?= h($row['price']) ?>" required></div>
      <div class="col-md-5"><label class="form-label">Web address (slug, optional)</label><input class="form-control" name="slug" value="<?= h($row['slug']) ?>"></div>
      <div class="col-md-2"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort" value="<?= (int) $row['sort'] ?>"></div>
      <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?= h($row['description']) ?></textarea></div>
      <div class="col-md-6"><label class="form-label">Cover image (JPG, PNG or WebP, max 5 MB)</label><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
      <div class="col-12"><label class="form-label">eBook file (PDF or EPUB, max 50 MB). Sent to the customer after payment is confirmed.</label><input class="form-control" type="file" name="ebook_file" accept="application/pdf,application/epub+zip,.pdf,.epub"><?php if (!empty($row['file'])): ?><div class="small text-success mt-1"><i class="bi bi-check-circle"></i> A file is uploaded. Upload a new one only to replace it.</div><?php endif; ?></div>
      <div class="col-md-6 d-flex align-items-end gap-4">
        <?php if ($row['image']): ?><img class="thumb" src="../<?= h($row['image']) ?>" alt=""><?php endif; ?>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="shipping" id="ship" <?= $row['shipping'] ? 'checked' : '' ?>><label class="form-check-label" for="ship">Printed item (needs shipping)</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="active" id="act" <?= $row['active'] ? 'checked' : '' ?>><label class="form-check-label" for="act">Show in shop</label></div>
      </div>
    </div>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-brand" type="submit">Save product</button><a class="btn btn-outline-secondary" href="products.php">Cancel</a></div>
  </form>
</div>
<?php else: ?>
<div class="mb-3"><a class="btn btn-brand" href="products.php?new=1"><i class="bi bi-plus-lg"></i> Add product</a></div>
<?php endif;

$products = $db->query('SELECT * FROM products ORDER BY sort, id')->fetchAll();
?>
<div class="card-box">
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th></th><th>Title</th><th>Format</th><th>Price</th><th>Shipping</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td><?php if ($p['image']): ?><img class="thumb" src="../<?= h($p['image']) ?>" alt=""><?php endif; ?></td>
        <td><?= h($p['title']) ?><div class="small text-muted"><?= h($p['slug']) ?></div></td>
        <td><?= h($p['format']) ?></td>
        <td><?= money((int) $p['price']) ?></td>
        <td><?= $p['shipping'] ? 'Yes' : 'No' ?></td>
        <td><span class="badge <?= $p['active'] ? 'bg-success' : 'bg-secondary' ?>"><?= $p['active'] ? 'Live' : 'Hidden' ?></span></td>
        <td class="text-end text-nowrap">
          <a class="btn btn-sm btn-outline-secondary" href="products.php?edit=<?= (int) $p['id'] ?>">Edit</a>
          <form class="d-inline" method="post" action="products.php"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-outline-secondary">Show/Hide</button></form>
          <form class="d-inline" method="post" action="products.php" onsubmit="return confirm('Delete this product?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php admin_end(); ?>
