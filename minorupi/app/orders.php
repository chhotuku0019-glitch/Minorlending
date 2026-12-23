<?php
declare(strict_types=1);

/**
 * MINORUPI — Order Management, Atomic Amount Locks, Grace-Period Expiry & Safe Projections
 *
 * Guarantees:
 * - Every pending expected amount is reserved atomically per merchant in a Firestore
 *   transaction (amount_locks/{sha256(user_id|expected_amount_paise)}).
 * - Reservations stay locked through the full 60-second grace period (expires_at + 60s)
 *   and until the final Gmail verification check completes.
 * - No order is marked expired before one final Gmail check runs (when Gmail is connected).
 */

final class MinorUpiOrders
{
    public const GRACE_SECONDS = 60;

    /**
     * Deterministic Firestore lock document path for (merchant user_id, exact expected paise).
     */
    public static function amountLockId(string $userId, int $expectedPaise): string
    {
        return hash('sha256', $userId . '|' . $expectedPaise);
    }

    public static function amountLockPath(string $userId, int $expectedPaise): string
    {
        return 'amount_locks/' . self::amountLockId($userId, $expectedPaise);
    }

    /**
     * Returns UTC DateTimeImmutable for the end of the 60s grace period (expires_at + 60s).
     */
    public static function graceExpiresAt(array $orderDoc): ?DateTimeImmutable
    {
        $explicit = mu_parse_iso_utc((string)($orderDoc['grace_expires_at'] ?? ''));
        if ($explicit !== null) {
            return $explicit;
        }
        $exp = mu_parse_iso_utc((string)($orderDoc['expires_at'] ?? ''));
        return $exp?->modify('+' . self::GRACE_SECONDS . ' seconds');
    }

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
     * Creates a new pending UPI payment order and atomically reserves its expected
     * amount in Firestore (amount_locks) through expires_at + 60s grace period.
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

        $settings = self::getSystemSettings();
        $expiryMin = isset($params['expiry_minutes'])
            ? max(1, min(1440, (int)$params['expiry_minutes']))
            : (int)$settings['default_expiry_min'];
        $maxOffset = (int)$settings['max_paise_offset'];

        $merchantDisplay = trim((string)($userDoc['business_name'] ?? $userDoc['name'] ?? 'MINORUPI Merchant'));
        if ($merchantDisplay === '') {
            $merchantDisplay = 'MINORUPI Merchant';
        }

        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $nowIso = $nowUtc->format('Y-m-d\TH:i:s.u\Z');
        $expiresDt = $nowUtc->modify('+' . $expiryMin . ' minutes');
        $expiresAt = $expiresDt->format('Y-m-d\TH:i:s.u\Z');
        $graceExpiresAt = $expiresDt->modify('+' . self::GRACE_SECONDS . ' seconds')->format('Y-m-d\TH:i:s.u\Z');

        // Atomically reserve the first free candidate amount (base, base+1, ..., base+maxOffset)
        for ($offset = 0; $offset <= $maxOffset; $offset++) {
            $candPaise = $basePaise + $offset;
            $lockPath = self::amountLockPath($userId, $candPaise);
            $orderId = mu_random_id('MU', 5);

            $tx = MinorUpiFirebase::beginTransaction();
            try {
                $existingLock = MinorUpiFirebase::getDoc($lockPath, $tx);
                $canClaim = false;
                $isFreshLock = false;

                if ($existingLock === null) {
                    $canClaim = true;
                    $isFreshLock = true;
                } else {
                    $holderOrderId = (string)($existingLock['order_id'] ?? '');
                    $reservedUntil = mu_parse_iso_utc((string)($existingLock['reserved_until'] ?? ''));
                    $holderOrder = $holderOrderId !== '' ? MinorUpiFirebase::getDoc('orders/' . $holderOrderId, $tx) : null;

                    if ($holderOrder === null) {
                        // Orphan lock with no order document: safe to reclaim once grace period passed
                        if ($reservedUntil === null || $nowUtc > $reservedUntil) {
                            $canClaim = true;
                        }
                    } else {
                        $holderStatus = (string)($holderOrder['status'] ?? 'pending');
                        $holderFinalized = ($holderOrder['final_check_done'] ?? false) === true;
                        $holderGrace = self::graceExpiresAt($holderOrder) ?? $reservedUntil;

                        // Reclaim ONLY if holder is no longer pending OR grace window ended AND final check completed
                        if ($holderStatus !== 'pending') {
                            $canClaim = true;
                        } elseif ($holderFinalized && $holderGrace !== null && $nowUtc > $holderGrace) {
                            $canClaim = true;
                        }
                    }
                }

                if (!$canClaim) {
                    MinorUpiFirebase::rollback($tx);
                    continue;
                }

                $orderDoc = [
                    'order_id'              => $orderId,
                    'user_id'               => $userId,
                    'merchant_name'         => substr($merchantDisplay, 0, 80),
                    'merchant_upi'          => $upiId,
                    'external_id'           => $externalId,
                    'source'                => in_array($source, ['api', 'link'], true) ? $source : 'link',
                    'base_amount_paise'     => $basePaise,
                    'expected_amount_paise' => $candPaise,
                    'paise_offset'          => $offset,
                    'currency'              => 'INR',
                    'status'                => 'pending',
                    'final_check_done'      => false,
                    'note'                  => $note,
                    'customer_name'         => $customerName,
                    'redirect_url'          => $redirectUrl,
                    'webhook_url'           => $webhookUrl,
                    'webhook_status'        => 'none',
                    'utr'                   => '',
                    'txn_id'                => '',
                    'payer_name'            => '',
                    'paid_at'               => '',
                    'expired_at'            => '',
                    'created_at'            => $nowIso,
                    'expires_at'            => $expiresAt,
                    'grace_expires_at'      => $graceExpiresAt,
                ];

                $lockDoc = [
                    'user_id'               => $userId,
                    'expected_amount_paise' => $candPaise,
                    'order_id'              => $orderId,
                    'reserved_until'        => $graceExpiresAt,
                    'created_at'            => $nowIso,
                ];

                $writes = [
                    MinorUpiFirebase::buildWriteUpdate('orders/' . $orderId, $orderDoc, ['exists' => false]),
                    MinorUpiFirebase::buildWriteUpdate(
                        $lockPath,
                        $lockDoc,
                        $isFreshLock ? ['exists' => false] : ['exists' => true]
                    ),
                ];

                $committed = MinorUpiFirebase::commitWrites($writes, $tx);
                if ($committed) {
                    return $orderDoc;
                }
                // HTTP 409 conflict: another concurrent request grabbed this exact amount; try next offset
            } catch (Throwable) {
                MinorUpiFirebase::rollback($tx);
                continue;
            }
        }

