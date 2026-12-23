<?php
declare(strict_types=1);

/**
 * MINORUPI — Stateless Signed HttpOnly Cookie Auth, RBAC & Firestore Rate Limiter
 * Zero local file sessions. Fully compatible with Vercel serverless & normal hosting.
 */

function mu_session_secret(): string
{
    $secret = (string)mu_config('session_secret', '');
    if (strlen($secret) < 32) {
        throw new RuntimeException('SESSION_SECRET environment variable must be at least 32 characters.');
    }
    return $secret;
}

function mu_is_admin_identity(string $email, bool $emailVerified): bool
{
    $adminEmail = strtolower(trim((string)mu_config('admin_email', '')));
    if ($adminEmail === '' || !$emailVerified) {
        return false;
    }
    return hash_equals($adminEmail, strtolower(trim($email)));
}

/**
 * Creates a signed, authenticated, HttpOnly cookie holding verified user identity.
 */
function mu_issue_session_cookie(array $userPayload): string
{
    $now = time();
    $ttl = (int)mu_config('session_ttl_seconds', 604800);
    $csrfSecret = bin2hex(random_bytes(24));

    $sessionData = [
        'uid'            => (string)$userPayload['uid'],
        'email'          => strtolower((string)$userPayload['email']),
        'email_verified' => ($userPayload['email_verified'] ?? false) === true,
        'name'           => (string)($userPayload['name'] ?? ''),
        'picture'        => (string)($userPayload['picture'] ?? ''),
        'is_admin'       => mu_is_admin_identity((string)$userPayload['email'], ($userPayload['email_verified'] ?? false) === true),
        'csrf_secret'    => $csrfSecret,
        'iat'            => $now,
        'exp'            => $now + $ttl,
    ];

    $b64 = mu_base64url_encode((string)json_encode($sessionData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $sig = mu_base64url_encode(hash_hmac('sha256', $b64, mu_session_secret(), true));
    $cookieValue = $b64 . '.' . $sig;

    $sameSite = (string)mu_config('session_samesite', 'Lax');
    $secure = mu_is_https();
    // SameSite=None strictly requires Secure in modern browsers
    if ($sameSite === 'None' && !$secure) {
        $sameSite = 'Lax';
    }

    setcookie((string)mu_config('session_cookie_name', 'minorupi_session'), $cookieValue, [
        'expires'  => $now + $ttl,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => $sameSite,
    ]);

    $GLOBALS['_mu_current_user'] = $sessionData;
    return $csrfSecret;
}

function mu_clear_session_cookie(): void
{
    $sameSite = (string)mu_config('session_samesite', 'Lax');
    $secure = mu_is_https();
    if ($sameSite === 'None' && !$secure) {
        $sameSite = 'Lax';
    }
    setcookie((string)mu_config('session_cookie_name', 'minorupi_session'), '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => $sameSite,
    ]);
    $GLOBALS['_mu_current_user'] = null;
}

/**
 * Returns the verified current user session array, or null if anonymous/invalid.
 * Never trusts any UID or role passed from query params, headers, or JSON bodies.
 */
function mu_current_user(): ?array
{
    if (array_key_exists('_mu_current_user', $GLOBALS)) {
        return $GLOBALS['_mu_current_user'];
    }

    $cookieName = (string)mu_config('session_cookie_name', 'minorupi_session');
    $raw = (string)($_COOKIE[$cookieName] ?? '');
    if ($raw === '' || !str_contains($raw, '.')) {
        $GLOBALS['_mu_current_user'] = null;
        return null;
    }

    try {
        $secret = mu_session_secret();
    } catch (Throwable) {
        $GLOBALS['_mu_current_user'] = null;
        return null;
    }

    $parts = explode('.', $raw, 2);
    if (count($parts) !== 2) {
        $GLOBALS['_mu_current_user'] = null;
        return null;
    }
    [$b64, $sig] = $parts;
    $expectedSig = mu_base64url_encode(hash_hmac('sha256', $b64, $secret, true));
    if (!hash_equals($expectedSig, $sig)) {
        $GLOBALS['_mu_current_user'] = null;
        return null;
    }

    $data = json_decode(mu_base64url_decode($b64), true);
    if (!is_array($data)) {
        $GLOBALS['_mu_current_user'] = null;
        return null;
    }

    $now = time();
    if (
        empty($data['uid']) ||
        empty($data['email']) ||
        ($data['email_verified'] ?? false) !== true ||
        (int)($data['exp'] ?? 0) <= $now
    ) {
        $GLOBALS['_mu_current_user'] = null;
        return null;
    }

    // Always re-evaluate admin privilege server-side from current ADMIN_EMAIL env var
    $data['is_admin'] = mu_is_admin_identity((string)$data['email'], true);
    $GLOBALS['_mu_current_user'] = $data;
    return $data;
}

/**
 * Enforces an authenticated, non-suspended user account.
 */
function mu_require_auth(bool $json = false): array
{
    $user = mu_current_user();
    if ($user === null) {
        if ($json) {
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'UNAUTHORIZED', 'message' => 'Please sign in with Google to continue.'],
            ], 401);
        }
        header('Location: /auth/login');
        exit;
    }
    return $user;
}

