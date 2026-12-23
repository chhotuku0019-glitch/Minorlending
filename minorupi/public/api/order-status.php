<?php
declare(strict_types=1);

/**
 * MINORUPI — Public REST API: Get Order Status
 * GET /api/order-status?order_id=MU-XXXXXXXXXX
 * Strictly scoped to the authenticated API key's owning merchant account.
 */

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/imap.php';
require_once __DIR__ . '/../../app/parser.php';
require_once __DIR__ . '/../../app/webhook.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/verify.php';
require_once __DIR__ . '/../../app/api_auth.php';

mu_send_security_headers(true);

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use GET for this endpoint.'],
    ], 405);
}

try {
    $merchant = MinorUpiApiAuth::requireApiMerchant();
    $orderId = trim((string)($_GET['order_id'] ?? ''));
    if ($orderId === '' || !preg_match('/^[A-Za-z0-9._\-]{3,64}$/', $orderId)) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'INVALID_ORDER_ID', 'message' => 'Provide a valid order_id query parameter.'],
        ], 400);
    }

    $orderDoc = MinorUpiFirebase::getDoc('orders/' . $orderId);
    if ($orderDoc === null || (string)($orderDoc['user_id'] ?? '') !== (string)$merchant['uid']) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'NOT_FOUND', 'message' => 'Order not found.'],
        ], 404);
    }

    $orderDoc = MinorUpiOrders::finalizeIfOverdue($orderDoc);
    mu_json_response([
        'success' => true,
        'order'   => MinorUpiOrders::toApiPayload($orderDoc),
    ]);
} catch (Throwable) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'SERVER_ERROR', 'message' => 'Unable to load order status.'],
    ], 500);
}
