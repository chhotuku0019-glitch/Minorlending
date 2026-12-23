<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/orders.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$session = mu_require_auth(false);
$uid = (string)$session['uid'];

$links = [];
try {
    $links = MinorUpiFirebase::query('orders', [
        ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid],
        ['field' => 'source', 'op' => 'EQUAL', 'value' => 'link'],
    ], [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 50);
} catch (Throwable) {}

mu_render_shell_start('Payment Links', 'links', $session);
?>

<div class="mu-grid mu-grid-2" style="grid-template-columns:minmax(0,0.95fr) minmax(0,1.25fr);align-items:start;">
  <section class="mu-card">
    <h2 style="font-size:18px;margin-bottom:14px;">Create Shareable Link</h2>
    <div id="linkMsg" class="mu-alert" hidden></div>
    <form id="createLinkForm">
      <div class="mu-field">
        <label for="amount">Amount (INR)</label>
        <input class="mu-input" id="amount" type="number" step="0.01" min="1" max="100000" placeholder="499.00" required>
      </div>
      <div class="mu-field">
        <label for="note">Description / Product Name</label>
        <input class="mu-input" id="note" type="text" maxlength="140" placeholder="e.g. Resume Template PDF">
      </div>
      <div class="mu-field">
        <label for="expiry_minutes">Expires In (minutes)</label>
        <input class="mu-input" id="expiry_minutes" type="number" min="1" max="1440" value="15">
      </div>
      <div class="mu-field">
        <label for="redirect_url">Redirect URL After Payment (optional)</label>
        <input class="mu-input" id="redirect_url" type="url" placeholder="https://yoursite.com/thanks">
      </div>
      <div class="mu-field">
        <label for="webhook_url">Webhook URL Override (optional)</label>
        <input class="mu-input" id="webhook_url" type="url" placeholder="https://yoursite.com/webhook">
      </div>
      <button type="submit" class="mu-btn mu-btn-yellow mu-btn-block">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span>Generate Payment Link</span>
      </button>
    </form>

    <div id="createdBox" hidden style="margin-top:16px;padding:14px;border-radius:14px;background:#eef2ff;border:1px solid #c7d2fe;">
      <div style="font-size:12px;font-weight:700;color:#1e3a8a;margin-bottom:6px;">SHARE THIS LINK</div>
      <input class="mu-input mu-mono" id="createdUrl" type="text" readonly style="margin-bottom:8px;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" id="copyCreatedBtn" class="mu-btn mu-btn-primary mu-btn-sm">Copy Link</button>
        <a id="openCreatedBtn" href="#" target="_blank" rel="noopener" class="mu-btn mu-btn-outline mu-btn-sm">Open Checkout</a>
      </div>
    </div>
  </section>

  <section class="mu-card">
    <h2 style="font-size:18px;margin-bottom:12px;">Your Payment Links</h2>
    <?php if ($links === []): ?>
      <p style="color:var(--muted);">No payment links created yet.</p>
    <?php else: ?>
      <div class="mu-table-wrap">
        <table class="mu-table">
          <thead><tr><th>Order</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($links as $lnk):
                $oid = (string)($lnk['order_id'] ?? '');
                $payUrl = mu_base_url() . '/pay/' . rawurlencode($oid);
                ?>
              <tr>
                <td>
                  <div class="mu-mono"><strong><?php echo e($oid); ?></strong></div>
                  <div style="font-size:12px;color:var(--muted);"><?php echo e((string)($lnk['note'] ?? '—')); ?></div>
                </td>
                <td><strong>₹<?php echo e(mu_paise_to_inr((int)($lnk['expected_amount_paise'] ?? 0))); ?></strong></td>
                <td><?php echo mu_status_badge((string)($lnk['status'] ?? 'pending')); ?></td>
                <td style="white-space:nowrap;">
                  <button type="button" class="mu-btn mu-btn-outline mu-btn-sm copy-btn" data-url="<?php echo e($payUrl); ?>">Copy</button>
                  <a href="/pay/<?php echo e(rawurlencode($oid)); ?>" target="_blank" rel="noopener" class="mu-btn mu-btn-outline mu-btn-sm">Open</a>
                  <?php if (($lnk['status'] ?? '') === 'pending'): ?>
                    <button type="button" class="mu-btn mu-btn-outline mu-btn-danger mu-btn-sm cancel-btn" data-id="<?php echo e($oid); ?>">Cancel</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php
$js = <<<'JS'
const msgBox = document.getElementById('linkMsg');
function showMsg(text, ok) {
  msgBox.textContent = text;
  msgBox.className = 'mu-alert ' + (ok ? 'mu-alert-ok' : 'mu-alert-err');
  msgBox.hidden = false;
}

document.getElementById('createLinkForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await window.muApi('/api/dashboard_action', {
      action: 'create_link',
      amount: document.getElementById('amount').value,
      note: document.getElementById('note').value.trim(),
      expiry_minutes: Number(document.getElementById('expiry_minutes').value || 15),
      redirect_url: document.getElementById('redirect_url').value.trim(),
      webhook_url: document.getElementById('webhook_url').value.trim(),
    });
    showMsg(res.message, true);
    document.getElementById('createdUrl').value = res.order.pay_url;
    document.getElementById('openCreatedBtn').href = res.order.pay_url;
    document.getElementById('createdBox').hidden = false;
    setTimeout(() => location.reload(), 1600);
  } catch (err) {
    showMsg(err.message, false);
  }
});

document.getElementById('copyCreatedBtn').addEventListener('click', () => {
  window.muCopy(document.getElementById('createdUrl').value, 'Payment link copied!');
});

document.querySelectorAll('.copy-btn').forEach(btn => {
  btn.addEventListener('click', () => window.muCopy(btn.dataset.url, 'Payment link copied!'));
});

document.querySelectorAll('.cancel-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    if (!confirm('Cancel pending order ' + btn.dataset.id + '?')) return;
    try {
      const res = await window.muApi('/api/dashboard_action', { action: 'cancel_order', order_id: btn.dataset.id });
      window.muToast(res.message);
      setTimeout(() => location.reload(), 600);
    } catch (err) {
      window.muToast(err.message);
    }
  });
});
JS;
mu_render_shell_end($js);
