<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
if (is_customer()) redirect('account.php');

$error = '';
$name = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $pass = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');
    if (!csrf_ok()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $error = 'Please enter your name and a valid email address.';
    } elseif (strlen($pass) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (strlen($pass) > 72 || str_contains($pass, "\0")) {
        $error = 'Please choose a shorter password.';
    } elseif ($pass !== $pass2) {
        $error = 'The two passwords do not match.';
    } else {
        $customerId = create_customer($name, $email, $pass);
        if ($customerId === null) {
            $error = 'An account with this email already exists. Please log in instead.';
        } else {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = $customerId;
            redirect('account.php');
        }
    }
}

layout_start(['title' => 'Create account | Colm Benedict', 'desc' => 'Create an account to see your orders and downloads.', 'active' => 'account.php']);
?>
  <section class="page-section paper-white">
    <div class="container" style="max-width:520px">
      <h1 class="title mb-2">Create your account</h1>
      <p class="mb-4">Your account keeps your orders and eBook downloads in one place.</p>
      <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
      <form method="post" action="register.php" class="p-4 bg-white border rounded-3">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="name">Full name</label><input class="form-control" id="name" name="name" type="text" value="<?= h($name) ?>" required autocomplete="name"></div>
        <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" value="<?= h($email) ?>" required autocomplete="email"></div>
        <div class="mb-3"><label class="form-label" for="password">Password (at least 8 characters)</label><input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
        <div class="mb-4"><label class="form-label" for="password2">Confirm password</label><input class="form-control" id="password2" name="password2" type="password" required minlength="8" autocomplete="new-password"></div>
        <button class="btn btn-book w-100">Create account</button>
      </form>
      <p class="mt-3 small">Already have an account? <a href="customer-login.php">Log in</a></p>
    </div>
  </section>
<?php layout_end(); ?>
