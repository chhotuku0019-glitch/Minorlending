<?php
declare(strict_types=1);

/**
 * MINORUPI — Admin Panel Action API
 * Returns 404 to non-admins. Requires verified Google email === ADMIN_EMAIL + CSRF.
 * Logs every admin mutation to immutable admin_audit_logs.
 */

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/orders.php';

mu_send_security_headers(true);
$admin = mu_require_admin(true);

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    mu_json_response(['success' => false, 'error' => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'Method not allowed.']], 405);
}

$body = mu_read_json_body(16384);
mu_require_csrf($body);

$action = trim((string)($body['action'] ?? ''));

function mu_write_admin_audit(array $admin, string $action, string $target, string $summary): void
{
    $id = 'AUD-' . strtoupper(bin2hex(random_bytes(6)));
    try {
        MinorUpiFirebase::setDoc('admin_audit_logs/' . $id, [
            'audit_id'    => $id,
            'admin_email' => (string)$admin['email'],
            'action'      => substr($action, 0, 64),
            'target'      => substr($target, 0, 120),
            'summary'     => substr($summary, 0, 260),
            'created_at'  => mu_iso_now(),
        ]);
    } catch (Throwable) {
        // Non-fatal
    }
}

try {
    switch ($action) {
        case 'update_system': {
            $signupsEnabled = !empty($body['signups_enabled']);
            $rawDomains = (string)($body['allowed_email_domains'] ?? '');
            $domains = [];
            foreach (explode(',', $rawDomains) as $d) {
                $clean = strtolower(trim($d));
                if ($clean !== '' && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $clean)) {
                    $domains[] = $clean;
                }
            }
            if ($domains === []) {
                throw new RuntimeException('Provide at least one valid allowed sender domain.');
            }
            $expiryMin = max(1, min(1440, (int)($body['default_expiry_min'] ?? 5)));
            $maxOffset = max(1, min(99, (int)($body['max_paise_offset'] ?? 20)));

            MinorUpiFirebase::setDoc('system/settings', [
                'signups_enabled'       => $signupsEnabled,
                'allowed_email_domains' => array_values(array_unique($domains)),
                'default_expiry_min'    => $expiryMin,
                'max_paise_offset'      => $maxOffset,
                'updated_by'            => (string)$admin['email'],
                'updated_at'            => mu_iso_now(),
            ]);

            mu_write_admin_audit($admin, 'update_system', 'system/settings', 'Updated system settings (signups=' . ($signupsEnabled ? 'on' : 'off') . ', domains=' . implode(',', $domains) . ')');
            mu_json_response(['success' => true, 'message' => 'System settings saved.']);
        }

        case 'set_user_status': {
            $targetUid = trim((string)($body['uid'] ?? ''));
            $status = trim((string)($body['status'] ?? ''));
            if ($targetUid === '' || !in_array($status, ['active', 'suspended'], true)) {
                throw new RuntimeException('Invalid user or status.');
            }
            $targetDoc = MinorUpiFirebase::getDoc('users/' . $targetUid);
            if ($targetDoc === null) {
                throw new RuntimeException('Merchant account not found.');
            }
            MinorUpiFirebase::patchDoc('users/' . $targetUid, ['status' => $status], ['status']);
            mu_write_admin_audit($admin, 'set_user_status', (string)($targetDoc['email'] ?? $targetUid), 'Set account status to ' . $status);
            mu_json_response(['success' => true, 'message' => 'Account status updated to ' . $status . '.']);
        }

        case 'update_user_limits': {
            $targetUid = trim((string)($body['uid'] ?? ''));
            $monthlyLimit = max(10, min(100000, (int)($body['monthly_order_limit'] ?? 500)));
            $rpm = max(10, min(600, (int)($body['api_rpm_limit'] ?? 60)));
            $plan = trim((string)($body['plan'] ?? 'free'));
            if (!in_array($plan, ['free', 'starter', 'pro', 'enterprise'], true)) {
                $plan = 'free';
            }
            $targetDoc = MinorUpiFirebase::getDoc('users/' . $targetUid);
            if ($targetDoc === null) {
                throw new RuntimeException('Merchant account not found.');
            }
            MinorUpiFirebase::patchDoc('users/' . $targetUid, [
                'monthly_order_limit' => $monthlyLimit,
                'api_rpm_limit'       => $rpm,
                'plan'                => $plan,
            ], ['monthly_order_limit', 'api_rpm_limit', 'plan']);
            mu_write_admin_audit($admin, 'update_user_limits', (string)($targetDoc['email'] ?? $targetUid), "Updated limits: {$monthlyLimit}/mo, {$rpm} rpm, plan={$plan}");
            mu_json_response(['success' => true, 'message' => 'Merchant limits updated.']);
        }

        default:
            mu_json_response(['success' => false, 'error' => ['code' => 'UNKNOWN_ACTION', 'message' => 'Unsupported admin action.']], 400);
    }
} catch (RuntimeException $e) {
    mu_json_response(['success' => false, 'error' => ['code' => 'VALIDATION_ERROR', 'message' => $e->getMessage()]], 400);
} catch (Throwable) {
    mu_json_response(['success' => false, 'error' => ['code' => 'SERVER_ERROR', 'message' => 'Admin action failed.']], 500);
}
