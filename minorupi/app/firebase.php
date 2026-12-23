<?php
declare(strict_types=1);

/**
 * MINORUPI — Firebase Firestore REST API & Google ID Token Verifier
 * Pure PHP 8.1+ (cURL + OpenSSL). Zero gRPC dependency, works on Vercel & shared hosting.
 */

final class MinorUpiFirebase
{
    private static ?string $cachedAccessToken = null;
    private static int $cachedAccessTokenExp = 0;
    private static ?array $cachedGoogleCerts = null;
    private static int $cachedGoogleCertsExp = 0;

    public static function isConfigured(): bool
    {
        return (string)mu_config('firebase_project_id', '') !== ''
            && (string)mu_config('firebase_client_email', '') !== ''
            && (string)mu_config('firebase_private_key', '') !== '';
    }

    public static function projectId(): string
    {
        $pid = (string)mu_config('firebase_project_id', '');
        if ($pid === '') {
            throw new RuntimeException('FIREBASE_PROJECT_ID is not configured.');
        }
        return $pid;
    }

    public static function databaseId(): string
    {
        $dbId = trim((string)mu_config('firebase_database_id', '(default)'));
        if ($dbId === '') {
            return '(default)';
        }
        return $dbId;
    }

    private static function dbBaseUrl(): string
    {
        return 'https://firestore.googleapis.com/v1/projects/'
            . rawurlencode(self::projectId())
            . '/databases/'
            . rawurlencode(self::databaseId())
            . '/documents';
    }

