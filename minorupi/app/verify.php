<?php
declare(strict_types=1);

/**
 * MINORUPI — Per-Merchant Gmail IMAP Payment Verification Engine
 *
 * Security & Reliability invariants:
 * 1. Exact From domain allowlist + topmost mx.google.com Authentication-Results (dkim=pass + dmarc=pass).
 * 2. Exact To header match against the merchant's connected Gmail address.
 * 3. Rejects credits lacking BOTH a real UTR and a real Transaction ID (never synthesizes fake IDs).
 * 4. Cuts Firestore reads by storing per-folder IMAP UID watermarks (and UIDVALIDITY) directly on users/{uid},
 *    processing strictly newer emails (UID last+1:*) on subsequent checks.
 * 5. Matches strictly by email received time inside [order.created_at - 10s, order.expires_at + 60s],
 *    even when verification runs after expiry.
 * 6. Never expires an order until one final successful Gmail check completes past the 60s grace window.
 * 7. Atomic Firestore transactions lock used_utrs/{hash} + used_messages/{hash} and release amount_locks/{lockId}.
 */

final class MinorUpiVerify
{
    /**
     * Runs a cooldown-gated verification scan for a single merchant.
     * Pass $force = true when executing a final check before expiring overdue orders.
     */
    public static function verifyMerchantOrders(string $userId, bool $force = false): array
    {
        $userDoc = MinorUpiFirebase::getDoc('users/' . $userId);
        if ($userDoc === null) {
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'expired' => 0, 'reason' => 'Merchant not found'];
        }
        if (($userDoc['status'] ?? 'active') === 'suspended') {
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'expired' => 0, 'reason' => 'Account suspended'];
        }

        $gmail = strtolower(trim((string)($userDoc['gmail'] ?? '')));
        $encPass = (string)($userDoc['enc_app_password'] ?? '');
        if ($gmail === '' || $encPass === '') {
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'expired' => 0, 'reason' => 'Gmail not connected'];
        }

        $cooldown = (int)mu_config('pay_poll_lock_seconds', 9);
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $lastAttempt = mu_parse_iso_utc((string)($userDoc['last_verify_attempt_at'] ?? ''));
        if (!$force && $lastAttempt !== null && ($nowUtc->getTimestamp() - $lastAttempt->getTimestamp()) < $cooldown) {
            return ['ok' => true, 'matched' => 0, 'checked' => 0, 'expired' => 0, 'skipped' => true, 'reason' => 'Cooldown active'];
        }

        // Record attempt immediately to serialize concurrent poll requests
        $nowIso = $nowUtc->format('Y-m-d\TH:i:s.u\Z');
        MinorUpiFirebase::patchDoc('users/' . $userId, [
            'last_verify_attempt_at' => $nowIso,
        ], ['last_verify_attempt_at']);

        // Load ALL pending orders (including overdue ones awaiting their final check!)
        $pending = MinorUpiFirebase::query('orders', [
            ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $userId],
            ['field' => 'status', 'op' => 'EQUAL', 'value' => 'pending'],
        ], [
            ['field' => 'expires_at', 'dir' => 'ASCENDING'],
        ], 50);

        if ($pending === [] && !$force) {
            return ['ok' => true, 'matched' => 0, 'checked' => 0, 'expired' => 0, 'reason' => 'No pending orders'];
        }

        $appPassword = mu_decrypt_secret($encPass);
        if ($appPassword === '') {
            self::updateImapState($userId, 'error', 'Stored App Password could not be decrypted.', $nowIso);
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'expired' => 0, 'reason' => 'Decrypt failed'];
        }

        $settings = MinorUpiOrders::getSystemSettings();
        $allowedDomains = (array)$settings['allowed_email_domains'];

        // Per-folder IMAP UID watermarks read directly from the already-fetched users/{uid} doc (0 extra reads!)
        $folderConfigs = [
            'INBOX' => [
                'uid_field' => 'imap_last_uid_inbox',
                'val_field' => 'imap_uidvalidity_inbox',
                'last_uid'  => (int)($userDoc['imap_last_uid_inbox'] ?? 0),
                'last_val'  => (int)($userDoc['imap_uidvalidity_inbox'] ?? 0),
            ],
            '[Gmail]/All Mail' => [
                'uid_field' => 'imap_last_uid_allmail',
                'val_field' => 'imap_uidvalidity_allmail',
                'last_uid'  => (int)($userDoc['imap_last_uid_allmail'] ?? 0),
                'last_val'  => (int)($userDoc['imap_uidvalidity_allmail'] ?? 0),
            ],
        ];
        $watermarkUpdates = [];

        $client = new MinorUpiImapClient('imap.gmail.com', 993, 12);
        $checkedCount = 0;
        $matchedCount = 0;
        $expiredCount = 0;
        $rejectedCount = 0;
        $unmatchedCount = 0;

        try {
            $client->connect();
            $client->login($gmail, $appPassword);

            $sinceDate = $nowUtc->modify('-2 days')->format('j-M-Y');
            $seenMessageKeys = [];
            $candidateMessages = [];

            foreach ($folderConfigs as $folder => $meta) {
                $ex = $client->examine($folder);
                if (!$ex['ok']) {
                    continue;
                }
                $currentValidity = (int)($ex['uidvalidity'] ?? 0);
                $lastUid = $meta['last_uid'];
                $sameValidity = ($currentValidity > 0 && $currentValidity === $meta['last_val']);

                if ($lastUid > 0 && $sameValidity) {
                    // Incremental scan: ONLY fetch messages strictly newer than last seen UID
                    $uids = $client->uidSearch('UID ' . ($lastUid + 1) . ':*');
                    $uids = array_values(array_filter($uids, static fn(int $u): bool => $u > $lastUid));
                    sort($uids);
                    // Cap per tick so serverless execution always stays well under 30s
                    $uids = array_slice($uids, 0, 40);
                } else {
                    // First scan or UIDVALIDITY reset: bootstrap recent 2 days (newest 35)
                    $lastUid = 0;
                    $uids = $client->uidSearch('SINCE ' . $sinceDate);
                    $uids = array_slice(array_reverse($uids), 0, 35);
                    sort($uids);
                }

                $maxUid = $lastUid;
                foreach ($uids as $uid) {
                    if ($uid > $maxUid) {
                        $maxUid = $uid;
                    }
                    $msg = $client->fetchMessage($uid);
                    if ($msg === null || empty($msg['raw'])) {
                        continue;
                    }
                    $parsedRaw = MinorUpiParser::splitRawEmail($msg['raw']);
                    $msgIdHeader = trim(MinorUpiParser::firstHeader($parsedRaw['headers'], 'message-id'));
                    $msgKey = $msgIdHeader !== '' ? $msgIdHeader : ($folder . ':' . $uid . ':' . sha1(substr($msg['raw'], 0, 512)));
                    if (isset($seenMessageKeys[$msgKey])) {
                        continue;
                    }
                    $seenMessageKeys[$msgKey] = true;
                    $candidateMessages[] = [
                        'folder'       => $folder,
                        'uid'          => $uid,
                        'msg_key'      => $msgKey,
                        'internaldate' => $msg['internaldate'],
                        'headers'      => $parsedRaw['headers'],
                        'body'         => $parsedRaw['body'],
                    ];
                }

                // If folder had no newer mail on initial scan, anchor watermark at UIDNEXT - 1
                if ($maxUid === 0 && !empty($ex['uidnext']) && (int)$ex['uidnext'] > 1) {
                    $maxUid = (int)$ex['uidnext'] - 1;
                }
                if ($maxUid > $meta['last_uid'] || $currentValidity !== $meta['last_val']) {
                    $watermarkUpdates[$meta['uid_field']] = $maxUid;
                    if ($currentValidity > 0) {
                        $watermarkUpdates[$meta['val_field']] = $currentValidity;
                    }
                }
            }

            foreach ($candidateMessages as $item) {
                $checkedCount++;

                // 1. Strict cryptographic sender check (exact From domain + topmost mx.google.com DKIM + DMARC)
                $authCheck = MinorUpiParser::verifySenderAuth($item['headers'], $allowedDomains);
                if (!$authCheck['ok']) {
                    $subject = MinorUpiParser::decodeMimeHeaderValue(MinorUpiParser::firstHeader($item['headers'], 'subject'));
                    if (preg_match('/received|payment|upi|fam|credited/i', $subject)) {
                        $rejectedCount++;
                        self::logVerify($userId, 'rejected_sender', $authCheck['reason'], [
                            'from_domain' => $authCheck['from_domain'],
                            'subject'     => substr($subject, 0, 120),
                        ]);
                    }
                    continue;
                }

                // 2. Strict recipient check: To header MUST equal the merchant's connected Gmail
                $toCheck = MinorUpiParser::verifyRecipientAddress($item['headers'], $gmail);
                if (!$toCheck['ok']) {
                    $rejectedCount++;
                    self::logVerify($userId, 'rejected_recipient', $toCheck['reason'], [
                        'from_domain' => $authCheck['from_domain'],
                    ]);
                    continue;
                }

                // 3. Parse credit body — REJECT credits with no UTR and no Transaction ID
                $decodedBody = MinorUpiParser::decodeMimeBody($item['headers'], $item['body']);
                $parsed = MinorUpiParser::parseFamAppCreditDetailed($decodedBody);
                if (!$parsed['ok'] || $parsed['credit'] === null) {
                    if ($parsed['reason'] === 'missing UTR and Transaction ID') {
                        $rejectedCount++;
                        self::logVerify($userId, 'rejected_missing_ref', 'Payment email rejected: missing both UTR and Transaction ID', [
                            'from_domain' => $authCheck['from_domain'],
                        ]);
                    }
                    continue;
                }

                $credit = $parsed['credit'];
                $msgHash = hash('sha256', $userId . '|' . $item['msg_key']);

                // Check replay lock ONLY after the email passes sender, recipient & reference checks (cuts Firestore reads!)
                if (MinorUpiFirebase::getDoc('used_messages/' . $msgHash) !== null) {
                    continue;
                }

                $receivedDt = MinorUpiParser::parseInternalDateUtc($item['internaldate'], $item['headers']) ?? $nowUtc;
                $receivedIso = $receivedDt->format('Y-m-d\TH:i:s.u\Z');
                $receivedTs = $receivedDt->getTimestamp();
                $amountPaise = (int)$credit['amount_paise'];
                $utr = (string)$credit['utr'];
                $txnId = (string)$credit['txn_id'];
                $refKey = $utr !== '' ? ('UTR:' . strtoupper($utr)) : ('TXN:' . strtoupper($txnId));
                $utrHash = hash('sha256', $userId . '|' . $refKey);

                if (MinorUpiFirebase::getDoc('used_utrs/' . $utrHash) !== null) {
                    continue;
                }

                // 4. Match strictly by EMAIL RECEIVED TIME against [created_at - 10s, expires_at + 60s]
                //    (works accurately even if this check runs later than expiry!)
                $matchedOrder = null;
                foreach ($pending as $idx => $ord) {
                    if ((int)($ord['expected_amount_paise'] ?? 0) !== $amountPaise) {
                        continue;
                    }
                    $createdDt = mu_parse_iso_utc((string)($ord['created_at'] ?? ''));
                    $graceDt = MinorUpiOrders::graceExpiresAt($ord);
                    if ($createdDt === null || $graceDt === null) {
                        continue;
                    }
                    if ($receivedTs >= ($createdDt->getTimestamp() - 10) && $receivedTs <= $graceDt->getTimestamp()) {
                        $matchedOrder = $ord;
                        unset($pending[$idx]);
                        break;
                    }
                }

                if ($matchedOrder === null) {
                    $unmatchedId = 'UNM-' . strtoupper(substr($msgHash, 0, 12));
                    if (MinorUpiFirebase::getDoc('unmatched_payments/' . $unmatchedId) === null) {
                        MinorUpiFirebase::setDoc('unmatched_payments/' . $unmatchedId, [
                            'id'           => $unmatchedId,
                            'user_id'      => $userId,
                            'amount_paise' => $amountPaise,
                            'utr'          => $utr,
                            'txn_id'       => $txnId,
                            'payer_name'   => (string)$credit['sender_name'],
                            'from_domain'  => $authCheck['from_domain'],
                            'snippet'      => (string)$credit['snippet'],
                            'received_at'  => $receivedIso,
                            'created_at'   => $nowIso,
                        ]);
                        $unmatchedCount++;
                        self::logVerify($userId, 'unmatched', 'Verified credit ₹' . mu_paise_to_inr($amountPaise) . ' had no matching order window', [
                            'utr'         => $utr !== '' ? $utr : $txnId,
                            'from_domain' => $authCheck['from_domain'],
                        ]);
                    }
                    continue;
                }

                // 5. Atomic Firestore transaction: lock UTR/TxnID + lock Message-ID + mark PAID + release amount lock
                $orderId = (string)$matchedOrder['order_id'];
                $lockPath = MinorUpiOrders::amountLockPath($userId, $amountPaise);
                $tx = MinorUpiFirebase::beginTransaction();
                try {
                    $freshOrder = MinorUpiFirebase::getDoc('orders/' . $orderId, $tx);
                    if ($freshOrder === null || ($freshOrder['status'] ?? '') !== 'pending') {
                        MinorUpiFirebase::rollback($tx);
                        continue;
                    }
                    $lockDoc = MinorUpiFirebase::getDoc($lockPath, $tx);

                    $writes = [
                        MinorUpiFirebase::buildWriteUpdate('used_utrs/' . $utrHash, [
                            'user_id'    => $userId,
                            'order_id'   => $orderId,
                            'utr'        => $utr,
                            'txn_id'     => $txnId,
                            'ref_key'    => $refKey,
                            'created_at' => $nowIso,
                        ], ['exists' => false]),
                        MinorUpiFirebase::buildWriteUpdate('used_messages/' . $msgHash, [
                            'user_id'    => $userId,
                            'order_id'   => $orderId,
                            'folder'     => $item['folder'],
                            'created_at' => $nowIso,
                        ], ['exists' => false]),
                        MinorUpiFirebase::buildWritePatch('orders/' . $orderId, [
                            'status'           => 'paid',
                            'final_check_done' => true,
                            'utr'              => $utr,
                            'txn_id'           => $txnId,
                            'payer_name'       => (string)$credit['sender_name'],
                            'paid_at'          => $nowIso,
                        ], ['status', 'final_check_done', 'utr', 'txn_id', 'payer_name', 'paid_at']),
                    ];
                    if ($lockDoc !== null && (string)($lockDoc['order_id'] ?? '') === $orderId) {
                        $writes[] = MinorUpiFirebase::buildWriteDelete($lockPath);
                    }

                    $committed = MinorUpiFirebase::commitWrites($writes, $tx);
                    if (!$committed) {
                        continue;
                    }
                } catch (Throwable) {
                    MinorUpiFirebase::rollback($tx);
                    self::logVerify($userId, 'tx_conflict', 'Skipped duplicate or conflicting payment lock', [
                        'order_id' => $orderId,
                        'utr'      => $utr !== '' ? $utr : $txnId,
                    ]);
                    continue;
                }

                $matchedCount++;
                self::logVerify($userId, 'matched', 'Order ' . $orderId . ' marked paid (₹' . mu_paise_to_inr($amountPaise) . ')', [
                    'order_id'    => $orderId,
                    'utr'         => $utr !== '' ? $utr : $txnId,
                    'from_domain' => $authCheck['from_domain'],
                ]);

                $paidOrderDoc = array_merge($matchedOrder, [
                    'status'           => 'paid',
                    'final_check_done' => true,
                    'utr'              => $utr,
                    'txn_id'           => $txnId,
                    'payer_name'       => (string)$credit['sender_name'],
                    'paid_at'          => $nowIso,
                ]);
                MinorUpiWebhook::dispatchOrderPaid($userDoc, $paidOrderDoc);
            }

            // 6. ONLY after this successful Gmail scan completes: finalize any overdue unpaid orders
            //    past the 60s grace period and release their amount reservation locks.
            foreach ($pending as $ord) {
                $graceDt = MinorUpiOrders::graceExpiresAt($ord);
                if ($graceDt === null || $nowUtc <= $graceDt) {
                    // Still within payment window or 60s grace window — keep pending & reserved
                    continue;
                }
                $orderId = (string)($ord['order_id'] ?? '');
                $expectedPaise = (int)($ord['expected_amount_paise'] ?? 0);
                if ($orderId === '') {
                    continue;
                }
                $lockPath = MinorUpiOrders::amountLockPath($userId, $expectedPaise);
                $tx = MinorUpiFirebase::beginTransaction();
                try {
                    $freshOrder = MinorUpiFirebase::getDoc('orders/' . $orderId, $tx);
                    if ($freshOrder === null || ($freshOrder['status'] ?? '') !== 'pending') {
                        MinorUpiFirebase::rollback($tx);
                        continue;
                    }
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
                    if (MinorUpiFirebase::commitWrites($writes, $tx)) {
                        $expiredCount++;
                    }
                } catch (Throwable) {
                    MinorUpiFirebase::rollback($tx);
                }
            }

            // Persist IMAP status + updated UID watermarks in ONE single Firestore patch
            self::updateImapState($userId, 'connected', '', $nowIso, $watermarkUpdates);

            return [
                'ok'        => true,
                'matched'   => $matchedCount,
                'checked'   => $checkedCount,
                'expired'   => $expiredCount,
                'unmatched' => $unmatchedCount,
                'rejected'  => $rejectedCount,
            ];
        } catch (Throwable $e) {
            // Do NOT expire pending orders on IMAP failure so real payments are never lost
            $safeErr = substr($e->getMessage(), 0, 200);
            self::updateImapState($userId, 'error', $safeErr, $nowIso);
            self::logVerify($userId, 'imap_error', $safeErr, []);
            return ['ok' => false, 'matched' => $matchedCount, 'checked' => $checkedCount, 'expired' => $expiredCount, 'reason' => $safeErr];
        } finally {
            $client->disconnect();
        }
    }

    private static function updateImapState(
        string $userId,
        string $status,
        string $error,
        ?string $checkedIso = null,
        array $extraFields = []
    ): void {
        try {
            $data = array_merge([
                'imap_status'          => $status,
                'imap_last_error'      => substr($error, 0, 240),
                'imap_last_checked_at' => $checkedIso ?? mu_iso_now(),
            ], $extraFields);
            MinorUpiFirebase::patchDoc('users/' . $userId, $data, array_keys($data));
        } catch (Throwable) {
            // Non-fatal
        }
    }

    public static function logVerify(string $userId, string $event, string $message, array $meta = []): void
    {
        if ($userId === '' || !MinorUpiFirebase::isConfigured()) {
            return;
        }
        $logId = 'VL-' . strtoupper(bin2hex(random_bytes(6)));
        try {
            MinorUpiFirebase::setDoc('verify_logs/' . $logId, [
                'log_id'      => $logId,
                'user_id'     => $userId,
                'event'       => substr($event, 0, 48),
                'message'     => substr($message, 0, 260),
                'order_id'    => substr((string)($meta['order_id'] ?? ''), 0, 64),
                'utr'         => substr((string)($meta['utr'] ?? ''), 0, 64),
                'from_domain' => substr((string)($meta['from_domain'] ?? ''), 0, 100),
                'created_at'  => mu_iso_now(),
            ]);
        } catch (Throwable) {
            // Non-fatal
        }
    }
}
