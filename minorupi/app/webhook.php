<?php
declare(strict_types=1);

/**
 * MINORUPI — Outbound Signed Webhook Delivery
 * - Signs every payload with HMAC-SHA256 using the merchant's decrypted webhook secret.
 * - Enforces public-IP DNS verification and pins the resolved IP via CURLOPT_RESOLVE.
 * - Disables redirects to avoid internal-address redirects.
 * - Records every delivery attempt in Firestore webhook_logs (scoped by user_id).
 */

final class MinorUpiWebhook
{
    /**
     * Returns decrypted webhook secret for a merchant, or generates one if missing.
     */
    public static function getMerchantSecret(array $userDoc): string
    {
        $enc = (string)($userDoc['enc_webhook_secret'] ?? '');
        if ($enc !== '') {
            $plain = mu_decrypt_secret($enc);
            if ($plain !== '') {
                return $plain;
            }
        }
        return '';
    }

    /**
     * Signs payload body with timestamp: HMAC-SHA256("<ts>.<raw_body>", secret)
     */
    public static function signPayload(string $timestamp, string $rawBody, string $secret): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
    }

    /**
     * Sends a webhook event to the merchant's configured HTTPS/HTTP public endpoint.
     */
    public static function sendEvent(
        string $userId,
        string $webhookUrl,
        string $secret,
        string $event,
        array $data,
        string $orderId = ''
    ): array {
        $cleanUrl = mu_validate_safe_http_url($webhookUrl, true);
        if ($cleanUrl === null) {
            self::logDelivery($userId, $orderId, $event, $webhookUrl, 0, false, 'Invalid webhook URL');
            return ['ok' => false, 'status' => 0, 'error' => 'Invalid webhook URL.'];
        }

        $target = mu_resolve_safe_webhook_target($cleanUrl);
        if ($target === null) {
            self::logDelivery($userId, $orderId, $event, $cleanUrl, 0, false, 'Blocked non-public destination');
            return ['ok' => false, 'status' => 0, 'error' => 'Webhook URL must point to a public internet host.'];
        }

        if ($secret === '') {
            self::logDelivery($userId, $orderId, $event, $cleanUrl, 0, false, 'Missing webhook secret');
            return ['ok' => false, 'status' => 0, 'error' => 'Merchant webhook secret is unavailable.'];
        }

        $timestamp = (string)time();
        $deliveryId = 'whd_' . bin2hex(random_bytes(8));
        $payload = [
            'id'        => $deliveryId,
            'event'     => $event,
            'timestamp' => (int)$timestamp,
            'data'      => $data,
        ];
        $rawBody = (string)json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = self::signPayload($timestamp, $rawBody, $secret);

        $resolveEntry = $target['host'] . ':' . $target['port'] . ':' . (
            str_contains($target['ip'], ':') ? '[' . $target['ip'] . ']' : $target['ip']
        );

        $ch = curl_init($cleanUrl);
        if ($ch === false) {
            self::logDelivery($userId, $orderId, $event, $cleanUrl, 0, false, 'Failed to initialize HTTP client');
            return ['ok' => false, 'status' => 0, 'error' => 'Failed to initialize webhook request.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $rawBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS      => 0,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_RESOLVE        => [$resolveEntry],
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'User-Agent: MINORUPI-Webhook/1.0',
                'X-MinorUPI-Event: ' . $event,
                'X-MinorUPI-Delivery: ' . $deliveryId,
                'X-MinorUPI-Timestamp: ' . $timestamp,
                'X-MinorUPI-Signature: sha256=' . $signature,
            ],
        ]);

        $respBody = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        $ok = ($respBody !== false && $status >= 200 && $status < 300);
        $errMsg = '';
        if ($respBody === false) {
            $errMsg = substr($curlErr ?: 'Connection failed', 0, 200);
        } elseif (!$ok) {
            $errMsg = 'HTTP ' . $status;
        }

        self::logDelivery($userId, $orderId, $event, $cleanUrl, $status, $ok, $errMsg);

        return [
            'ok'          => $ok,
            'status'      => $status,
            'delivery_id' => $deliveryId,
            'error'       => $errMsg,
        ];
    }

    /**
     * Dispatches payment.paid webhook for a verified paid order.
     */
    public static function dispatchOrderPaid(array $userDoc, array $orderDoc): ?array
    {
        $url = trim((string)($orderDoc['webhook_url'] ?? ''));
        if ($url === '') {
            $url = trim((string)($userDoc['default_webhook_url'] ?? ''));
        }
        if ($url === '') {
            return null;
        }

        $userId = (string)($orderDoc['user_id'] ?? ($userDoc['uid'] ?? ''));
        $secret = self::getMerchantSecret($userDoc);

        $data = [
            'order_id'        => (string)($orderDoc['order_id'] ?? ''),
            'external_id'     => (string)($orderDoc['external_id'] ?? ''),
            'amount'          => mu_paise_to_inr((int)($orderDoc['base_amount_paise'] ?? 0)),
            'expected_amount' => mu_paise_to_inr((int)($orderDoc['expected_amount_paise'] ?? 0)),
            'currency'        => 'INR',
            'status'          => 'paid',
            'utr'             => (string)($orderDoc['utr'] ?? ''),
            'txn_id'          => (string)($orderDoc['txn_id'] ?? ''),
            'payer_name'      => (string)($orderDoc['payer_name'] ?? ''),
            'paid_at'         => (string)($orderDoc['paid_at'] ?? mu_iso_now()),
            'note'            => (string)($orderDoc['note'] ?? ''),
        ];

        $res = self::sendEvent($userId, $url, $secret, 'payment.paid', $data, (string)($orderDoc['order_id'] ?? ''));
        if (!empty($orderDoc['order_id'])) {
            try {
                MinorUpiFirebase::patchDoc('orders/' . $orderDoc['order_id'], [
                    'webhook_status'     => $res['ok'] ? 'delivered' : 'failed',
                    'webhook_last_code'  => (int)$res['status'],
                    'webhook_last_at'    => mu_iso_now(),
                ], ['webhook_status', 'webhook_last_code', 'webhook_last_at']);
            } catch (Throwable) {
                // Non-fatal
            }
        }
        return $res;
    }

    private static function logDelivery(
        string $userId,
        string $orderId,
        string $event,
        string $url,
        int $httpStatus,
        bool $success,
        string $error
    ): void {
        if ($userId === '' || !MinorUpiFirebase::isConfigured()) {
            return;
        }
        $logId = 'WL-' . strtoupper(bin2hex(random_bytes(6)));
        try {
            MinorUpiFirebase::setDoc('webhook_logs/' . $logId, [
                'log_id'      => $logId,
                'user_id'     => $userId,
                'order_id'    => $orderId,
                'event'       => substr($event, 0, 64),
                'url'         => substr($url, 0, 300),
                'http_status' => $httpStatus,
                'success'     => $success,
                'error'       => substr($error, 0, 240),
                'created_at'  => mu_iso_now(),
            ]);
        } catch (Throwable) {
            // Non-fatal logging error
        }
    }
}
