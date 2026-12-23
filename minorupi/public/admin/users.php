<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$admin = mu_require_admin(false);

$users = [];
try {
    $users = MinorUpiFirebase::query('users', [], [], 200);
} catch (Throwable) {}

$q = strtolower(trim((string)($_GET['q'] ?? '')));
if ($q !== '') {
    $users = array_values(array_filter($users, static function (array $u) use ($q): bool {
        return str_contains(strtolower(($u['email'] ?? '') . ' ' . ($u['name'] ?? '') . ' ' . ($u['business_name'] ?? '') . ' ' . ($u['upi_id'] ?? '')), $q);
    }));
}

mu_render_shell_start('Merchants', 'admin_users', $admin, true);
?>

<section class="mu-card" style="margin-bottom:16px;">
  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;">
    <input class="mu-input" type="search" name="q" value="<?php echo e((string)($_GET['q'] ?? '')); ?>" placeholder="Search merchant email, business, UPI..." style="flex:1;min-width:200px;">
    <button type="submit" class="mu-btn mu-btn-primary mu-btn-sm">Search</button>
  </form>
</section>

<section class="mu-card">
  <?php if ($users === []): ?>
    <p style="color:var(--muted);">No merchant accounts found.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead><tr><th>Merchant</th><th>UPI / Gmail</th><th>Status</th><th>Plan &amp; Quota</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u):
              $uUid = (string)($u['uid'] ?? $u['_id'] ?? '');
              $st = (string)($u['status'] ?? 'active');
              ?>
            <tr>
              <td>
                <strong><?php echo e((string)($u['business_name'] ?: ($u['name'] ?? 'Merchant'))); ?></strong>
                <div style="font-size:12px;color:var(--muted);"><?php echo e((string)($u['email'] ?? '')); ?></div>
              </td>
              <td>
                <div class="mu-mono" style="font-size:12px;"><?php echo e((string)($u['upi_id'] ?: '—')); ?></div>
                <div><?php echo mu_status_badge((string)($u['imap_status'] ?? 'disconnected')); ?></div>
              </td>
              <td><?php echo mu_status_badge($st); ?></td>
              <td style="font-size:12.5px;">
                <div><strong><?php echo e(strtoupper((string)($u['plan'] ?? 'free'))); ?></strong></div>
                <div style="color:var(--muted);"><?php echo (int)($u['monthly_order_limit'] ?? 500); ?>/mo · <?php echo (int)($u['api_rpm_limit'] ?? 60); ?> rpm</div>
              </td>
              <td style="white-space:nowrap;">
                <button type="button" class="mu-btn mu-btn-outline mu-btn-sm quota-btn"
                  data-uid="<?php echo e($uUid); ?>"
                  data-plan="<?php echo e((string)($u['plan'] ?? 'free')); ?>"
                  data-limit="<?php echo (int)($u['monthly_order_limit'] ?? 500); ?>"
                  data-rpm="<?php echo (int)($u['api_rpm_limit'] ?? 60); ?>">Limits</button>
                <button type="button" class="mu-btn mu-btn-outline mu-btn-sm status-btn <?php echo $st === 'active' ? 'mu-btn-danger' : ''; ?>"
                  data-uid="<?php echo e($uUid); ?>"
                  data-next="<?php echo $st === 'active' ? 'suspended' : 'active'; ?>">
                  <?php echo $st === 'active' ? 'Suspend' : 'Activate'; ?>
                </button>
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
document.querySelectorAll('.status-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const next = btn.dataset.next;
    if (!confirm('Change account status to ' + next + '?')) return;
    try {
      const res = await window.muApi('/api/admin_action', { action: 'set_user_status', uid: btn.dataset.uid, status: next });
      window.muToast(res.message);
      setTimeout(() => location.reload(), 600);
    } catch (err) {
      window.muToast(err.message);
    }
  });
});

document.querySelectorAll('.quota-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const limit = prompt('Monthly order limit:', btn.dataset.limit);
    if (limit === null) return;
    const rpm = prompt('API requests/minute limit:', btn.dataset.rpm);
    if (rpm === null) return;
    const plan = prompt('Plan (free, starter, pro, enterprise):', btn.dataset.plan);
    if (plan === null) return;
    try {
      const res = await window.muApi('/api/admin_action', {
        action: 'update_user_limits',
        uid: btn.dataset.uid,
        monthly_order_limit: Number(limit),
        api_rpm_limit: Number(rpm),
        plan: plan.trim().toLowerCase(),
      });
      window.muToast(res.message);
      setTimeout(() => location.reload(), 600);
    } catch (err) {
      window.muToast(err.message);
    }
  });
});
JS;
mu_render_shell_end($js);
