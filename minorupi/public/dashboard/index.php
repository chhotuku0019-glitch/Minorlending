<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$session = mu_require_auth(false);
$uid = (string)$session['uid'];

$userDoc = [];
$orders = [];
$loadError = '';

try {
    $userDoc = MinorUpiFirebase::getDoc('users/' . $uid) ?? [];
    $orders = MinorUpiFirebase::query('orders', [
        ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid],
    ], [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 150);
} catch (Throwable $e) {
    $loadError = 'Could not load dashboard data right now. Verify Firebase credentials and indexes.';
}

$todayIst = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$todayPaise = 0;
$totalPaise = 0;
$paidCount = 0;
$pendingCount = 0;
$failedCount = 0;

$chartDays = [];
for ($i = 6; $i >= 0; $i--) {
    $d = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->modify("-{$i} days");
    $chartDays[$d->format('Y-m-d')] = ['label' => $d->format('D'), 'paise' => 0];
}

foreach ($orders as $ord) {
    $st = (string)($ord['status'] ?? 'pending');
    $amt = (int)($ord['expected_amount_paise'] ?? $ord['base_amount_paise'] ?? 0);
    if ($st === 'paid') {
        $paidCount++;
        $totalPaise += $amt;
        $paidDt = mu_parse_iso_utc((string)($ord['paid_at'] ?? $ord['created_at'] ?? ''));
        if ($paidDt !== null) {
            $dayKey = $paidDt->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('Y-m-d');
            if ($dayKey === $todayIst) {
                $todayPaise += $amt;
            }
            if (isset($chartDays[$dayKey])) {
                $chartDays[$dayKey]['paise'] += $amt;
            }
        }
    } elseif ($st === 'pending') {
        $pendingCount++;
    } else {
        $failedCount++;
    }
}

$maxChart = max(100, ...array_map(static fn(array $c): int => $c['paise'], array_values($chartDays)));
$upiReady = !empty($userDoc['upi_id']);
$gmailReady = ($userDoc['imap_status'] ?? '') === 'connected';
$recentOrders = array_slice($orders, 0, 8);

mu_render_shell_start('Overview', 'overview', $session);
?>

<?php if ($loadError !== ''): ?>
  <div class="mu-alert mu-alert-warn" style="color:#92400e;background:#fef3c7;border-color:#fcd34d;"><?php echo e($loadError); ?></div>
<?php endif; ?>

<?php if (!$upiReady || !$gmailReady): ?>
  <div class="mu-card" style="margin-bottom:18px;background:linear-gradient(135deg,#1b1f6b 0%,#1f4fe0 100%);color:#fff;border:none;">
    <span class="mu-eyebrow mu-eyebrow-dark" style="margin-bottom:10px;">Quick Setup</span>
    <h2 style="font-size:22px;color:#fff;margin-bottom:6px;">Complete your setup to start verifying UPI payments</h2>
    <p style="margin:0 0 14px;color:rgba(226,232,255,0.84);font-size:14px;">
      <?php echo $upiReady ? '✓ UPI ID connected.' : '• Add your UPI ID.'; ?>
      &nbsp;&nbsp;
      <?php echo $gmailReady ? '✓ Gmail verification active.' : '• Connect Gmail App Password for auto-verification.'; ?>
    </p>
    <a href="/dashboard/connect" class="mu-btn mu-btn-yellow mu-btn-sm">
      <i class="fa-solid fa-plug" aria-hidden="true"></i>
      <span>Go to Connect UPI</span>
    </a>
  </div>
<?php endif; ?>

<section class="mu-grid mu-grid-4" style="margin-bottom:18px;">
  <div class="mu-kpi">
    <div class="mu-kpi-label">Today's Collection</div>
    <div class="mu-kpi-val">₹<?php echo e(mu_paise_to_inr($todayPaise)); ?></div>
    <div class="mu-kpi-sub">Verified IST today</div>
  </div>
  <div class="mu-kpi">
    <div class="mu-kpi-label">Total Collection</div>
    <div class="mu-kpi-val">₹<?php echo e(mu_paise_to_inr($totalPaise)); ?></div>
    <div class="mu-kpi-sub">Last 150 orders</div>
  </div>
  <div class="mu-kpi">
    <div class="mu-kpi-label">Paid / Pending</div>
    <div class="mu-kpi-val"><?php echo $paidCount; ?> <span style="font-size:18px;color:var(--muted);">/ <?php echo $pendingCount; ?></span></div>
    <div class="mu-kpi-sub"><?php echo $failedCount; ?> expired or cancelled</div>
  </div>
  <div class="mu-kpi">
    <div class="mu-kpi-label">Gmail Status</div>
    <div class="mu-kpi-val" style="font-size:19px;margin-top:10px;"><?php echo mu_status_badge((string)($userDoc['imap_status'] ?? 'disconnected')); ?></div>
    <div class="mu-kpi-sub"><?php echo $upiReady ? e((string)$userDoc['upi_id']) : 'No UPI ID set'; ?></div>
  </div>
