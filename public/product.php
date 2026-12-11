<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
layout_start(['title' => 'Book Details | Colm Benedict Shop', 'desc' => 'Choose a format of Life as a Self Employed Spy: A Children\'s War and add it to your cart.', 'active' => 'shop.php']);
?>
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue">SHOP</p>
      <h1>Book Details</h1>
    </div>
  </header>

  <section class="page-section paper-white">
    <div class="container" id="productBox">
      <div class="row g-5 align-items-center">
        <div class="col-md-5"><img id="pImg" class="photo" src="assets/images/book-mockup.jpg" alt="Book cover"></div>
        <div class="col-md-7">
          <p class="fmt mb-2" id="pFormat"></p>
          <h2 class="title mb-3" id="pTitle"></h2>
          <p class="price-big" id="pPrice"></p>
          <p class="book-copy" id="pDesc"></p>
          <div class="pdp-buy mt-4">
            <span class="pdp-label">Quantity</span>
            <div class="qty-group">
              <button id="qMinus" class="qty-btn" type="button" aria-label="Decrease quantity">−</button>
              <input id="qty" class="qty-field" type="number" inputmode="numeric" min="1" max="20" value="1" aria-label="Quantity">
              <button id="qPlus" class="qty-btn" type="button" aria-label="Increase quantity">+</button>
            </div>
            <button id="addBtn" class="btn btn-book btn-lg pdp-add" type="button"><i class="bi bi-bag-plus me-1"></i> Add to cart</button>
          </div>
          <div class="pdp-links mt-4">
            <a class="btn btn-outline-blue" href="cart.php"><i class="bi bi-bag"></i> View cart</a>
            <a class="pdp-back" href="shop.php"><i class="bi bi-arrow-left"></i> Back to shop</a>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php layout_end(); ?>
