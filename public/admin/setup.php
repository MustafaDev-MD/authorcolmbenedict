<?php
// One-time web setup for hosts without Terminal. Works only while 'setup_code' is set in app/config.php.
require __DIR__ . '/../../app/bootstrap.php';
$code = (string) cfg('setup_code', '');
$msg = null; $ok = false;

if ($code !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($code, (string) ($_POST['setup_code'] ?? ''))) {
        $msg = 'The setup code is not correct.';
    } else {
        $user = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $user)) $msg = 'Username: 3 to 40 letters, numbers, dots, dashes or underscores.';
        elseif (strlen($pass) < 10) $msg = 'Password must be at least 10 characters.';
        elseif ($pass !== (string) ($_POST['confirm'] ?? '')) $msg = 'The two passwords do not match.';
        else {
            db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?) ON CONFLICT(username) DO UPDATE SET password_hash = excluded.password_hash')
                ->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
            $ok = true;
        }
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Admin setup</title>
<link rel="stylesheet" href="../assets/vendor/bootstrap/bootstrap.min.css">
<style>body{background:linear-gradient(160deg,#0f2a4a,#1f5fa8);min-height:100vh;display:grid;place-items:center;padding:16px;margin:0}.box{background:#fff;border-radius:16px;padding:32px;width:100%;max-width:440px;box-shadow:0 20px 50px rgba(0,0,0,.25)}.btn-blue{background:#1f5fa8;color:#fff}</style>
</head><body><div class="box">
<h1 class="h5 mb-3">Create admin login</h1>
<?php if ($code === ''): ?>
  <div class="alert alert-secondary">Setup is off. Add a setup code in <code>app/config.php</code> (setting <code>setup_code</code>) using cPanel File Manager, then open this page again.</div>
<?php elseif ($ok): ?>
  <div class="alert alert-success">Admin saved. Now open <code>app/config.php</code> and clear the <code>setup_code</code> value (leave it empty), so this page turns off.</div>
  <a class="btn btn-blue w-100" href="login.php">Go to admin login</a>
<?php else: ?>
  <?php if ($msg): ?><div class="alert alert-danger"><?= h($msg) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <div class="mb-3"><label class="form-label">Setup code (from app/config.php)</label><input class="form-control" type="password" name="setup_code" required></div>
    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" value="admin" required></div>
    <div class="mb-3"><label class="form-label">Password (10+ characters)</label><input class="form-control" type="password" name="password" required></div>
    <div class="mb-4"><label class="form-label">Repeat password</label><input class="form-control" type="password" name="confirm" required></div>
    <button class="btn btn-blue w-100 py-2">Save admin login</button>
  </form>
<?php endif; ?>
</div></body></html>
