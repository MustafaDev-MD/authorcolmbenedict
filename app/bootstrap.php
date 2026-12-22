<?php
declare(strict_types=1);

if (!defined('ROOT')) define('ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Karachi');
$CONFIG = require ROOT . '/app/config.php';

if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('colmsess');
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function cfg(string $key, $default = null) { global $CONFIG; return $CONFIG[$key] ?? $default; }
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(int $pence): string { return cfg('currency_symbol') . number_format($pence / 100, 2); }
function now(): string { return date('Y-m-d H:i:s'); }
function redirect(string $url): void { header('Location: ' . $url); exit; }

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dir = ROOT . '/data';
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $pdo = new PDO('sqlite:' . $dir . '/site.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void {
    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY, slug TEXT UNIQUE NOT NULL, title TEXT NOT NULL, format TEXT NOT NULL,
    price INTEGER NOT NULL, description TEXT, image TEXT, shipping INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1, sort INTEGER NOT NULL DEFAULT 0);
CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY, slug TEXT UNIQUE NOT NULL, title TEXT NOT NULL, excerpt TEXT, body TEXT,
    image TEXT, published INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS faqs (id INTEGER PRIMARY KEY, question TEXT NOT NULL, answer TEXT NOT NULL, sort INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1);
CREATE TABLE IF NOT EXISTS pages (slug TEXT PRIMARY KEY, title TEXT NOT NULL, body TEXT NOT NULL, updated_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY, reference TEXT UNIQUE NOT NULL, status TEXT NOT NULL, customer_name TEXT, customer_email TEXT,
    address TEXT, city TEXT, postcode TEXT, country TEXT, items TEXT, subtotal INTEGER, shipping INTEGER, total INTEGER, payment_url TEXT, note TEXT, created_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS messages (id INTEGER PRIMARY KEY, name TEXT, email TEXT, subject TEXT, message TEXT, is_read INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT);
CREATE TABLE IF NOT EXISTS customers (id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL,
    session_version INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS customer_password_resets (id TEXT PRIMARY KEY, customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    code_hash TEXT NOT NULL, expires_at INTEGER NOT NULL, attempts INTEGER NOT NULL DEFAULT 0);
CREATE INDEX IF NOT EXISTS customer_password_resets_customer ON customer_password_resets (customer_id);
CREATE INDEX IF NOT EXISTS customer_password_resets_expiry ON customer_password_resets (expires_at);
CREATE TABLE IF NOT EXISTS password_reset_limits (key TEXT PRIMARY KEY, attempts INTEGER NOT NULL, expires_at INTEGER NOT NULL, next_request_at INTEGER NOT NULL);
CREATE INDEX IF NOT EXISTS password_reset_limits_expiry ON password_reset_limits (expires_at);
SQL);
    add_column($pdo, 'products', 'file', 'TEXT');
    add_column($pdo, 'orders', 'download_token', 'TEXT');
    add_column($pdo, 'orders', 'paid_at', 'TEXT');
    add_column($pdo, 'orders', 'download_expires_at', 'TEXT');
    add_column($pdo, 'orders', 'download_count', 'INTEGER NOT NULL DEFAULT 0');
    add_column($pdo, 'orders', 'customer_id', 'INTEGER');
    add_column($pdo, 'customers', 'session_version', 'INTEGER NOT NULL DEFAULT 0');
    // One-time: paid orders from before the 24-hour rule get a 24-hour window from now.
    if (!$pdo->query("SELECT value FROM settings WHERE key = 'download_rules_done'")->fetchColumn()) {
        $pdo->exec("UPDATE orders SET download_expires_at = '" . date('Y-m-d H:i:s', time() + 86400) . "' WHERE status = 'paid' AND download_expires_at IS NULL");
        $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)")->execute(['download_rules_done', '1']);
    }
    // One-time: contact email for new orders and messages.
    if (!$pdo->query("SELECT value FROM settings WHERE key = 'contact_email_done'")->fetchColumn()) {
        $pdo->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)")->execute(['notify_email', 'info@authorcolmbenedict.com']);
        $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)")->execute(['contact_email_done', '1']);
    }
    $seed = require ROOT . '/app/seed.php';
    if ((int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO products (slug,title,format,price,description,image,shipping,active,sort) VALUES (?,?,?,?,?,?,?,1,?)');
        foreach ($seed['products'] as $i => $p) $st->execute([$p['slug'], $p['title'], $p['format'], $p['price'], $p['desc'], null, $p['shipping'] ? 1 : 0, $i]);
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO posts (slug,title,excerpt,body,published,created_at) VALUES (?,?,?,?,1,?)');
        foreach ($seed['posts'] as $p) $st->execute([$p['slug'], $p['title'], $p['excerpt'], $p['body'], now()]);
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM faqs')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO faqs (question,answer,sort,active) VALUES (?,?,?,1)');
        foreach ($seed['faqs'] as $i => $f) $st->execute([$f['q'], $f['a'], $i]);
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO pages (slug,title,body,updated_at) VALUES (?,?,?,?)');
        foreach ($seed['pages'] as $slug => $p) $st->execute([$slug, $p['title'], $p['body'], now()]);
    }
    $ins = $pdo->prepare('INSERT OR IGNORE INTO settings (key,value) VALUES (?,?)');
    foreach ($seed['settings'] as $k => $v) $ins->execute([$k, $v]);
    // One-time switch: the website sells the eBook only. Admin can turn the paperback back on later.
    $done = $pdo->query("SELECT value FROM settings WHERE key = 'ebook_only_done'")->fetchColumn();
    if ($done === false) {
        $pdo->exec("UPDATE products SET active = 0 WHERE slug = 'paperback'");
        $ins->execute(['ebook_only_done', '1']);
    }
}

