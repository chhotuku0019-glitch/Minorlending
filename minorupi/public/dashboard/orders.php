<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$session = mu_require_auth(false);
$uid = (string)$session['uid'];

$statusFilter = strtolower(trim((string)($_GET['status'] ?? 'all')));
$search = strtolower(trim((string)($_GET['q'] ?? '')));
$allowedFilters = ['all', 'pending', 'paid', 'expired', 'cancelled'];
if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = 'all';
}

$orders = [];
try {
    $filters = [['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid]];
    if ($statusFilter !== 'all') {
        $filters[] = ['field' => 'status', 'op' => 'EQUAL', 'value' => $statusFilter];
    }
    $orders = MinorUpiFirebase::query('orders', $filters, [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 200);
} catch (Throwable) {}

if ($search !== '') {
    $orders = array_values(array_filter($orders, static function (array $o) use ($search): bool {
        $hay = strtolower(
            ($o['order_id'] ?? '') . ' ' .
            ($o['external_id'] ?? '') . ' ' .
            ($o['utr'] ?? '') . ' ' .
            ($o['note'] ?? '') . ' ' .
            ($o['payer_name'] ?? '')
        );
        return str_contains($hay, $search);
    }));
}

// Formula-safe CSV export
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="minorupi-orders-' . gmdate('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($out !== false) {
        fputcsv($out, ['order_id', 'external_id', 'amount_inr', 'expected_inr', 'status', 'utr', 'payer_name', 'source', 'note', 'created_at', 'paid_at']);
        foreach ($orders as $o) {
            fputcsv($out, array_map([MinorUpiOrders::class, 'csvSafeCell'], [
                $o['order_id'] ?? '',
                $o['external_id'] ?? '',
                mu_paise_to_inr((int)($o['base_amount_paise'] ?? 0)),
                mu_paise_to_inr((int)($o['expected_amount_paise'] ?? 0)),
                $o['status'] ?? '',
                $o['utr'] ?? '',
                $o['payer_name'] ?? '',
                $o['source'] ?? '',
                $o['note'] ?? '',
                $o['created_at'] ?? '',
                $o['paid_at'] ?? '',
            ]));
        }
        fclose($out);
    }
    exit;
}

mu_render_shell_start('Orders', 'orders', $session);
?>

<section class="mu-card" style="margin-bottom:16px;">
  <form method="get" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
    <input class="mu-input" type="search" name="q" value="<?php echo e((string)($_GET['q'] ?? '')); ?>" placeholder="Search order ID, UTR, note..." style="flex:1;min-width:190px;">
    <select class="mu-input" name="status" style="width:auto;min-width:140px;">
      <?php foreach ($allowedFilters as $st): ?>
        <option value="<?php echo e($st); ?>" <?php echo $statusFilter === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="mu-btn mu-btn-primary mu-btn-sm">Filter</button>
    <a href="?<?php echo e(http_build_query(['status' => $statusFilter, 'q' => (string)($_GET['q'] ?? ''), 'export' => 'csv'])); ?>" class="mu-btn mu-btn-outline mu-btn-sm">
      <i class="fa-solid fa-download" aria-hidden="true"></i> Export CSV
    </a>
    <button type="button" id="verifyBtn" class="mu-btn mu-btn-yellow mu-btn-sm">
      <i class="fa-solid fa-rotate" aria-hidden="true"></i> Verify Now
    </button>
  </form>
</section>

<section class="mu-card">
  <?php if ($orders === []): ?>
    <p style="color:var(--muted);margin:10px 0;">No orders match your filters.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead>
          <tr><th>Order ID</th><th>Amount</th><th>Status</th><th>UTR / Payer</th><th>Webhook</th><th>Created</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o):
              $oid = (string)($o['order_id'] ?? '');
              ?>
            <tr>
              <td>
                <div class="mu-mono"><strong><?php echo e($oid); ?></strong></div>
                <?php if (!empty($o['external_id'])): ?>
                  <div style="font-size:11.5px;color:var(--muted);">Ref: <?php echo e((string)$o['external_id']); ?></div>
                <?php endif; ?>
              </td>
              <td>
                <strong>₹<?php echo e(mu_paise_to_inr((int)($o['expected_amount_paise'] ?? 0))); ?></strong>
                <?php if (!empty($o['paise_offset'])): ?>
                  <div style="font-size:11px;color:var(--muted);">base ₹<?php echo e(mu_paise_to_inr((int)($o['base_amount_paise'] ?? 0))); ?></div>
                <?php endif; ?>
              </td>
              <td><?php echo mu_status_badge((string)($o['status'] ?? 'pending')); ?></td>
              <td>
                <div class="mu-mono"><?php echo e((string)($o['utr'] ?: '—')); ?></div>
                <div style="font-size:11.5px;color:var(--muted);"><?php echo e((string)($o['payer_name'] ?: '')); ?></div>
              </td>
              <td><?php echo mu_status_badge((string)($o['webhook_status'] ?? 'none')); ?></td>
              <td style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo e(substr((string)($o['created_at'] ?? ''), 0, 16)); ?></td>
              <td>
                <a href="/pay/<?php echo e(rawurlencode($oid)); ?>" target="_blank" rel="noopener" class="mu-btn mu-btn-outline mu-btn-sm">View</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
$js = <<<'JS'
document.getElementById('verifyBtn')?.addEventListener('click', async function () {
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
