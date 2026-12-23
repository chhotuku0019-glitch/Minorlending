<?php
declare(strict_types=1);

/**
 * MINORUPI — Strict Email Authentication & FamApp Payment Parser
 *
 * SECURITY MANDATE:
 * Accept a payment email ONLY IF:
 *  1. The From address domain EXACTLY equals an allowed domain (e.g. famapp.in, fam.community).
 *  2. Gmail's own TOPMOST Authentication-Results header (authserv-id: mx.google.com) exists.
 *  3. That topmost header shows dkim=pass for that exact From domain (header.d / header.i).
 *  4. That topmost header shows dmarc=pass.
 * Missing header OR failed/mismatched domain = REJECT.
 * NEVER trust keywords in the email body to identify the sender.
 */

final class MinorUpiParser
{
    /**
     * Splits a raw RFC822 message into ordered headers (preserving duplicates!) and body.
     */
    public static function splitRawEmail(string $raw): array
    {
        $normalized = str_replace("\r\n", "\n", $raw);
        $sep = strpos($normalized, "\n\n");
        if ($sep === false) {
            return ['headers' => [], 'body' => ''];
        }
        $rawHeaders = substr($normalized, 0, $sep);
        $body = substr($normalized, $sep + 2);

        // Unfold RFC5322 continuation lines
        $unfolded = preg_replace('/\n[ \t]+/', ' ', $rawHeaders) ?? $rawHeaders;
        $headers = [];
        foreach (explode("\n", $unfolded) as $line) {
            $colon = strpos($line, ':');
            if ($colon === false) {
                continue;
            }
            $name = strtolower(trim(substr($line, 0, $colon)));
            $val = trim(substr($line, $colon + 1));
            $headers[] = ['name' => $name, 'value' => $val];
        }
        return ['headers' => $headers, 'body' => $body];
    }

    public static function firstHeader(array $headers, string $name): string
    {
        $target = strtolower($name);
        foreach ($headers as $h) {
            if ($h['name'] === $target) {
                return (string)$h['value'];
            }
        }
        return '';
    }

    /**
     * Finds the topmost Authentication-Results header stamped by mx.google.com.
     * Mail servers prepend their own header at the TOP of the message, so inspecting
     * only the first mx.google.com header defends against spoofed headers below it.
     */
    public static function getTopmostGoogleAuthHeader(array $headers): ?string
    {
        foreach ($headers as $h) {
            if ($h['name'] !== 'authentication-results') {
                continue;
            }
            $val = trim((string)$h['value']);
            // authserv-id is the token before the first semicolon
            $semi = strpos($val, ';');
            $authServId = strtolower(trim($semi === false ? $val : substr($val, 0, $semi)));
            if ($authServId === 'mx.google.com') {
                return $val;
            }
        }
        return null;
    }

