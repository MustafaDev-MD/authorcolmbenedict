<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$customer = current_customer();
$offersShipping = in_array(true, array_column(shop_data(), 'shipping'), true);
layout_start(['title' => 'Checkout | Colm Benedict', 'desc' => 'Secure checkout for your order.', 'active' => 'shop.php']);
?>
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue">SECURE CHECKOUT</p>
      <h1>Checkout</h1>
    </div>
  </header>

  <section class="page-section paper-white ck-section">
    <div class="container">
      <div class="row g-4 g-lg-5">
        <div class="col-lg-5 order-first order-lg-last">
          <aside class="ck-summary">
            <h2 class="ck-title mb-3">Order summary</h2>
            <div id="summary"></div>
          </aside>
        </div>
        <div class="col-lg-7 order-last order-lg-first">
          <form id="checkoutForm" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="ck-step">
              <div class="ck-step-head"><span class="ck-num">1</span><h2 class="ck-title">Your details</h2></div>
              <?php if ($customer): ?>
                <p class="mb-0"><strong><?= h($customer['name']) ?></strong><br><?= h($customer['email']) ?></p>
              <?php else: ?>
                <p class="small mb-3">Already have an account? <a href="customer-login.php?next=checkout">Log in</a></p>
                <div class="row g-3">
                  <div class="col-md-6"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" type="text" required autocomplete="name"></div>
                  <div class="col-md-6"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" required autocomplete="email"></div>
                  <div class="col-12"><label class="form-label" for="password">Create a password</label><input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="passwordHelp">
                    <div class="form-text" id="passwordHelp">Use at least 8 characters. You can sign in with this password to see your orders and downloads.</div>
                  </div>
                </div>
              <?php endif; ?>
              <?php if ($offersShipping): ?>
                <fieldset id="shippingDetails" class="mt-4" hidden disabled>
                  <legend class="h6">Shipping address</legend>
                  <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="postcode">Postcode</label><input class="form-control" id="postcode" name="postcode" type="text" required autocomplete="postal-code"></div>
                    <div class="col-12"><label class="form-label" for="address1">Address</label><input class="form-control" id="address1" name="address1" type="text" required autocomplete="address-line1"></div>
                    <div class="col-md-6"><label class="form-label" for="city">Town or city</label><input class="form-control" id="city" name="city" type="text" required autocomplete="address-level2"></div>
                    <div class="col-md-6"><label class="form-label" for="country">Country</label>
                      <select class="form-select" id="country" name="country" required>
                        <option value="GB" selected>United Kingdom</option><option value="IE">Ireland</option><option value="US">United States</option><option value="OTHER">Elsewhere</option>
                      </select>
                    </div>
                  </div>
                </fieldset>
              <?php endif; ?>
            </div>

            <div class="ck-step">
              <div class="ck-step-head"><span class="ck-num">2</span><h2 class="ck-title" id="paymentTitle">Payment method</h2></div>
              <div class="pay-options" id="paymentOptions" role="radiogroup" aria-labelledby="paymentTitle" aria-describedby="paymentHint">
                <label class="pay-option">
                  <input type="radio" name="payment_preference" value="card" checked>
                  <span class="pay-icon" aria-hidden="true"><i class="bi bi-credit-card-2-front"></i></span>
                  <span class="pay-text"><strong>Debit or credit card</strong></span>
                  <span class="pay-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                </label>
                <label class="pay-option">
                  <input type="radio" name="payment_preference" value="wallet">
                  <span class="pay-icon" aria-hidden="true"><i class="bi bi-phone"></i></span>
                  <span class="pay-text"><strong>Apple Pay or Google Pay</strong><small>When available on Worldpay</small></span>
                  <span class="pay-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                </label>
              </div>
              <div class="secure-note mt-4">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span id="paymentHint" aria-live="polite">Choose card on Worldpay’s secure payment page to enter your card details.</span>
              </div>
            </div>

            <button class="btn btn-book btn-lg w-100 ck-pay" id="payBtn" type="submit" disabled><i class="bi bi-lock-fill me-1" aria-hidden="true"></i> <span id="payLabel">Continue to Worldpay</span></button>
            <p id="payNote" class="mt-3 mb-0 text-center" role="status"></p>
            <noscript><p class="mt-3 mb-0 text-center">Enable JavaScript to continue to payment.</p></noscript>
          </form>
        </div>

      </div>
    </div>
  </section>
<?php layout_end(); ?>
