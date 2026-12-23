<?php
declare(strict_types=1);

/**
 * MINORUPI — Per-Merchant Gmail IMAP Payment Verification Engine
 *
 * Security invariants enforced:
 * 1. Exact From domain allowlist + topmost mx.google.com Authentication-Results (dkim=pass + dmarc=pass).
 * 2. Exact integer paise matching within [order.created_at - 10s, order.expires_at + 60s].
 * 3. Atomic Firestore transaction locks BOTH used_utrs/{hash} and used_messages/{hash}
 *    with precondition exists:false so no email or UTR can ever be reused.
 * 4. Strictly isolated by merchant user_id.
 * 5. Cooldown lock (default 9s) prevents rapid repeated IMAP logins.
 */

final class MinorUpiVerify
{
    /**
     * Runs a cooldown-gated verification scan for a single merchant.
     */
    public static function verifyMerchantOrders(string $userId, bool $force = false): array
    {
        $userDoc = MinorUpiFirebase::getDoc('users/' . $userId);
        if ($userDoc === null) {
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'reason' => 'Merchant not found'];
        }
        if (($userDoc['status'] ?? 'active') === 'suspended') {
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'reason' => 'Account suspended'];
        }

        $gmail = trim((string)($userDoc['gmail'] ?? ''));
        $encPass = (string)($userDoc['enc_app_password'] ?? '');
        if ($gmail === '' || $encPass === '') {
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'reason' => 'Gmail not connected'];
        }

        $cooldown = (int)mu_config('pay_poll_lock_seconds', 9);
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $lastAttempt = mu_parse_iso_utc((string)($userDoc['last_verify_attempt_at'] ?? ''));
        if (!$force && $lastAttempt !== null && ($nowUtc->getTimestamp() - $lastAttempt->getTimestamp()) < $cooldown) {
            return ['ok' => true, 'matched' => 0, 'checked' => 0, 'skipped' => true, 'reason' => 'Cooldown active'];
        }

        // Record attempt immediately to serialize concurrent poll requests
        $nowIso = $nowUtc->format('Y-m-d\TH:i:s.u\Z');
        MinorUpiFirebase::patchDoc('users/' . $userId, [
            'last_verify_attempt_at' => $nowIso,
        ], ['last_verify_attempt_at']);

        // Load pending orders for this merchant and expire overdue ones
        $pendingRaw = MinorUpiFirebase::query('orders', [
            ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $userId],
            ['field' => 'status', 'op' => 'EQUAL', 'value' => 'pending'],
        ], [
            ['field' => 'expires_at', 'dir' => 'ASCENDING'],
        ], 50);

        $pending = [];
        foreach ($pendingRaw as $ord) {
            $checked = MinorUpiOrders::expireIfOverdue($ord);
            if (($checked['status'] ?? '') === 'pending') {
                $pending[] = $checked;
            }
        }

        if ($pending === [] && !$force) {
            return ['ok' => true, 'matched' => 0, 'checked' => 0, 'reason' => 'No pending orders'];
        }

        $appPassword = mu_decrypt_secret($encPass);
        if ($appPassword === '') {
            self::updateImapStatus($userId, 'error', 'Stored App Password could not be decrypted.');
            return ['ok' => false, 'matched' => 0, 'checked' => 0, 'reason' => 'Decrypt failed'];
        }

        $settings = MinorUpiOrders::getSystemSettings();
        $allowedDomains = (array)$settings['allowed_email_domains'];

        $client = new MinorUpiImapClient('imap.gmail.com', 993, 12);
        $checkedCount = 0;
        $matchedCount = 0;
        $rejectedCount = 0;
        $unmatchedCount = 0;

        try {
            $client->connect();
            $client->login($gmail, $appPassword);

            $sinceDate = $nowUtc->modify('-2 days')->format('j-M-Y');
            $seenMessageKeys = [];
            $candidateMessages = [];

            foreach (['INBOX', '[Gmail]/All Mail'] as $folder) {
                $ex = $client->examine($folder);
                if (!$ex['ok']) {
                    continue;
                }
                $uids = $client->uidSearch('SINCE ' . $sinceDate);
                if ($uids === []) {
                    continue;
                }
                // Inspect at most newest 35 messages per folder to stay fast under serverless timeout
                $uids = array_slice(array_reverse($uids), 0, 35);
                foreach ($uids as $uid) {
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
            }

            foreach ($candidateMessages as $item) {
                $checkedCount++;
                $msgHash = hash('sha256', $userId . '|' . $item['msg_key']);

                // Skip messages already processed/locked for this merchant
                if (MinorUpiFirebase::getDoc('used_messages/' . $msgHash) !== null) {
                    continue;
                }

                // Step 1: Strict cryptographic sender authentication (From domain + topmost mx.google.com DKIM + DMARC)
                $authCheck = MinorUpiParser::verifySenderAuth($item['headers'], $allowedDomains);
                if (!$authCheck['ok']) {
                    // Only log sender rejections when subject hints at payment/received to avoid spamming unrelated inbox mail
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

                // Step 2: Decode MIME body and parse FamApp credit
                $decodedBody = MinorUpiParser::decodeMimeBody($item['headers'], $item['body']);
                $credit = MinorUpiParser::parseFamAppCredit($decodedBody);
                if ($credit === null) {
                    continue;
                }

                $receivedDt = MinorUpiParser::parseInternalDateUtc($item['internaldate'], $item['headers']) ?? $nowUtc;
                $receivedIso = $receivedDt->format('Y-m-d\TH:i:s.u\Z');
                $receivedTs = $receivedDt->getTimestamp();
                $amountPaise = (int)$credit['amount_paise'];
                $utr = (string)($credit['utr'] ?? '');
                $txnId = (string)($credit['txn_id'] ?? '');
                $utrKey = $utr !== '' ? $utr : $txnId;
                $utrHash = hash('sha256', $userId . '|' . strtoupper($utrKey));

                // Skip already locked UTRs
                if (MinorUpiFirebase::getDoc('used_utrs/' . $utrHash) !== null) {
                    continue;
                }

                // Step 3: Match exact integer paise within order window [created_at - 10s, expires_at + 60s]
                $matchedOrder = null;
                foreach ($pending as $idx => $ord) {
                    if ((int)($ord['expected_amount_paise'] ?? 0) !== $amountPaise) {
                        continue;
                    }
                    $createdDt = mu_parse_iso_utc((string)($ord['created_at'] ?? ''));
                    $expiresDt = mu_parse_iso_utc((string)($ord['expires_at'] ?? ''));
                    if ($createdDt === null || $expiresDt === null) {
                        continue;
                    }
                    if ($receivedTs >= ($createdDt->getTimestamp() - 10) && $receivedTs <= ($expiresDt->getTimestamp() + 60)) {
                        $matchedOrder = $ord;
                        unset($pending[$idx]);
                        break;
                    }
                }

                if ($matchedOrder === null) {
                    // Save verified credit as unmatched payment (lock message to prevent duplicate rows)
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
                        self::logVerify($userId, 'unmatched', 'Verified credit ₹' . mu_paise_to_inr($amountPaise) . ' had no matching pending order', [
                            'utr'         => $utr,
                            'from_domain' => $authCheck['from_domain'],
                        ]);
                    }
                    continue;
                }

                // Step 4: Atomic Firestore transaction — lock UTR + lock Message-ID + mark order PAID
                $orderId = (string)$matchedOrder['order_id'];
                $tx = MinorUpiFirebase::beginTransaction();
                try {
                    $freshOrder = MinorUpiFirebase::getDoc('orders/' . $orderId, $tx);
                    if ($freshOrder === null || ($freshOrder['status'] ?? '') !== 'pending') {
                        MinorUpiFirebase::rollback($tx);
                        continue;
                    }

                    $writes = [
                        MinorUpiFirebase::buildWriteUpdate('used_utrs/' . $utrHash, [
                            'user_id'    => $userId,
                            'order_id'   => $orderId,
                            'utr'        => $utr,
                            'txn_id'     => $txnId,
                            'created_at' => $nowIso,
                        ], ['exists' => false]),
                        MinorUpiFirebase::buildWriteUpdate('used_messages/' . $msgHash, [
                            'user_id'    => $userId,
                            'order_id'   => $orderId,
                            'folder'     => $item['folder'],
                            'created_at' => $nowIso,
                        ], ['exists' => false]),
                        MinorUpiFirebase::buildWritePatch('orders/' . $orderId, [
                            'status'     => 'paid',
                            'utr'        => $utr,
                            'txn_id'     => $txnId,
                            'payer_name' => (string)$credit['sender_name'],
                            'paid_at'    => $nowIso,
                        ], ['status', 'utr', 'txn_id', 'payer_name', 'paid_at']),
                    ];

                    $committed = MinorUpiFirebase::commitWrites($writes, $tx);
                    if (!$committed) {
                        // Another worker/request already locked this UTR or message
                        continue;
                    }
                } catch (Throwable $txErr) {
                    MinorUpiFirebase::rollback($tx);
                    self::logVerify($userId, 'tx_conflict', 'Skipped duplicate/conflicting payment lock', [
                        'order_id' => $orderId,
                        'utr'      => $utr,
                    ]);
                    continue;
                }

                $matchedCount++;
                self::logVerify($userId, 'matched', 'Order ' . $orderId . ' marked paid (₹' . mu_paise_to_inr($amountPaise) . ')', [
                    'order_id'    => $orderId,
                    'utr'         => $utr,
                    'from_domain' => $authCheck['from_domain'],
                ]);

                // Step 5: Trigger signed webhook to merchant server
                $paidOrderDoc = array_merge($matchedOrder, [
                    'status'     => 'paid',
                    'utr'        => $utr,
                    'txn_id'     => $txnId,
                    'payer_name' => (string)$credit['sender_name'],
                    'paid_at'    => $nowIso,
                ]);
                MinorUpiWebhook::dispatchOrderPaid($userDoc, $paidOrderDoc);
            }

            self::updateImapStatus($userId, 'connected', '', $nowIso);
            return [
                'ok'        => true,
                'matched'   => $matchedCount,
                'checked'   => $checkedCount,
                'unmatched' => $unmatchedCount,
                'rejected'  => $rejectedCount,
            ];
        } catch (Throwable $e) {
            $safeErr = substr($e->getMessage(), 0, 200);
            self::updateImapStatus($userId, 'error', $safeErr, $nowIso);
            self::logVerify($userId, 'imap_error', $safeErr, []);
            return ['ok' => false, 'matched' => $matchedCount, 'checked' => $checkedCount, 'reason' => $safeErr];
        } finally {
            $client->disconnect();
        }
    }

    private static function updateImapStatus(string $userId, string $status, string $error, ?string $checkedIso = null): void
    {
        try {
            $data = [
                'imap_status'          => $status,
                'imap_last_error'      => substr($error, 0, 240),
                'imap_last_checked_at' => $checkedIso ?? mu_iso_now(),
            ];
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