    /**
     * Extracts exact email address and domain from a From header.
     */
    public static function extractFromDomain(string $fromHeader): ?array
    {
        $addr = '';
        if (preg_match('/<([^<>@\s]+@[^<>@\s]+)>/', $fromHeader, $m)) {
            $addr = strtolower(trim($m[1]));
        } elseif (preg_match('/([A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})/', $fromHeader, $m2)) {
            $addr = strtolower(trim($m2[1]));
        }
        if ($addr === '' || filter_var($addr, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }
        $atPos = strrpos($addr, '@');
        if ($atPos === false) {
            return null;
        }
        $domain = strtolower(trim(substr($addr, $atPos + 1)));
        if ($domain === '') {
            return null;
        }
        return ['email' => $addr, 'domain' => $domain];
    }

    /**
     * Validates strict sender identity & Gmail DKIM/DMARC authentication.
     * Returns ['ok' => bool, 'reason' => string, 'from_email' => string, 'from_domain' => string, 'auth_header' => string].
     */
    public static function verifySenderAuth(array $headers, array $allowedDomains): array
    {
        $allowedLower = array_map(static fn(string $d): string => strtolower(trim($d)), $allowedDomains);
        $fromRaw = self::firstHeader($headers, 'from');
        $fromInfo = self::extractFromDomain($fromRaw);

        if ($fromInfo === null) {
            return ['ok' => false, 'reason' => 'invalid or missing From address', 'from_email' => '', 'from_domain' => '', 'auth_header' => ''];
        }

        $fromDomain = $fromInfo['domain'];
        if (!in_array($fromDomain, $allowedLower, true)) {
            return [
                'ok'          => false,
                'reason'      => 'From domain not allowed (' . $fromDomain . ')',
                'from_email'  => $fromInfo['email'],
                'from_domain' => $fromDomain,
                'auth_header' => '',
            ];
        }

        $authHeader = self::getTopmostGoogleAuthHeader($headers);
        if ($authHeader === null) {
            return [
                'ok'          => false,
                'reason'      => 'missing topmost mx.google.com Authentication-Results header',
                'from_email'  => $fromInfo['email'],
                'from_domain' => $fromDomain,
                'auth_header' => '',
            ];
        }

        // Verify dkim=pass for the exact From domain (check header.d=<domain> or header.i=@<domain>)
        $dkimPassForDomain = false;
        if (preg_match_all('/\bdkim=pass\b([^;]*)/i', $authHeader, $dkimMatches)) {
            foreach ($dkimMatches[1] as $dkimClause) {
                $clause = strtolower($dkimClause);
                if (preg_match('/header\.d=([a-z0-9.\-]+)/i', $clause, $md)) {
                    if (strtolower(trim($md[1])) === $fromDomain) {
                        $dkimPassForDomain = true;
                        break;
                    }
                }
                if (preg_match('/header\.i=[^;\s]*@([a-z0-9.\-]+)/i', $clause, $mi)) {
                    if (strtolower(trim($mi[1])) === $fromDomain) {
                        $dkimPassForDomain = true;
                        break;
                    }
                }
            }
        }

        if (!$dkimPassForDomain) {
            return [
                'ok'          => false,
                'reason'      => 'DKIM did not pass for ' . $fromDomain,
                'from_email'  => $fromInfo['email'],
                'from_domain' => $fromDomain,
                'auth_header' => $authHeader,
            ];
        }

        // Verify dmarc=pass in the same topmost Gmail Authentication-Results header
        if (!preg_match('/\bdmarc=pass\b/i', $authHeader)) {
            return [
                'ok'          => false,
                'reason'      => 'DMARC did not pass',
                'from_email'  => $fromInfo['email'],
                'from_domain' => $fromDomain,
                'auth_header' => $authHeader,
            ];
        }

        return [
            'ok'          => true,
            'reason'      => 'verified sender (' . $fromDomain . ', dkim=pass, dmarc=pass)',
            'from_email'  => $fromInfo['email'],
            'from_domain' => $fromDomain,
            'auth_header' => $authHeader,
        ];
    }

    /**
     * Decodes a simple or multipart MIME body into readable plain text.
     */
    public static function decodeMimeBody(array $headers, string $body): string
    {
        $contentType = self::firstHeader($headers, 'content-type');
        $transferEnc = strtolower(self::firstHeader($headers, 'content-transfer-encoding'));

        if (preg_match('/boundary=(?:"([^"]+)"|([^;\s]+))/i', $contentType, $bm)) {
            $boundary = $bm[1] !== '' ? $bm[1] : $bm[2];
            $parts = explode('--' . $boundary, $body);
            $plain = '';
            $html = '';
            foreach ($parts as $part) {
                $trimmed = ltrim($part);
                if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                    continue;
                }
                $parsedPart = self::splitRawEmail($part);
                $pType = strtolower(self::firstHeader($parsedPart['headers'], 'content-type'));
                $pDisp = strtolower(self::firstHeader($parsedPart['headers'], 'content-disposition'));
                if (str_contains($pDisp, 'attachment')) {
                    continue;
                }
                if (str_contains($pType, 'multipart/')) {
                    $nested = self::decodeMimeBody($parsedPart['headers'], $parsedPart['body']);
                    if ($nested !== '') {
                        $plain .= "\n" . $nested;
                    }
                    continue;
                }
                $decoded = self::decodeMimeBody($parsedPart['headers'], $parsedPart['body']);
                if (str_contains($pType, 'text/plain') || $pType === '') {
                    $plain .= "\n" . $decoded;
                } elseif (str_contains($pType, 'text/html')) {
                    $html .= "\n" . $decoded;
                }
            }
            return trim($plain !== '' ? $plain : $html);
        }

        if ($transferEnc === 'base64') {
            $dec = base64_decode(preg_replace('/\s+/', '', $body) ?? '', true);
            $decodedBody = $dec === false ? $body : $dec;
        } elseif ($transferEnc === 'quoted-printable') {
            $decodedBody = quoted_printable_decode($body);
        } else {
            $decodedBody = $body;
        }

        if (stripos($contentType, 'text/html') !== false) {
            $noStyle = preg_replace('/<(style|script)\b[^>]*>.*?<\/\1>/is', ' ', $decodedBody) ?? $decodedBody;
            $stripped = strip_tags($noStyle);
            $decodedEntities = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return trim(preg_replace('/\s+/', ' ', $decodedEntities) ?? $decodedEntities);
        }

        return trim($decodedBody);
    }

