<?php
require __DIR__ . '/_layout.php';
admin_start('Dashboard', 'index.php');
$db = db();
$now = now();

$pending = (int) $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$paidCount = (int) $db->query("SELECT COUNT(*) FROM orders WHERE status = 'paid'")->fetchColumn();
$revenue = (int) $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'paid'")->fetchColumn();
$unread = (int) $db->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$products = (int) $db->query('SELECT COUNT(*) FROM products WHERE active = 1')->fetchColumn();
$allOrders = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$st = $db->prepare("SELECT COUNT(*) FROM orders WHERE status = 'paid' AND download_count = 0 AND download_expires_at >= ?"); $st->execute([$now]); $readyDownload = (int) $st->fetchColumn();
$st = $db->prepare("SELECT COUNT(*) FROM orders WHERE status = 'paid' AND download_count = 0 AND (download_expires_at IS NULL OR download_expires_at < ?)"); $st->execute([$now]); $expiredDownload = (int) $st->fetchColumn();
$recent = $db->query('SELECT reference, customer_name, total, status, created_at FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();

// Things that need attention today
$todo = [
    ['Orders waiting for payment', $pending, 'orders.php?status=pending', 'bi-hourglass-split', false],
    ['Unread messages', $unread, 'messages.php', 'bi-envelope-open', false],
    ['Paid, eBook not downloaded yet', $readyDownload, 'orders.php?status=paid', 'bi-download', false],
    ['Download links expired (send new link)', $expiredDownload, 'orders.php?status=paid', 'bi-clock-history', true],
];

// Paid revenue per day for the last 14 days
$start = date('Y-m-d', strtotime('-13 days'));
$st = $db->prepare("SELECT substr(COALESCE(paid_at, created_at), 1, 10) AS d, SUM(total) AS s FROM orders
                    WHERE status = 'paid' AND substr(COALESCE(paid_at, created_at), 1, 10) >= ? GROUP BY d");
$st->execute([$start]);
$byDay = [];
foreach ($st->fetchAll() as $r) $byDay[$r['d']] = (int) $r['s'];
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $days[] = ['date' => $d, 'label' => date('j M', strtotime($d)), 'total' => $byDay[$d] ?? 0];
}
$max = max(1, max(array_column($days, 'total')));
$last14 = array_sum(array_column($days, 'total'));

$stats = [
    ['Pending orders', $pending, 'bi-hourglass-split', 'orders.php?status=pending'],
    ['Paid orders', $paidCount, 'bi-check2-circle', 'orders.php?status=paid'],
    ['Revenue (paid)', money($revenue), 'bi-currency-pound', 'orders.php?status=paid'],
    ['Unread messages', $unread, 'bi-envelope-open', 'messages.php'],
    ['Active products', $products, 'bi-book', 'products.php'],
    ['Total orders', $allOrders, 'bi-receipt', 'orders.php'],
];
?>
<h2 class="visually-hidden">Overview</h2>
<div class="row g-3 mb-4">
  <?php foreach ($stats as $i => [$label, $value, $icon, $href]): ?>
  <div class="col-6 col-xl-4">
    <a href="<?= h($href) ?>" class="text-decoration-none d-block h-100">
      <div class="card-box h-100 stat-card">
        <div class="stat-icon<?= $i % 2 ? ' green' : '' ?>" aria-hidden="true"><i class="bi <?= h($icon) ?>"></i></div>
        <div><div class="stat-label"><?= h($label) ?></div><div class="stat"><?= h((string) $value) ?></div></div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-5">
    <section class="card-box h-100" aria-labelledby="todoTitle">
      <h2 class="h5 mb-3" id="todoTitle">Needs attention today</h2>
      <?php foreach ($todo as [$label, $count, $href, $icon, $warn]): ?>
      <a class="todo-item<?= $warn && $count ? ' warn' : '' ?>" href="<?= h($href) ?>">
        <span class="todo-icon" aria-hidden="true"><i class="bi <?= h($icon) ?>"></i></span>
        <span><?= h($label) ?></span>
        <span class="todo-count"><?= $count ?><span class="visually-hidden"> items</span></span>
      </a>
      <?php endforeach; ?>
    </section>
  </div>
  <div class="col-lg-7">
    <section class="card-box h-100" aria-labelledby="revTitle">
      <div class="d-flex justify-content-between align-items-baseline mb-3 flex-wrap gap-2">
        <h2 class="h5 mb-0" id="revTitle">Paid revenue, last 14 days</h2>
        <span class="small text-muted">Total: <?= money($last14) ?></span>
      </div>
      <div class="chart-bars" aria-hidden="true">
        <?php foreach ($days as $d): $pct = $d['total'] ? max(4, (int) round($d['total'] / $max * 100)) : 0; ?>
        <div class="chart-bar<?= $d['total'] ? '' : ' zero' ?>" style="height:<?= $pct ?>%" title="<?= h($d['label']) ?>: <?= h(money($d['total'])) ?>"></div>
        <?php endforeach; ?>
      </div>
      <div class="chart-x" aria-hidden="true">
        <?php foreach ($days as $k => $d): ?><span><?= $k % 3 === 0 ? h($d['label']) : '' ?></span><?php endforeach; ?>
      </div>
      <table class="visually-hidden">
        <caption>Paid revenue per day, last 14 days</caption>
        <thead><tr><th scope="col">Day</th><th scope="col">Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($days as $d): ?><tr><td><?= h($d['label']) ?></td><td><?= h(money($d['total'])) ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <section class="card-box h-100" aria-labelledby="recentTitle">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0" id="recentTitle">Recent orders</h2>
        <a class="small" href="orders.php">View all orders</a>
      </div>
      <div class="table-responsive"><table class="table align-middle mb-0">
        <caption class="visually-hidden">The six most recent orders</caption>
        <thead><tr><th scope="col">Reference</th><th scope="col">Customer</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Date</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $o): ?>
          <tr><td><a href="orders.php?id=<?= urlencode($o['reference']) ?>"><?= h($o['reference']) ?></a></td><td><?= h($o['customer_name']) ?></td><td><?= money((int) $o['total']) ?></td>
            <td><span class="badge <?= $o['status'] === 'paid' ? 'bg-success' : ($o['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') ?>"><?= h(ucfirst($o['status'])) ?></span></td><td><?= h(substr($o['created_at'], 0, 10)) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="5" class="text-muted">No orders yet.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
  </div>
  <div class="col-lg-4">
    <section class="card-box h-100" aria-labelledby="quickTitle">
      <h2 class="h5 mb-3" id="quickTitle">Quick actions</h2>
      <div class="d-grid gap-2">
        <a class="btn btn-brand" href="products.php"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add or edit a product</a>
        <a class="btn btn-outline-secondary" href="orders.php"><i class="bi bi-bag-check" aria-hidden="true"></i> Manage orders</a>
        <a class="btn btn-outline-secondary" href="customers.php"><i class="bi bi-people" aria-hidden="true"></i> Manage customers</a>
        <a class="btn btn-outline-secondary" href="messages.php"><i class="bi bi-envelope" aria-hidden="true"></i> Read messages</a>
        <a class="btn btn-outline-secondary" href="settings.php"><i class="bi bi-truck" aria-hidden="true"></i> Shipping and email settings</a>
      </div>
    </section>
  </div>
</div>
<?php admin_end(); ?>
