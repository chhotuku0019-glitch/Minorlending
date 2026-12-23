<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$admin = mu_require_admin(false);

$auditLogs = [];
$verifyLogs = [];
try {
    $auditLogs = MinorUpiFirebase::query('admin_audit_logs', [], [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 60);
    $verifyLogs = MinorUpiFirebase::query('verify_logs', [], [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 60);
} catch (Throwable) {}

mu_render_shell_start('Audit & Logs', 'admin_logs', $admin, true);
?>

<section class="mu-card" style="margin-bottom:18px;">
  <h2 style="font-size:18px;margin-bottom:10px;">Admin Audit Log</h2>
  <?php if ($auditLogs === []): ?>
    <p style="color:var(--muted);">No admin changes logged yet.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead><tr><th>Action</th><th>Admin</th><th>Target</th><th>Summary</th><th>Time</th></tr></thead>
        <tbody>
          <?php foreach ($auditLogs as $a): ?>
            <tr>
              <td class="mu-mono"><strong><?php echo e((string)($a['action'] ?? '')); ?></strong></td>
              <td style="font-size:12.5px;"><?php echo e((string)($a['admin_email'] ?? '')); ?></td>
              <td class="mu-mono" style="font-size:12px;"><?php echo e((string)($a['target'] ?? '')); ?></td>
              <td style="font-size:13px;"><?php echo e((string)($a['summary'] ?? '')); ?></td>
              <td style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo e(substr((string)($a['created_at'] ?? ''), 0, 19)); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="mu-card">
  <h2 style="font-size:18px;margin-bottom:10px;">Global Verification Events</h2>
  <?php if ($verifyLogs === []): ?>
    <p style="color:var(--muted);">No verification logs yet.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead><tr><th>Event</th><th>Message</th><th>Domain</th><th>Time</th></tr></thead>
        <tbody>
          <?php foreach ($verifyLogs as $v): ?>
            <tr>
              <td><span class="mu-badge <?php echo ($v['event'] ?? '') === 'matched' ? 'mu-badge-ok' : (($v['event'] ?? '') === 'rejected_sender' || ($v['event'] ?? '') === 'imap_error' ? 'mu-badge-err' : 'mu-badge-muted'); ?>"><?php echo e((string)($v['event'] ?? '')); ?></span></td>
              <td style="font-size:13px;"><?php echo e((string)($v['message'] ?? '')); ?></td>
              <td class="mu-mono" style="font-size:12px;"><?php echo e((string)($v['from_domain'] ?: '—')); ?></td>
              <td style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo e(substr((string)($v['created_at'] ?? ''), 0, 19)); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
mu_render_shell_end();
