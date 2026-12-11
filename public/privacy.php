<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$st = db()->prepare('SELECT title, body FROM pages WHERE slug = ?');
$st->execute(['privacy']);
$page = $st->fetch();
layout_start(['title' => 'Privacy Policy | Colm Benedict', 'desc' => 'Privacy Policy for Colm Benedict website.', 'active' => '']);
page_banner('LEGAL', 'Privacy Policy');
?>
  <section class="page-section paper-white">
    <div class="container legal">
      <?= $page['body'] ?? '' ?>
    </div>
  </section>
<?php layout_end(); ?>
