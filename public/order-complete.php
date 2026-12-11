<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';

// Worldpay sends the buyer here with the order's private token (?t=...).
$token = (string) ($_GET['t'] ?? '');
$order = null;
if (preg_match('/^[a-f0-9]{32}$/', $token)) {
    $st = db()->prepare('SELECT status, download_count, download_expires_at FROM orders WHERE download_token = ?');
    $st->execute([$token]);
    $order = $st->fetch() ?: null;
}

$state = 'thanks';
if ($order) {
    if ($order['status'] === 'paid') {
        if ((int) $order['download_count'] > 0) $state = 'used';
        elseif (empty($order['download_expires_at']) || $order['download_expires_at'] < now()) $state = 'expired';
        else $state = 'ready';
    } elseif ($order['status'] === 'pending') $state = 'pending';
    elseif ($order['status'] === 'failed') $state = 'failed';
}

layout_start(['title' => 'Thank You | Colm Benedict', 'desc' => 'Your order has been received.', 'active' => 'shop.php']);
?>
  <section class="page-section paper-white notfound">
    <div class="container">
<?php if ($state === 'ready'): ?>
      <i class="bi bi-check-circle big-icon"></i>
      <h2 class="title mb-3">Your payment is confirmed</h2>
      <p class="lead-text mx-auto" style="max-width:640px">Download your eBook now. The link works <strong>once</strong> and expires on <strong><?= h(date('j M Y, g:i A', strtotime($order['download_expires_at']))) ?></strong> (24 hours). A copy of the link is also sent to your email.</p>
      <a class="btn btn-book mt-3" href="download.php?t=<?= h($token) ?>"><i class="bi bi-download me-1"></i>Download eBook</a>
<?php elseif ($state === 'pending'): ?>
      <i class="bi bi-hourglass-split big-icon"></i>
      <h2 class="title mb-3">We are confirming your payment</h2>
      <p class="lead-text mx-auto" style="max-width:640px">This usually takes a moment. This page will refresh automatically. Your download link will also be emailed to you once the payment is confirmed.</p>
<?php elseif ($state === 'used'): ?>
      <i class="bi bi-info-circle big-icon"></i>
      <h2 class="title mb-3">This download was already used</h2>
      <p class="lead-text mx-auto" style="max-width:640px">Each eBook link works once. If you need the file again, please use the contact form and we will send you a new link.</p>
      <a class="btn btn-navy mt-3" href="contact.php">Contact us</a>
<?php elseif ($state === 'expired'): ?>
      <i class="bi bi-clock-history big-icon"></i>
      <h2 class="title mb-3">This download link has expired</h2>
      <p class="lead-text mx-auto" style="max-width:640px">Download links work for 24 hours after payment. Please use the contact form and we will send you a new link.</p>
      <a class="btn btn-navy mt-3" href="contact.php">Contact us</a>
<?php elseif ($state === 'failed'): ?>
      <i class="bi bi-x-circle big-icon"></i>
      <h2 class="title mb-3">Your payment was not completed</h2>
      <p class="lead-text mx-auto" style="max-width:640px">No money was taken for this order. You can try again from the shop.</p>
      <a class="btn btn-navy mt-3" href="shop.php">Back to shop</a>
<?php else: ?>
      <i class="bi bi-check-circle big-icon"></i>
      <h2 class="title mb-3">Thank you for your order</h2>
      <p class="lead-text mx-auto" style="max-width:640px">Your eBook download link will be emailed to you once your payment is confirmed. If you do not receive it, please get in touch using the contact form.</p>
      <a class="btn btn-navy mt-3" href="shop.php">Back to shop</a>
<?php endif; ?>
    </div>
  </section>
<?php if ($state === 'pending'): ?>
  <script>setTimeout(function () { location.reload(); }, 10000);</script>
<?php endif; ?>
  <script>try{localStorage.removeItem('colm-cart')}catch(e){}</script>
<?php layout_end(); ?>
