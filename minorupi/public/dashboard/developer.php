<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$session = mu_require_auth(false);
$uid = (string)$session['uid'];

$userDoc = [];
$apiKeys = [];
$webhookLogs = [];
try {
    $userDoc = MinorUpiFirebase::getDoc('users/' . $uid) ?? [];
    $apiKeys = MinorUpiFirebase::query('api_keys', [
        ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid],
    ], [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 30);
    $webhookLogs = MinorUpiFirebase::query('webhook_logs', [
        ['field' => 'user_id', 'op' => 'EQUAL', 'value' => $uid],
    ], [
        ['field' => 'created_at', 'dir' => 'DESCENDING'],
    ], 30);
} catch (Throwable) {}

mu_render_shell_start('Developer & API', 'developer', $session);
?>

<div class="mu-grid mu-grid-2" style="margin-bottom:18px;align-items:start;">
  <section class="mu-card">
    <h2 style="font-size:18px;margin-bottom:8px;">API Keys</h2>
    <p style="color:var(--muted);font-size:13.5px;margin:0 0 14px;">Keys are shown once on creation and stored strictly as SHA-256 hashes.</p>

    <form id="newKeyForm" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
      <input class="mu-input" id="keyLabel" type="text" maxlength="60" placeholder="Key label (e.g. Main Website)" style="flex:1;min-width:160px;" required>
      <button type="submit" class="mu-btn mu-btn-primary mu-btn-sm">Create Key</button>
    </form>

    <div id="onceKeyBox" hidden style="padding:12px;border-radius:14px;background:#fef3c7;border:1px solid #fcd34d;margin-bottom:14px;">
      <div style="font-size:11.5px;font-weight:800;color:#92400e;margin-bottom:6px;">COPY NOW — SHOWN ONLY ONCE</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <input class="mu-input mu-mono" id="onceKeyVal" type="text" readonly style="flex:1;background:#fff;">
        <button type="button" id="copyOnceKey" class="mu-btn mu-btn-primary mu-btn-sm">Copy</button>
      </div>
    </div>

    <?php if ($apiKeys === []): ?>
      <p style="color:var(--muted);font-size:13.5px;">No API keys created yet.</p>
    <?php else: ?>
      <div class="mu-table-wrap">
        <table class="mu-table" style="min-width:420px;">
          <thead><tr><th>Label</th><th>Key</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($apiKeys as $k): ?>
              <tr>
                <td><strong><?php echo e((string)($k['label'] ?? 'Key')); ?></strong></td>
                <td class="mu-mono"><?php echo e((string)($k['key_prefix'] ?? '')); ?></td>
                <td><?php echo mu_status_badge((string)($k['status'] ?? 'active')); ?></td>
                <td>
                  <?php if (($k['status'] ?? '') === 'active'): ?>
                    <button type="button" class="mu-btn mu-btn-outline mu-btn-danger mu-btn-sm revoke-btn" data-hash="<?php echo e((string)($k['key_hash'] ?? '')); ?>">Revoke</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="mu-card">
    <h2 style="font-size:18px;margin-bottom:8px;">Webhook Configuration</h2>
    <p style="color:var(--muted);font-size:13.5px;margin:0 0 14px;">We sign every webhook with <code>X-MinorUPI-Signature: sha256=...</code>. <a href="/docs">Read verification docs →</a></p>

    <div class="mu-field">
      <label for="whUrl">Default Webhook URL</label>
      <input class="mu-input" id="whUrl" type="url" value="<?php echo e((string)($userDoc['default_webhook_url'] ?? '')); ?>" placeholder="https://yoursite.com/webhooks/minorupi">
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;">
      <button type="button" id="saveWhBtn" class="mu-btn mu-btn-primary mu-btn-sm">Save URL</button>
      <button type="button" id="testWhBtn" class="mu-btn mu-btn-yellow mu-btn-sm">Send Test Event</button>
    </div>

    <div class="mu-field">
      <label>Signing Secret</label>
      <input class="mu-input mu-mono" id="whSecretVal" type="text" readonly value="••••••••••••••••••••••••" style="margin-bottom:8px;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" id="revealSecretBtn" class="mu-btn mu-btn-outline mu-btn-sm">Reveal</button>
        <button type="button" id="rotateSecretBtn" class="mu-btn mu-btn-outline mu-btn-danger mu-btn-sm">Rotate Secret</button>
      </div>
    </div>
  </section>
