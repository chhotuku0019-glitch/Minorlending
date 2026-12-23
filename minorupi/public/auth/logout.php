<?php
declare(strict_types=1);

/**
 * POST /auth/logout
 * Clears the signed HttpOnly session cookie after CSRF verification.
 */

require_once __DIR__ . '/../../app/bootstrap.php';
mu_send_security_headers(true);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'POST required.'],
    ], 405);
}

$body = mu_read_json_body(4096);
mu_require_csrf($body);
mu_clear_session_cookie();

mu_json_response([
    'success'  => true,
    'redirect' => '/',
]);