    /**
     * Parses a verified FamApp credit notification into exact integer paise + UTR.
     */
    public static function parseFamAppCredit(string $bodyText): ?array
    {
        $normalized = str_replace("\r", '', $bodyText);
        if (!preg_match('/successfully\s+received/i', $normalized)) {
            return null;
        }
        if (!preg_match('/(?:successfully\s+received|received)[\s\n]*(?:₹|Rs\.?|INR)?\s*([0-9,]+(?:\.[0-9]{1,2})?)/i', $normalized, $am)) {
            return null;
        }
        $amountPaise = mu_amount_to_paise($am[1]);
        if ($amountPaise === null || $amountPaise <= 0) {
            return null;
        }

        $senderName = 'UPI Customer';
        if (preg_match('/\bfrom\s+([A-Za-z0-9 .\-_]+?)(?:\n|Transaction ID|UTR|\z)/i', $normalized, $sm)) {
            $senderName = trim($sm[1]);
        }

        $txnId = null;
        if (preg_match('/Transaction ID\s*:\s*([A-Za-z0-9_\-]+)/i', $normalized, $tm)) {
            $txnId = trim($tm[1]);
        }

        $utr = null;
        if (preg_match('/\bUTR\s*:\s*([A-Za-z0-9_\-]{6,40})/i', $normalized, $um)) {
            $utr = trim($um[1]);
        }

        $dateStr = null;
        if (preg_match('/\bDate\s*:\s*([^\n]+)/i', $normalized, $dm)) {
            $dateStr = trim($dm[1]);
        }

        return [
            'amount_paise' => $amountPaise,
            'amount_str'   => mu_paise_to_inr($amountPaise),
            'sender_name'  => substr($senderName, 0, 120),
            'txn_id'       => $txnId ?? ('TXN_' . strtoupper(bin2hex(random_bytes(5)))),
            'utr'          => $utr,
            'date_str'     => $dateStr,
            'snippet'      => substr(preg_replace('/\s+/', ' ', $normalized) ?? '', 0, 240),
        ];
    }

    /**
     * Parses IMAP INTERNALDATE string into UTC DateTimeImmutable.
     */
    public static function parseInternalDateUtc(?string $internalDate, array $headers = []): ?DateTimeImmutable
    {
        if ($internalDate !== null && trim($internalDate) !== '') {
            try {
                $dt = DateTimeImmutable::createFromFormat('j-M-Y H:i:s O', trim($internalDate));
                if ($dt !== false) {
                    return $dt->setTimezone(new DateTimeZone('UTC'));
                }
                $dt2 = new DateTimeImmutable(trim($internalDate));
                return $dt2->setTimezone(new DateTimeZone('UTC'));
            } catch (Throwable) {
                // fall through
            }
        }
        $dateHdr = self::firstHeader($headers, 'date');
        if ($dateHdr !== '') {
            try {
                return (new DateTimeImmutable($dateHdr))->setTimezone(new DateTimeZone('UTC'));
            } catch (Throwable) {
                return null;
            }
        }
        return null;
    }

    public static function decodeMimeHeaderValue(string $value): string
    {
        if (!str_contains($value, '=?')) {
            return $value;
        }
        return (string)preg_replace_callback('/=\?([^?]+)\?([BbQq])\?([^?]+)\?=/', static function (array $m): string {
            $enc = strtoupper($m[2]);
            $data = $m[3];
            if ($enc === 'B') {
                $dec = base64_decode($data, true);
                return $dec === false ? $m[0] : $dec;
            }
            return quoted_printable_decode(str_replace('_', ' ', $data));
        }, $value);
    }
}