</div>

<section class="mu-card">
  <h2 style="font-size:18px;margin-bottom:10px;">Recent Webhook Deliveries</h2>
  <?php if ($webhookLogs === []): ?>
    <p style="color:var(--muted);">No webhook deliveries yet.</p>
  <?php else: ?>
    <div class="mu-table-wrap">
      <table class="mu-table">
        <thead><tr><th>Event</th><th>Order</th><th>HTTP</th><th>URL</th><th>Error</th><th>Time</th></tr></thead>
        <tbody>
          <?php foreach ($webhookLogs as $wl): ?>
            <tr>
              <td class="mu-mono"><?php echo e((string)($wl['event'] ?? '')); ?></td>
              <td class="mu-mono"><?php echo e((string)($wl['order_id'] ?? '—')); ?></td>
              <td><?php echo !empty($wl['success']) ? '<span class="mu-badge mu-badge-ok">' . (int)($wl['http_status'] ?? 200) . '</span>' : '<span class="mu-badge mu-badge-err">' . (int)($wl['http_status'] ?? 0) . '</span>'; ?></td>
              <td style="font-size:12px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo e((string)($wl['url'] ?? '')); ?></td>
              <td style="font-size:12px;color:var(--muted);"><?php echo e((string)($wl['error'] ?: '—')); ?></td>
              <td style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo e(substr((string)($wl['created_at'] ?? ''), 0, 19)); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
$js = <<<'JS'
document.getElementById('newKeyForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await window.muApi('/api/dashboard_action', {
      action: 'create_api_key',
      label: document.getElementById('keyLabel').value.trim(),
    });
    document.getElementById('onceKeyVal').value = res.plain_key;
    document.getElementById('onceKeyBox').hidden = false;
    window.muToast('API key created — copy it now!');
  } catch (err) {
    window.muToast(err.message);
  }
});

document.getElementById('copyOnceKey').addEventListener('click', () => {
  window.muCopy(document.getElementById('onceKeyVal').value, 'API key copied!');
});

document.querySelectorAll('.revoke-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    if (!confirm('Revoke this API key immediately?')) return;
    try {
      const res = await window.muApi('/api/dashboard_action', { action: 'revoke_api_key', key_hash: btn.dataset.hash });
      window.muToast(res.message);
      setTimeout(() => location.reload(), 600);
    } catch (err) {
      window.muToast(err.message);
    }
  });
});

document.getElementById('saveWhBtn').addEventListener('click', async () => {
  try {
    const res = await window.muApi('/api/dashboard_action', {
      action: 'save_webhook_url',
      webhook_url: document.getElementById('whUrl').value.trim(),
    });
    window.muToast(res.message);
  } catch (err) {
    window.muToast(err.message);
  }
});

document.getElementById('testWhBtn').addEventListener('click', async () => {
  try {
    const res = await window.muApi('/api/dashboard_action', {
      action: 'test_webhook',
      webhook_url: document.getElementById('whUrl').value.trim(),
    });
    window.muToast(res.message);
    setTimeout(() => location.reload(), 900);
  } catch (err) {
    window.muToast(err.message);
  }
});

document.getElementById('revealSecretBtn').addEventListener('click', async () => {
  try {
    const res = await window.muApi('/api/dashboard_action', { action: 'reveal_webhook_secret' });
    document.getElementById('whSecretVal').value = res.webhook_secret;
    window.muCopy(res.webhook_secret, 'Webhook secret revealed & copied!');
  } catch (err) {
    window.muToast(err.message);
  }
});

document.getElementById('rotateSecretBtn').addEventListener('click', async () => {
  if (!confirm('Rotate webhook secret? Old signatures will stop matching immediately.')) return;
  try {
    const res = await window.muApi('/api/dashboard_action', { action: 'rotate_webhook_secret' });
    document.getElementById('whSecretVal').value = res.webhook_secret;
    window.muToast(res.message);
  } catch (err) {
    window.muToast(err.message);
  }
});
JS;
mu_render_shell_end($js);
