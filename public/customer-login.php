<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$fromCheckout = ($_GET['next'] ?? '') === 'checkout';
$destination = $fromCheckout ? 'checkout.php' : 'account.php';
if (current_customer()) redirect($destination);

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $fails = (int) ($_SESSION['cust_login_fails'] ?? 0);
    if (!csrf_ok()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($fails >= 5) {
        $error = 'Too many attempts. Please close the browser and try again later.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM customers WHERE email = ?');
        $st->execute([$email]);
        $cust = $st->fetch();
        if ($cust && password_verify((string) ($_POST['password'] ?? ''), $cust['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = (int) $cust['id'];
            unset($_SESSION['cust_login_fails']);
            redirect($destination);
        }
        $_SESSION['cust_login_fails'] = $fails + 1;
        sleep(1);
        $error = 'Wrong email or password.';
    }
}

layout_start(['title' => 'Log in | Colm Benedict', 'desc' => 'Log in to see your orders and downloads.', 'active' => 'account.php']);
?>
  <section class="page-section paper-white">
    <div class="container" style="max-width:520px">
      <h1 class="title mb-2">Log in</h1>
      <p class="mb-4">Log in to see your orders and eBook downloads.</p>
      <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
      <form method="post" action="customer-login.php<?= $fromCheckout ? '?next=checkout' : '' ?>" class="p-4 bg-white border rounded-3">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" value="<?= h($email) ?>" required autocomplete="email"></div>
        <div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" required autocomplete="current-password"></div>
        <button class="btn btn-book w-100">Log in</button>
      </form>
      <p class="mt-3 small">New here? <a href="register.php">Create an account</a>. Forgot your password? <a href="contact.php">Contact us</a> and we will help you.</p>
    </div>
  </section>
<?php layout_end(); ?>
