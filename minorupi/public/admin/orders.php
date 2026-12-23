<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$admin = mu_require_admin(false);

$status = strtolower(trim((string)($_GET['status'] ?? 'all')));
$allowed = ['all', 'pending', 'paid', 'expired', 'cancelled'];
if (!in_array($status, $allowed, true)) {
    $status = 'all';
}

$orders = [];
try {
    $filters = [];
    if ($status !== 'all') {
        $filters[] = ['field' => 'status', 'op' => 'EQUAL', 'value' => $status];
    }
    $orders = MinorUpiFirebase::query('orders', $filters, [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 150);
} catch (Throwable) {}

mu_render_shell_start('All Orders', 'admin_orders', $admin, true);
?>

<section class="mu-card" style="margin-bottom:16px;">
  <form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <select class="mu-input" name="status" style="width:auto;min-width:150px;">
      <?php foreach ($allowed as $st): ?>
        <option value="<?php echo e($st); ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="mu-btn mu-btn-primary mu-btn-sm">Filter</button>
  </form>
</section>

<section class="mu-card">
  <?php if ($orders === []): ?>
    <p style="color:var(--muted);">No orders found.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead><tr><th>Order</th><th>Merchant</th><th>Amount</th><th>Status</th><th>UTR</th><th>Created</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td class="mu-mono"><strong><?php echo e((string)($o['order_id'] ?? '')); ?></strong></td>
              <td>
                <div><?php echo e((string)($o['merchant_name'] ?? '—')); ?></div>
                <div class="mu-mono" style="font-size:11px;color:var(--muted);"><?php echo e((string)($o['merchant_upi'] ?? '')); ?></div>
              </td>
              <td><strong>₹<?php echo e(mu_paise_to_inr((int)($o['expected_amount_paise'] ?? 0))); ?></strong></td>
              <td><?php echo mu_status_badge((string)($o['status'] ?? 'pending')); ?></td>
              <td class="mu-mono"><?php echo e((string)($o['utr'] ?: '—')); ?></td>
              <td style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo e(substr((string)($o['created_at'] ?? ''), 0, 19)); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
mu_render_shell_end();
