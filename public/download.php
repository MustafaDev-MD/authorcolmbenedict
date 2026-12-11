<?php
// Serves the eBook to the buyer. Only for paid orders, one download only, and only within 24 hours of payment.
require __DIR__ . '/../app/bootstrap.php';
$token = (string) ($_GET['t'] ?? '');
function download_page(int $code, string $msg): void {
    http_response_code($code);
    require __DIR__ . '/../app/layout.php';
    layout_start(['title' => 'Download | Colm Benedict', 'desc' => 'Download your eBook.', 'active' => 'shop.php']);
    echo '<section class="page-section paper-white notfound"><div class="container"><p class="lead-text mx-auto" style="max-width:640px">' . h($msg) . '</p><a class="btn btn-navy mt-3" href="contact.php">Contact us</a></div></section>';
    layout_end();
    exit;
}
$USED = 'This download has already been used. Please contact us using the contact form and we will send you a new link.';
$EXPIRED = 'This download link has expired (it works for 24 hours after payment). Please contact us using the contact form and we will send you a new link.';

if (!preg_match('/^[a-f0-9]{32}$/', $token)) download_page(404, 'This download link is not valid.');
$st = db()->prepare('SELECT id, status, items, download_count, download_expires_at FROM orders WHERE download_token = ?');
$st->execute([$token]);
$order = $st->fetch();
if (!$order) download_page(404, 'This download link is not valid.');
if ($order['status'] !== 'paid') download_page(403, 'Your download is not ready yet. It will be emailed to you once your payment is confirmed.');

$file = null; $title = 'ebook';
foreach (json_decode((string) $order['items'], true) ?: [] as $line) {
    $p = db()->prepare('SELECT file, title FROM products WHERE slug = ?');
    $p->execute([(string) ($line['id'] ?? '')]);
    if ($row = $p->fetch()) if (!empty($row['file'])) { $file = $row['file']; $title = $row['title']; break; }
}
$path = ROOT . '/data/downloads/' . basename((string) $file);
if (!$file || !is_file($path)) download_page(404, 'The eBook file is not available yet. Please contact the author.');

if (empty($order['download_expires_at']) || $order['download_expires_at'] < now()) download_page(403, $EXPIRED);
if ((int) $order['download_count'] > 0) download_page(403, $USED);

// Claim the single download before sending the file, so two requests cannot both succeed.
$claim = db()->prepare('UPDATE orders SET download_count = download_count + 1 WHERE id = ? AND download_count = 0');
$claim->execute([$order['id']]);
if ($claim->rowCount() !== 1) download_page(403, $USED);

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$type = $ext === 'epub' ? 'application/epub+zip' : 'application/pdf';
$name = preg_replace('/[^A-Za-z0-9 _-]+/', '', $title) ?: 'ebook';
header('Content-Type: ' . $type);
header('Content-Disposition: attachment; filename="' . $name . '.' . $ext . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
readfile($path);
exit;
