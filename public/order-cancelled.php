<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
layout_start(['title' => 'Payment Not Completed | Colm Benedict', 'desc' => 'Your payment was not completed.', 'active' => 'shop.php']);
?>
  <section class="page-section paper-white notfound">
    <div class="container">
      <i class="bi bi-x-circle big-icon"></i>
      <h2 class="title mb-3">Payment not completed</h2>
      <p class="lead-text mx-auto" style="max-width:640px">Your cart has been saved. You can return to checkout to try your payment again.</p>
      <a class="btn btn-book mt-3 me-2" href="checkout.php">Try payment again</a>
      <a class="btn btn-ghost mt-3 me-2" href="cart.php">Return to cart</a>
      <a class="btn btn-ghost mt-3" href="shop.php">Back to shop</a>
    </div>
  </section>
<?php layout_end(); ?>
