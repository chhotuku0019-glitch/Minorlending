<?php
declare(strict_types=1);

/**
 * POST /auth/session
 * Verifies a Firebase Google ID token on the server (RS256 + Google x509 certs),
 * creates/loads the user record in Firestore, and sets a signed HttpOnly cookie.
 */

require_once __DIR__ . '/../../app/bootstrap.php';
mu_send_security_headers(true);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'POST required.'],
    ], 405);
}

$body = mu_read_json_body(16384);
mu_require_csrf($body);

if (!MinorUpiFirebase::isConfigured()) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'SERVER_NOT_CONFIGURED', 'message' => 'Firebase service account is not configured.'],
    ], 500);
}

$ip = mu_client_ip();
if (!mu_rate_limit('auth_login:' . $ip, 20, 300)) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'RATE_LIMITED', 'message' => 'Too many sign-in attempts. Please wait a few minutes.'],
    ], 429);
}

$idToken = trim((string)($body['idToken'] ?? ''));
if ($idToken === '' || strlen($idToken) > 4096) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'INVALID_TOKEN', 'message' => 'Missing or invalid Google sign-in token.'],
    ], 400);
}

try {
    $verified = MinorUpiFirebase::verifyIdToken($idToken);
    $userDoc = mu_find_or_create_user($verified);

    // Issue signed HttpOnly Secure session cookie strictly from server-verified claims
    mu_issue_session_cookie([
        'uid'            => $verified['uid'],
        'email'          => $verified['email'],
        'email_verified' => true,
        'name'           => (string)($userDoc['name'] ?? $verified['name']),
        'picture'        => (string)($userDoc['picture'] ?? $verified['picture']),
    ]);

    mu_json_response([
        'success'  => true,
        'redirect' => '/dashboard/',
        'csrf'     => mu_csrf_token(),
    ]);
} catch (Throwable $e) {
    $msg = $e->getMessage();
    // Return concise safe message without leaking internals or stack traces
    $isPublicMsg = str_contains($msg, 'suspended') || str_contains($msg, 'paused') || str_contains($msg, 'verified Google');
    mu_json_response([
        'success' => false,
        'error'   => [
            'code'    => 'AUTH_FAILED',
            'message' => $isPublicMsg ? $msg : 'Google sign-in could not be verified. Please try again.',
        ],
    ], 401);
}
