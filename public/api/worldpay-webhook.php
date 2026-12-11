<?php
// Worldpay calls this address when a payment event happens. It marks the order paid automatically.
// Set the address in the Worldpay dashboard as: https://YOUR-SITE/api/worldpay-webhook.php?key=KEY
// The KEY is shown on the Settings page of the admin dashboard.
require __DIR__ . '/../../app/bootstrap.php';
header('Content-Type: application/json');

function reply(int $code, array $body): void {
    http_response_code($code);
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, ['error' => 'Method not allowed']);
if (!hash_equals(webhook_key(), (string) ($_GET['key'] ?? ''))) reply(403, ['error' => 'Forbidden']);

$data = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($data)) reply(400, ['error' => 'Invalid body']);

$ev = is_array($data['eventDetails'] ?? null) ? $data['eventDetails'] : $data;
$ref = (string) ($ev['transactionReference'] ?? '');
$type = (string) ($ev['type'] ?? '');

if (preg_match('/^CB[0-9A-Za-z]{1,62}$/', $ref)) {
    if ($type === 'authorized') {
        mark_order_paid($ref, 'Worldpay authorised');
    } elseif (in_array($type, ['refused', 'error', 'expired', 'cancelled'], true)) {
        db()->prepare("UPDATE orders SET status = 'failed' WHERE reference = ? AND status = 'pending'")->execute([$ref]);
    }
}
// Always acknowledge, otherwise Worldpay keeps retrying.
reply(200, ['received' => true]);