function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT key,value FROM settings')->fetchAll() as $r) $cache[$r['key']] = (string) $r['value'];
    }
    return $cache[$key] ?? $default;
}
function set_setting(string $key, string $value): void {
    db()->prepare('INSERT INTO settings (key,value) VALUES (?,?) ON CONFLICT(key) DO UPDATE SET value = excluded.value')->execute([$key, $value]);
}

// Worldpay settings: saved from the admin dashboard, falling back to app/config.php.
function worldpay_config(): array {
    $file = cfg('worldpay', []);
    $mode = setting('wp_mode', '');
    $base = $mode === 'live' ? 'https://access.worldpay.com' : ($mode === 'test' ? 'https://try.access.worldpay.com' : '');
    return [
        'api_base'        => $base ?: (string) ($file['api_base'] ?? ''),
        'api_user'        => setting('wp_api_user', '') ?: (string) ($file['api_user'] ?? ''),
        'api_password'    => setting('wp_api_password', '') ?: (string) ($file['api_password'] ?? ''),
        'merchant_entity' => setting('wp_merchant_entity', '') ?: (string) ($file['merchant_entity'] ?? ''),
    ];
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_ok($token = null): bool {
    $token = $token ?? ($_POST['csrf'] ?? null);
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function flash(?string $msg = null, string $type = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function is_admin(): bool { return !empty($_SESSION['admin_id']); }
function is_customer(): bool { return current_customer() !== null; }
function current_customer(): ?array {
    if (empty($_SESSION['customer_id'])) return null;
    $st = db()->prepare('SELECT id, name, email, session_version FROM customers WHERE id = ?');
    $st->execute([(int) $_SESSION['customer_id']]);
    $customer = $st->fetch();
    if (!$customer || (int) $customer['session_version'] !== (int) ($_SESSION['customer_session_version'] ?? 0)) {
        unset($_SESSION['customer_id'], $_SESSION['customer_session_version']);
        return null;
    }
    return $customer;
}
function sign_in_customer(int $id, int $version = 0): void {
    session_regenerate_id(true);
    $_SESSION['customer_id'] = $id;
    $_SESSION['customer_session_version'] = $version;
    unset($_SESSION['cust_login_fails'], $_SESSION['customer_password_reset']);
}
function create_customer(string $name, string $email, string $password): ?int {
    $db = db();
    $st = $db->prepare('INSERT INTO customers (name, email, password_hash, created_at) VALUES (?, ?, ?, ?) ON CONFLICT(email) DO NOTHING');
    $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), now()]);
    return $st->rowCount() === 1 ? (int) $db->lastInsertId() : null;
}
function require_admin(): void { if (!is_admin()) redirect('login.php'); }

function slugify(string $s): string {
    $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $s), '-'));
    return $slug !== '' ? $slug : 'item-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

function add_column(PDO $pdo, string $table, string $column, string $type): void {
    foreach ($pdo->query("PRAGMA table_info($table)") as $c) if ($c['name'] === $column) return;
    try {
        $pdo->exec("ALTER TABLE $table ADD COLUMN $column $type");
    } catch (PDOException $e) {
        // A concurrent request may have completed the same migration.
        foreach ($pdo->query("PRAGMA table_info($table)") as $c) if ($c['name'] === $column) return;
        throw $e;
    }
}

