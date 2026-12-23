<?php
declare(strict_types=1);

/**
 * MINORUPI — Centralized Configuration & .env Loader
 * PHP 8.1+ compatible. Never hardcode production secrets here.
 */

if (!function_exists('mu_load_dotenv')) {
    function mu_load_dotenv(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));
            if ($key === '' || !preg_match('/^[A-Z0-9_]+$/', $key)) {
                continue;
            }
            if (
                strlen($val) >= 2 &&
                (($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                 ($val[0] === "'" && $val[strlen($val) - 1] === "'"))
            ) {
                $quote = $val[0];
                $val = substr($val, 1, -1);
                if ($quote === '"') {
                    $val = str_replace(['\\n', '\\r', '\\"', '\\\\'], ["\n", "\r", '"', '\\'], $val);
                }
            }
            // Existing server/platform environment variables always take precedence
            if (getenv($key) === false && !isset($_ENV[$key])) {
                $_ENV[$key] = $val;
                putenv($key . '=' . $val);
            }
        }
    }
}

mu_load_dotenv(dirname(__DIR__) . '/.env');

if (!function_exists('mu_env')) {
    function mu_env(string $key, string $default = ''): string
    {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null) {
            return $default;
        }
        return (string)$val;
    }
}

if (!function_exists('mu_config')) {
    function mu_config(?string $key = null, mixed $default = null): mixed
    {
        static $cfg = null;
        if ($cfg === null) {
            $rawDomains = mu_env('ALLOWED_EMAIL_DOMAINS', 'famapp.in,fam.community');
            $allowedDomains = [];
            foreach (explode(',', $rawDomains) as $d) {
                $clean = strtolower(trim($d));
                if ($clean !== '' && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $clean)) {
                    $allowedDomains[] = $clean;
                }
            }
            if ($allowedDomains === []) {
                $allowedDomains = ['famapp.in', 'fam.community'];
            }

            $privateKeyRaw = mu_env('FIREBASE_PRIVATE_KEY', '');
            $privateKey = str_replace('\\n', "\n", $privateKeyRaw);

            $sameSite = ucfirst(strtolower(trim(mu_env('SESSION_SAMESITE', 'Lax'))));
            if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
                $sameSite = 'Lax';
            }

            $cfg = [
                'app_name'                     => mu_env('APP_NAME', 'MINORUPI'),
                'app_env'                      => strtolower(mu_env('APP_ENV', 'production')),
                'app_url'                      => rtrim(mu_env('APP_URL', ''), '/'),
                'timezone'                     => mu_env('APP_TIMEZONE', 'Asia/Kolkata'),
                'admin_email'                  => strtolower(trim(mu_env('ADMIN_EMAIL', ''))),
                'enc_key_hex'                  => trim(mu_env('APP_ENC_KEY', '')),
                'session_secret'               => trim(mu_env('SESSION_SECRET', '')),
                'cron_secret'                  => trim(mu_env('CRON_SECRET', '')),
                'imap_test_secret'             => trim(mu_env('IMAP_TEST_SECRET', '')),
                'session_cookie_name'          => 'minorupi_session',
                'session_ttl_seconds'          => 60 * 60 * 24 * 7, // 7 days
                'session_samesite'             => $sameSite,
                'firebase_project_id'          => trim(mu_env('FIREBASE_PROJECT_ID', 'gen-lang-client-0632493897')),
                'firebase_database_id'         => trim(mu_env('FIREBASE_DATABASE_ID', 'ai-studio-minorupilandingp-c1c8ae05-751c-4fe2-8cc6-90933a593a04')),
                'firebase_client_email'        => trim(mu_env('FIREBASE_CLIENT_EMAIL', '')),
                'firebase_private_key'         => $privateKey,
                'firebase_web_api_key'         => trim(mu_env('FIREBASE_WEB_API_KEY', 'AIzaSyCe9CO91KLT1xT0TLpSrrn5wG8x0p4AphE')),
                'firebase_web_auth_domain'     => trim(mu_env('FIREBASE_WEB_AUTH_DOMAIN', 'gen-lang-client-0632493897.firebaseapp.com')),
                'firebase_web_app_id'          => trim(mu_env('FIREBASE_WEB_APP_ID', '1:121675493801:web:f8820b0c1bcce320bb54b8')),
                'firebase_storage_bucket'      => trim(mu_env('FIREBASE_STORAGE_BUCKET', 'gen-lang-client-0632493897.firebasestorage.app')),
                'firebase_messaging_sender_id' => trim(mu_env('FIREBASE_MESSAGING_SENDER_ID', '121675493801')),
                'allowed_email_domains'        => array_values(array_unique($allowedDomains)),
                'default_order_expiry_minutes' => max(1, min(1440, (int)mu_env('DEFAULT_ORDER_EXPIRY_MINUTES', '5'))),
                'max_paise_offset'             => max(1, min(99, (int)mu_env('MAX_PAISE_OFFSET', '20'))),
                'pay_poll_lock_seconds'        => 9, // Trigger merchant check at most once every 8-10 seconds
                'default_monthly_order_limit'  => 500,
                'default_api_rpm'              => 60,
                'telegram_url'                 => mu_env('TELEGRAM_URL', 'https://t.me/minorupi'),
            ];
        }

        if ($key === null) {
            return $cfg;
        }
        return $cfg[$key] ?? $default;
    }
}

date_default_timezone_set('UTC');