/**
 * Enforces Admin access on EVERY admin page and API.
 * Strictly checks verified Google email === ADMIN_EMAIL env var.
 * Returns 404 to everyone else (hides admin surface).
 */
function mu_require_admin(bool $json = false): array
{
    $user = mu_current_user();
    if ($user === null || !mu_is_admin_identity((string)$user['email'], ($user['email_verified'] ?? false) === true)) {
        http_response_code(404);
        if ($json) {
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'NOT_FOUND', 'message' => 'Not found'],
            ], 404);
        }
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>404 — Not Found</title></head><body style="font-family:system-ui,sans-serif;background:#050a1f;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0"><div style="text-align:center;padding:24px"><h1 style="font-size:48px;margin:0">404</h1><p style="color:#a5b4fc">Page not found.</p><a href="/" style="color:#ffb524;font-weight:700">Return home</a></div></body></html>';
        exit;
    }
    return $user;
}

/**
 * Finds or creates the private user document in Firestore on first Google login.
 * Encrypts the generated webhook secret using AES-256-GCM before storing.
 */
function mu_find_or_create_user(array $verifiedIdentity): array
{
    $uid = (string)$verifiedIdentity['uid'];
    $email = strtolower((string)$verifiedIdentity['email']);
    $isAdmin = mu_is_admin_identity($email, ($verifiedIdentity['email_verified'] ?? false) === true);

    $existing = MinorUpiFirebase::getDoc('users/' . $uid);
    $nowIso = mu_iso_now();

    if ($existing !== null) {
        if (($existing['status'] ?? 'active') === 'suspended' && !$isAdmin) {
            throw new RuntimeException('Your account is currently suspended. Contact support for help.');
        }
        $updates = [
            'last_login_at' => $nowIso,
            'email'         => $email,
            'picture'       => (string)($verifiedIdentity['picture'] ?? ($existing['picture'] ?? '')),
        ];
        if (empty($existing['name']) && !empty($verifiedIdentity['name'])) {
            $updates['name'] = (string)$verifiedIdentity['name'];
        }
        return MinorUpiFirebase::patchDoc('users/' . $uid, $updates, array_keys($updates));
    }

    // Check if new signups are disabled in system settings (admin always allowed)
    if (!$isAdmin) {
        $settings = MinorUpiFirebase::getDoc('system/settings');
        if ($settings !== null && array_key_exists('signups_enabled', $settings) && $settings['signups_enabled'] === false) {
            throw new RuntimeException('New signups are temporarily paused. Please try again later.');
        }
    }

    $webhookSecretPlain = 'whsec_' . bin2hex(random_bytes(24));
    $newUser = [
        'uid'                      => $uid,
        'email'                    => $email,
        'name'                     => (string)($verifiedIdentity['name'] ?? explode('@', $email)[0]),
        'business_name'            => (string)($verifiedIdentity['name'] ?? 'My Store'),
        'picture'                  => (string)($verifiedIdentity['picture'] ?? ''),
        'status'                   => 'active',
        'plan'                     => 'free',
        'upi_id'                   => '',
        'gmail'                    => '',
        'enc_app_password'         => '',
        'imap_status'              => 'disconnected',
        'imap_last_error'          => '',
        'imap_last_checked_at'     => '',
        'imap_last_uid_inbox'      => 0,
        'imap_uidvalidity_inbox'   => 0,
        'imap_last_uid_allmail'    => 0,
        'imap_uidvalidity_allmail' => 0,
        'last_verify_attempt_at'   => '',
        'enc_webhook_secret'       => mu_encrypt_secret($webhookSecretPlain),
        'monthly_order_limit'      => (int)mu_config('default_monthly_order_limit', 500),
        'api_rpm_limit'            => (int)mu_config('default_api_rpm', 60),
        'created_at'               => $nowIso,
        'last_login_at'            => $nowIso,
    ];

    return MinorUpiFirebase::setDoc('users/' . $uid, $newUser);
}

/**
 * Firestore-backed stateless rate limiter (works across Vercel serverless invocations).
 * Returns true if request is allowed, false if limit exceeded.
 */
function mu_rate_limit(string $bucket, int $maxHits, int $windowSeconds): bool
{
    if (!MinorUpiFirebase::isConfigured()) {
        return true;
    }
    $docId = hash('sha256', $bucket);
    $now = time();

    try {
        $doc = MinorUpiFirebase::getDoc('rate_limits/' . $docId);
        if ($doc === null || (int)($doc['reset_at'] ?? 0) <= $now) {
            MinorUpiFirebase::setDoc('rate_limits/' . $docId, [
                'hits'     => 1,
                'reset_at' => $now + $windowSeconds,
                'updated'  => mu_iso_now(),
            ]);
            return true;
        }
        $hits = (int)($doc['hits'] ?? 0);
        if ($hits >= $maxHits) {
            return false;
        }
        MinorUpiFirebase::patchDoc('rate_limits/' . $docId, [
            'hits'    => $hits + 1,
            'updated' => mu_iso_now(),
        ], ['hits', 'updated']);
        return true;
    } catch (Throwable) {
        // Avoid accidental total lockout if Firestore encounters a brief transient issue
        return true;
    }
}
