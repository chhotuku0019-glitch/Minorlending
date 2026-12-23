<?php
declare(strict_types=1);

/**
 * MINORUPI — Pure PHP SSL Socket IMAP Client (Zero ext-imap dependency!)
 * Connects to imap.gmail.com:993 via stream_socket_client with TLS verification.
 * Handles IMAP literal lengths ({N}\r\n) accurately and quotes strings safely.
 */

final class MinorUpiImapClient
{
    /** @var resource|null */
    private $socket = null;
    private int $tagCounter = 0;
    private string $host;
    private int $port;
    private int $timeout;

    public function __construct(string $host = 'imap.gmail.com', int $port = 993, int $timeout = 12)
    {
        $this->host = $host;
        $this->port = $port;
        $this->timeout = $timeout;
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    public function connect(): string
    {
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
                'peer_name'        => $this->host,
                'SNI_enabled'      => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client(
            'ssl://' . $this->host . ':' . $this->port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $ctx
        );

        if (!is_resource($sock)) {
            throw new RuntimeException('Unable to connect to IMAP server: ' . ($errstr ?: 'Error ' . $errno));
        }

        stream_set_timeout($sock, $this->timeout);
        $this->socket = $sock;

        $greeting = $this->readLine();
        if (!str_starts_with($greeting, '* OK')) {
            $this->disconnect();
            throw new RuntimeException('Unexpected IMAP greeting.');
        }
        return trim($greeting);
    }

    public function login(string $email, string $appPassword): void
    {
        $cleanPass = preg_replace('/\s+/', '', $appPassword) ?? '';
        $res = $this->command('LOGIN ' . self::quoteString($email) . ' ' . self::quoteString($cleanPass));
        if (!$res['ok']) {
            throw new RuntimeException('Gmail login failed. Verify your Gmail address and 16-character App Password.');
        }
    }

    /**
     * Reads mailbox UIDNEXT without modifying flags.
     */
    public function getUidNext(string $mailbox = 'INBOX'): ?int
    {
        $res = $this->command('STATUS ' . self::quoteString($mailbox) . ' (UIDNEXT)');
        if (!$res['ok']) {
            return null;
        }
        if (preg_match('/UIDNEXT\s+(\d+)/i', $res['untagged'], $m)) {
            $val = (int)$m[1];
            return $val > 0 ? $val : null;
        }
        return null;
    }

    /**
     * Opens a mailbox read-only via EXAMINE (never marks emails as read).
     * Returns ['ok' => bool, 'exists' => int, 'uidnext' => ?int, 'uidvalidity' => ?int].
     */
    public function examine(string $mailbox): array
    {
        $res = $this->command('EXAMINE ' . self::quoteString($mailbox));
        if (!$res['ok']) {
            return ['ok' => false, 'exists' => 0, 'uidnext' => null, 'uidvalidity' => null];
        }
        $exists = 0;
        $uidNext = null;
        $uidValidity = null;
        if (preg_match('/^\*\s+(\d+)\s+EXISTS/mi', $res['untagged'], $m)) {
            $exists = (int)$m[1];
        }
        if (preg_match('/UIDNEXT\s+(\d+)/i', $res['untagged'], $m2)) {
            $uidNext = (int)$m2[1];
        }
        if (preg_match('/UIDVALIDITY\s+(\d+)/i', $res['untagged'], $m3)) {
            $uidValidity = (int)$m3[1];
        }
        return ['ok' => true, 'exists' => $exists, 'uidnext' => $uidNext, 'uidvalidity' => $uidValidity];
    }

    /**
     * Searches mailbox UIDs. $criteria example: "UID 120:*" or "SINCE 22-Dec-2026" or "ALL".
     * Returns sorted list of integer UIDs.
     */
    public function uidSearch(string $criteria): array
    {
        $res = $this->command('UID SEARCH ' . $criteria);
        if (!$res['ok']) {
            return [];
        }
        $uids = [];
        if (preg_match_all('/^\*\s+SEARCH\s+(.*)$/mi', $res['untagged'], $matches)) {
            foreach ($matches[1] as $line) {
                foreach (preg_split('/\s+/', trim($line)) ?: [] as $tok) {
                    if ($tok !== '' && ctype_digit($tok)) {
                        $uids[(int)$tok] = (int)$tok;
                    }
                }
            }
        }
        ksort($uids);
        return array_values($uids);
    }

    /**
     * Fetches a single message's raw RFC822 bytes and INTERNALDATE using BODY.PEEK[].
     * Returns ['uid' => int, 'internaldate' => ?string, 'raw' => string] or null.
     */
    public function fetchMessage(int $uid): ?array
    {
        if ($uid <= 0) {
            return null;
        }
        $res = $this->command('UID FETCH ' . $uid . ' (INTERNALDATE BODY.PEEK[])', true);
        if (!$res['ok'] || $res['literals'] === []) {
            return null;
        }
        $raw = $res['literals'][0];
        $internalDate = null;
        if (preg_match('/INTERNALDATE\s+"([^"]+)"/i', $res['untagged'], $m)) {
            $internalDate = trim($m[1]);
        }
        return [
            'uid'          => $uid,
            'internaldate' => $internalDate,
            'raw'          => $raw,
        ];
    }

    /**
     * Fetches only Message-ID headers for a UID range (used to avoid All Mail replays).
     * Returns map of [uid => message_id].
     */
    public function fetchMessageIdsRange(int $startUid, int $endUid): array
    {
        if ($startUid <= 0 || $endUid < $startUid) {
            return [];
        }
        $res = $this->command('UID FETCH ' . $startUid . ':' . $endUid . ' (UID BODY.PEEK[HEADER.FIELDS (MESSAGE-ID)])', true);
        if (!$res['ok']) {
            return [];
        }
        $map = [];
        foreach ($res['pairs'] as $pair) {
            $meta = $pair['meta'];
            $body = $pair['literal'];
            if (preg_match('/UID\s+(\d+)/i', $meta, $mu) && preg_match('/^Message-ID:\s*(.+)$/mi', $body, $mm)) {
                $map[(int)$mu[1]] = trim($mm[1]);
            }
        }
        return $map;
    }

    public function disconnect(): void
    {
        if (!is_resource($this->socket)) {
            $this->socket = null;
            return;
        }
        try {
            @fwrite($this->socket, 'Z999 LOGOUT' . "\r\n");
        } catch (Throwable) {
            // ignore
        }
        @fclose($this->socket);
        $this->socket = null;
    }

    /**
     * Executes a tagged IMAP command and safely reads untagged lines & byte-exact literals.
     */
    private function command(string $cmd, bool $collectLiterals = false): array
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('IMAP socket is not connected.');
        }