// eBook files are stored in data/downloads, which the web server cannot read. Only download.php serves them.
function upload_ebook(string $field, ?string $old = null): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return $old;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 50 * 1024 * 1024) throw new RuntimeException('The eBook upload failed or is over 50 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['application/pdf' => 'pdf', 'application/epub+zip' => 'epub'][$mime] ?? null;
    if ($ext === null) throw new RuntimeException('The eBook must be a PDF or EPUB file.');
    $dir = ROOT . '/data/downloads';
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('The eBook could not be saved.');
    if ($old) @unlink($dir . '/' . basename($old));
    return $name;
}

// Secret that Worldpay must send back in the webhook URL. Created once, shown on the Settings page.
function webhook_key(): string {
    $k = setting('wp_webhook_key', '');
    if ($k === '') { $k = bin2hex(random_bytes(20)); set_setting('wp_webhook_key', $k); }
    return $k;
}

// Marks an order paid (once), emails the eBook link to the customer and tells the admin.
function mark_order_paid(string $reference, string $source): bool {
    $db = db();
    $st = $db->prepare('SELECT * FROM orders WHERE reference = ?');
    $st->execute([$reference]);
    $o = $st->fetch();
    if (!$o || $o['status'] === 'paid') return false;
    $note = trim(($o['note'] ? $o['note'] . ' | ' : '') . $source . ' at ' . now());
    $paid = $db->prepare("UPDATE orders SET status = 'paid', note = ?, paid_at = ?, download_expires_at = ?, download_count = 0 WHERE id = ? AND status <> 'paid'");
    $paid->execute([$note, now(), download_expiry(), $o['id']]);
    if ($paid->rowCount() !== 1) return false;
    send_mail($o['customer_email'], 'Your eBook is ready: ' . $reference, download_email_body($o['customer_name'], $reference, $o['download_token']));
    notify('Payment received ' . $reference, "Order $reference is paid ($source).\n" . money((int) $o['total']) . " from " . $o['customer_name'] . "\nThe eBook link was emailed to the customer.");
    return true;
}

function download_link(string $token): string {
    return rtrim((string) cfg('site_url'), '/') . '/download.php?t=' . $token;
}

// The eBook link works once, and only for 24 hours after payment is confirmed.
function download_expiry(): string { return date('Y-m-d H:i:s', time() + 86400); }

function download_email_body(string $name, string $ref, string $token): string {
    return "Hello $name,\n\nThank you for your order $ref. Your payment has been confirmed.\n\n"
        . "Download your eBook here:\n" . download_link($token) . "\n\n"
        . "Important: this link works for 24 hours from the time your payment was confirmed, and it can be used once. "
        . "Please save the file to your device when you download it.\n\n"
        . "If the link has expired or the download failed, use the contact form on the website and we will send you a new one.\n\nColm Benedict";
}

function send_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool {
    $from = trim((string) cfg('mail_from'));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)
        || ($replyTo !== null && !filter_var($replyTo, FILTER_VALIDATE_EMAIL))
        || preg_match('/[\r\n\x00]/', $subject)) {
        set_setting('smtp_last_error', 'Invalid email address or subject (' . now() . ')');
        return false;
    }
    $subject = function_exists('mb_encode_mimeheader')
        ? mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n", 9)
        : '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'From' => 'Colm Benedict <' . $from . '>',
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'quoted-printable',
    ];
    if ($replyTo !== null) $headers['Reply-To'] = $replyTo;
    $body = quoted_printable_encode(str_replace(["\r\n", "\r", "\n"], ["\n", "\n", "\r\n"], $body));
    if (setting('smtp_host') !== '') return smtp_send($to, $subject, $body, $from, $headers);
    $sent = function_exists('mail') && @mail($to, $subject, $body, $headers);
    set_setting('smtp_last_error', $sent ? '' : 'Server mail failed. Configure SMTP below or check the hosting mail service (' . now() . ')');
    return $sent;
}

