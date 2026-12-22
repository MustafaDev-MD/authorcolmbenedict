<?php
require __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); redirect('settings.php'); }
    if (($_POST['section'] ?? '') === 'gateway') {
        set_setting('wp_mode', ($_POST['mode'] ?? '') === 'live' ? 'live' : 'test');
        set_setting('wp_api_user', trim((string) ($_POST['wp_api_user'] ?? '')));
        set_setting('wp_merchant_entity', trim((string) ($_POST['wp_merchant_entity'] ?? '')));
        $pass = trim((string) ($_POST['wp_api_password'] ?? ''));
        if ($pass !== '') set_setting('wp_api_password', $pass); // blank keeps the saved password
        flash('Payment settings saved.'); redirect('settings.php');
    }
    if (($_POST['section'] ?? '') === 'smtp') {
        set_setting('smtp_host', trim((string) ($_POST['smtp_host'] ?? '')));
        set_setting('smtp_port', (string) max(1, min(65535, (int) ($_POST['smtp_port'] ?? 587))));
        set_setting('smtp_secure', in_array($_POST['smtp_secure'] ?? '', ['ssl', 'tls', 'none'], true) ? $_POST['smtp_secure'] : 'tls');
        set_setting('smtp_user', trim((string) ($_POST['smtp_user'] ?? '')));
        $sp = (string) ($_POST['smtp_password'] ?? '');
        if ($sp !== '') set_setting('smtp_password', $sp); // blank keeps the saved password
        flash('Email (SMTP) settings saved. Send a test email to check them.'); redirect('settings.php');
    }
    if (($_POST['section'] ?? '') === 'smtp_test') {
        $to = notification_email();
        $ok = send_mail((string) $to, 'Test email from your website', "This is a test email from your website.\n\nIf you can read this, email sending is working.\n\nColm Benedict");
        flash($ok ? 'Test email sent to ' . $to . '. Check the inbox (and spam folder).' : 'Test email could not be sent. The reason is shown below the form.', $ok ? 'ok' : 'err');
        redirect('settings.php');
    }
    $uk = (float) str_replace(',', '', (string) ($_POST['shipping_uk'] ?? '0'));
    $intl = (float) str_replace(',', '', (string) ($_POST['shipping_intl'] ?? '0'));
    $email = trim((string) ($_POST['notify_email'] ?? ''));
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) { flash('Enter a valid email for orders and contact messages.', 'err'); redirect('settings.php'); }
    set_setting('shipping_uk', (string) (int) round($uk * 100));
    set_setting('shipping_intl', (string) (int) round($intl * 100));
    set_setting('notify_email', $email);
    flash('Settings saved.'); redirect('settings.php');
}
admin_start('Settings', 'settings.php');
$wp = worldpay_config();
$wpReady = $wp['api_user'] !== '' && $wp['api_password'] !== '' && $wp['merchant_entity'] !== '';
$isLive = str_contains($wp['api_base'], 'access.worldpay.com') && !str_contains($wp['api_base'], 'try.');
$modeNow = setting('wp_mode', '') ?: ($isLive ? 'live' : 'test');
?>
<div class="row g-4">
  <div class="col-lg-6"><div class="card-box h-100">
    <h2 class="h5 mb-3"><i class="bi bi-truck me-1"></i> Shipping and notifications</h2>
    <form method="post" action="settings.php">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Shipping, UK ($)</label><input class="form-control" name="shipping_uk" inputmode="decimal" value="<?= number_format((int) setting('shipping_uk', '399') / 100, 2, '.', '') ?>"></div>
      <div class="mb-3"><label class="form-label">Shipping, rest of the world ($)</label><input class="form-control" name="shipping_intl" inputmode="decimal" value="<?= number_format((int) setting('shipping_intl', '899') / 100, 2, '.', '') ?>"></div>
      <div class="mb-3"><label class="form-label" for="notify_email">Email for new orders and messages</label><input class="form-control" type="email" id="notify_email" name="notify_email" value="<?= h(notification_email()) ?>" required>
        <div class="form-text">Both the Home and Contact forms send messages here. Replies go to the visitor.</div></div>
      <button class="btn btn-brand">Save shipping and email</button>
    </form>
  </div></div>

  <div class="col-12"><div class="card-box">
    <h2 class="h5 mb-3" id="email"><i class="bi bi-envelope-at me-1"></i> Email sending (SMTP)</h2>
    <p class="small text-muted">Contact messages, order emails and password reset codes are sent from <strong><?= h(cfg('mail_from')) ?></strong>. Use the outgoing server details for this mailbox in cPanel. Leave the host blank to use the hosting server’s default mail service.</p>
    <form method="post" action="settings.php" autocomplete="off" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="section" value="smtp">
      <div class="col-md-5"><label class="form-label">Mail server (host)</label><input class="form-control" name="smtp_host" value="<?= h(setting('smtp_host')) ?>" placeholder="mail.authorcolmbenedict.com"></div>
      <div class="col-md-2"><label class="form-label">Port</label><input class="form-control" type="number" min="1" max="65535" name="smtp_port" value="<?= h(setting('smtp_port', '587')) ?>"></div>
      <div class="col-md-5"><label class="form-label">Encryption</label>
        <select class="form-select" name="smtp_secure">
          <?php foreach (['tls' => 'TLS (port 587, recommended)', 'ssl' => 'SSL (port 465)', 'none' => 'None (not recommended)'] as $v => $lbl): ?>
          <option value="<?= $v ?>" <?= setting('smtp_secure', 'tls') === $v ? 'selected' : '' ?>><?= h($lbl) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="smtp_user" value="<?= h(setting('smtp_user')) ?>" placeholder="info@authorcolmbenedict.com"></div>
      <div class="col-md-6"><label class="form-label">Password</label>
        <input class="form-control" type="password" name="smtp_password" value="" placeholder="<?= setting('smtp_password') !== '' ? 'Saved. Type to replace.' : 'Mailbox password' ?>">
        <div class="form-text">The saved password is never shown again. Leave blank to keep it.</div></div>
      <div class="col-12"><button class="btn btn-brand">Save email settings</button></div>
    </form>
    <form method="post" action="settings.php" class="mt-3">
      <?= csrf_field() ?><input type="hidden" name="section" value="smtp_test">
      <button class="btn btn-outline-primary btn-sm">Send test email</button>
      <span class="small text-muted ms-2">Test recipient: <?= h(notification_email()) ?></span>
    </form>
    <?php if (setting('smtp_last_error') !== ''): ?>
      <div class="alert alert-danger mt-3 mb-0 small"><strong>Last email error:</strong> <?= h(setting('smtp_last_error')) ?></div>
    <?php endif; ?>
  </div></div>
  <div class="col-lg-6"><div class="card-box h-100">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h5 mb-0"><i class="bi bi-credit-card me-1"></i> Payment gateway (Worldpay)</h2>
      <?= $wpReady ? '<span class="badge bg-success">Keys saved</span>' : '<span class="badge bg-warning text-dark">Not set up</span>' ?>
    </div>
    <form method="post" action="settings.php" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="section" value="gateway">
      <div class="mb-3"><label class="form-label">Mode</label>
        <select class="form-select" name="mode">
          <option value="test" <?= $modeNow === 'test' ? 'selected' : '' ?>>Test (no real money)</option>
          <option value="live" <?= $modeNow === 'live' ? 'selected' : '' ?>>Live (real payments)</option>
        </select>
      </div>
      <div class="mb-3"><label class="form-label">API username</label><input class="form-control" name="wp_api_user" value="<?= h($wp['api_user']) ?>"></div>
      <div class="mb-3"><label class="form-label">API password</label>
        <input class="form-control" type="password" name="wp_api_password" value="" placeholder="<?= $wp['api_password'] !== '' ? 'Saved. Type to replace.' : 'Paste the API password' ?>">
        <div class="form-text">For security the saved password is never shown again. Leave blank to keep it.</div>
      </div>
      <div class="mb-4"><label class="form-label">Merchant entity</label><input class="form-control" name="wp_merchant_entity" value="<?= h($wp['merchant_entity']) ?>"></div>
      <button class="btn btn-brand">Save payment settings</button>
    </form>
    <p class="small text-muted mt-3 mb-0">Get these from your Worldpay dashboard (Developer Tools). Start in Test mode, make a test order, then switch to Live.</p>
    <hr>
    <h3 class="h6">Automatic payment confirmation</h3>
    <p class="small mb-2">Paste this address into Worldpay as the event notification (webhook) URL. When a payment is approved, the order is marked paid and the eBook link is emailed automatically.</p>
    <code class="d-block text-break small p-2 rounded bg-light mb-2"><?= h(rtrim((string) cfg('site_url'), '/') . '/api/worldpay-webhook.php?key=' . webhook_key()) ?></code>
    <p class="small text-muted mb-0">Keep this address private. Anyone with it could mark orders as paid.</p>
  </div></div>
</div>
<p class="small text-muted mt-4">Site address: <?= h(cfg('site_url')) ?> (set in <code>app/config.php</code>).</p>
<?php admin_end(); ?>
