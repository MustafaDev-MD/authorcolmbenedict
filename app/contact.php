<?php
declare(strict_types=1);

const CONTACT_LIMITS = ['name' => 120, 'email' => 254, 'subject' => 160, 'message' => 5000];

function send_contact_notification(int $id): bool {
    $db = db();
    // Claim a saved message once, even if two admins click retry together.
    $claim = $db->prepare("UPDATE messages SET email_status = 'sending' WHERE id = ? AND email_status IN ('pending', 'failed')");
    $claim->execute([$id]);
    if ($claim->rowCount() !== 1) return false;

    $st = $db->prepare('SELECT id, name, email, subject, message, created_at FROM messages WHERE id = ?');
    $st->execute([$id]);
    $m = $st->fetch();
    if (!$m) return false;
    try {
        $sent = notify('New website message: ' . $m['subject'], contact_email($m), $m['email']);
    } catch (Throwable $e) {
        error_log("Contact notification failed for message $id: " . get_class($e));
        $sent = false;
    }
    $db->prepare('UPDATE messages SET email_status = ? WHERE id = ?')->execute([$sent ? 'sent' : 'failed', $id]);
    return $sent;
}

function handle_contact_form(string $page): array {
    $form = ['action' => $page . '#contactForm', 'values' => [], 'error' => '', 'sent' => null];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $form['sent'] = $_SESSION['contact_result'][$page] ?? null;
        unset($_SESSION['contact_result'][$page]);
        return $form;
    }

    $form = submit_contact_form($page, $form);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($form['error'] !== '') http_response_code(422);
        echo json_encode(contact_feedback($form) + ['csrf' => csrf_token()]);
        exit;
    }

    // Keep the normal POST/redirect flow for browsers without JavaScript.
    if ($form['error'] !== '') return $form;
    $_SESSION['contact_result'][$page] = $form['sent'];
    header('Location: ' . $form['action'], true, 303);
    exit;
}

function submit_contact_form(string $page, array $form): array {
    foreach (CONTACT_LIMITS as $field => $limit) {
        $raw = $_POST[$field] ?? '';
        $value = is_string($raw) ? trim($raw) : '';
        if (!preg_match('/\A.{1,' . $limit . '}\z/us', $value) || str_contains($value, "\0")) {
            $form['error'] = 'Please complete all fields and check their length.';
        }
        $form['values'][$field] = substr($value, 0, $limit * 4);
    }
    $v = $form['values'];
    if (!csrf_ok()) {
        $form['error'] = 'Your session expired. Please submit the form again.';
    } elseif (($_POST['website'] ?? '') !== '') {
        $form['error'] = 'Your message could not be submitted. Please try again.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $form['error'] = 'Please enter a valid email address.';
    } elseif (preg_match('/[\r\n]/', $v['name'] . $v['subject'])) {
        $form['error'] = 'Please keep your name and subject on one line.';
    }
    if ($form['error'] !== '') return $form;

    // A second click while the mail server is responding must not create another message.
    $key = hash('sha256', $page . json_encode($v));
    $last = $_SESSION['last_contact'] ?? null;
    if ($last && $last['key'] === $key && $last['time'] > time() - 60) {
        $sent = $last['sent'];
    } else {
        try {
            $db = db();
            // Upgrade on the first real submission, keeping old messages untouched.
            add_column($db, 'messages', 'email_status', 'TEXT');
            $db->prepare("INSERT INTO messages (name,email,subject,message,created_at,email_status) VALUES (?,?,?,?,?,'pending')")
               ->execute([$v['name'], $v['email'], $v['subject'], $v['message'], now()]);
        } catch (PDOException $e) {
            error_log('Could not save contact message: ' . $e->getCode());
            $form['error'] = 'We could not save your message. Please try again shortly.';
            return $form;
        }
        $sent = send_contact_notification((int) $db->lastInsertId());
        $_SESSION['last_contact'] = ['key' => $key, 'time' => time(), 'sent' => $sent];
    }
    $form['sent'] = $sent;
    return $form;
}

function contact_feedback(array $form): array {
    if ($form['error'] !== '') return ['type' => 'danger', 'message' => $form['error']];
    return match ($form['sent']) {
        true => ['type' => 'success', 'message' => 'Thank you. Your message has been sent.'],
        false => ['type' => 'warning', 'message' => 'Your message was saved for Colm to read, but the email notification failed. You don’t need to send it again.'],
        default => ['type' => '', 'message' => ''],
    };
}

function render_contact_form(array $form): void {
    $v = $form['values'];
    $feedback = contact_feedback($form);
    ?>
    <form id="contactForm" method="post" action="<?= h($form['action']) ?>" aria-label="Send a message">
      <?= csrf_field() ?>
      <input type="text" name="website" hidden tabindex="-1" autocomplete="off" aria-hidden="true">
      <div id="contactFeedback" class="mx-auto" style="width: min(30rem, 100% - 2rem)" role="status" aria-atomic="true">
        <div class="alert<?= $feedback['type'] ? ' alert-' . h($feedback['type']) : '' ?>" <?= $feedback['type'] ? '' : 'hidden' ?>>
          <i class="bi me-1" aria-hidden="true"></i>
          <span><?= h($feedback['message']) ?></span>
          <button type="button" class="btn-close" aria-label="Dismiss message" hidden></button>
        </div>
      </div>
      <input class="form-control" name="name" type="text" placeholder="Name" aria-label="Name" autocomplete="name" maxlength="<?= CONTACT_LIMITS['name'] ?>" value="<?= h($v['name'] ?? '') ?>" required>
      <input class="form-control" name="email" type="email" placeholder="Email Address" aria-label="Email Address" autocomplete="email" maxlength="<?= CONTACT_LIMITS['email'] ?>" value="<?= h($v['email'] ?? '') ?>" required>
      <input class="form-control" name="subject" type="text" placeholder="Subject" aria-label="Subject" maxlength="<?= CONTACT_LIMITS['subject'] ?>" value="<?= h($v['subject'] ?? '') ?>" required>
      <textarea class="form-control" name="message" placeholder="Message" aria-label="Message" maxlength="<?= CONTACT_LIMITS['message'] ?>" required><?= h($v['message'] ?? '') ?></textarea>
      <button class="btn btn-send" type="submit">
        <span>Send Message <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></span>
        <span hidden>Sending… <span class="spinner-border spinner-border-sm ms-1" aria-hidden="true"></span></span>
      </button>
    </form>
    <script src="assets/js/contact.js" defer></script>
    <?php
}
