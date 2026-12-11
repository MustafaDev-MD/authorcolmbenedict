<?php
require __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('password.php'); }
    $st = db()->prepare('SELECT password_hash FROM admins WHERE id = ?'); $st->execute([$_SESSION['admin_id']]); $hash = $st->fetchColumn();
    $new = (string) ($_POST['new'] ?? '');
    if (!password_verify((string) ($_POST['current'] ?? ''), (string) $hash)) { flash('The current password is wrong.', 'err'); }
    elseif (strlen($new) < 10) { flash('The new password must be at least 10 characters.', 'err'); }
    elseif ($new !== (string) ($_POST['confirm'] ?? '')) { flash('The new passwords do not match.', 'err'); }
    else {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
        flash('Password changed.');
    }
    redirect('password.php');
}
admin_start('Change password', 'password.php');
?>
<div class="card-box" style="max-width:480px">
  <form method="post" action="password.php">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current" required></div>
    <div class="mb-3"><label class="form-label">New password (10 or more characters)</label><input class="form-control" type="password" name="new" required></div>
    <div class="mb-4"><label class="form-label">Repeat new password</label><input class="form-control" type="password" name="confirm" required></div>
    <button class="btn btn-brand">Change password</button>
  </form>
</div>
<?php admin_end(); ?>
