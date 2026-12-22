<?php
declare(strict_types=1);

final class AuthorEmail {
    public function __construct(public string $text, public string $html) {}

    public function multipart(string $boundary): string {
        $body = '';
        foreach (['plain' => $this->text, 'html' => $this->html] as $format => $content) {
            $content = preg_replace('/\r\n?|\n/', "\r\n", $content);
            $body .= "--$boundary\r\nContent-Type: text/$format; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: quoted-printable\r\n\r\n"
                . quoted_printable_encode($content) . "\r\n";
        }
        return $body . "--$boundary--\r\n";
    }
}

function email_site(string $path = ''): string {
    return rtrim((string) cfg('site_url'), '/') . '/' . ltrim($path, '/');
}

// Use inline styles for email clients that discard the document head.
function email_button(string $url, string $label): string {
    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td align="center" bgcolor="#1d3685" style="border-radius:7px;mso-padding-alt:15px 24px">'
        . '<a href="' . h($url) . '" style="display:inline-block;padding:15px 24px;font:700 15px/20px Arial,sans-serif;'
        . 'color:#ffffff;text-decoration:none">' . h($label) . '</a></td></tr></table>';
}

// Only the template functions below supply the HTML fragment. All message data is escaped separately.
function email_layout(string $section, string $heading, string $preview, string $contentHtml, string $date = ''): string {
    $home = email_site();
    $date = $date ?: (new DateTimeImmutable('now', new DateTimeZone('Europe/London')))->format('j M Y');
    ob_start();
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="x-apple-disable-message-reformatting">
  <title><?= h($heading) ?></title>
  <style>
    @media only screen and (max-width:540px) {
      .page {padding:12px 8px!important}
      .mast {padding:22px!important}
      .brand {width:155px!important;height:auto!important}
      .letter {padding:28px 22px 30px!important}
      .headline {font-size:29px!important;line-height:35px!important}
      .message {padding:18px!important}
      .action {display:block!important;padding:0 0 18px!important;text-align:left!important}
      .secondary {display:block!important;text-align:left!important}
      .date {font-size:12px!important}
    }
  </style>
</head>
<body style="margin:0;padding:0;background:#edf2f6;-webkit-text-size-adjust:100%">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all"><?= h($preview) ?></div>
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#edf2f6">
    <tr><td align="center" class="page" style="padding:36px 14px">
      <!--[if mso]><table role="presentation" width="612" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" style="width:100%;max-width:612px;table-layout:fixed;border-radius:14px;border:1px solid #dce5ee">
        <tr><td class="mast" bgcolor="#14235c" style="padding:27px 40px;background-color:#14235c;border-radius:13px 13px 0 0">
          <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr>
            <td valign="middle"><a href="<?= h($home) ?>" style="color:#ffffff;text-decoration:none"><img class="brand" src="<?= h(email_site('assets/images/logo-white.png')) ?>" alt="Colm Benedict · Author" width="198" height="50" style="display:block;border:0;color:#ffffff;font:700 17px/24px Arial,sans-serif"></a></td>
            <td valign="middle" align="right" class="date" style="color:#cedaf1;font:14px/20px Arial,sans-serif"><?= h($date) ?></td>
          </tr></table>
        </td></tr>
        <tr><td>
          <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr>
            <td width="64%" height="4" bgcolor="#1caad0" style="font-size:0;line-height:0">&nbsp;</td>
            <td width="36%" height="4" bgcolor="#43b58a" style="font-size:0;line-height:0">&nbsp;</td>
          </tr></table>
        </td></tr>
        <tr><td class="letter" style="padding:36px 40px 38px;color:#283953;font:16px/25px Arial,sans-serif;overflow-wrap:anywhere;word-wrap:break-word">
          <p style="margin:0 0 11px;font:700 11px/16px Arial,sans-serif;letter-spacing:2px;color:#096c80;text-transform:uppercase"><?= h($section) ?></p>
          <h1 class="headline" style="margin:0 0 24px;color:#14235c;font:normal 36px/43px Georgia,'Times New Roman',serif;overflow-wrap:anywhere;word-break:break-word"><?= h($heading) ?></h1>
          <?= $contentHtml ?>
        </td></tr>
        <tr><td align="center" bgcolor="#f8fafc" style="border-top:1px solid #e0e7ef;padding:19px 12px;border-radius:0 0 13px 13px;font:13px/20px Arial,sans-serif">
          <a href="<?= h($home) ?>" style="color:#415776;text-decoration:none"><?= h(parse_url($home, PHP_URL_HOST)) ?></a>
          <span style="color:#91a2b4">&nbsp; &bull; &nbsp;</span>
          <a href="<?= h(email_site('contact.php')) ?>" style="color:#415776;text-decoration:underline">Contact</a>
        </td></tr>
      </table>
      <!--[if mso]></td></tr></table><![endif]-->
    </td></tr>
  </table>
</body>
</html>
    <?php
    return trim((string) ob_get_clean());
}

