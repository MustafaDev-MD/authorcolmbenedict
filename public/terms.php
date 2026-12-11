<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$st = db()->prepare('SELECT title, body FROM pages WHERE slug = ?');
$st->execute(['terms']);
$page = $st->fetch();
layout_start(['title' => 'Terms of Service | Colm Benedict', 'desc' => 'Terms of Service for Colm Benedict website.', 'active' => '']);
page_banner('LEGAL', 'Terms of Service');
?>
  <section class="page-section paper-white">
    <div class="container legal">
      <?= $page['body'] ?? '' ?>
    </div>
  </section>
<?php layout_end(); ?>
