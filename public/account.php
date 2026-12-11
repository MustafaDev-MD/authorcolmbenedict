<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
if (!is_customer()) redirect('customer-login.php');

$me = db()->prepare('SELECT name, email FROM customers WHERE id = ?');
$me->execute([(int) $_SESSION['customer_id']]);
$cust = $me->fetch();
if (!$cust) { unset($_SESSION['customer_id']); redirect('customer-login.php'); }

$st = db()->prepare('SELECT reference, status, total, download_token, download_count, download_expires_at, created_at
                     FROM orders WHERE customer_id = ? ORDER BY id DESC');
$st->execute([(int) $_SESSION['customer_id']]);
$orders = $st->fetchAll();

layout_start(['title' => 'My account | Colm Benedict', 'desc' => 'Your orders and eBook downloads.', 'active' => 'account.php']);
?>
  <section class="page-section paper-white">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h1 class="title mb-1">Hello, <?= h($cust['name']) ?></h1>
          <p class="mb-0 small"><?= h($cust['email']) ?></p>
        </div>
        <a class="btn btn-navy btn-sm" href="customer-logout.php">Log out</a>
      </div>

      <h2 class="h5 mb-3">Your orders</h2>
      <?php if (!$orders): ?>
        <p>You have no orders yet. <a href="shop.php">Visit the shop</a>.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle bg-white">
            <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th>eBook</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o):
                $now = now();
                $canDownload = $o['status'] === 'paid' && (int) $o['download_count'] === 0 && !empty($o['download_expires_at']) && $o['download_expires_at'] >= $now;
            ?>
              <tr>
                <td><code><?= h($o['reference']) ?></code></td>
                <td><?= h(date('j M Y', strtotime($o['created_at']))) ?></td>
                <td><?= money((int) $o['total']) ?></td>
                <td><?= h(ucfirst($o['status'])) ?></td>
                <td>
                  <?php if ($canDownload): ?>
                    <a class="btn btn-book btn-sm" href="download.php?t=<?= h($o['download_token']) ?>">Download</a>
                    <div class="small mt-1">Works once, until <?= h(date('j M, g:i A', strtotime($o['download_expires_at']))) ?></div>
                  <?php elseif ($o['status'] === 'paid' && (int) $o['download_count'] > 0): ?>
                    Already downloaded. <a href="contact.php">Contact us</a> for a new link.
                  <?php elseif ($o['status'] === 'paid'): ?>
                    Link expired. <a href="contact.php">Contact us</a> for a new link.
                  <?php elseif ($o['status'] === 'pending'): ?>
                    Waiting for payment confirmation.
                  <?php else: ?>
                    &mdash;
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php layout_end(); ?>
