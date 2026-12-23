<?php
declare(strict_types=1);

/**
 * MINORUPI — Public REST API: Create Payment Order
 * POST /api/create-order
 * Auth: Authorization: Bearer mu_live_... OR X-API-Key: mu_live_...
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
    $body = mu_read_json_body(16384);

    $orderDoc = MinorUpiOrders::createOrder($merchant, [
        'amount'         => $body['amount'] ?? '',
        'external_id'    => $body['external_id'] ?? $body['order_id'] ?? '',
        'note'           => $body['note'] ?? '',
        'customer_name'  => $body['customer_name'] ?? '',
        'redirect_url'   => $body['redirect_url'] ?? '',
        'webhook_url'    => $body['webhook_url'] ?? '',
        'expiry_minutes' => isset($body['expiry_minutes']) ? (int)$body['expiry_minutes'] : null,
    ], 'api');

    mu_json_response([
        'success' => true,
        'order'   => MinorUpiOrders::toApiPayload($orderDoc),
    ], 201);
} catch (RuntimeException $e) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'INVALID_REQUEST', 'message' => $e->getMessage()],
    ], 400);
} catch (Throwable) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'SERVER_ERROR', 'message' => 'Unable to create order right now.'],
    ], 500);
}
