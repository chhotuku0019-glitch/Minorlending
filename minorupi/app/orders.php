<?php
declare(strict_types=1);

/**
 * MINORUPI — Order Management, Exact Paise Offset Allocation & Safe Projections
 * All money values are stored and compared in exact integer paise.
 */

final class MinorUpiOrders
{
    /**
     * Loads effective global verification settings from Firestore with env defaults.
     */
    public static function getSystemSettings(): array
    {
        $defaults = [
            'signups_enabled'       => true,
            'allowed_email_domains' => (array)mu_config('allowed_email_domains', ['famapp.in', 'fam.community']),
            'default_expiry_min'    => (int)mu_config('default_order_expiry_minutes', 5),
            'max_paise_offset'      => (int)mu_config('max_paise_offset', 20),
        ];
        if (!MinorUpiFirebase::isConfigured()) {
            return $defaults;
        }
        try {
            $doc = MinorUpiFirebase::getDoc('system/settings');
            if ($doc === null) {
                return $defaults;
            }
            if (array_key_exists('signups_enabled', $doc)) {
                $defaults['signups_enabled'] = (bool)$doc['signups_enabled'];
            }
            if (!empty($doc['allowed_email_domains']) && is_array($doc['allowed_email_domains'])) {
                $clean = [];
                foreach ($doc['allowed_email_domains'] as $d) {
                    $dd = strtolower(trim((string)$d));
                    if ($dd !== '' && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $dd)) {
                        $clean[] = $dd;
                    }
                }
                if ($clean !== []) {
                    $defaults['allowed_email_domains'] = array_values(array_unique($clean));
                }
            }
            if (isset($doc['default_expiry_min'])) {
                $defaults['default_expiry_min'] = max(1, min(1440, (int)$doc['default_expiry_min']));
            }
            if (isset($doc['max_paise_offset'])) {
                $defaults['max_paise_offset'] = max(1, min(99, (int)$doc['max_paise_offset']));
            }
        } catch (Throwable) {
            // Fall back to safe env defaults
        }
        return $defaults;
    }

    /**
     * Creates a new pending UPI payment order for the verified merchant user.
     * Enforces monthly quota, unique active paise offset, and safe URL validation.
     */
    public static function createOrder(array $userDoc, array $params, string $source = 'link'): array
    {
        $userId = (string)($userDoc['uid'] ?? '');
        if ($userId === '') {
            throw new RuntimeException('Merchant account is missing.');
        }
        if (($userDoc['status'] ?? 'active') === 'suspended') {
            throw new RuntimeException('Your account is suspended and cannot create new orders.');
        }

        $upiId = trim((string)($userDoc['upi_id'] ?? ''));
        if ($upiId === '' || !mu_validate_upi_id($upiId)) {
            throw new RuntimeException('Please connect a valid UPI ID in Dashboard > Connect first.');
        }

        $basePaise = mu_amount_to_paise($params['amount'] ?? '');
        if ($basePaise === null || $basePaise < 100 || $basePaise > 10000000) {
            throw new RuntimeException('Amount must be between ₹1.00 and ₹1,00,000.00.');
        }

        // Monthly quota check (bounded query to protect Firestore read budget)
        $monthlyLimit = max(10, (int)($userDoc['monthly_order_limit'] ?? mu_config('default_monthly_order_limit', 500)));
        $monthStart = gmdate('Y-m-01\T00:00:00.000000\Z');
        $recentForQuota = MinorUpiFirebase::query('orders', [
            ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $userId],
        ], [
            ['field' => 'created_at', 'dir' => 'DESCENDING'],
        ], min(500, $monthlyLimit + 5));

        $monthCount = 0;
        foreach ($recentForQuota as $ord) {
            if (((string)($ord['created_at'] ?? '')) >= $monthStart) {
                $monthCount++;
            }
        }
        if ($monthCount >= $monthlyLimit) {
            throw new RuntimeException('Monthly order limit reached (' . $monthlyLimit . '). Contact support to raise your quota.');
        }

        $settings = self::getSystemSettings();
        $expiryMin = isset($params['expiry_minutes'])
            ? max(1, min(1440, (int)$params['expiry_minutes']))
            : (int)$settings['default_expiry_min'];
        $maxOffset = (int)$settings['max_paise_offset'];

        // Find currently active pending expected amounts for THIS merchant only
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $nowIso = $nowUtc->format('Y-m-d\TH:i:s.u\Z');
        $pendingOrders = MinorUpiFirebase::query('orders', [
            ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $userId],
            ['field' => 'status', 'op' => 'EQUAL', 'value' => 'pending'],
        ], [
            ['field' => 'expires_at', 'dir' => 'ASCENDING'],
        ], 100);

        $usedAmounts = [];
        foreach ($pendingOrders as $po) {
            $expDt = mu_parse_iso_utc((string)($po['expires_at'] ?? ''));
            if ($expDt !== null && $expDt > $nowUtc) {
                $usedAmounts[(int)($po['expected_amount_paise'] ?? 0)] = true;
            }
        }

        // Allocate unique expected amount in integer paise (exact base first if free, else +1..+maxOffset)
        $expectedPaise = null;
        if (!isset($usedAmounts[$basePaise])) {
            $expectedPaise = $basePaise;
        } else {
            for ($offset = 1; $offset <= $maxOffset; $offset++) {
                $cand = $basePaise + $offset;
                if (!isset($usedAmounts[$cand])) {
                    $expectedPaise = $cand;
                    break;
                }
            }
        }
        if ($expectedPaise === null) {
            throw new RuntimeException('Too many simultaneous pending orders for ₹' . mu_paise_to_inr($basePaise) . '. Please retry shortly.');
        }

        $redirectUrl = mu_validate_safe_http_url((string)($params['redirect_url'] ?? ''), true) ?? '';
        $webhookUrl = '';
        $rawWebhook = trim((string)($params['webhook_url'] ?? ''));
        if ($rawWebhook !== '') {
            $validWh = mu_validate_safe_http_url($rawWebhook, true);
            if ($validWh === null || mu_resolve_safe_webhook_target($validWh) === null) {
                throw new RuntimeException('Webhook URL must be a valid public http(s) URL.');
            }
            $webhookUrl = $validWh;
        }

        $externalId = trim((string)($params['external_id'] ?? ''));
        if ($externalId !== '' && !preg_match('/^[A-Za-z0-9._\-]{1,64}$/', $externalId)) {
            throw new RuntimeException('external_id may only contain letters, numbers, dots, dashes, and underscores (max 64 chars).');
        }

        $note = trim((string)($params['note'] ?? ''));
        $note = substr(preg_replace('/[\r\n\t]+/', ' ', $note) ?? '', 0, 140);

        $customerName = trim((string)($params['customer_name'] ?? ''));
        $customerName = substr(preg_replace('/[\r\n\t]+/', ' ', $customerName) ?? '', 0, 80);

        $orderId = mu_random_id('MU', 5);
        $expiresAt = $nowUtc->modify('+' . $expiryMin . ' minutes')->format('Y-m-d\TH:i:s.u\Z');
        $merchantDisplay = trim((string)($userDoc['business_name'] ?? $userDoc['name'] ?? 'MINORUPI Merchant'));
        if ($merchantDisplay === '') {
            $merchantDisplay = 'MINORUPI Merchant';
        }

        $orderDoc = [
            'order_id'              => $orderId,
            'user_id'               => $userId,
            'merchant_name'         => substr($merchantDisplay, 0, 80),
            'merchant_upi'          => $upiId,
            'external_id'           => $externalId,
            'source'                => in_array($source, ['api', 'link'], true) ? $source : 'link',
            'base_amount_paise'     => $basePaise,
            'expected_amount_paise' => $expectedPaise,
            'paise_offset'          => $expectedPaise - $basePaise,
            'currency'              => 'INR',
            'status'                => 'pending',
            'note'                  => $note,
            'customer_name'         => $customerName,
            'redirect_url'          => $redirectUrl,
            'webhook_url'           => $webhookUrl,
            'webhook_status'        => 'none',
            'utr'                   => '',
            'txn_id'                => '',
            'payer_name'            => '',
            'paid_at'               => '',
            'created_at'            => $nowIso,
            'expires_at'            => $expiresAt,
        ];

        $saved = MinorUpiFirebase::setDoc('orders/' . $orderId, $orderDoc);
        return $saved;
    }

    /**
     * Marks an order expired if it is still pending past its expiry timestamp.
     */
    public static function expireIfOverdue(array $orderDoc): array
    {
        if (($orderDoc['status'] ?? '') !== 'pending') {
            return $orderDoc;
        }
        $expDt = mu_parse_iso_utc((string)($orderDoc['expires_at'] ?? ''));
        if ($expDt === null) {
            return $orderDoc;
        }
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if ($nowUtc > $expDt) {
            $orderId = (string)($orderDoc['order_id'] ?? '');
            if ($orderId !== '') {
                MinorUpiFirebase::patchDoc('orders/' . $orderId, ['status' => 'expired'], ['status']);
            }
            $orderDoc['status'] = 'expired';
        }
        return $orderDoc;
    }

    /**
     * Builds the safe public UPI deep link (upi://pay?...).
     */
    public static function buildUpiUri(array $orderDoc): string
    {
        $upi = trim((string)($orderDoc['merchant_upi'] ?? ''));
        $name = trim((string)($orderDoc['merchant_name'] ?? 'MINORUPI'));
        $amount = mu_paise_to_inr((int)($orderDoc['expected_amount_paise'] ?? 0));
        $orderId = (string)($orderDoc['order_id'] ?? '');
        $note = trim((string)($orderDoc['note'] ?? ''));
        $tn = $note !== '' ? $note . ' ' . $orderId : 'Order ' . $orderId;

        return 'upi://pay?' . http_build_query([
            'pa' => $upi,
            'pn' => substr($name, 0, 50),
            'tr' => $orderId,
            'tn' => substr($tn, 0, 80),
            'am' => $amount,
            'cu' => 'INR',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Public checkout projection — NEVER includes Gmail, App Password, API keys, or user_id.
     */
    public static function toPublicPayPayload(array $orderDoc): array
    {
        $orderId = (string)($orderDoc['order_id'] ?? '');
        $status = (string)($orderDoc['status'] ?? 'pending');
        $redirectUrl = mu_validate_safe_http_url((string)($orderDoc['redirect_url'] ?? ''), true) ?? '';
        return [
            'order_id'        => $orderId,
            'status'          => $status,
            'merchant_name'   => (string)($orderDoc['merchant_name'] ?? 'MINORUPI Merchant'),
            'upi_id'          => (string)($orderDoc['merchant_upi'] ?? ''),
            'amount'          => mu_paise_to_inr((int)($orderDoc['base_amount_paise'] ?? 0)),
            'expected_amount' => mu_paise_to_inr((int)($orderDoc['expected_amount_paise'] ?? 0)),
            'paise_offset'    => (int)($orderDoc['paise_offset'] ?? 0),
            'currency'        => 'INR',
            'note'            => (string)($orderDoc['note'] ?? ''),
            'expires_at'      => (string)($orderDoc['expires_at'] ?? ''),
            'paid_at'         => (string)($orderDoc['paid_at'] ?? ''),
            'utr'             => $status === 'paid' ? (string)($orderDoc['utr'] ?? '') : '',
            'redirect_url'    => $status === 'paid' ? $redirectUrl : '',
            'pay_url'         => mu_base_url() . '/pay/' . rawurlencode($orderId),
        ];
    }

    /**
     * Merchant API projection for authenticated REST endpoints.
     */
    public static function toApiPayload(array $orderDoc): array
    {
        $orderId = (string)($orderDoc['order_id'] ?? '');
        return [
            'order_id'        => $orderId,
            'external_id'     => (string)($orderDoc['external_id'] ?? ''),
            'status'          => (string)($orderDoc['status'] ?? 'pending'),
            'amount'          => mu_paise_to_inr((int)($orderDoc['base_amount_paise'] ?? 0)),
            'expected_amount' => mu_paise_to_inr((int)($orderDoc['expected_amount_paise'] ?? 0)),
            'paise_offset'    => (int)($orderDoc['paise_offset'] ?? 0),
            'currency'        => 'INR',
            'note'            => (string)($orderDoc['note'] ?? ''),
            'utr'             => (string)($orderDoc['utr'] ?? ''),
            'txn_id'          => (string)($orderDoc['txn_id'] ?? ''),
            'payer_name'      => (string)($orderDoc['payer_name'] ?? ''),
            'webhook_status'  => (string)($orderDoc['webhook_status'] ?? 'none'),
            'pay_url'         => mu_base_url() . '/pay/' . rawurlencode($orderId),
            'created_at'      => (string)($orderDoc['created_at'] ?? ''),
            'expires_at'      => (string)($orderDoc['expires_at'] ?? ''),
            'paid_at'         => (string)($orderDoc['paid_at'] ?? ''),
        ];
    }

    /**
     * Protects exported CSV cells against spreadsheet formula injection.
     */
    public static function csvSafeCell(mixed $val): string
    {
        $s = (string)$val;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $s;
        }
        return $s;
    }
}
