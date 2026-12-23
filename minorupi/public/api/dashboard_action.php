<?php
declare(strict_types=1);

/**
 * MINORUPI — Authenticated Dashboard Action Endpoint
 * Requires signed HttpOnly Google session cookie + valid CSRF token.
 * Every query/write is strictly scoped to $session['uid'] (never trusts client user_id).
 */

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/imap.php';
require_once __DIR__ . '/../../app/parser.php';
require_once __DIR__ . '/../../app/webhook.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/verify.php';
require_once __DIR__ . '/../../app/api_auth.php';

mu_send_security_headers(true);

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'Method not allowed.'],
    ], 405);
}

$session = mu_require_auth(true);
$body = mu_read_json_body(32768);
mu_require_csrf($body);

$uid = (string)$session['uid'];
$action = trim((string)($body['action'] ?? ''));

if (!mu_rate_limit('dash_action:' . $uid, 60, 60)) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'RATE_LIMITED', 'message' => 'Too many actions. Please wait a moment.'],
    ], 429);
}

try {
    $userDoc = MinorUpiFirebase::getDoc('users/' . $uid);
    if ($userDoc === null) {
        mu_json_response([
            'success' => false,
            'error'   => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'Account not found. Please sign in again.'],
        ], 404);
    }

    switch ($action) {
        case 'save_profile': {
            $name = substr(trim((string)($body['name'] ?? '')), 0, 80);
            $biz = substr(trim((string)($body['business_name'] ?? '')), 0, 80);
            if ($name === '') {
                throw new RuntimeException('Display name cannot be empty.');
            }
            MinorUpiFirebase::patchDoc('users/' . $uid, [
                'name'          => $name,
                'business_name' => $biz !== '' ? $biz : $name,
            ], ['name', 'business_name']);
            mu_json_response(['success' => true, 'message' => 'Profile saved successfully.']);
        }

        case 'save_connect': {
            $upiId = trim((string)($body['upi_id'] ?? ''));
            $gmail = strtolower(trim((string)($body['gmail'] ?? '')));
            $appPass = trim((string)($body['app_password'] ?? ''));

            if (!mu_validate_upi_id($upiId)) {
                throw new RuntimeException('Enter a valid UPI ID (for example: name@fam or store@okicici).');
            }
            if ($gmail !== '' && filter_var($gmail, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('Enter a valid Gmail address.');
            }

            $updates = [
                'upi_id' => $upiId,
                'gmail'  => $gmail,
            ];
            if ($gmail !== strtolower(trim((string)($userDoc['gmail'] ?? '')))) {
                $updates['imap_last_uid_inbox'] = 0;
                $updates['imap_uidvalidity_inbox'] = 0;
                $updates['imap_last_uid_allmail'] = 0;
                $updates['imap_uidvalidity_allmail'] = 0;
            }
            if ($appPass !== '') {
                $cleanPass = preg_replace('/\s+/', '', $appPass) ?? '';
                if (strlen($cleanPass) < 12 || strlen($cleanPass) > 32) {
                    throw new RuntimeException('Enter your valid 16-character Gmail App Password.');
                }
                $updates['enc_app_password'] = mu_encrypt_secret($cleanPass);
                $updates['imap_status'] = 'pending';
                $updates['imap_last_error'] = '';
            }
            MinorUpiFirebase::patchDoc('users/' . $uid, $updates, array_keys($updates));
            mu_json_response(['success' => true, 'message' => 'UPI & Gmail settings saved securely.']);
        }

        case 'test_imap': {
            $gmail = strtolower(trim((string)($body['gmail'] ?? ($userDoc['gmail'] ?? ''))));
            $inputPass = trim((string)($body['app_password'] ?? ''));
            $pass = $inputPass !== '' ? $inputPass : mu_decrypt_secret((string)($userDoc['enc_app_password'] ?? ''));

            if ($gmail === '' || filter_var($gmail, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('Enter a valid Gmail address first.');
            }
            if ($pass === '') {
                throw new RuntimeException('Enter your Gmail App Password first.');
            }

            $res = MinorUpiImapClient::testConnection($gmail, $pass);
            if ($res['ok']) {
                MinorUpiFirebase::patchDoc('users/' . $uid, [
                    'imap_status'          => 'connected',
                    'imap_last_error'      => '',
                    'imap_last_checked_at' => mu_iso_now(),
                ], ['imap_status', 'imap_last_error', 'imap_last_checked_at']);
                mu_json_response([
                    'success' => true,
                    'message' => 'Connected to Gmail INBOX (' . (int)($res['exists'] ?? 0) . ' messages visible).',
                ]);
            }
            MinorUpiFirebase::patchDoc('users/' . $uid, [
                'imap_status'          => 'error',
                'imap_last_error'      => substr((string)($res['error'] ?? 'Connection failed'), 0, 200),
                'imap_last_checked_at' => mu_iso_now(),
            ], ['imap_status', 'imap_last_error', 'imap_last_checked_at']);
            throw new RuntimeException((string)($res['error'] ?? 'Gmail IMAP connection failed.'));
        }

        case 'disconnect_gmail': {
            MinorUpiFirebase::patchDoc('users/' . $uid, [
                'gmail'                    => '',
                'enc_app_password'         => '',
                'imap_status'              => 'disconnected',
                'imap_last_error'          => '',
                'imap_last_uid_inbox'      => 0,
                'imap_uidvalidity_inbox'   => 0,
                'imap_last_uid_allmail'    => 0,
                'imap_uidvalidity_allmail' => 0,
            ], [
                'gmail',
                'enc_app_password',
                'imap_status',
                'imap_last_error',
                'imap_last_uid_inbox',
                'imap_uidvalidity_inbox',
                'imap_last_uid_allmail',
                'imap_uidvalidity_allmail',
            ]);
            mu_json_response(['success' => true, 'message' => 'Gmail connection removed and encrypted password deleted.']);
        }

        case 'create_link': {
            $order = MinorUpiOrders::createOrder($userDoc, [
                'amount'         => $body['amount'] ?? '',
                'note'           => $body['note'] ?? '',
                'customer_name'  => $body['customer_name'] ?? '',
                'redirect_url'   => $body['redirect_url'] ?? '',
                'webhook_url'    => $body['webhook_url'] ?? '',
                'expiry_minutes' => isset($body['expiry_minutes']) ? (int)$body['expiry_minutes'] : 15,
            ], 'link');
            mu_json_response([
                'success' => true,
                'message' => 'Payment link created!',
                'order'   => MinorUpiOrders::toApiPayload($order),
            ]);
        }

        case 'cancel_order': {
            $orderId = trim((string)($body['order_id'] ?? ''));
            if ($orderId === '' || !preg_match('/^[A-Za-z0-9._\-]{3,64}$/', $orderId)) {
                throw new RuntimeException('Invalid order ID.');
            }
            try {
                MinorUpiOrders::cancelOrderAtomic($orderId, $uid);
            } catch (RuntimeException $e) {
                if ($e->getMessage() === 'NOT_FOUND') {
                    mu_json_response(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Order not found.']], 404);
                }
                throw $e;
            }
            mu_json_response(['success' => true, 'message' => 'Order cancelled and amount lock released.']);
        }

        case 'verify_now': {
            $res = MinorUpiVerify::verifyMerchantOrders($uid, false);
            if (!$res['ok']) {
                throw new RuntimeException((string)($res['reason'] ?? 'Verification check failed.'));
            }
            $msg = !empty($res['skipped'])
                ? 'Please wait a few seconds before checking again.'
                : 'Checked ' . (int)$res['checked'] . ' email(s), matched ' . (int)$res['matched'] . ' order(s).';
            mu_json_response(['success' => true, 'message' => $msg, 'result' => $res]);
        }

        case 'create_api_key': {
            $label = trim((string)($body['label'] ?? 'Production Key'));
            $created = MinorUpiApiAuth::createKey($uid, $label);
            mu_json_response([
                'success'   => true,
                'message'   => 'API key created. Copy it now — it will not be shown again.',
                'plain_key' => $created['plain_key'],
                'key_id'    => $created['record']['key_id'],
                'prefix'    => $created['record']['key_prefix'],
                'label'     => $created['record']['label'],
            ]);
        }

        case 'revoke_api_key': {
            $keyHash = trim((string)($body['key_hash'] ?? ''));
            if (!preg_match('/^[a-f0-9]{64}$/', $keyHash)) {
                throw new RuntimeException('Invalid API key reference.');
            }
            $keyDoc = MinorUpiFirebase::getDoc('api_keys/' . $keyHash);
            if ($keyDoc === null || (string)($keyDoc['user_id'] ?? '') !== $uid) {
                mu_json_response(['success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'API key not found.']], 404);
            }
            MinorUpiFirebase::patchDoc('api_keys/' . $keyHash, [
                'status'     => 'revoked',
                'revoked_at' => mu_iso_now(),
            ], ['status', 'revoked_at']);
            mu_json_response(['success' => true, 'message' => 'API key revoked immediately.']);
        }

        case 'save_webhook_url': {
            $raw = trim((string)($body['webhook_url'] ?? ''));
            if ($raw !== '') {
                $clean = mu_validate_safe_http_url($raw, true);
                if ($clean === null || mu_resolve_safe_webhook_target($clean) === null) {
                    throw new RuntimeException('Webhook URL must be a valid public http(s) URL.');
                }
                $raw = $clean;
            }
            MinorUpiFirebase::patchDoc('users/' . $uid, ['default_webhook_url' => $raw], ['default_webhook_url']);
            mu_json_response(['success' => true, 'message' => 'Default webhook URL updated.']);
        }

        case 'reveal_webhook_secret': {
            $secret = MinorUpiWebhook::getMerchantSecret($userDoc);
            if ($secret === '') {
                $secret = 'whsec_' . bin2hex(random_bytes(24));
                MinorUpiFirebase::patchDoc('users/' . $uid, [
                    'enc_webhook_secret' => mu_encrypt_secret($secret),
                ], ['enc_webhook_secret']);
            }
            mu_json_response(['success' => true, 'webhook_secret' => $secret]);
        }

        case 'rotate_webhook_secret': {
            $secret = 'whsec_' . bin2hex(random_bytes(24));
            MinorUpiFirebase::patchDoc('users/' . $uid, [
                'enc_webhook_secret' => mu_encrypt_secret($secret),
            ], ['enc_webhook_secret']);
            mu_json_response(['success' => true, 'message' => 'Webhook secret rotated.', 'webhook_secret' => $secret]);
        }

        case 'test_webhook': {
            $url = trim((string)($body['webhook_url'] ?? ($userDoc['default_webhook_url'] ?? '')));
            if ($url === '') {
                throw new RuntimeException('Save or enter a default webhook URL first.');
            }
            $secret = MinorUpiWebhook::getMerchantSecret($userDoc);
            $res = MinorUpiWebhook::sendEvent($uid, $url, $secret, 'payment.test', [
                'order_id'        => 'MU-TEST0001',
                'amount'          => '1.00',
                'expected_amount' => '1.00',
                'currency'        => 'INR',
                'status'          => 'paid',
                'test'            => true,
            ], 'MU-TEST0001');
            if (!$res['ok']) {
                throw new RuntimeException('Test webhook failed: ' . ($res['error'] ?: 'HTTP ' . $res['status']));
            }
            mu_json_response(['success' => true, 'message' => 'Test webhook delivered (HTTP ' . $res['status'] . ').']);
        }

        case 'delete_account': {
            $confirm = trim((string)($body['confirm'] ?? ''));
            if ($confirm !== 'DELETE') {
                throw new RuntimeException('Please type DELETE to confirm permanent account deletion.');
            }
            // Revoke all API keys belonging to this user
            $keys = MinorUpiFirebase::query('api_keys', [
                ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid],
            ], [], 100);
            foreach ($keys as $k) {
                if (!empty($k['_id'])) {
                    MinorUpiFirebase::deleteDoc('api_keys/' . $k['_id']);
                }
            }
            // Delete user document (removes encrypted Gmail App Password & webhook secret)
            MinorUpiFirebase::deleteDoc('users/' . $uid);
            mu_clear_session_cookie();
            mu_json_response(['success' => true, 'message' => 'Account deleted.', 'redirect' => '/']);
        }

        default:
            mu_json_response([
                'success' => false,
                'error'   => ['code' => 'UNKNOWN_ACTION', 'message' => 'Unsupported action.'],
            ], 400);
    }
} catch (RuntimeException $e) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'VALIDATION_ERROR', 'message' => $e->getMessage()],
    ], 400);
} catch (Throwable) {
    mu_json_response([
        'success' => false,
        'error'   => ['code' => 'SERVER_ERROR', 'message' => 'Something went wrong. Please try again.'],
    ], 500);
}