</section>

<section class="mu-grid mu-grid-2" style="margin-bottom:18px;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);">
  <div class="mu-card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
      <h2 style="font-size:17px;">Last 7 Days Collection</h2>
      <span class="mu-badge mu-badge-muted">INR</span>
    </div>
    <div style="display:flex;align-items:flex-end;gap:10px;height:164px;padding-top:12px;">
      <?php foreach ($chartDays as $day):
          $pct = max(4, (int)round(($day['paise'] / $maxChart) * 100));
          ?>
        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end;">
          <div style="font-size:10.5px;color:var(--muted);font-weight:700;"><?php echo $day['paise'] > 0 ? '₹' . e((string)round($day['paise'] / 100)) : ''; ?></div>
          <div style="width:100%;max-width:44px;height:<?php echo $day['paise'] > 0 ? $pct : 5; ?>%;border-radius:10px 10px 4px 4px;background:<?php echo $day['paise'] > 0 ? 'linear-gradient(180deg,#2d5ef0,#1b1f6b)' : '#e5e9f5'; ?>;"></div>
          <div style="font-size:11.5px;color:var(--muted);font-weight:600;"><?php echo e($day['label']); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="mu-card">
    <h2 style="font-size:17px;margin-bottom:12px;">Quick Actions</h2>
    <div style="display:grid;gap:10px;">
      <a href="/dashboard/links" class="mu-btn mu-btn-primary mu-btn-block" style="justify-content:flex-start;"><i class="fa-solid fa-link"></i><span>Create Payment Link</span></a>
      <button type="button" id="verifyNowBtn" class="mu-btn mu-btn-outline mu-btn-block" style="justify-content:flex-start;"><i class="fa-solid fa-rotate"></i><span>Check Gmail for Payments Now</span></button>
      <a href="/dashboard/developer" class="mu-btn mu-btn-outline mu-btn-block" style="justify-content:flex-start;"><i class="fa-solid fa-code"></i><span>Manage API Keys &amp; Webhooks</span></a>
      <a href="/dashboard/orders" class="mu-btn mu-btn-outline mu-btn-block" style="justify-content:flex-start;"><i class="fa-solid fa-download"></i><span>Export Orders CSV</span></a>
    </div>
  </div>
</section>

<section class="mu-card">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
    <h2 style="font-size:17px;">Recent Orders</h2>
    <a href="/dashboard/orders" style="font-size:13.5px;font-weight:700;text-decoration:none;">View all →</a>
  </div>
  <?php if ($recentOrders === []): ?>
    <p style="color:var(--muted);margin:12px 0;">No orders yet. Create your first payment link to start collecting UPI payments.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead>
          <tr><th>Order ID</th><th>Amount</th><th>Status</th><th>UTR</th><th>Source</th><th>Link</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recentOrders as $ord):
              $oid = (string)($ord['order_id'] ?? '');
              ?>
            <tr>
              <td class="mu-mono"><strong><?php echo e($oid); ?></strong></td>
              <td><strong>₹<?php echo e(mu_paise_to_inr((int)($ord['expected_amount_paise'] ?? 0))); ?></strong></td>
              <td><?php echo mu_status_badge((string)($ord['status'] ?? 'pending')); ?></td>
              <td class="mu-mono"><?php echo e((string)($ord['utr'] ?? '—')); ?></td>
              <td><?php echo e(strtoupper((string)($ord['source'] ?? 'link'))); ?></td>
              <td><a href="/pay/<?php echo e(rawurlencode($oid)); ?>" target="_blank" rel="noopener">Open</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
$js = <<<'JS'
document.getElementById('verifyNowBtn')?.addEventListener('click', async function () {
  this.disabled = true;
  try {
    const res = await window.muApi('/api/dashboard_action', { action: 'verify_now' });
    window.muToast(res.message);
    if (res.result && res.result.matched > 0) setTimeout(() => location.reload(), 900);
  } catch (err) {
    window.muToast(err.message);
  } finally {
    this.disabled = false;
  }
});
JS;
mu_render_shell_end($js);
