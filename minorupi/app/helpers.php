<?php
declare(strict_types=1);

/**
 * MINORUPI — Shared Security, Crypto, Encoding, Validation & Formatting Helpers
 */

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mu_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $fwd = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
    if ($fwd === 'https') {
        return true;
    }
    return ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
}

function mu_base_url(): string
{
    $configured = (string)mu_config('app_url', '');
    if ($configured !== '') {
        return $configured;
    }
    $scheme = mu_is_https() ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = trim(explode(',', $host)[0] ?? 'localhost');
    // Sanitize host header to prevent host-header injection
    if (!preg_match('/^[A-Za-z0-9.\-:]+$/', $host)) {
        $host = 'localhost';
    }
    return $scheme . '://' . $host;
}

function mu_client_ip(): string
{
    $candidates = [];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
        $candidates[] = trim($parts[0]);
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $candidates[] = trim((string)$_SERVER['REMOTE_ADDR']);
    }
    foreach ($candidates as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return $ip;
        }
    }
    return '0.0.0.0';
}

function mu_json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function mu_read_json_body(int $maxBytes = 65536): array
{
    $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    if (strlen($raw) > $maxBytes) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'PAYLOAD_TOO_LARGE', 'message' => 'Request body exceeds allowed size.'],
        ], 413);
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function mu_base64url_encode(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function mu_base64url_decode(string $str): string
{
    $remainder = strlen($str) % 4;
    if ($remainder !== 0) {
        $str .= str_repeat('=', 4 - $remainder);
    }
    $decoded = base64_decode(strtr($str, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

/**
 * Derive a 32-byte encryption key strictly from APP_ENC_KEY env var.
 * Never stores keys inside Firestore.
 */
function mu_enc_key_bytes(): string
{
    $rawHex = (string)mu_config('enc_key_hex', '');
    if ($rawHex === '') {
        throw new RuntimeException('APP_ENC_KEY environment variable is not configured.');
    }
    if (preg_match('/^[a-fA-F0-9]{64}$/', $rawHex)) {
        $bin = hex2bin($rawHex);
        if ($bin !== false && strlen($bin) === 32) {
            return $bin;
        }
    }
    // Accept high-entropy base64/passphrase fallback >= 32 chars derived via SHA-256
    if (strlen($rawHex) >= 32) {
        return hash('sha256', $rawHex, true);
    }
    throw new RuntimeException('APP_ENC_KEY must be a 64-character hex string (32 random bytes).');
}

/**
 * AES-256-GCM Authenticated Encryption for Gmail App Passwords & webhook secrets.
 * Output format: v1:<b64(iv)>:<b64(tag)>:<b64(ciphertext)>
 */
function mu_encrypt_secret(string $plaintext): string
{
    if ($plaintext === '') {
        return '';
    }
    $key = mu_enc_key_bytes();
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($ciphertext === false || strlen($tag) !== 16) {
        throw new RuntimeException('AES-256-GCM encryption failed.');
    }
    return 'v1:' . mu_base64url_encode($iv) . ':' . mu_base64url_encode($tag) . ':' . mu_base64url_encode($ciphertext);
}

function mu_decrypt_secret(string $encoded): string
{
    if ($encoded === '') {
        return '';
    }
    $parts = explode(':', $encoded);
    if (count($parts) !== 4 || $parts[0] !== 'v1') {
        return '';
    }
    $iv = mu_base64url_decode($parts[1]);
    $tag = mu_base64url_decode($parts[2]);
    $ciphertext = mu_base64url_decode($parts[3]);
    if (strlen($iv) !== 12 || strlen($tag) !== 16 || $ciphertext === '') {
        return '';
    }
    $key = mu_enc_key_bytes();
    $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $plaintext === false ? '' : $plaintext;
}

function mu_iso_now(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.u\Z');
}

function mu_parse_iso_utc(?string $iso): ?DateTimeImmutable
{
    if ($iso === null || trim($iso) === '') {
        return null;
    }
    try {
        $dt = new DateTimeImmutable(trim($iso), new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone('UTC'));
    } catch (Throwable) {
        return null;
    }
}

/**
 * Exact integer paise helpers (eliminates floating-point rounding bugs)
 */
function mu_amount_to_paise(string|int|float $amount): ?int
{
    $str = trim(str_replace(',', '', (string)$amount));
    if (!preg_match('/^\d{1,9}(?:\.(\d{1,2}))?$/', $str, $m)) {
        return null;
    }
    $parts = explode('.', $str);
    $rupees = (int)$parts[0];
    $paisePart = isset($parts[1]) ? str_pad($parts[1], 2, '0', STR_PAD_RIGHT) : '00';
    $total = ($rupees * 100) + (int)$paisePart;
    return $total > 0 ? $total : null;
}

function mu_paise_to_inr(int $paise): string
{
    $neg = $paise < 0 ? '-' : '';
    $abs = abs($paise);
    $rupees = intdiv($abs, 100);
    $rem = $abs % 100;
    return $neg . $rupees . '.' . str_pad((string)$rem, 2, '0', STR_PAD_LEFT);
}

function mu_random_id(string $prefix = 'ORD', int $hexBytes = 5): string
{
    return strtoupper($prefix) . '-' . strtoupper(bin2hex(random_bytes($hexBytes)));
}

function mu_validate_upi_id(string $upi): bool
{
    $upi = trim($upi);
    return (bool)preg_match('/^[a-zA-Z0-9._-]{2,64}@[a-zA-Z0-9.-]{2,40}$/', $upi);
}

function mu_validate_safe_http_url(?string $raw, bool $allowHttp = true): ?string
{
    $url = trim((string)$raw);
    if ($url === '') {
        return null;
    }
    if (strlen($url) > 1000) {
        return null;
    }
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return null;
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $allowedSchemes = $allowHttp ? ['https', 'http'] : ['https'];
    if (!in_array($scheme, $allowedSchemes, true)) {
        return null;
    }
    if (empty($parts['host'])) {
        return null;
    }
    return $url;
}

/**
 * Returns true ONLY if an IP address is a public routable IPv4/IPv6 address.
 * Blocks localhost, private RFC1918, link-local (169.254.169.254), multicast, reserved.
 */
function mu_is_public_ip(string $ip): bool
{
    return filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) !== false;
}

/**
 * Strict SSRF check for outbound webhook URLs (scheme + hostname + DNS resolution).
 * Returns resolved public IP if safe, or null if blocked.
 */
function mu_resolve_safe_webhook_target(string $url): ?array
{
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return null;
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if ($scheme !== 'https' && $scheme !== 'http') {
        return null;
    }
    $host = strtolower(trim((string)($parts['host'] ?? ''), '[]'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return null;
    }

    // If literal IP
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        if (!mu_is_public_ip($host)) {
            return null;
        }
        return ['host' => $host, 'ip' => $host, 'port' => (int)($parts['port'] ?? ($scheme === 'https' ? 443 : 80))];
    }

    // Resolve both A and AAAA records and verify ALL returned IPs are public
    $records = @dns_get_record($host, DNS_A | DNS_AAAA);
    if (!is_array($records) || $records === []) {
        $fallback = @gethostbynamel($host);
        if (!is_array($fallback) || $fallback === []) {
            return null;
        }
        foreach ($fallback as $ip) {
            if (!mu_is_public_ip($ip)) {
                return null;
            }
        }
        return ['host' => $host, 'ip' => $fallback[0], 'port' => (int)($parts['port'] ?? ($scheme === 'https' ? 443 : 80))];
    }

    $chosenIp = null;
    foreach ($records as $rec) {
        $ip = $rec['ip'] ?? $rec['ipv6'] ?? null;
        if (!is_string($ip) || !mu_is_public_ip($ip)) {
            return null; // Reject if ANY record resolves to private/internal IP
        }
        if ($chosenIp === null && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $chosenIp = $ip;
        }
    }
    if ($chosenIp === null) {
        $chosenIp = (string)($records[0]['ip'] ?? $records[0]['ipv6'] ?? '');
    }
    if ($chosenIp === '' || !mu_is_public_ip($chosenIp)) {
        return null;
    }

    return [
        'host' => $host,
        'ip'   => $chosenIp,
        'port' => (int)($parts['port'] ?? ($scheme === 'https' ? 443 : 80)),
    ];
}

function mu_send_security_headers(bool $isPrivate = false): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('X-XSS-Protection: 0');
    if (mu_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    if ($isPrivate) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Robots-Tag: noindex, nofollow');
    }
}
