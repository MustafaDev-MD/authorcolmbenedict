<?php
require __DIR__ . '/_layout.php';
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('customers.php'); }
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete' && $id) {
        $db->prepare('UPDATE orders SET customer_id = NULL WHERE customer_id = ?')->execute([$id]);
        $db->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
        flash('Customer account deleted. Their orders are kept.'); redirect('customers.php');
    }

    if ($action === 'save' && $id) {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) { flash('Please enter a name and a valid email.', 'err'); redirect('customers.php?id=' . $id); }
        $dup = $db->prepare('SELECT id FROM customers WHERE email = ? AND id != ?'); $dup->execute([$email, $id]);
        if ($dup->fetch()) { flash('Another account already uses that email.', 'err'); redirect('customers.php?id=' . $id); }
        $db->prepare('UPDATE customers SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $id]);
        $newPass = (string) ($_POST['new_password'] ?? '');
        if ($newPass !== '') {
            if (strlen($newPass) < 8) { flash('The new password must be at least 8 characters. Name and email were saved.', 'err'); redirect('customers.php?id=' . $id); }
            $db->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')->execute([password_hash($newPass, PASSWORD_DEFAULT), $id]);
        }
        flash('Customer saved.'); redirect('customers.php?id=' . $id);
    }
}

admin_start('Customers', 'customers.php');
$edit = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($edit):
    $st = $db->prepare('SELECT * FROM customers WHERE id = ?'); $st->execute([$edit]); $c = $st->fetch();
    if (!$c): ?><p>Customer not found. <a href="customers.php">Back</a></p><?php else:
    $os = $db->prepare('SELECT reference, status, total, created_at FROM orders WHERE customer_id = ? ORDER BY id DESC'); $os->execute([$edit]); $cOrders = $os->fetchAll();
?>
<div class="row g-4">
  <div class="col-lg-6"><div class="card-box">
    <h2 class="h5">Edit customer</h2>
    <form method="post" action="customers.php">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="action" value="save">
      <label class="form-label">Name</label><input class="form-control mb-3" name="name" value="<?= h($c['name']) ?>" required>
      <label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" value="<?= h($c['email']) ?>" required>
      <label class="form-label">New password (leave blank to keep current)</label><input class="form-control mb-3" type="password" name="new_password" autocomplete="new-password" placeholder="At least 8 characters">
      <button class="btn btn-brand">Save</button>
      <a class="btn btn-outline-secondary" href="customers.php">Back</a>
    </form>
    <form method="post" action="customers.php" class="mt-4 pt-3 border-top" onsubmit="return confirm('Delete this customer account? Their orders are kept.');">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="action" value="delete">
      <button class="btn btn-sm btn-outline-danger">Delete account</button>
    </form>
  </div></div>
  <div class="col-lg-6"><div class="card-box">
    <h2 class="h5">Orders by this customer</h2>
    <?php if (!$cOrders): ?><p class="text-muted">No orders yet.</p><?php else: ?>
    <table class="table align-middle"><thead><tr><th>Reference</th><th>Total</th><th>Status</th><th>Date</th></tr></thead><tbody>
      <?php foreach ($cOrders as $o): ?>
        <tr><td><a href="orders.php?id=<?= urlencode($o['reference']) ?>"><?= h($o['reference']) ?></a></td><td><?= money((int) $o['total']) ?></td><td><?= h($o['status']) ?></td><td><?= h($o['created_at']) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
  </div></div>
</div>
<?php endif; else:
    $rows = $db->query('SELECT c.id, c.name, c.email, c.created_at, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count
                        FROM customers c ORDER BY c.id DESC')->fetchAll();
?>
<div class="card-box"><div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Name</th><th>Email</th><th>Orders</th><th>Joined</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= h($r['name']) ?></td><td><?= h($r['email']) ?></td><td><?= (int) $r['order_count'] ?></td><td><?= h($r['created_at']) ?></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="customers.php?id=<?= (int) $r['id'] ?>">Edit</a>
        <form class="d-inline" method="post" action="customers.php" onsubmit="return confirm('Delete this customer account? Their orders are kept.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-muted">No customer accounts yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?php endif;
admin_end(); ?>
