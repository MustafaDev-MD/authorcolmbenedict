<?php
// Creates a pending order in the database and starts a Worldpay Hosted Payment Page.
// Worldpay values come from the admin dashboard (Settings).
require __DIR__ . '/../../app/bootstrap.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

function fail(int $code, string $message, array $details = []): void {
    http_response_code($code);
    echo json_encode(['error' => $message] + $details);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['csrf' => csrf_token(), 'signedIn' => current_customer() !== null]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'Method not allowed.');
$wp = worldpay_config();
if (empty($wp['api_user']) || empty($wp['api_password']) || empty($wp['merchant_entity'])) fail(503, 'Payments are not set up yet.');

$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in) || empty($in['items']) || !is_array($in['items'])) fail(400, 'Your cart is empty.');
if (!is_string($in['csrf'] ?? null) || !csrf_ok($in['csrf'])) {
    fail(403, 'Your checkout session expired. Please try again.', ['code' => 'session_expired']);
}

$products = [];
foreach (shop_data() as $p) $products[$p['id']] = $p;

$subtotal = 0; $physical = false; $lines = [];
foreach ($in['items'] as $item) {
    if (!is_array($item)) fail(400, 'Invalid cart item.');
    $id = (string) ($item['id'] ?? ''); $qty = (int) ($item['qty'] ?? 0);
    if (!isset($products[$id]) || $qty < 1 || $qty > 20) fail(400, 'Invalid cart item.');
    $p = $products[$id];
    $subtotal += $p['price'] * $qty;
    if ($p['shipping']) $physical = true;
    $lines[] = ['id' => $id, 'title' => $p['title'] . ' (' . $p['format'] . ')', 'qty' => $qty, 'price' => $p['price']];
}

$c = is_array($in['customer'] ?? null) ? $in['customer'] : [];
$customer = current_customer();
$customerId = $customer['id'] ?? null;
$customerField = static function (string $key) use ($c): string {
    $value = $c[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$name = $customer['name'] ?? $customerField('name');
$email = $customer['email'] ?? strtolower($customerField('email'));
$password = '';
if ($customerId === null) {
    if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        fail(400, 'Please enter your name and a valid email address.');
    }
    $password = $c['password'] ?? '';
    if (!is_string($password) || strlen($password) < 8) fail(400, 'Password must be at least 8 characters.');
    if (strlen($password) > 72 || str_contains($password, "\0")) fail(400, 'Please choose a shorter password.');
}

$address = $city = $postcode = $country = null;
$shipping = 0;
if ($physical) {
    $country = strtoupper($customerField('country'));
    $address = $customerField('address1');
    $city = $customerField('city');
    $postcode = $customerField('postcode');
    if (!in_array($country, ['GB', 'IE', 'US', 'OTHER'], true)) fail(400, 'Please choose a valid shipping country.');
    if ($address === '' || $city === '' || $postcode === '') fail(400, 'Please complete your shipping address.');
    $shipping = (int) ($country === 'GB' ? setting('shipping_uk', '399') : setting('shipping_intl', '899'));
}
$total = $subtotal + $shipping;
$reference = 'CB' . date('ymdHis') . bin2hex(random_bytes(3));
$token = bin2hex(random_bytes(16));

$db = db();
$newCustomer = $customerId === null;
try {
    $db->beginTransaction();
    if ($newCustomer) {
        $customerId = create_customer($name, $email, $password);
        if ($customerId === null) {
            $db->rollBack();
            fail(409, 'An account with this email already exists. Please log in to continue.');
        }
    }
    $db->prepare('INSERT INTO orders (reference,status,customer_id,customer_name,customer_email,address,city,postcode,country,items,subtotal,shipping,total,download_token,created_at)
                  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
       ->execute([$reference, 'pending', $customerId, $name, $email, $address, $city, $postcode, $country, json_encode($lines), $subtotal, $shipping, $total, $token, now()]);
    $orderId = (int) $db->lastInsertId();
    $db->commit();
} catch (PDOException $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Could not save checkout order ' . $reference . ': ' . $e->getMessage());
    fail(500, 'Your order could not be saved. Please try again.');
}
if ($newCustomer) {
    session_regenerate_id(true);
    $_SESSION['customer_id'] = $customerId;
}
session_write_close();

$site = rtrim(cfg('site_url'), '/');
$body = [
    'transactionReference' => $reference,
    'merchant' => ['entity' => $wp['merchant_entity']],
    'narrative' => ['line1' => 'Colm Benedict book'],
    'value' => ['currency' => cfg('currency'), 'amount' => $total],
    'hostedProperties' => ['showChangePaymentMethodButton' => 'true'],
    'resultURLs' => [
        'successURL' => $site . '/order-complete.php?t=' . $token, 'pendingURL' => $site . '/order-complete.php?t=' . $token,
        'failureURL' => $site . '/order-cancelled.php', 'errorURL' => $site . '/order-cancelled.php',
        'cancelURL' => $site . '/order-cancelled.php', 'expiryURL' => $site . '/order-cancelled.php',
    ],
];

$endpoint = rtrim((string) $wp['api_base'], '/') . '/payment_pages';
$payload = json_encode($body);
$paymentUrl = null;
// Retry creating the hosted page once for a temporary gateway error, using the same order.
for ($attempt = 1; $attempt <= 2; $attempt++) {
    $correlationId = $reference . '-' . $attempt;
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => $attempt === 1 ? 20 : 8,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode($wp['api_user'] . ':' . $wp['api_password']),
            'Content-Type: application/vnd.worldpay.payment_pages-v1.hal+json',
            'Accept: application/vnd.worldpay.payment_pages-v1.hal+json',
            'WP-CorrelationId: ' . $correlationId,
        ],
        CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$correlationId): int {
            if (preg_match('/^WP-CorrelationId:\s*([a-zA-Z0-9_-]{1,64})\s*$/i', $header, $matches)) {
                $correlationId = $matches[1];
            }
            return strlen($header);
        },
    ]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curlError = curl_errno($ch);
    curl_close($ch);
    $data = is_string($res) ? json_decode($res, true) : null;
    $url = $data['url'] ?? null;
    if ($code >= 200 && $code < 300 && is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL)) {
        $paymentUrl = $url;
        break;
    }
    $errorName = $data['errorName'] ?? '';
    $errorName = is_string($errorName) && preg_match('/^[A-Za-z0-9_-]{1,80}$/', $errorName) ? $errorName : 'unknown';
    error_log("Worldpay payment_pages order=$reference attempt=$attempt http=$code curl=$curlError error=$errorName correlation=$correlationId");
    $temporary = in_array($code, [502, 503, 504], true)
        || in_array($curlError, [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT], true);
    if (!$temporary || $attempt === 2) break;
    usleep(500000);
}

if ($paymentUrl === null) {
    $note = 'Could not start payment (HTTP ' . $code . ', cURL ' . $curlError . ', ' . $errorName . ', Worldpay reference ' . $correlationId . ')';
    $db->prepare("UPDATE orders SET status = 'failed', note = ? WHERE id = ? AND status = 'pending'")->execute([$note, $orderId]);
    fail(502, 'Worldpay could not open. Use the payment button to try again. Reference: ' . $reference);
}
$db->prepare('UPDATE orders SET payment_url = ? WHERE id = ?')->execute([$paymentUrl, $orderId]);
notify('New order ' . $reference, "Order $reference (pending payment)\n" . money($total) . " for $name <$email>\nCheck the dashboard for details.");
echo json_encode(['redirect' => $paymentUrl]);
