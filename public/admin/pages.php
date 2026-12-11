<?php
require __DIR__ . '/_layout.php';
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('pages.php'); }
    $slug = (string) ($_POST['slug'] ?? '');
    if (!in_array($slug, ['privacy', 'terms'], true)) { flash('Unknown page.', 'err'); redirect('pages.php'); }
    $db->prepare('UPDATE pages SET body = ?, updated_at = ? WHERE slug = ?')->execute([(string) $_POST['body'], now(), $slug]);
    flash('Page saved.'); redirect('pages.php?edit=' . $slug);
}
$edit = $_GET['edit'] ?? '';
admin_start('Legal pages', 'pages.php');
?>
<p class="text-muted">Text here can use simple HTML: &lt;h2&gt; for headings, &lt;p&gt; for paragraphs and &lt;ul&gt;&lt;li&gt; for lists. Only paste HTML you trust.</p>
<?php if (in_array($edit, ['privacy', 'terms'], true)):
    $st = $db->prepare('SELECT * FROM pages WHERE slug = ?'); $st->execute([$edit]); $page = $st->fetch(); ?>
<div class="card-box">
  <h2 class="h5 mb-3"><?= h($page['title']) ?></h2>
  <form method="post" action="pages.php">
    <?= csrf_field() ?><input type="hidden" name="slug" value="<?= h($edit) ?>">
    <textarea class="form-control font-monospace" name="body" rows="24"><?= h($page['body']) ?></textarea>
    <div class="mt-3 d-flex gap-2 align-items-center"><button class="btn btn-brand">Save page</button><a class="btn btn-outline-secondary" href="pages.php">Back</a><span class="small text-muted ms-auto">Last saved: <?= h($page['updated_at']) ?></span></div>
  </form>
</div>
<?php else:
    foreach ($db->query('SELECT slug, title, updated_at FROM pages ORDER BY slug') as $p): ?>
<div class="card-box mb-3 d-flex justify-content-between align-items-center">
  <div><strong><?= h($p['title']) ?></strong><div class="small text-muted">Last saved: <?= h($p['updated_at']) ?></div></div>
  <a class="btn btn-brand" href="pages.php?edit=<?= h($p['slug']) ?>">Edit</a>
</div>
<?php endforeach; endif;
admin_end(); ?>
