<?php
declare(strict_types=1);

/**
 * MINORUPI — CSRF Protection (Origin Match + Timing-Safe HMAC Token)
 * Works statelessly using either the logged-in user's cookie csrf_secret
 * or a short-lived pre-auth HMAC token bound to SESSION_SECRET.
 */

function mu_csrf_token(): string
{
    $user = mu_current_user();
    $ts = (string)time();
    if ($user !== null && !empty($user['csrf_secret'])) {
        $sig = mu_base64url_encode(hash_hmac('sha256', $user['uid'] . '|' . $ts, (string)$user['csrf_secret'], true));
        return 'u.' . $ts . '.' . $sig;
    }
    $nonce = bin2hex(random_bytes(8));
    $sig = mu_base64url_encode(hash_hmac('sha256', 'anon|' . $nonce . '|' . $ts, mu_session_secret(), true));
    return 'a.' . $nonce . '.' . $ts . '.' . $sig;
}

function mu_verify_origin(): bool
{
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    if ($origin === '' || $origin === 'null') {
        return true;
    }
    $parsedHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
    if ($parsedHost === '') {
        return false;
    }

    $allowedHosts = [];
    foreach ([
        (string)($_SERVER['HTTP_HOST'] ?? ''),
        (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''),
        (string)(parse_url((string)mu_config('app_url', ''), PHP_URL_HOST) ?? ''),
    ] as $raw) {
        foreach (explode(',', $raw) as $part) {
            $h = strtolower(trim(explode(':', trim($part))[0] ?? ''));
            if ($h !== '') {
                $allowedHosts[$h] = true;
            }
        }
    }

    return isset($allowedHosts[$parsedHost]);
}

function mu_verify_csrf(?string $submittedToken = null): bool
{
    if (!mu_verify_origin()) {
        return false;
    }

    $token = $submittedToken;
    if ($token === null || $token === '') {
        $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '');
    }
    if ($token === '') {
        return false;
    }

    $now = time();
    $maxAge = 43200; // 12 hours
    $parts = explode('.', $token);

    if ($parts[0] === 'u' && count($parts) === 3) {
        $user = mu_current_user();
        if ($user === null || empty($user['csrf_secret'])) {
            return false;
        }
        $ts = (int)$parts[1];
        if ($ts <= 0 || $now - $ts > $maxAge || $ts > $now + 60) {
            return false;
        }
        $expected = mu_base64url_encode(hash_hmac('sha256', $user['uid'] . '|' . $parts[1], (string)$user['csrf_secret'], true));
        return hash_equals($expected, $parts[2]);
    }

    if ($parts[0] === 'a' && count($parts) === 4) {
        $ts = (int)$parts[2];
        if ($ts <= 0 || $now - $ts > $maxAge || $ts > $now + 60) {
            return false;
        }
        $expected = mu_base64url_encode(hash_hmac('sha256', 'anon|' . $parts[1] . '|' . $parts[2], mu_session_secret(), true));
        return hash_equals($expected, $parts[3]);
    }

    return false;
}

function mu_require_csrf(array $jsonBody = []): void
{
    $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $jsonBody['csrf_token'] ?? $_POST['csrf_token'] ?? '');
    if (!mu_verify_csrf($token)) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'CSRF_INVALID', 'message' => 'Invalid or expired security token. Please refresh and try again.'],
        ], 403);
    }
}
