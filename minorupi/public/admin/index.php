<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$admin = mu_require_admin(false);

$users = [];
$orders = [];
$settings = MinorUpiOrders::getSystemSettings();

try {
    $users = MinorUpiFirebase::query('users', [], [], 200);
    $orders = MinorUpiFirebase::query('orders', [], [], 200);
} catch (Throwable) {}

$connectedUsers = 0;
$suspendedUsers = 0;
foreach ($users as $u) {
    if (($u['imap_status'] ?? '') === 'connected') {
        $connectedUsers++;
    }
    if (($u['status'] ?? 'active') === 'suspended') {
        $suspendedUsers++;
    }
}

$paidPaise = 0;
$paidCount = 0;
foreach ($orders as $o) {
    if (($o['status'] ?? '') === 'paid') {
        $paidCount++;
        $paidPaise += (int)($o['expected_amount_paise'] ?? $o['base_amount_paise'] ?? 0);
    }
}

mu_render_shell_start('Admin Overview', 'admin_overview', $admin, true);
?>

<section class="mu-grid mu-grid-4" style="margin-bottom:18px;">
  <div class="mu-kpi">
    <div class="mu-kpi-label">Total Merchants</div>
    <div class="mu-kpi-val"><?php echo count($users); ?></div>
    <div class="mu-kpi-sub"><?php echo $suspendedUsers; ?> suspended</div>
  </div>
  <div class="mu-kpi">
    <div class="mu-kpi-label">Connected Gmail</div>
    <div class="mu-kpi-val"><?php echo $connectedUsers; ?></div>
    <div class="mu-kpi-sub">Active IMAP verifiers</div>
  </div>
  <div class="mu-kpi">
    <div class="mu-kpi-label">Orders Sampled</div>
    <div class="mu-kpi-val"><?php echo count($orders); ?></div>
    <div class="mu-kpi-sub"><?php echo $paidCount; ?> paid</div>
  </div>
  <div class="mu-kpi">
    <div class="mu-kpi-label">Paid Volume</div>
    <div class="mu-kpi-val">₹<?php echo e(mu_paise_to_inr($paidPaise)); ?></div>
    <div class="mu-kpi-sub">Across latest 200 orders</div>
  </div>
</section>

<section class="mu-card" style="max-width:720px;">
  <h2 style="font-size:19px;margin-bottom:8px;">Global System Settings</h2>
  <p style="font-size:13.5px;color:var(--muted);margin:0 0 16px;">Changes are logged in <code>admin_audit_logs</code> and apply immediately across all merchants.</p>
  <div id="sysMsg" class="mu-alert" hidden></div>

  <form id="sysForm">
    <div class="mu-field">
      <label style="display:flex;align-items:center;gap:10px;text-transform:none;font-size:14px;color:var(--ink);cursor:pointer;">
        <input type="checkbox" id="signups_enabled" <?php echo !empty($settings['signups_enabled']) ? 'checked' : ''; ?>>
        <span>Allow new Google signups</span>
      </label>
    </div>
    <div class="mu-field">
      <label for="allowed_domains">Allowed Payment Sender Domains (comma-separated)</label>
      <input class="mu-input mu-mono" id="allowed_domains" type="text" value="<?php echo e(implode(', ', (array)$settings['allowed_email_domains'])); ?>" required>
    </div>
    <div class="mu-grid mu-grid-2">
      <div class="mu-field">
        <label for="default_expiry_min">Default Order Expiry (minutes)</label>
        <input class="mu-input" id="default_expiry_min" type="number" min="1" max="1440" value="<?php echo (int)$settings['default_expiry_min']; ?>" required>
      </div>
      <div class="mu-field">
        <label for="max_paise_offset">Max Paise Offset (1–99)</label>
        <input class="mu-input" id="max_paise_offset" type="number" min="1" max="99" value="<?php echo (int)$settings['max_paise_offset']; ?>" required>
      </div>
    </div>
    <button type="submit" class="mu-btn mu-btn-primary">Save System Settings</button>
  </form>
</section>

<?php
$js = <<<'JS'
const msgBox = document.getElementById('sysMsg');
document.getElementById('sysForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await window.muApi('/api/admin_action', {
      action: 'update_system',
      signups_enabled: document.getElementById('signups_enabled').checked,
      allowed_email_domains: document.getElementById('allowed_domains').value.trim(),
      default_expiry_min: Number(document.getElementById('default_expiry_min').value || 5),
      max_paise_offset: Number(document.getElementById('max_paise_offset').value || 20),
    });
    msgBox.textContent = res.message;
    msgBox.className = 'mu-alert mu-alert-ok';
    msgBox.hidden = false;
  } catch (err) {
    msgBox.textContent = err.message;
    msgBox.className = 'mu-alert mu-alert-err';
    msgBox.hidden = false;
  }
});
JS;
mu_render_shell_end($js);
