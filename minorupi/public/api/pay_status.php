<?php
declare(strict_types=1);

/**
 * MINORUPI — Public Pay Page Status Polling Endpoint
 * Returns ONLY public checkout state for the requested order ID.
 * Triggers a cooldown-gated merchant verification check at most once every 9s.
 */

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/imap.php';
require_once __DIR__ . '/../../app/parser.php';
require_once __DIR__ . '/../../app/webhook.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/verify.php';

mu_send_security_headers(true);

$orderId = trim((string)($_GET['order_id'] ?? $_GET['id'] ?? ''));
if ($orderId === '' || !preg_match('/^[A-Za-z0-9._\-]{3,64}$/', $orderId)) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'INVALID_ORDER_ID', 'message' => 'Invalid order ID.'],
    ], 400);
}

$ip = mu_client_ip();
if (!mu_rate_limit('pay_poll:' . $ip . ':' . $orderId, 40, 60)) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'RATE_LIMITED', 'message' => 'Too many status checks. Please wait a moment.'],
    ], 429);
}

try {
    $orderDoc = MinorUpiFirebase::getDoc('orders/' . $orderId);
    if ($orderDoc === null) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'NOT_FOUND', 'message' => 'Order not found.'],
        ], 404);
    }

    $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $graceDt = MinorUpiOrders::graceExpiresAt($orderDoc);

    if (($orderDoc['status'] ?? '') === 'pending' && !empty($orderDoc['user_id'])) {
        if ($graceDt !== null && $nowUtc > $graceDt) {
            // Past 60s grace: run one final Gmail verification check before expiring
            $orderDoc = MinorUpiOrders::finalizeIfOverdue($orderDoc);
        } else {
            // Inside active or 60s grace window: cooldown-gated check for the owning merchant
            $check = MinorUpiVerify::verifyMerchantOrders((string)$orderDoc['user_id'], false);
            if (!empty($check['matched'])) {
                $fresh = MinorUpiFirebase::getDoc('orders/' . $orderId);
                if ($fresh !== null) {
                    $orderDoc = $fresh;
                }
            }
        }
    }

    mu_json_response([
        'success' => true,
        'order'   => MinorUpiOrders::toPublicPayPayload($orderDoc),
    ]);
} catch (Throwable) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'SERVER_ERROR', 'message' => 'Could not fetch order status.'],
    ], 500);
}
