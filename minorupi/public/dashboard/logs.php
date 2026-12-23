<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$session = mu_require_auth(false);
$uid = (string)$session['uid'];

$unmatched = [];
$verifyLogs = [];
try {
    $unmatched = MinorUpiFirebase::query('unmatched_payments', [
        ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid],
    ], [
        ['field' => 'received_at', 'dir' => 'DESCENDING'],
    ], 50);
    $verifyLogs = MinorUpiFirebase::query('verify_logs', [
        ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid],
    ], [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 80);
} catch (Throwable) {}

mu_render_shell_start('Verification Logs', 'logs', $session);
?>

<section class="mu-card" style="margin-bottom:18px;">
  <h2 style="font-size:18px;margin-bottom:10px;">Unmatched Verified Payments</h2>
  <p style="font-size:13.5px;color:var(--muted);margin:0 0 12px;">Authentic payment emails received when no pending order matched the exact amount and time window.</p>
  <?php if ($unmatched === []): ?>
    <p style="color:var(--muted);margin:6px 0;">No unmatched payments found.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead><tr><th>Amount</th><th>Payer</th><th>UTR</th><th>Sender Domain</th><th>Received</th></tr></thead>
        <tbody>
          <?php foreach ($unmatched as $u): ?>
            <tr>
              <td><strong>₹<?php echo e(mu_paise_to_inr((int)($u['amount_paise'] ?? 0))); ?></strong></td>
              <td><?php echo e((string)($u['payer_name'] ?? '—')); ?></td>
              <td class="mu-mono"><?php echo e((string)($u['utr'] ?: ($u['txn_id'] ?? '—'))); ?></td>
              <td class="mu-mono"><?php echo e((string)($u['from_domain'] ?? '—')); ?></td>
              <td style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo e(substr((string)($u['received_at'] ?? ''), 0, 19)); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="mu-card">
  <h2 style="font-size:18px;margin-bottom:10px;">Recent Verification Events</h2>
  <?php if ($verifyLogs === []): ?>
    <p style="color:var(--muted);margin:6px 0;">No verification logs yet.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead><tr><th>Event</th><th>Details</th><th>Order / UTR</th><th>Time</th></tr></thead>
        <tbody>
          <?php foreach ($verifyLogs as $l): ?>
            <tr>
              <td><span class="mu-badge <?php echo ($l['event'] ?? '') === 'matched' ? 'mu-badge-ok' : (($l['event'] ?? '') === 'rejected_sender' || ($l['event'] ?? '') === 'imap_error' ? 'mu-badge-err' : 'mu-badge-muted'); ?>"><?php echo e((string)($l['event'] ?? 'info')); ?></span></td>
              <td style="font-size:13px;"><?php echo e((string)($l['message'] ?? '')); ?></td>
              <td class="mu-mono" style="font-size:12px;"><?php echo e((string)($l['order_id'] ?: ($l['utr'] ?? '—'))); ?></td>
              <td style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo e(substr((string)($l['created_at'] ?? ''), 0, 19)); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
mu_render_shell_end();
