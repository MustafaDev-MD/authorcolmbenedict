<?php
require __DIR__ . '/_layout.php';
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('messages.php'); }
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') { $db->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]); flash('Message deleted.'); redirect('messages.php'); }
    $db->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]);
    redirect('messages.php?view=' . $id);
}
admin_start('Messages', 'messages.php');
$view = isset($_GET['view']) ? (int) $_GET['view'] : 0;
if ($view) {
    $db->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$view]);
    $st = $db->prepare('SELECT * FROM messages WHERE id = ?'); $st->execute([$view]); $m = $st->fetch();
    if ($m): ?>
<div class="card-box mb-4">
  <h2 class="h5"><?= h($m['subject']) ?></h2>
  <p class="small text-muted mb-3"><?= h($m['name']) ?> &lt;<a href="mailto:<?= h($m['email']) ?>"><?= h($m['email']) ?></a>&gt; · <?= h($m['created_at']) ?></p>
  <p style="white-space:pre-wrap"><?= h($m['message']) ?></p>
  <a class="btn btn-outline-secondary" href="messages.php">Back</a>
</div>
<?php endif; }
$messages = $db->query('SELECT id, name, subject, is_read, created_at FROM messages ORDER BY id DESC')->fetchAll();
?>
<div class="card-box"><div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>From</th><th>Subject</th><th>Date</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($messages as $m): ?>
    <tr class="<?= $m['is_read'] ? '' : 'fw-semibold' ?>"><td><?= h($m['name']) ?></td><td><?= h($m['subject']) ?></td><td><?= h($m['created_at']) ?></td>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="messages.php?view=<?= (int) $m['id'] ?>">Open</a>
        <form class="d-inline" method="post" action="messages.php" onsubmit="return confirm('Delete this message?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; if (!$messages): ?><tr><td colspan="4" class="text-muted">No messages yet.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?php admin_end(); ?>