function contact_email(array $m): AuthorEmail {
    $text = "From: {$m['name']} <{$m['email']}>\nSubject: {$m['subject']}\n\n{$m['message']}";
    $address = 'mailto:' . str_replace('%40', '@', rawurlencode($m['email']));
    $reply = $address . '?subject=' . rawurlencode('Re: ' . $m['subject']);
    $inbox = email_site('admin/messages.php?view=' . (int) $m['id']);
    $received = (new DateTimeImmutable($m['created_at']))->setTimezone(new DateTimeZone('Europe/London'));
    $initial = preg_match('/^\X/u', $m['name'], $letter) ? $letter[0] : '';
    $initial = function_exists('mb_strtoupper') ? mb_strtoupper($initial, 'UTF-8') : strtoupper($initial);
    ob_start();
    ?>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="table-layout:fixed">
      <tr>
        <td width="55" valign="middle">
          <table role="presentation" cellspacing="0" cellpadding="0" border="0" aria-hidden="true"><tr>
            <td width="42" height="42" align="center" bgcolor="#e0f3f8" style="border-radius:50%;color:#14597a;font:normal 23px/42px Georgia,serif"><?= h($initial) ?></td>
          </tr></table>
        </td>
        <td valign="middle" style="overflow-wrap:anywhere;word-break:break-word;font:15px/22px Arial,sans-serif">
          <strong style="color:#192c50;font-size:16px"><?= h($m['name']) ?></strong><br>
          <a href="<?= h($address) ?>" style="color:#176881;text-decoration:none"><?= h($m['email']) ?></a>
        </td>
      </tr>
      <tr><td colspan="2" height="24" style="font-size:0;line-height:0">&nbsp;</td></tr>
      <tr><td colspan="2" class="message" bgcolor="#f4f8fb" style="padding:22px 24px;border-left:3px solid #1caad0;border-radius:0 8px 8px 0;color:#263852;font:17px/28px Georgia,'Times New Roman',serif;overflow-wrap:anywhere;word-break:break-word">
        <div dir="auto"><?= nl2br(h($m['message']), false) ?></div>
      </td></tr>
    </table>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:28px"><tr>
      <td class="action" valign="middle"><?= email_button($reply, 'Reply to sender') ?></td>
      <td class="secondary" align="right" valign="middle"><a href="<?= h($inbox) ?>" style="color:#24447b;text-decoration:underline;font:14px/21px Arial,sans-serif">View in dashboard</a></td>
    </tr></table>
    <?php
    $html = email_layout('New website message', $m['subject'], 'A message from ' . $m['name'], (string) ob_get_clean(), $received->format('j M Y'));
    return new AuthorEmail($text . "\n\nView in dashboard: $inbox", $html);
}

function download_email_body(string $name, string $ref, string $token): AuthorEmail {
    $url = download_link($token);
    $help = email_site('contact.php');
    $intro = 'Thank you for your order. Your payment is confirmed.';
    $note = 'Your link works once and expires after 24 hours. Save the file to your device when you download it.';
    $text = "Hello $name,\n\n$intro\nOrder $ref\n\nDownload your eBook:\n$url\n\n$note\n\nNeed a new link? Contact us at $help\n\nColm Benedict";
    ob_start();
    ?>
    <p style="margin:0 0 12px">Hello <?= h($name) ?>,</p>
    <p style="margin:0 0 24px"><?= h($intro) ?></p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="table-layout:fixed"><tr>
      <td width="91" valign="top"><img width="74" height="98" src="<?= h(email_site('assets/images/book-cover.jpg')) ?>" alt="Book cover" style="display:block;border:0;border-radius:3px"></td>
      <td valign="middle" style="color:#14235c;font:normal 21px/26px Georgia,serif">Life as a Self Employed Spy<br><em>A Children’s War</em>
        <div style="margin-top:9px;color:#566681;font:13px/19px Arial,sans-serif;overflow-wrap:anywhere">Order <?= h($ref) ?></div>
      </td>
    </tr></table>
    <p style="margin:24px 0 20px"><?= h($note) ?></p>
    <?= email_button($url, 'Download your eBook') ?>
    <p style="margin:20px 0 0;color:#566681;font:14px/22px Arial,sans-serif">Need a new link? <a href="<?= h($help) ?>" style="color:#24447b">Contact us</a> with your order number.</p>
    <?php
    return new AuthorEmail($text, email_layout('Digital edition', 'Your eBook is ready', $note, (string) ob_get_clean()));
}

// Existing order, account and test notifications keep their original plain-text copy.
function notice_email(string $subject, string $text): AuthorEmail {
    $section = 'Website notification';
    $preview = $subject;
    $body = nl2br(h($text), false);
    if (str_starts_with($subject, 'Your Colm Benedict password')) {
        $section = 'Account security';
        if (preg_match('/\AYour password reset code is ([0-9]{6})\.\s+(.+)\z/s', $text, $matches)) {
            $subject = 'Your password reset code';
            $preview = 'Use this code within 10 minutes to reset your password.';
            $body = 'Enter this code on the password reset page.'
                . '<div style="margin:22px 0;padding:20px 8px;background:#edf6fb;border-radius:8px;text-align:center;'
                . 'font:700 32px/40px Arial,sans-serif;letter-spacing:5px;color:#14235c">' . h($matches[1]) . '</div>'
                . nl2br(h($matches[2]), false);
        }
    } elseif (preg_match('/\A(New order|Payment received) (CB[a-zA-Z0-9]+)\z/', $subject, $order)) {
        $section = 'Bookshop';
        $subject = $order[1];
        $preview = $subject === 'New order' ? 'Payment is pending for this order.' : 'Payment has been confirmed.';
        $body .= '<div style="height:22px"></div>' . email_button(email_site('admin/orders.php?id=' . $order[2]), 'View order');
    }
    return new AuthorEmail($text, email_layout($section, $subject, $preview, '<div style="font:16px/26px Arial,sans-serif">' . $body . '</div>'));
}
