<?php
declare(strict_types=1);

/**
 * MINORUPI — Scheduled Background Verification Endpoint
 * Protected by CRON_SECRET header (Authorization: Bearer <secret> or X-Cron-Secret).
 * Safe to invoke from cron-job.org, Vercel Cron, or Linux crontab every 1 minute.
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/imap.php';
require_once __DIR__ . '/../app/parser.php';
require_once __DIR__ . '/../app/webhook.php';
require_once __DIR__ . '/../app/orders.php';
require_once __DIR__ . '/../app/verify.php';

mu_send_security_headers(true);

$configuredSecret = (string)mu_config('cron_secret', '');
if ($configuredSecret === '' || strlen($configuredSecret) < 16) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$provided = trim((string)($_SERVER['HTTP_X_CRON_SECRET'] ?? ''));
if ($provided === '') {
    $auth = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
        $provided = trim($m[1]);
    }
}
if ($provided === '' || !hash_equals($configuredSecret, $provided)) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

if (!MinorUpiFirebase::isConfigured()) {
    mu_json_response(['success' => false, 'error' => ['code' => 'NOT_CONFIGURED', 'message' => 'Firebase not configured.']], 503);
}

$pending = MinorUpiFirebase::query('orders', [
    ['field' => 'status', 'op' => 'EQUAL', 'value' => 'pending'],
], [
    ['field' => 'expires_at', 'dir' => 'ASCENDING'],
], 100);

$merchantIds = [];
$expiredCount = 0;
foreach ($pending as $ord) {
    $after = MinorUpiOrders::expireIfOverdue($ord);
    if (($after['status'] ?? '') === 'expired') {
        $expiredCount++;
        continue;
    }
    $uid = (string)($ord['user_id'] ?? '');
    if ($uid !== '') {
        $merchantIds[$uid] = true;
    }
}

$results = [];
$totalMatched = 0;
// Process up to 15 merchants per cron tick to remain well within Vercel 30s execution cap
foreach (array_slice(array_keys($merchantIds), 0, 15) as $uid) {
    $res = MinorUpiVerify::verifyMerchantOrders($uid, false);
    $totalMatched += (int)($res['matched'] ?? 0);
    $results[] = [
        'merchant_hash' => substr(hash('sha256', $uid), 0, 10),
        'ok'            => (bool)($res['ok'] ?? false),
        'matched'       => (int)($res['matched'] ?? 0),
        'checked'       => (int)($res['checked'] ?? 0),
        'skipped'       => (bool)($res['skipped'] ?? false),
    ];
}

mu_json_response([
    'success'            => true,
    'expired_orders'     => $expiredCount,
    'merchants_checked'  => count($results),
    'orders_matched'     => $totalMatched,
    'details'            => $results,
]);