    /**
     * Exchanges a Service Account RS256 JWT for a short-lived Google OAuth2 access token.
     */
    public static function getAccessToken(): string
    {
        $now = time();
        if (self::$cachedAccessToken !== null && $now < self::$cachedAccessTokenExp - 60) {
            return self::$cachedAccessToken;
        }

        $clientEmail = (string)mu_config('firebase_client_email', '');
        $privateKeyPem = (string)mu_config('firebase_private_key', '');
        if ($clientEmail === '' || $privateKeyPem === '') {
            throw new RuntimeException('Firebase service account credentials are missing.');
        }

        $header = mu_base64url_encode((string)json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = mu_base64url_encode((string)json_encode([
            'iss'   => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/datastore',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));

        $signingInput = $header . '.' . $claims;
        $keyRes = openssl_pkey_get_private($privateKeyPem);
        if ($keyRes === false) {
            throw new RuntimeException('Invalid FIREBASE_PRIVATE_KEY PEM format.');
        }
        $signature = '';
        $signed = openssl_sign($signingInput, $signature, $keyRes, OPENSSL_ALGO_SHA256);
        if (!$signed) {
            throw new RuntimeException('Failed to sign Firebase service account JWT.');
        }

        $jwt = $signingInput . '.' . mu_base64url_encode($signature);
        $postBody = http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]);

        $res = self::httpRequest('POST', 'https://oauth2.googleapis.com/token', [
            'Content-Type: application/x-www-form-urlencoded',
        ], $postBody, 12);

        if ($res['status'] < 200 || $res['status'] >= 300) {
            throw new RuntimeException('OAuth2 token exchange failed (HTTP ' . $res['status'] . ').');
        }
        $json = json_decode($res['body'], true);
        if (!is_array($json) || empty($json['access_token'])) {
            throw new RuntimeException('OAuth2 response missing access_token.');
        }

        self::$cachedAccessToken = (string)$json['access_token'];
        self::$cachedAccessTokenExp = $now + (int)($json['expires_in'] ?? 3600);
        return self::$cachedAccessToken;
    }

    /**
     * Verifies a Firebase Auth Google Sign-In ID token completely in PHP.
     * Enforces RS256 signature against Google's x509 certs, iss, aud, exp, sub,
     * google.com provider, and email_verified === true.
     */
    public static function verifyIdToken(string $idToken): array
    {
        $projectId = self::projectId();
        $segments = explode('.', trim($idToken));
        if (count($segments) !== 3) {
            throw new RuntimeException('Malformed Firebase ID token.');
        }

        [$b64Header, $b64Payload, $b64Sig] = $segments;
        $header = json_decode(mu_base64url_decode($b64Header), true);
        $payload = json_decode(mu_base64url_decode($b64Payload), true);
        $sig = mu_base64url_decode($b64Sig);

        if (!is_array($header) || !is_array($payload) || $sig === '') {
            throw new RuntimeException('Invalid ID token encoding.');
        }
        if (($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
            throw new RuntimeException('Unsupported ID token algorithm.');
        }

        $certs = self::getGooglePublicCerts();
        $kid = (string)$header['kid'];
        if (!isset($certs[$kid])) {
            // Force refresh once in case Google rotated signing keys
            self::$cachedGoogleCerts = null;
            $certs = self::getGooglePublicCerts();
            if (!isset($certs[$kid])) {
                throw new RuntimeException('Unknown Firebase token signing key.');
            }
        }

        $pubKey = openssl_pkey_get_public($certs[$kid]);
        if ($pubKey === false) {
            throw new RuntimeException('Unable to load Google public certificate.');
        }

        $verifyResult = openssl_verify($b64Header . '.' . $b64Payload, $sig, $pubKey, OPENSSL_ALGO_SHA256);
        if ($verifyResult !== 1) {
            throw new RuntimeException('ID token signature verification failed.');
        }

        $now = time();
        $leeway = 30;
        $exp = (int)($payload['exp'] ?? 0);
        $iat = (int)($payload['iat'] ?? 0);
        $authTime = (int)($payload['auth_time'] ?? 0);
        $aud = (string)($payload['aud'] ?? '');
        $iss = (string)($payload['iss'] ?? '');
        $sub = (string)($payload['sub'] ?? '');
        $email = strtolower(trim((string)($payload['email'] ?? '')));
        $emailVerified = ($payload['email_verified'] ?? false) === true;
        $provider = (string)($payload['firebase']['sign_in_provider'] ?? '');

        if ($exp <= $now - $leeway) {
            throw new RuntimeException('Firebase ID token has expired.');
        }
        if ($iat > $now + $leeway || $authTime > $now + $leeway) {
            throw new RuntimeException('Firebase ID token timestamp is invalid.');
        }
        if ($aud !== $projectId) {
            throw new RuntimeException('Firebase ID token audience mismatch.');
        }
        if ($iss !== 'https://securetoken.google.com/' . $projectId) {
            throw new RuntimeException('Firebase ID token issuer mismatch.');
        }
        if ($sub === '' || strlen($sub) > 128) {
            throw new RuntimeException('Invalid Firebase user subject.');
        }
        if ($provider !== 'google.com') {
            throw new RuntimeException('Only Google sign-in is permitted.');
        }
        if ($email === '' || !$emailVerified) {
            throw new RuntimeException('A verified Google email address is required.');
        }

        return [
            'uid'            => $sub,
            'email'          => $email,
            'email_verified' => true,
            'name'           => trim((string)($payload['name'] ?? explode('@', $email)[0])),
            'picture'        => mu_validate_safe_http_url((string)($payload['picture'] ?? ''), false) ?? '',
            'auth_time'      => $authTime,
        ];
    }

    private static function getGooglePublicCerts(): array
    {
        $now = time();
        if (self::$cachedGoogleCerts !== null && $now < self::$cachedGoogleCertsExp) {
            return self::$cachedGoogleCerts;
        }
        $url = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
        $res = self::httpRequest('GET', $url, [], null, 10);
        if ($res['status'] !== 200) {
            throw new RuntimeException('Unable to fetch Google verification certificates.');
        }
        $certs = json_decode($res['body'], true);
        if (!is_array($certs) || $certs === []) {
            throw new RuntimeException('Invalid Google certificate response.');
        }

        $maxAge = 3600;
        if (preg_match('/max-age=(\d+)/i', $res['headers'], $m)) {
            $maxAge = max(300, min(86400, (int)$m[1]));
        }
        self::$cachedGoogleCerts = $certs;
        self::$cachedGoogleCertsExp = $now + $maxAge;
        return $certs;
    }

    // -------------------------------------------------------------------------
    // Firestore Document CRUD
    // -------------------------------------------------------------------------

    public static function getDoc(string $path, ?string $transaction = null): ?array
    {
        $cleanPath = self::normalizeDocPath($path);
        $url = self::dbBaseUrl() . '/' . $cleanPath;
        if ($transaction !== null && $transaction !== '') {
            $url .= '?transaction=' . rawurlencode($transaction);
        }
        $res = self::authedRequest('GET', $url);
        if ($res['status'] === 404) {
            return null;
        }
        if ($res['status'] < 200 || $res['status'] >= 300) {
            throw new RuntimeException('Firestore GET failed (' . $res['status'] . ').');
        }
        $doc = json_decode($res['body'], true);
        return is_array($doc) ? self::decodeDocument($doc) : null;
    }

    public static function setDoc(string $path, array $data): array
    {
        $cleanPath = self::normalizeDocPath($path);
        $url = self::dbBaseUrl() . '/' . $cleanPath;
        $body = json_encode(['fields' => self::encodeFields($data)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $res = self::authedRequest('PATCH', $url, (string)$body);
        if ($res['status'] < 200 || $res['status'] >= 300) {
            throw new RuntimeException('Firestore SET failed (' . $res['status'] . ').');
        }
        $doc = json_decode($res['body'], true);
        return is_array($doc) ? self::decodeDocument($doc) : $data;
    }

    public static function patchDoc(string $path, array $data, ?array $maskFields = null): array
    {
        $cleanPath = self::normalizeDocPath($path);
        $fields = $maskFields ?? array_keys($data);
        $queryParts = [];
        foreach ($fields as $f) {
            $queryParts[] = 'updateMask.fieldPaths=' . rawurlencode((string)$f);
        }
        $url = self::dbBaseUrl() . '/' . $cleanPath . '?' . implode('&', $queryParts);
        $body = json_encode(['fields' => self::encodeFields($data)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $res = self::authedRequest('PATCH', $url, (string)$body);
        if ($res['status'] < 200 || $res['status'] >= 300) {
            throw new RuntimeException('Firestore PATCH failed (' . $res['status'] . ').');
        }
        $doc = json_decode($res['body'], true);
        return is_array($doc) ? self::decodeDocument($doc) : $data;
    }

    public static function deleteDoc(string $path): void
    {
        $cleanPath = self::normalizeDocPath($path);
        $url = self::dbBaseUrl() . '/' . $cleanPath;
        $res = self::authedRequest('DELETE', $url);
        if ($res['status'] !== 404 && ($res['status'] < 200 || $res['status'] >= 300)) {
            throw new RuntimeException('Firestore DELETE failed (' . $res['status'] . ').');
        }
    }

    /**
     * Runs a structured Firestore query with minimal read usage.
     * $filters: array of ['field' => 'user_id', 'op' => 'EQUAL', 'value' => 'abc']
     * $orderBy: array of ['field' => 'created_at', 'dir' => 'DESCENDING']
     */
    public static function query(string $collection, array $filters = [], array $orderBy = [], int $limit = 50, ?string $transaction = null): array
    {
        $url = self::dbBaseUrl() . ':runQuery';
        $sq = [
            'from' => [['collectionId' => $collection]],
            'limit' => max(1, min(500, $limit)),
        ];

        if (count($filters) === 1) {
            $sq['where'] = ['fieldFilter' => self::buildFieldFilter($filters[0])];
        } elseif (count($filters) > 1) {
            $sub = [];
            foreach ($filters as $flt) {
                $sub[] = ['fieldFilter' => self::buildFieldFilter($flt)];
            }
            $sq['where'] = ['compositeFilter' => ['op' => 'AND', 'filters' => $sub]];
        }

        if ($orderBy !== []) {
            $orders = [];
            foreach ($orderBy as $ord) {
                $orders[] = [
                    'field' => ['fieldPath' => (string)$ord['field']],
                    'direction' => strtoupper((string)($ord['dir'] ?? 'ASCENDING')) === 'DESCENDING' ? 'DESCENDING' : 'ASCENDING',
                ];
            }
            $sq['orderBy'] = $orders;
        }

        $payload = ['structuredQuery' => $sq];
        if ($transaction !== null && $transaction !== '') {
            $payload['transaction'] = $transaction;
        }

        $res = self::authedRequest('POST', $url, (string)json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        if ($res['status'] < 200 || $res['status'] >= 300) {
            throw new RuntimeException('Firestore QUERY failed (' . $res['status'] . ').');
        }

        $rows = json_decode($res['body'], true);
        if (!is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            if (isset($row['document']) && is_array($row['document'])) {
                $out[] = self::decodeDocument($row['document']);
            }
        }
        return $out;
    }

    /**
     * Transactions (beginTransaction -> commit) for atomic UTR & Message-ID locking.
     */
    public static function beginTransaction(): string
    {
        $url = self::dbBaseUrl() . ':beginTransaction';
        $res = self::authedRequest('POST', $url, (string)json_encode(['options' => ['readWrite' => new stdClass()]]));
        if ($res['status'] < 200 || $res['status'] >= 300) {
            throw new RuntimeException('Firestore beginTransaction failed (' . $res['status'] . ').');
        }
        $json = json_decode($res['body'], true);
        $tx = (string)($json['transaction'] ?? '');
        if ($tx === '') {
            throw new RuntimeException('Missing transaction token from Firestore.');
        }
        return $tx;
    }

    public static function commitWrites(array $writes, ?string $transaction = null): bool
    {
        $url = self::dbBaseUrl() . ':commit';
        $payload = ['writes' => $writes];
        if ($transaction !== null && $transaction !== '') {
            $payload['transaction'] = $transaction;
        }
        $res = self::authedRequest('POST', $url, (string)json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        if ($res['status'] === 409) {
            return false; // Transaction conflict / precondition failed
        }
        if ($res['status'] < 200 || $res['status'] >= 300) {
            throw new RuntimeException('Firestore commit failed (' . $res['status'] . ').');
        }
        return true;
    }

    public static function rollback(string $transaction): void
    {
        $url = self::dbBaseUrl() . ':rollback';
        try {
            self::authedRequest('POST', $url, (string)json_encode(['transaction' => $transaction]));
        } catch (Throwable) {
            // Ignore rollback errors
        }
    }

    public static function fullDocName(string $path): string
    {
        return 'projects/' . self::projectId() . '/databases/' . self::databaseId() . '/documents/' . self::normalizeDocPath($path);
    }

    /**
     * Build a Firestore write object for atomic commits (supports precondition exists: false).
     */
    public static function buildWriteUpdate(string $path, array $data, ?array $precondition = null): array
    {
        $w = [
            'update' => [
                'name'   => self::fullDocName($path),
                'fields' => self::encodeFields($data),
            ],
        ];
        if ($precondition !== null) {
            $w['currentDocument'] = $precondition;
        }
        return $w;
    }

    public static function buildWritePatch(string $path, array $data, array $maskFields, ?array $precondition = null): array
    {
        $w = [
            'update' => [
                'name'   => self::fullDocName($path),
                'fields' => self::encodeFields($data),
            ],
            'updateMask' => ['fieldPaths' => array_values($maskFields)],
        ];
        if ($precondition !== null) {
            $w['currentDocument'] = $precondition;
        }
        return $w;
    }

    public static function buildWriteDelete(string $path, ?array $precondition = null): array
    {
        $w = ['delete' => self::fullDocName($path)];
        if ($precondition !== null) {
            $w['currentDocument'] = $precondition;
        }
        return $w;
    }

    // -------------------------------------------------------------------------
    // Value Encoding / Decoding
    // -------------------------------------------------------------------------

    private static function buildFieldFilter(array $flt): array
    {
        return [
            'field' => ['fieldPath' => (string)$flt['field']],
            'op'    => (string)$flt['op'],
            'value' => self::encodeValue($flt['value']),
        ];
    }

    public static function encodeFields(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $out[(string)$k] = self::encodeValue($v);
        }
        return $out;
    }

    public static function encodeValue(mixed $value): array
    {
        if ($value === null) {
            return ['nullValue' => null];
        }
        if (is_bool($value)) {
            return ['booleanValue' => $value];
        }
        if (is_int($value)) {
            return ['integerValue' => (string)$value];
        }
        if (is_float($value)) {
            return ['doubleValue' => $value];
        }
        if (is_string($value)) {
            return ['stringValue' => $value];
        }
        if (is_array($value)) {
            if (array_is_list($value)) {
                $items = [];
                foreach ($value as $item) {
                    $items[] = self::encodeValue($item);
                }
                return ['arrayValue' => ['values' => $items]];
            }
            return ['mapValue' => ['fields' => self::encodeFields($value)]];
        }
        return ['stringValue' => (string)$value];
    }

    private static function decodeDocument(array $doc): array
    {
        $data = [];
        $fields = $doc['fields'] ?? [];
        if (is_array($fields)) {
            foreach ($fields as $k => $v) {
                $data[(string)$k] = self::decodeValue($v);
            }
        }
        if (!empty($doc['name'])) {
            $parts = explode('/', (string)$doc['name']);
            $data['_id'] = end($parts);
            $data['_path'] = implode('/', array_slice($parts, 5));
        }
        return $data;
    }

    private static function decodeValue(array $typed): mixed
    {
        if (array_key_exists('stringValue', $typed)) {
            return (string)$typed['stringValue'];
        }
        if (array_key_exists('integerValue', $typed)) {
            return (int)$typed['integerValue'];
        }
        if (array_key_exists('doubleValue', $typed)) {
            return (float)$typed['doubleValue'];
        }
        if (array_key_exists('booleanValue', $typed)) {
            return (bool)$typed['booleanValue'];
        }
        if (array_key_exists('nullValue', $typed)) {
            return null;
        }
        if (array_key_exists('timestampValue', $typed)) {
            return (string)$typed['timestampValue'];
        }
        if (array_key_exists('arrayValue', $typed)) {
            $vals = $typed['arrayValue']['values'] ?? [];
            $out = [];
            foreach ($vals as $item) {
                if (is_array($item)) {
                    $out[] = self::decodeValue($item);
                }
            }
            return $out;
        }
        if (array_key_exists('mapValue', $typed)) {
            $map = [];
            foreach (($typed['mapValue']['fields'] ?? []) as $mk => $mv) {
                if (is_array($mv)) {
                    $map[(string)$mk] = self::decodeValue($mv);
                }
            }
            return $map;
        }
        return null;
    }

    private static function normalizeDocPath(string $path): string
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/')), static fn(string $s): bool => $s !== ''));
        $encoded = array_map(static function (string $seg): string {
            if ($seg === '.' || $seg === '..' || str_contains($seg, "\0")) {
                throw new InvalidArgumentException('Invalid Firestore document path segment.');
            }
            return rawurlencode($seg);
        }, $segments);
        return implode('/', $encoded);
    }

    private static function authedRequest(string $method, string $url, ?string $body = null): array
    {
        $token = self::getAccessToken();
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ];
        return self::httpRequest($method, $url, $headers, $body, 15);
    }

    private static function httpRequest(string $method, string $url, array $headers, ?string $body, int $timeout): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize HTTP client.');
        }
        $respHeaders = '';
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$respHeaders): int {
                $respHeaders .= $headerLine;
                return strlen($headerLine);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $respBody = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($respBody === false) {
            throw new RuntimeException('HTTP request failed: ' . $err);
        }
        return [
            'status'  => $status,
            'body'    => (string)$respBody,
            'headers' => $respHeaders,
        ];
    }
}
