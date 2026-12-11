<?php
require __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$base = rtrim(cfg('site_url'), '/') . '/';
$urls = ['', 'about.php', 'book.php', 'shop.php', 'contact.php', 'privacy.php', 'terms.php'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) echo '  <url><loc>' . h($base . $u) . '</loc></url>' . "\n";
// Active products (eBook pages)
foreach (db()->query('SELECT id FROM products WHERE active = 1 ORDER BY sort, id')->fetchAll() as $p) {
    echo '  <url><loc>' . h($base . 'product.php?id=' . (int) $p['id']) . '</loc></url>' . "\n";
}
echo "</urlset>\n";
