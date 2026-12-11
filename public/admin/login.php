<?php
require __DIR__ . '/../../app/bootstrap.php';
if (is_admin()) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fails = (int) ($_SESSION['login_fails'] ?? 0);
    if (!csrf_ok()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($fails >= 5) {
        $error = 'Too many attempts. Close the browser and try again later.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM admins WHERE username = ?');
        $st->execute([trim((string) ($_POST['username'] ?? ''))]);
        $admin = $st->fetch();
        if ($admin && password_verify((string) ($_POST['password'] ?? ''), $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            unset($_SESSION['login_fails']);
            redirect('index.php');
        }
        $_SESSION['login_fails'] = $fails + 1;
        sleep(1);
        $error = 'Wrong username or password.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
  <title>Admin login</title>
  <link rel="stylesheet" href="../assets/vendor/bootstrap/bootstrap.min.css">
  <style>body{background:linear-gradient(160deg,#0f2a4a,#1f5fa8);min-height:100vh;display:grid;place-items:center;padding:16px;margin:0}.box{background:#fff;border-radius:16px;padding:36px;width:100%;max-width:400px;box-shadow:0 20px 50px rgba(0,0,0,.25)}.box img{width:100%;max-width:240px;display:block;margin:0 auto 24px}.btn-blue{background:#1f5fa8;color:#fff}.btn-blue:hover{background:#2a74c9;color:#fff}.form-control:focus{border-color:#1f5fa8;box-shadow:0 0 0 .2rem rgba(31,95,168,.2)}</style>
</head>
<body>
  <form class="box" method="post" action="login.php">
    <img src="../assets/images/logo-color.png" alt="Colm Benedict"><h1 class="h5 mb-4 text-center text-secondary fw-normal">Website admin login</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="u">Username</label><input class="form-control" id="u" name="username" required autofocus></div>
    <div class="mb-4"><label class="form-label" for="p">Password</label><input class="form-control" id="p" type="password" name="password" required></div>
    <button class="btn btn-blue w-100 py-2" type="submit">Log in</button>
  </form>
</body>
</html>
