<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
layout_start(['title' => 'Shop: Life as a Self Employed Spy: A Children\'s War | Colm Benedict', 'desc' => 'Buy the eBook of Life as a Self Employed Spy: A Children\'s War by Colm Benedict.', 'active' => 'shop.php']);
?>
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue">THE BOOK</p>
      <h1>Shop</h1>
    </div>
  </header>

  <section class="page-section paper-white">
    <div class="container">
      <p class="text-center mb-5">Add the eBook to your cart. It is delivered to your email after payment is confirmed.</p>
      <div class="row g-4 justify-content-center" id="shopGrid"></div>
    </div>
  </section>
<?php layout_end(); ?>
