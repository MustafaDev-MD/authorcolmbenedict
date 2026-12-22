<?php
// Shared header, footer and scripts for every public page.

// Meta robots, canonical link and structured data for every public page.
function seo_tags(): string {
    $base = rtrim((string) cfg('site_url'), '/');
    $slug = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'), '.php');
    // Pages that should not appear in Google results.
    $noindex = in_array($slug, ['cart', 'checkout', 'account', 'customer-login', 'customer-logout', 'register', 'forgot-password', 'order-complete', 'order-cancelled', 'download', 'search', '404'], true);
    $path = $slug === 'index' ? '/' : '/' . $slug . '.php';
    if ($slug === 'product' && isset($_GET['id'])) $path .= '?id=' . (int) $_GET['id'];
    $out = '  <meta name="robots" content="' . ($noindex ? 'noindex, nofollow' : 'index, follow') . '">' . "\n";
    $out .= '  <link rel="canonical" href="' . h($base . $path) . '">' . "\n";
    $out .= '  <meta property="og:url" content="' . h($base . $path) . '">' . "\n";
    $out .= '  <meta property="og:site_name" content="Colm Benedict">' . "\n";
    if ($slug === 'index') {
        $ld = [
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'Book', 'name' => "Life as a Self Employed Spy: A Children's War", 'author' => ['@type' => 'Person', 'name' => 'Colm Benedict'],
                 'url' => $base . '/', 'image' => $base . '/assets/images/book-mockup.jpg', 'inLanguage' => 'en'],
                ['@type' => 'Person', 'name' => 'Colm Benedict', 'url' => $base . '/about', 'jobTitle' => 'Author'],
            ],
        ];
        $out .= '  <script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
    }
    return $out;
}

function clean_url(string $href): string {
    return $href === 'index.php' ? './' : preg_replace('/\.php$/', '', $href);
}

function nav_items(string $active): string {
    $items = [['index.php', 'Home'], ['about.php', 'About the Author'], ['book.php', 'About the Book'],
              ['shop.php', 'Shop'], ['contact.php', 'Contact']];
    $out = '';
    foreach ($items as [$href, $label]) {
        $on = $href === $active;
        $out .= '<li class="nav-item"><a class="nav-link' . ($on ? ' active' : '') . '" href="' . ($href === 'index.php' ? './' : $href) . '"' . ($on ? ' aria-current="page"' : '') . '>' . h($label) . '</a></li>' . "\n";
    }
    return $out;
}

function layout_start(array $m): void {
    $title = h($m['title']);
    $desc = h($m['desc'] ?? '');
    $active = $m['active'] ?? '';
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $title ?></title>
  <meta name="description" content="<?= $desc ?>">
  <meta property="og:title" content="<?= $title ?>">
  <meta property="og:description" content="<?= $desc ?>">
  <meta property="og:type" content="website">
  <?= seo_tags() ?>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/vendor/fonts/fonts.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>document.documentElement.classList.add('js')</script>
</head>
<body>
  <a class="skip-link" href="#content">Skip to main content</a>

  <nav class="navbar navbar-expand-lg sticky-top site-nav">
    <div class="container">
      <a class="logo" href="./"><img src="assets/images/logo-color.png" alt="Colm Benedict, Author"></a>
      <div class="nav-actions">
        <a class="cart-link" href="cart.php" aria-label="Shopping cart"><i class="bi bi-bag"></i><span class="cart-count" id="cartCount"></span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Open menu"><span class="navbar-toggler-icon"></span></button>
      </div>
      <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav mx-auto my-2 my-lg-0">
          <?= nav_items($active) ?>
        </ul>
      </div>
    </div>
  </nav>
  <main id="content" tabindex="-1">

<?php
}

function render_social_links(): string {
    $social = '';
    $profiles = [
        ['instagram', 'Instagram', 'https://www.instagram.com/colmbenedict/'],
        ['youtube', 'YouTube', 'https://www.youtube.com/channel/UC--Hyxq6vWkKvXxD4lMypMw'],
        ['facebook', 'Facebook', 'https://www.facebook.com/profile.php?id=61597485361293'],
    ];

    foreach ($profiles as [$icon, $label, $url]) {
        $social .= '<a class="circle" href="' . h($url) . '" aria-label="' . h($label) . '"><i class="bi bi-' . h($icon) . '" aria-hidden="true"></i></a>';
    }

    return $social;
}

function layout_end(): void { ?>
  </main>
  <footer class="site-footer">
    <div class="container">
      <div class="d-flex flex-column flex-lg-row align-items-center justify-content-between gap-4">
        <a class="logo" href="./"><img src="assets/images/logo-white.png" alt="Colm Benedict, Author"></a>
        <ul class="footer-nav">
          <li><a href="./">Home</a></li><li><a href="about.php">About</a></li><li><a href="book.php">The Book</a></li>
          <li><a href="shop.php">Shop</a></li><li><a href="contact.php">Contact</a></li>
        </ul>
        <div class="footer-social d-flex gap-2"><?= render_social_links() ?></div>
      </div>
      <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2 text-center">
        <span>&copy; <?= date('Y') ?> Colm Benedict. All Rights Reserved.</span>
        <span><a href="privacy.php">Privacy Policy</a> &nbsp;|&nbsp; <a href="terms.php">Terms of Service</a> &nbsp;|&nbsp; <a href="search.php">Search</a></span>
      </div>
    </div>
  </footer>
  <button id="toTop" type="button" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>
  <div class="modal fade" id="cartModal" tabindex="-1" aria-labelledby="cartModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content cart-modal">
        <div class="modal-header">
          <h2 class="modal-title" id="cartModalTitle"><i class="bi bi-check-circle-fill"></i> Added to your cart</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="cm-item"><img id="cmImg" src="assets/images/book-mockup.jpg" alt=""><div><strong id="cmTitle"></strong><div class="small text-muted" id="cmMeta"></div></div></div>
          <div class="cm-total"><span id="cmCount" class="small text-muted"></span><span>Subtotal <strong id="cmTotal"></strong></span></div>
        </div>
        <div class="modal-footer">
          <a class="btn btn-outline-blue" href="cart.php"><i class="bi bi-bag"></i> View cart</a>
          <a class="btn btn-book" href="checkout.php">Checkout now <i class="bi bi-arrow-right"></i></a>
        </div>
        <button type="button" class="cm-keep" data-bs-dismiss="modal">Keep shopping</button>
      </div>
    </div>
  </div>

  <script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
  <script>window.SHOP = { currency: '<?= h(cfg('currency')) ?>', symbol: '<?= h(cfg('currency_symbol')) ?>', products: <?= json_encode(shop_data(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, shipping: { uk: <?= (int) setting('shipping_uk', '399') ?>, international: <?= (int) setting('shipping_intl', '899') ?> } };</script>
  <script src="assets/js/cart.js?v=6"></script>
  <script src="assets/js/script.js"></script>
</body>
</html>
<?php
}

function page_banner(string $eyebrow, string $heading): void { ?>
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue"><?= h($eyebrow) ?></p>
      <h1><?= h($heading) ?></h1>
    </div>
  </header>
<?php }
