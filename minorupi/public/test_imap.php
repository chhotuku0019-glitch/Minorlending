<?php
declare(strict_types=1);

/**
 * MINORUPI — One-Time IMAP SSL Socket Diagnostic Tool
 *
 * Protected strictly by IMAP_TEST_SECRET environment variable (hash_equals).
 * Returns 404 if the secret is missing or mismatched.
 * DELETE THIS FILE from public hosting after confirming Gmail connects cleanly.
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/imap.php';
require_once __DIR__ . '/../app/parser.php';
mu_send_security_headers(true);

$configuredSecret = (string)mu_config('imap_test_secret', '');
$providedSecret = (string)($_SERVER['HTTP_X_TEST_SECRET'] ?? $_POST['secret'] ?? $_GET['secret'] ?? '');

if ($configuredSecret === '' || strlen($configuredSecret) < 12 || $providedSecret === '' || !hash_equals($configuredSecret, $providedSecret)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    exit;
}

$csrf = mu_csrf_token();
$result = null;
$emails = [];
$error = '';
$allowedDomains = (array)mu_config('allowed_email_domains', ['famapp.in', 'fam.community']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!mu_verify_csrf((string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Security token mismatch. Refresh this page and try again.';
    } else {
        $gmail = strtolower(trim((string)($_POST['gmail'] ?? '')));
        $appPassword = (string)($_POST['app_password'] ?? '');

        if (!filter_var($gmail, FILTER_VALIDATE_EMAIL) || strlen(preg_replace('/\s+/', '', $appPassword) ?? '') < 12) {
            $error = 'Enter a valid Gmail address and 16-character Google App Password.';
        } else {
            $client = new MinorUpiImapClient('imap.gmail.com', 993, 15);
            try {
                $greeting = $client->connect();
                $client->login($gmail, $appPassword);
                $inbox = $client->examine('INBOX');
                $uidNext = $inbox['uidnext'] ?? $client->getUidNext('INBOX');
                $result = [
                    'greeting' => $greeting,
                    'exists'   => $inbox['exists'],
                    'uidnext'  => $uidNext,
                    'ext_imap' => extension_loaded('imap') ? 'Installed (not used)' : 'Not installed (using plain PHP SSL sockets)',
                ];

                // Inspect up to 5 newest messages in INBOX for header & strict DKIM/DMARC check
                if ($inbox['ok'] && $inbox['exists'] > 0) {
                    $allUids = $client->uidSearch('ALL');
                    $recentUids = array_slice(array_reverse($allUids), 0, 5);
                    foreach ($recentUids as $uid) {
                        $fetched = $client->fetchMessage($uid);
                        if ($fetched === null) {
                            continue;
                        }
                        $split = MinorUpiParser::splitRawEmail($fetched['raw']);
                        $subject = MinorUpiParser::decodeMimeHeaderValue(MinorUpiParser::firstHeader($split['headers'], 'subject'));
                        $from = MinorUpiParser::firstHeader($split['headers'], 'from');
                        $authCheck = MinorUpiParser::verifySenderAuth($split['headers'], $allowedDomains);
                        $body = MinorUpiParser::decodeMimeBody($split['headers'], $split['body']);
                        $parsed = $authCheck['ok'] ? MinorUpiParser::parseFamAppCredit($body) : null;

                        $emails[] = [
                            'uid'         => $uid,
                            'date'        => (string)$fetched['internaldate'],
                            'from'        => $from,
                            'subject'     => $subject,
                            'auth_ok'     => $authCheck['ok'],
                            'auth_reason' => $authCheck['reason'],
                            'amount'      => $parsed['amount_str'] ?? '',
                            'utr'         => $parsed['utr'] ?? '',
                        ];
                    }
                }
            } catch (Throwable $e) {
                $error = $e->getMessage();
            } finally {
                $client->disconnect();
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>IMAP Socket Test — <?php echo e(mu_config('app_name', 'MINORUPI')); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
  <div style="max-width:860px;margin:32px auto;padding:0 18px 48px;">
    <div class="mu-card">
      <span class="mu-eyebrow">Diagnostic Tool · Remove After Testing</span>
      <h1 style="font-size:28px;margin-top:12px;">Gmail IMAP Socket Test</h1>
      <p style="color:var(--muted);margin:8px 0 20px;">Verifies plain PHP SSL socket connection to <code>imap.gmail.com:993</code> (no <code>ext-imap</code> required) and tests strict topmost <code>mx.google.com</code> DKIM/DMARC header checks. Credentials submitted here are never stored.</p>

      <?php if ($error !== ''): ?>
        <div class="mu-alert mu-alert-err"><?php echo e($error); ?></div>
      <?php endif; ?>

      <?php if ($result !== null): ?>
        <div class="mu-alert mu-alert-ok">
          <strong>Connection Successful.</strong><br>
          INBOX messages: <?php echo e($result['exists']); ?> · UIDNEXT: <?php echo e($result['uidnext'] ?? 'N/A'); ?><br>
          ext-imap: <?php echo e($result['ext_imap']); ?>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <input type="hidden" name="secret" value="<?php echo e($providedSecret); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
        <div class="mu-field">
          <label for="gmail">Gmail Address</label>
          <input type="email" id="gmail" name="gmail" class="mu-input" placeholder="you@gmail.com" required>
        </div>
        <div class="mu-field">
          <label for="app_password">16-Character Google App Password</label>
          <input type="password" id="app_password" name="app_password" class="mu-input" placeholder="abcd efgh ijkl mnop" required>
        </div>
        <button type="submit" class="mu-btn mu-btn-primary">Run IMAP Test</button>
      </form>

      <?php if ($emails !== []): ?>
        <h2 style="font-size:19px;margin:28px 0 12px;">Latest 5 INBOX Messages (Auth Check)</h2>
        <div style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
            <thead>
              <tr style="border-bottom:2px solid var(--border);text-align:left;color:var(--muted);">
                <th style="padding:8px;">UID</th>
                <th style="padding:8px;">From</th>
                <th style="padding:8px;">Subject</th>
                <th style="padding:8px;">Strict Auth Verdict</th>
                <th style="padding:8px;">Parsed</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($emails as $row): ?>
                <tr style="border-bottom:1px solid var(--border);">
                  <td style="padding:8px;font-family:var(--font-mono);"><?php echo (int)$row['uid']; ?></td>
                  <td style="padding:8px;word-break:break-word;"><?php echo e($row['from']); ?></td>
                  <td style="padding:8px;"><?php echo e($row['subject']); ?></td>
                  <td style="padding:8px;">
                    <span class="mu-badge <?php echo $row['auth_ok'] ? 'mu-badge-ok' : 'mu-badge-err'; ?>">
                      <?php echo $row['auth_ok'] ? 'PASS' : 'REJECT'; ?>
                    </span>
                    <div style="font-size:12px;color:var(--muted);margin-top:4px;"><?php echo e($row['auth_reason']); ?></div>
                  </td>
                  <td style="padding:8px;font-family:var(--font-mono);">
                    <?php if ($row['amount'] !== ''): ?>
                      ₹<?php echo e($row['amount']); ?><br>UTR: <?php echo e($row['utr'] ?: '—'); ?>
                    <?php else: ?>
                      —
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <div class="mu-alert mu-alert-warn" style="margin-top:24px;margin-bottom:0;">
        <strong>Reminder:</strong> Once you confirm Gmail connects on your host, delete <code>public/test_imap.php</code> or clear <code>IMAP_TEST_SECRET</code> from your environment variables.
      </div>
    </div>
  </div>
</body>
</html>
