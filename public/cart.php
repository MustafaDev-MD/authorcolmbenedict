<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
layout_start(['title' => 'Your Cart | Colm Benedict', 'desc' => 'Review your order before checkout.', 'active' => 'shop.php']);
?>
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue">YOUR ORDER</p>
      <h1>Cart</h1>
    </div>
  </header>

  <section class="page-section paper-white">
    <div class="container" id="cartBox"></div>
  </section>
<?php layout_end(); ?>
