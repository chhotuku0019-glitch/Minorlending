<?php
declare(strict_types=1);

/**
 * Vercel Serverless PHP Entry Point
 * Routes all incoming requests strictly inside /public/ with path confinement.
 * On normal shared hosting / VPS, point DocumentRoot directly to /public/ instead.
 */

$publicRoot = realpath(__DIR__ . '/../public');
if ($publicRoot === false) {
    http_response_code(500);
    echo 'Application root not found.';
    exit;
}

$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($rawPath) ? rawurldecode($rawPath) : '/';
$path = '/' . ltrim($path, '/');

// Reject null bytes and traversal segments immediately
if (strpos($path, "\0") !== false || strpos($path, '..') !== false) {
    http_response_code(400);
    echo 'Bad request';
    exit;
}

// Explicit route map for clean URLs
$staticRoutes = [
    '/'                    => '/index.php',
    '/login'               => '/auth/login.php',
    '/auth/login'          => '/auth/login.php',
    '/auth/session'        => '/auth/session.php',
    '/auth/logout'         => '/auth/logout.php',
    '/docs'                => '/docs.php',
    '/dashboard'           => '/dashboard/index.php',
    '/dashboard/'          => '/dashboard/index.php',
    '/dashboard/connect'   => '/dashboard/connect.php',
    '/dashboard/links'     => '/dashboard/links.php',
    '/dashboard/orders'    => '/dashboard/orders.php',
    '/dashboard/logs'      => '/dashboard/logs.php',
    '/dashboard/developer' => '/dashboard/developer.php',
    '/dashboard/profile'   => '/dashboard/profile.php',
    '/dashboard/plans'     => '/dashboard/plans.php',
    '/admin'               => '/admin/index.php',
    '/admin/'              => '/admin/index.php',
    '/admin/users'         => '/admin/users.php',
    '/admin/orders'        => '/admin/orders.php',
    '/admin/logs'          => '/admin/logs.php',
    '/api/pay_status'      => '/api/pay_status.php',
    '/api/create-order'    => '/api/create-order.php',
    '/api/order-status'    => '/api/order-status.php',
    '/api/check-order'     => '/api/check-order.php',
    '/api/cancel-order'    => '/api/cancel-order.php',
    '/api/dashboard_action'=> '/api/dashboard_action.php',
    '/api/admin_action'    => '/api/admin_action.php',
    '/test_imap'           => '/test_imap.php',
    '/test_imap.php'       => '/test_imap.php',
    '/cron/verify'         => '/../cron/verify.php',
    '/cron/verify.php'     => '/../cron/verify.php',
];

if (isset($staticRoutes[$path])) {
    if ($staticRoutes[$path] === '/../cron/verify.php') {
        $cronFile = realpath(__DIR__ . '/../cron/verify.php');
        if ($cronFile && is_file($cronFile)) {
            require $cronFile;
            exit;
        }
        http_response_code(404);
        echo 'Not found';
        exit;
    }
    $target = realpath($publicRoot . $staticRoutes[$path]);
    if ($target && str_starts_with($target, $publicRoot . DIRECTORY_SEPARATOR) && is_file($target)) {
        require $target;
        exit;
    }
    http_response_code(404);
    echo 'Not found';
    exit;
}

// Clean payment URL: /pay/{order_id}
if (preg_match('#^/pay/([A-Za-z0-9._-]{3,64})/?$#', $path, $m)) {
    $_GET['id'] = $m[1];
    $payFile = realpath($publicRoot . '/pay.php');
    if ($payFile && str_starts_with($payFile, $publicRoot . DIRECTORY_SEPARATOR) && is_file($payFile)) {
        require $payFile;
        exit;
    }
}

// Direct PHP file inside /public/ (only if strictly inside $publicRoot)
$candidate = realpath($publicRoot . $path);
if ($candidate !== false && str_starts_with($candidate, $publicRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) {
    $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
    if ($ext === 'php') {
        require $candidate;
        exit;
    }
    $mimeMap = [
        'css'  => 'text/css; charset=utf-8',
        'js'   => 'application/javascript; charset=utf-8',
        'svg'  => 'image/svg+xml',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'ico'  => 'image/x-icon',
        'json' => 'application/json; charset=utf-8',
        'woff2'=> 'font/woff2',
    ];
    if (isset($mimeMap[$ext])) {
        header('Content-Type: ' . $mimeMap[$ext]);
        header('Cache-Control: public, max-age=86400');
        readfile($candidate);
        exit;
    }
}

// Directory index fallback strictly inside /public/
if (is_dir($publicRoot . $path)) {
    $idx = realpath(rtrim($publicRoot . $path, '/') . '/index.php');
    if ($idx !== false && str_starts_with($idx, $publicRoot . DIRECTORY_SEPARATOR) && is_file($idx)) {
        require $idx;
        exit;
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>404 — Not Found</title></head><body style="font-family:system-ui,sans-serif;background:#050a1f;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0"><div style="text-align:center;padding:24px"><h1 style="font-size:48px;margin:0">404</h1><p style="color:#a5b4fc">Page not found.</p><a href="/" style="color:#ffb524;font-weight:700">Return home</a></div></body></html>';
