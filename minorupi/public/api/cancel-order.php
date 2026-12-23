<?php
declare(strict_types=1);

/**
 * MINORUPI — Public REST API: Cancel Pending Order
 * POST /api/cancel-order
 */

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/api_auth.php';

mu_send_security_headers(true);

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use POST for this endpoint.'],
    ], 405);
}

try {
    $merchant = MinorUpiApiAuth::requireApiMerchant();
    $body = mu_read_json_body(8192);
    $orderId = trim((string)($body['order_id'] ?? ''));

    if ($orderId === '' || !preg_match('/^[A-Za-z0-9._\-]{3,64}$/', $orderId)) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'INVALID_ORDER_ID', 'message' => 'Provide a valid order_id.'],
        ], 400);
    }

    $orderDoc = MinorUpiFirebase::getDoc('orders/' . $orderId);
    if ($orderDoc === null || (string)($orderDoc['user_id'] ?? '') !== (string)$merchant['uid']) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'NOT_FOUND', 'message' => 'Order not found.'],
        ], 404);
    }

    if (($orderDoc['status'] ?? '') !== 'pending') {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'INVALID_STATE', 'message' => 'Only pending orders can be cancelled.'],
        ], 409);
    }

    $updated = MinorUpiFirebase::patchDoc('orders/' . $orderId, ['status' => 'cancelled'], ['status']);
    mu_json_response([
        'success' => true,
        'order'   => MinorUpiOrders::toApiPayload($updated),
    ]);
} catch (Throwable) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'SERVER_ERROR', 'message' => 'Could not cancel order.'],
    ], 500);
}