// Sends one plain-text email through the SMTP server set in Settings. Returns true when the server accepts it.
function smtp_send(string $to, string $subject, string $body, string $from, array $headers): bool {
    $host = trim((string) setting('smtp_host'));
    $port = (int) (setting('smtp_port', '') ?: 587);
    $secure = in_array(setting('smtp_secure', 'tls'), ['ssl', 'tls', 'none'], true) ? setting('smtp_secure', 'tls') : 'tls';
    $user = trim((string) setting('smtp_user'));
    $pass = (string) setting('smtp_password');
    $ourHost = (string) (parse_url((string) cfg('site_url'), PHP_URL_HOST) ?: 'localhost');

    $fail = function (string $why): bool { set_setting('smtp_last_error', $why . ' (' . now() . ')'); return false; };
    $errno = 0; $errstr = '';
    $sock = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15);
    if (!$sock) return $fail('Could not connect to ' . $host . ':' . $port . ' - ' . $errstr);
    stream_set_timeout($sock, 15);

    $read = function () use ($sock): string {
        $data = '';
        while (($line = fgets($sock, 1024)) !== false) { $data .= $line; if (isset($line[3]) && $line[3] === ' ') break; }
        return $data;
    };
    $send = function (string $line) use ($sock): void { fwrite($sock, $line . "\r\n"); };
    $ok = function (string $resp, array $codes): bool { return in_array((int) substr($resp, 0, 3), $codes, true); };

    $resp = $read();
    if (!$ok($resp, [220])) { fclose($sock); return $fail('Server greeting failed: ' . trim($resp)); }
    $send('EHLO ' . $ourHost); $resp = $read();
    if (!$ok($resp, [250])) { fclose($sock); return $fail('EHLO refused: ' . trim($resp)); }
    if ($secure === 'tls') {
        $send('STARTTLS'); $resp = $read();
        if (!$ok($resp, [220]) || !@stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($sock); return $fail('STARTTLS failed: ' . trim($resp)); }
        $send('EHLO ' . $ourHost); $resp = $read();
        if (!$ok($resp, [250])) { fclose($sock); return $fail('EHLO after TLS refused: ' . trim($resp)); }
    }
    if ($user !== '') {
        $send('AUTH LOGIN'); $resp = $read();
        if (!$ok($resp, [334])) { fclose($sock); return $fail('AUTH not accepted: ' . trim($resp)); }
        $send(base64_encode($user)); $resp = $read();
        if (!$ok($resp, [334])) { fclose($sock); return $fail('SMTP username rejected. Check the mailbox settings.'); }
        $send(base64_encode($pass)); $resp = $read();
        if (!$ok($resp, [235])) { fclose($sock); return $fail('Login failed. Check the username and password: ' . trim($resp)); }
    }
    $send('MAIL FROM:<' . $from . '>'); $resp = $read();
    if (!$ok($resp, [250])) { fclose($sock); return $fail('Sender rejected: ' . trim($resp)); }
    $send('RCPT TO:<' . $to . '>'); $resp = $read();
    if (!$ok($resp, [250, 251])) { fclose($sock); return $fail('Recipient rejected: ' . trim($resp)); }
    $send('DATA'); $resp = $read();
    if (!$ok($resp, [354])) { fclose($sock); return $fail('DATA refused: ' . trim($resp)); }

    $headers['Date'] = date('r');
    $headers['To'] = $to;
    $headers['Subject'] = $subject;
    $headers['Message-ID'] = '<' . bin2hex(random_bytes(12)) . '@' . $ourHost . '>';
    $message = '';
    foreach ($headers as $key => $value) $message .= $key . ': ' . $value . "\r\n";
    $message .= "\r\n" . preg_replace('/^\./m', '..', $body) . "\r\n.";
    $send($message); $resp = $read();
    if (!$ok($resp, [250])) { fclose($sock); return $fail('Message rejected: ' . trim($resp)); }
    $send('QUIT'); $read();
    fclose($sock);
    set_setting('smtp_last_error', '');
    return true;
}

function upload_image(string $field, ?string $old = null): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return $old;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) throw new RuntimeException('The image upload failed or is over 5 MB.');
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if ($ext === null) throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    $dir = ROOT . '/public/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('The image could not be saved.');
    return 'uploads/' . $name;
}

function notification_email(): string {
    return trim(setting('notify_email')) ?: (string) cfg('mail_from');
}

function notify(string $subject, string $body, ?string $replyTo = null): bool {
    return send_mail(notification_email(), $subject, $body, $replyTo);
}

function shop_data(): array {
    $rows = db()->query('SELECT slug,title,format,price,description,image,shipping FROM products WHERE active = 1 ORDER BY sort, id')->fetchAll();
    return array_map(fn($r) => [
        'id' => $r['slug'], 'title' => $r['title'], 'format' => $r['format'], 'price' => (int) $r['price'],
        'image' => $r['image'] ?: 'assets/images/book-mockup.jpg', 'shipping' => (bool) $r['shipping'], 'desc' => (string) $r['description'],
    ], $rows);
}

function paragraphs(string $text): string {
    $out = '';
    foreach (preg_split('/\n\s*\n/', trim($text)) as $p) if (trim($p) !== '') $out .= '<p>' . nl2br(h(trim($p))) . "</p>\n";
    return $out;
}