        throw new RuntimeException('Too many simultaneous pending orders for ₹' . mu_paise_to_inr($basePaise) . '. Please retry shortly.');
    }

    /**
     * Atomically cancels a pending order owned by $userId and releases its amount lock
     * (only if the lock still points to this exact order_id).
     */
    public static function cancelOrderAtomic(string $orderId, string $userId): array
    {
        $tx = MinorUpiFirebase::beginTransaction();
        try {
            $orderDoc = MinorUpiFirebase::getDoc('orders/' . $orderId, $tx);
            if ($orderDoc === null || (string)($orderDoc['user_id'] ?? '') !== $userId) {
                MinorUpiFirebase::rollback($tx);
                throw new RuntimeException('NOT_FOUND');
            }
            if (($orderDoc['status'] ?? '') !== 'pending') {
                MinorUpiFirebase::rollback($tx);
                throw new RuntimeException('Only pending orders can be cancelled.');
            }

            $expectedPaise = (int)($orderDoc['expected_amount_paise'] ?? 0);
            $lockPath = self::amountLockPath($userId, $expectedPaise);
            $lockDoc = MinorUpiFirebase::getDoc($lockPath, $tx);

            $writes = [
                MinorUpiFirebase::buildWritePatch('orders/' . $orderId, [
                    'status'           => 'cancelled',
                    'final_check_done' => true,
                ], ['status', 'final_check_done']),
            ];
            if ($lockDoc !== null && (string)($lockDoc['order_id'] ?? '') === $orderId) {
                $writes[] = MinorUpiFirebase::buildWriteDelete($lockPath);
            }

            if (!MinorUpiFirebase::commitWrites($writes, $tx)) {
                throw new RuntimeException('Order state changed concurrently. Please retry.');
            }

            $orderDoc['status'] = 'cancelled';
            $orderDoc['final_check_done'] = true;
            return $orderDoc;
        } catch (Throwable $e) {
            MinorUpiFirebase::rollback($tx);
            throw $e;
        }
    }

    /**
     * NEVER expires an order blindly!
     * - During the 60s grace period (expires_at < now <= expires_at + 60s), keeps it pending and reserved.
     * - Once past the 60s grace period (now > expires_at + 60s), runs ONE final Gmail check
     *   (if Gmail is connected and not already checked). That final check matches by email received time
     *   against [created_at - 10s, expires_at + 60s], marks matching orders paid, and only then
     *   expires unpaid overdue orders and releases their amount locks.
     */
    public static function finalizeIfOverdue(array $orderDoc): array
    {
        if (($orderDoc['status'] ?? '') !== 'pending') {
            return $orderDoc;
        }
        $graceDt = self::graceExpiresAt($orderDoc);
        if ($graceDt === null) {
            return $orderDoc;
        }
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if ($nowUtc <= $graceDt) {
            // Still inside active window or 60s grace period — stay pending and keep amount reserved
            return $orderDoc;
        }

        $orderId = (string)($orderDoc['order_id'] ?? '');
        $userId = (string)($orderDoc['user_id'] ?? '');
        if ($orderId === '' || $userId === '') {
            return $orderDoc;
        }

        // Run one final forced Gmail verification check before expiring
        if (class_exists('MinorUpiVerify')) {
            $userDoc = MinorUpiFirebase::getDoc('users/' . $userId);
            $gmailConnected = $userDoc !== null && !empty($userDoc['gmail']) && !empty($userDoc['enc_app_password']);

            if ($gmailConnected) {
                MinorUpiVerify::verifyMerchantOrders($userId, true);
                $fresh = MinorUpiFirebase::getDoc('orders/' . $orderId);
                return $fresh ?? $orderDoc;
            }
        }

        // If merchant has no Gmail connected at all, safe to mark expired & release lock atomically
        $nowIso = $nowUtc->format('Y-m-d\TH:i:s.u\Z');
        $tx = MinorUpiFirebase::beginTransaction();
        try {
            $fresh = MinorUpiFirebase::getDoc('orders/' . $orderId, $tx);
            if ($fresh === null || ($fresh['status'] ?? '') !== 'pending') {
                MinorUpiFirebase::rollback($tx);
                return $fresh ?? $orderDoc;
            }
            $expectedPaise = (int)($fresh['expected_amount_paise'] ?? 0);
            $lockPath = self::amountLockPath($userId, $expectedPaise);
            $lockDoc = MinorUpiFirebase::getDoc($lockPath, $tx);

            $writes = [
                MinorUpiFirebase::buildWritePatch('orders/' . $orderId, [
                    'status'           => 'expired',
                    'final_check_done' => true,
                    'expired_at'       => $nowIso,
                ], ['status', 'final_check_done', 'expired_at']),
            ];
            if ($lockDoc !== null && (string)($lockDoc['order_id'] ?? '') === $orderId) {
                $writes[] = MinorUpiFirebase::buildWriteDelete($lockPath);
            }
            MinorUpiFirebase::commitWrites($writes, $tx);

            $fresh['status'] = 'expired';
            $fresh['final_check_done'] = true;
            $fresh['expired_at'] = $nowIso;
            return $fresh;
        } catch (Throwable) {
            MinorUpiFirebase::rollback($tx);
            return $orderDoc;
        }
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
        $grace = self::graceExpiresAt($orderDoc);
        return [
            'order_id'         => $orderId,
            'status'           => $status,
            'merchant_name'    => (string)($orderDoc['merchant_name'] ?? 'MINORUPI Merchant'),
            'upi_id'           => (string)($orderDoc['merchant_upi'] ?? ''),
            'amount'           => mu_paise_to_inr((int)($orderDoc['base_amount_paise'] ?? 0)),
            'expected_amount'  => mu_paise_to_inr((int)($orderDoc['expected_amount_paise'] ?? 0)),
            'paise_offset'     => (int)($orderDoc['paise_offset'] ?? 0),
            'currency'         => 'INR',
            'note'             => (string)($orderDoc['note'] ?? ''),
            'expires_at'       => (string)($orderDoc['expires_at'] ?? ''),
            'grace_expires_at' => $grace ? $grace->format('Y-m-d\TH:i:s.u\Z') : '',
            'paid_at'          => (string)($orderDoc['paid_at'] ?? ''),
            'utr'              => $status === 'paid' ? (string)($orderDoc['utr'] ?? '') : '',
            'redirect_url'     => $status === 'paid' ? $redirectUrl : '',
            'pay_url'          => mu_base_url() . '/pay/' . rawurlencode($orderId),
        ];
    }

    /**
     * Merchant API projection for authenticated REST endpoints.
     */
    public static function toApiPayload(array $orderDoc): array
    {
        $orderId = (string)($orderDoc['order_id'] ?? '');
        $grace = self::graceExpiresAt($orderDoc);
        return [
            'order_id'         => $orderId,
            'external_id'      => (string)($orderDoc['external_id'] ?? ''),
            'status'           => (string)($orderDoc['status'] ?? 'pending'),
            'amount'           => mu_paise_to_inr((int)($orderDoc['base_amount_paise'] ?? 0)),
            'expected_amount'  => mu_paise_to_inr((int)($orderDoc['expected_amount_paise'] ?? 0)),
            'paise_offset'     => (int)($orderDoc['paise_offset'] ?? 0),
            'currency'         => 'INR',
            'note'             => (string)($orderDoc['note'] ?? ''),
            'utr'              => (string)($orderDoc['utr'] ?? ''),
            'txn_id'           => (string)($orderDoc['txn_id'] ?? ''),
            'payer_name'       => (string)($orderDoc['payer_name'] ?? ''),
            'webhook_status'   => (string)($orderDoc['webhook_status'] ?? 'none'),
            'pay_url'          => mu_base_url() . '/pay/' . rawurlencode($orderId),
            'created_at'       => (string)($orderDoc['created_at'] ?? ''),
            'expires_at'       => (string)($orderDoc['expires_at'] ?? ''),
            'grace_expires_at' => $grace ? $grace->format('Y-m-d\TH:i:s.u\Z') : '',
            'paid_at'          => (string)($orderDoc['paid_at'] ?? ''),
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
