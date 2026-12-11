<?php
require __DIR__ . '/_layout.php';
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('orders.php'); }
    $ref = (string) ($_POST['reference'] ?? '');
    if (($_POST['action'] ?? '') === 'reset_download') {
        $db->prepare('UPDATE orders SET download_count = 0, download_expires_at = ? WHERE reference = ? AND status = ?')->execute([download_expiry(), $ref, 'paid']);
        $sent = ($_POST['send_link'] ?? '') === '1';
        if ($sent) {
            $r = $db->prepare('SELECT customer_name, customer_email, download_token FROM orders WHERE reference = ?'); $r->execute([$ref]);
            if ($row = $r->fetch()) send_mail($row['customer_email'], 'Your eBook download link: ' . $ref, download_email_body($row['customer_name'], $ref, $row['download_token']));
        }
        flash('Download reset: the link works once, for 24 hours from now.' . ($sent ? ' A new link was emailed to the customer.' : ''));
        redirect('orders.php?id=' . urlencode($ref));
    }
    if (($_POST['action'] ?? '') === 'delete_order') {
        $db->prepare('DELETE FROM orders WHERE reference = ?')->execute([$ref]);
        flash('Order deleted.'); redirect('orders.php');
    }
    if (($_POST['action'] ?? '') === 'update_customer') {
        $email = strtolower(trim((string) ($_POST['customer_email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) { flash('That email address is not valid.', 'err'); redirect('orders.php?id=' . urlencode($ref)); }
        $money = fn(string $k): int => (int) round((float) str_replace(',', '', (string) ($_POST[$k] ?? '0')) * 100);
        $db->prepare('UPDATE orders SET customer_name = ?, customer_email = ?, address = ?, city = ?, postcode = ?, country = ?, shipping = ?, total = ? WHERE reference = ?')
           ->execute([trim((string) ($_POST['customer_name'] ?? '')), $email, trim((string) ($_POST['address'] ?? '')), trim((string) ($_POST['city'] ?? '')),
                      trim((string) ($_POST['postcode'] ?? '')), trim((string) ($_POST['country'] ?? '')), $money('shipping'), $money('total'), $ref]);
        flash('Order details saved.'); redirect('orders.php?id=' . urlencode($ref));
    }
    $status = (string) ($_POST['status'] ?? '');
    if (!in_array($status, ['pending', 'paid', 'failed', 'refunded'], true)) { flash('Unknown status.', 'err'); redirect('orders.php'); }
    $before = $db->prepare('SELECT status, customer_name, customer_email, download_token, items FROM orders WHERE reference = ?');
    $before->execute([$ref]); $prev = $before->fetch();
    $cur = $db->prepare('SELECT status FROM orders WHERE reference = ?'); $cur->execute([$ref]); $wasStatus = $cur->fetchColumn();
    $db->prepare('UPDATE orders SET status = ?, note = ? WHERE reference = ?')->execute([$status, trim((string) ($_POST['note'] ?? '')), $ref]);
    if ($status === 'paid' && $wasStatus !== 'paid') {
        $db->prepare('UPDATE orders SET paid_at = ?, download_expires_at = ?, download_count = 0 WHERE reference = ?')->execute([now(), download_expiry(), $ref]);
    }
    if ($prev && $status === 'paid' && $prev['status'] !== 'paid' && (($_POST['send_link'] ?? '') === '1' || $prev['status'] === 'pending')) {
        $body = download_email_body($prev['customer_name'], $ref, $prev['download_token']);
        send_mail($prev['customer_email'], 'Your eBook is ready: ' . $ref, $body);
        flash('Order marked as paid and the download link was emailed to the customer.');
        redirect('orders.php?id=' . urlencode($ref));
    }
    flash('Order updated.'); redirect('orders.php?id=' . urlencode($ref));
}
admin_start('Orders', 'orders.php');
if (isset($_GET['id'])):
    $st = $db->prepare('SELECT * FROM orders WHERE reference = ?'); $st->execute([$_GET['id']]); $o = $st->fetch();
    if (!$o): ?><p>Order not found. <a href="orders.php">Back</a></p><?php else:
    $items = json_decode((string) $o['items'], true) ?: [];
    ?>
<div class="row g-4">
  <div class="col-lg-7"><div class="card-box">
    <h2 class="h5">Order <?= h($o['reference']) ?></h2>
    <p class="small text-muted mb-3">Placed <?= h($o['created_at']) ?> · Status: <strong><?= h($o['status']) ?></strong></p>
    <table class="table"><tbody>
      <?php foreach ($items as $i): ?><tr><td><?= h($i['title']) ?> × <?= (int) $i['qty'] ?></td><td class="text-end"><?= money((int) $i['price'] * (int) $i['qty']) ?></td></tr><?php endforeach; ?>
      <tr><td>Shipping</td><td class="text-end"><?= money((int) $o['shipping']) ?></td></tr>
      <tr class="fw-bold"><td>Total</td><td class="text-end"><?= money((int) $o['total']) ?></td></tr>
    </tbody></table>
    <?php if (!empty($o['download_token'])): ?><p class="small mb-2"><strong>Download link:</strong><br><code class="text-break"><?= h(download_link($o['download_token'])) ?></code></p><?php endif; ?>
    <?php if ($o['status'] === 'paid'): ?>
    <p class="small mb-2"><strong>Downloads used:</strong> <?= (int) $o['download_count'] ?> of 1 · <strong>Expires:</strong> <?= h($o['download_expires_at'] ?: 'not set') ?></p>
    <form method="post" action="orders.php" class="mb-3" onsubmit="return confirm('Reset this download? The customer gets one new download for 24 hours.');">
      <?= csrf_field() ?><input type="hidden" name="reference" value="<?= h($o['reference']) ?>"><input type="hidden" name="action" value="reset_download">
      <label class="small d-block mb-2"><input type="checkbox" name="send_link" value="1" checked> Email the new link to the customer</label>
      <button class="btn btn-sm btn-outline-primary">Reset download (24 hours, once)</button>
    </form>
    <?php endif; ?>
    <?php if ($o['payment_url']): ?><p class="small">Worldpay payment page: <a href="<?= h($o['payment_url']) ?>" target="_blank" rel="noopener">open</a></p><?php endif; ?>
  </div></div>
  <div class="col-lg-5"><div class="card-box">
    <h2 class="h5">Customer and order details</h2>
    <form method="post" action="orders.php" class="mb-4">
      <?= csrf_field() ?><input type="hidden" name="reference" value="<?= h($o['reference']) ?>"><input type="hidden" name="action" value="update_customer">
      <div class="row g-2">
        <div class="col-12"><label class="form-label small">Name</label><input class="form-control" name="customer_name" value="<?= h($o['customer_name']) ?>" required></div>
        <div class="col-12"><label class="form-label small">Email</label><input class="form-control" type="email" name="customer_email" value="<?= h($o['customer_email']) ?>" required></div>
        <div class="col-12"><label class="form-label small">Address</label><input class="form-control" name="address" value="<?= h($o['address']) ?>"></div>
        <div class="col-md-6"><label class="form-label small">City</label><input class="form-control" name="city" value="<?= h($o['city']) ?>"></div>
        <div class="col-md-6"><label class="form-label small">Postcode</label><input class="form-control" name="postcode" value="<?= h($o['postcode']) ?>"></div>
        <div class="col-md-6"><label class="form-label small">Country</label><input class="form-control" name="country" value="<?= h($o['country']) ?>"></div>
        <div class="col-md-3"><label class="form-label small">Shipping ($)</label><input class="form-control" name="shipping" value="<?= h(number_format($o['shipping'] / 100, 2, '.', '')) ?>"></div>
        <div class="col-md-3"><label class="form-label small">Total ($)</label><input class="form-control" name="total" value="<?= h(number_format($o['total'] / 100, 2, '.', '')) ?>"></div>
      </div>
      <button class="btn btn-sm btn-outline-primary mt-3">Save details</button>
      <p class="small text-muted mt-2 mb-0">Changing the total does not change the Worldpay payment. Use this only to correct details.</p>
    </form>
    <form method="post" action="orders.php">
      <?= csrf_field() ?><input type="hidden" name="reference" value="<?= h($o['reference']) ?>">
      <label class="form-label">Status</label>
      <select class="form-select mb-3" name="status"><?php foreach (['pending','paid','failed','refunded'] as $s): ?><option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
      <label class="form-label">Note (internal)</label>
      <textarea class="form-control mb-3" name="note" rows="3"><?= h($o['note']) ?></textarea>
      <button class="btn btn-brand">Save</button>
      <p class="small text-muted mt-3 mb-0">Payments are marked paid automatically when Worldpay confirms them. Use this only if a payment was confirmed in Worldpay but the order did not update.</p>
    </form>
    <form method="post" action="orders.php" class="mt-4 pt-3 border-top" onsubmit="return confirm('Delete this order permanently? This cannot be undone.');">
      <?= csrf_field() ?><input type="hidden" name="reference" value="<?= h($o['reference']) ?>"><input type="hidden" name="action" value="delete_order">
      <button class="btn btn-sm btn-outline-danger">Delete order</button>
    </form>
  </div></div>
</div>
<?php endif; else:
    $q = trim((string) ($_GET['q'] ?? '')); $sf = (string) ($_GET['status'] ?? '');
    $where = []; $args = [];
    if ($q !== '') { $where[] = '(reference LIKE ? OR customer_name LIKE ? OR customer_email LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
    if (in_array($sf, ['pending', 'paid', 'failed', 'refunded'], true)) { $where[] = 'status = ?'; $args[] = $sf; }
    $st = $db->prepare('SELECT reference, customer_name, total, status, created_at FROM orders' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC');
    $st->execute($args); $orders = $st->fetchAll(); ?>
<form class="row g-2 mb-3" method="get" action="orders.php" role="search">
  <div class="col-md-6"><label class="visually-hidden" for="oq">Search orders</label><input id="oq" class="form-control" type="search" name="q" value="<?= h($q) ?>" placeholder="Search by reference, name or email"></div>
  <div class="col-md-3"><label class="visually-hidden" for="os">Filter by status</label><select id="os" class="form-select" name="status"><option value="">All statuses</option><?php foreach (['pending', 'paid', 'failed', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $sf === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><button class="btn btn-outline-primary w-100">Apply</button></div>
</form>
<div class="card-box"><div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Reference</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr><td><a href="orders.php?id=<?= urlencode($o['reference']) ?>"><?= h($o['reference']) ?></a></td><td><?= h($o['customer_name']) ?></td><td><?= money((int) $o['total']) ?></td>
      <td><span class="badge <?= $o['status'] === 'paid' ? 'bg-success' : ($o['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') ?>"><?= h($o['status']) ?></span></td><td><?= h($o['created_at']) ?></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="orders.php?id=<?= urlencode($o['reference']) ?>">Open</a>
        <form class="d-inline" method="post" action="orders.php" onsubmit="return confirm('Delete this order permanently?')"><?= csrf_field() ?><input type="hidden" name="reference" value="<?= h($o['reference']) ?>"><input type="hidden" name="action" value="delete_order"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; if (!$orders): ?><tr><td colspan="6" class="text-muted">No orders yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?php endif;
admin_end(); ?>