        $this->tagCounter++;
        $tag = 'A' . str_pad((string)$this->tagCounter, 4, '0', STR_PAD_LEFT);
        $written = @fwrite($this->socket, $tag . ' ' . $cmd . "\r\n");
        if ($written === false) {
            throw new RuntimeException('Failed to write IMAP command.');
        }

        $untagged = '';
        $literals = [];
        $pairs = [];
        $maxBytes = 2 * 1024 * 1024; // 2 MB cap per command prevents memory abuse

        while (true) {
            $line = $this->readLine();
            if ($line === '') {
                break;
            }
            if (str_starts_with($line, $tag . ' ')) {
                $statusText = trim(substr($line, strlen($tag) + 1));
                $ok = str_starts_with(strtoupper($statusText), 'OK');
                return [
                    'ok'       => $ok,
                    'status'   => $statusText,
                    'untagged' => $untagged,
                    'literals' => $literals,
                    'pairs'    => $pairs,
                ];
            }

            $untagged .= $line;
            $metaForPair = $line;

            // Handle IMAP synchronizing/non-synchronizing byte literals ending with {1234}\r\n
            while (preg_match('/\{(\d+)\}\r?\n$/', $line, $m)) {
                $len = (int)$m[1];
                if ($len < 0 || $len > $maxBytes) {
                    throw new RuntimeException('IMAP literal exceeds safety limit.');
                }
                $bytes = $this->readBytes($len);
                if ($collectLiterals) {
                    $literals[] = $bytes;
                    $pairs[] = ['meta' => $metaForPair, 'literal' => $bytes];
                }
                // Read trailing line continuation after literal
                $line = $this->readLine();
                $untagged .= $line;
                $metaForPair .= $line;
            }
        }

        throw new RuntimeException('IMAP connection closed unexpectedly.');
    }

    private function readLine(): string
    {
        if (!is_resource($this->socket)) {
            return '';
        }
        $line = @fgets($this->socket, 65536);
        if ($line === false) {
            $meta = stream_get_meta_data($this->socket);
            if (!empty($meta['timed_out'])) {
                throw new RuntimeException('IMAP connection timed out.');
            }
            return '';
        }
        return $line;
    }

    private function readBytes(int $length): string
    {
        $buffer = '';
        $remaining = $length;
        while ($remaining > 0 && is_resource($this->socket)) {
            $chunk = @fread($this->socket, min($remaining, 16384));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                if (!empty($meta['timed_out'])) {
                    throw new RuntimeException('IMAP stream timed out while reading message.');
                }
                break;
            }
            $buffer .= $chunk;
            $remaining -= strlen($chunk);
        }
        return $buffer;
    }

    private static function quoteString(string $str): string
    {
        // Strip CR/LF to strictly prevent IMAP command injection
        $clean = str_replace(["\r", "\n"], '', $str);
        $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $clean);
        return '"' . $escaped . '"';
    }

    /**
     * Quick connection test helper used by Connect page & test_imap.php.
     */
    public static function testConnection(string $gmail, string $appPassword): array
    {
        $client = new self('imap.gmail.com', 993, 12);
        try {
            $greeting = $client->connect();
            $client->login($gmail, $appPassword);
            $inbox = $client->examine('INBOX');
            if (!$inbox['ok']) {
                return ['ok' => false, 'error' => 'Could not open Gmail INBOX.'];
            }
            $uidNext = $inbox['uidnext'] ?? $client->getUidNext('INBOX');
            return [
                'ok'       => true,
                'greeting' => $greeting,
                'exists'   => $inbox['exists'],
                'uidnext'  => $uidNext,
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        } finally {
            $client->disconnect();
        }
    }
}
