<?php
declare(strict_types=1);

/**
 * MINORUPI — Hashed Merchant API Key Management & Authentication
 * Plaintext API keys are generated once, returned once to the owner, and stored ONLY as SHA-256 hashes.
 */

final class MinorUpiApiAuth
{
    /**
     * Creates a new API key for a verified merchant. Returns ['plain_key' => ..., 'record' => ...].
     */
    public static function createKey(string $userId, string $label): array
    {
        $cleanLabel = trim($label);
        $cleanLabel = substr(preg_replace('/[\r\n\t]+/', ' ', $cleanLabel) ?? 'Default Key', 0, 60);
        if ($cleanLabel === '') {
            $cleanLabel = 'Default Key';
        }

        $plainKey = 'mu_live_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $plainKey);
        $keyId = 'AK-' . strtoupper(bin2hex(random_bytes(5)));
        $prefix = substr($plainKey, 0, 14) . '…' . substr($plainKey, -4);
        $nowIso = mu_iso_now();

        $record = [
            'key_id'       => $keyId,
            'user_id'      => $userId,
            'label'        => $cleanLabel,
            'key_prefix'   => $prefix,
            'key_hash'     => $hash,
            'status'       => 'active',
            'created_at'   => $nowIso,
            'last_used_at' => '',
            'revoked_at'   => '',
        ];

        // Document ID is the SHA-256 hash so authentication is a single O(1) getDoc read
        MinorUpiFirebase::setDoc('api_keys/' . $hash, $record);

        return [
            'plain_key' => $plainKey,
            'record'    => $record,
        ];
    }

    /**
     * Extracts API key from Authorization: Bearer or X-API-Key header.
     */
    public static function extractKeyFromRequest(): string
    {
        $authHeader = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
        if ($authHeader !== '' && preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
            return trim($m[1]);
        }
        $xKey = trim((string)($_SERVER['HTTP_X_API_KEY'] ?? ''));
        return $xKey;
    }

    /**
     * Authenticates an external REST API request and returns the owning merchant's user document.
     * Enforces active key, non-suspended account, and per-merchant RPM rate limit.
     */
    public static function requireApiMerchant(): array
    {
        $plainKey = self::extractKeyFromRequest();
        if ($plainKey === '' || !str_starts_with($plainKey, 'mu_live_') || strlen($plainKey) < 40) {
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'UNAUTHORIZED', 'message' => 'Missing or invalid API key. Pass Authorization: Bearer mu_live_... or X-API-Key.'],
            ], 401);
        }

        $hash = hash('sha256', $plainKey);
        $keyDoc = MinorUpiFirebase::getDoc('api_keys/' . $hash);
        if ($keyDoc === null || ($keyDoc['status'] ?? '') !== 'active') {
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'INVALID_API_KEY', 'message' => 'API key is invalid or has been revoked.'],
            ], 401);
        }

        $userId = (string)($keyDoc['user_id'] ?? '');
        $userDoc = $userId !== '' ? MinorUpiFirebase::getDoc('users/' . $userId) : null;
        if ($userDoc === null) {
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'Associated merchant account not found.'],
            ], 401);
        }
        if (($userDoc['status'] ?? 'active') === 'suspended') {
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'ACCOUNT_SUSPENDED', 'message' => 'This merchant account is suspended.'],
            ], 403);
        }

        $rpm = max(10, (int)($userDoc['api_rpm_limit'] ?? mu_config('default_api_rpm', 60)));
        if (!mu_rate_limit('api_rpm:' . $userId, $rpm, 60)) {
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'RATE_LIMITED', 'message' => 'Rate limit exceeded (' . $rpm . ' requests/minute).'],
            ], 429);
        }

        // Light touch update of last_used_at (skip if updated < 60s ago to save Firestore writes)
        $lastUsed = mu_parse_iso_utc((string)($keyDoc['last_used_at'] ?? ''));
        if ($lastUsed === null || (time() - $lastUsed->getTimestamp()) >= 60) {
            try {
                MinorUpiFirebase::patchDoc('api_keys/' . $hash, ['last_used_at' => mu_iso_now()], ['last_used_at']);
            } catch (Throwable) {
                // Non-fatal
            }
        }

        return $userDoc;
    }
}
