<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
layout_start(['title' => 'Page Not Found | Colm Benedict', 'desc' => 'This page could not be found.', 'active' => '']);
?>
  <section class="page-section paper-white notfound">
    <div class="container">
      <div class="big-num">404</div>
      <h2 class="title my-3">Page not found</h2>
      <p class="lead-text mx-auto" style="max-width:600px">The page you are looking for does not exist or has moved.</p>
      <a class="btn btn-navy mt-2 me-2" href="./">Home</a>
      <a class="btn btn-ghost mt-2" href="shop.php">Shop</a>
    </div>
  </section>
<?php layout_end(); ?>
