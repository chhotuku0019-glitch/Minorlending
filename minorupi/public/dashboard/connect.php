<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$session = mu_require_auth(false);
$uid = (string)$session['uid'];

$userDoc = [];
try {
    $userDoc = MinorUpiFirebase::getDoc('users/' . $uid) ?? [];
} catch (Throwable) {}

$hasSavedPass = !empty($userDoc['enc_app_password']);
mu_render_shell_start('Connect UPI & Gmail', 'connect', $session);
?>

<div class="mu-grid mu-grid-2" style="grid-template-columns:minmax(0,1.2fr) minmax(0,0.9fr);align-items:start;">
  <section class="mu-card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;">
      <h2 style="font-size:19px;">Payment &amp; Verification Settings</h2>
      <?php echo mu_status_badge((string)($userDoc['imap_status'] ?? 'disconnected')); ?>
    </div>
    <p style="color:var(--muted);font-size:14px;margin:0 0 18px;">Your Gmail App Password is encrypted with AES-256-GCM before storage and is never displayed again.</p>

    <div id="connectMsg" class="mu-alert" hidden></div>

    <form id="connectForm">
      <div class="mu-field">
        <label for="upi_id">Your UPI ID</label>
        <input class="mu-input" id="upi_id" name="upi_id" type="text" placeholder="yourname@fam" value="<?php echo e((string)($userDoc['upi_id'] ?? '')); ?>" required>
      </div>
      <div class="mu-field">
        <label for="gmail">Gmail Address (receives payment alerts)</label>
        <input class="mu-input" id="gmail" name="gmail" type="email" placeholder="you@gmail.com" value="<?php echo e((string)($userDoc['gmail'] ?? '')); ?>">
      </div>
      <div class="mu-field">
        <label for="app_password">Gmail 16-Character App Password</label>
        <input class="mu-input" id="app_password" name="app_password" type="password" autocomplete="new-password" placeholder="<?php echo $hasSavedPass ? 'Saved securely (leave blank to keep current)' : 'xxxx xxxx xxxx xxxx'; ?>">
      </div>

      <?php if (!empty($userDoc['imap_last_error'])): ?>
        <div class="mu-alert mu-alert-err" style="margin-bottom:14px;">Last error: <?php echo e((string)$userDoc['imap_last_error']); ?></div>
      <?php endif; ?>

      <div style="display:flex;flex-wrap:wrap;gap:10px;">
        <button type="submit" class="mu-btn mu-btn-primary">
          <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
          <span>Save Settings</span>
        </button>
        <button type="button" id="testImapBtn" class="mu-btn mu-btn-yellow">
          <i class="fa-solid fa-plug-circle-check" aria-hidden="true"></i>
          <span>Test Connection</span>
        </button>
        <?php if (!empty($userDoc['gmail']) || $hasSavedPass): ?>
          <button type="button" id="disconnectBtn" class="mu-btn mu-btn-outline mu-btn-danger">Disconnect Gmail</button>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="mu-card" style="background:linear-gradient(180deg,#ffffff 0%,#f8faff 100%);">
    <span class="mu-eyebrow" style="margin-bottom:10px;">Step-by-Step Guide</span>
    <h2 style="font-size:18px;margin-bottom:12px;">How to create a Gmail App Password</h2>
    <ol style="padding-left:18px;margin:0;color:var(--ink);font-size:14px;display:grid;gap:10px;">
      <li>Open your <strong>Google Account → Security</strong> settings.</li>
      <li>Turn on <strong>2-Step Verification</strong> if it is not enabled yet.</li>
      <li>Search for <strong>App passwords</strong> in the top search bar.</li>
      <li>Name it <code>MINORUPI</code> and click <strong>Create</strong>.</li>
      <li>Copy the 16-letter password and paste it here, then click <strong>Save Settings</strong> and <strong>Test Connection</strong>.</li>
      <li>In Gmail settings, make sure <strong>IMAP access</strong> is enabled.</li>
    </ol>
    <div style="margin-top:16px;padding:12px;border-radius:12px;background:#eef2ff;font-size:12.5px;color:#1e3a8a;">
      <strong>Privacy Note:</strong> Verification only inspects payment alert emails from authenticated domains with passing DKIM &amp; DMARC headers.
    </div>
  </section>
</div>

<?php
$js = <<<'JS'
const msgBox = document.getElementById('connectMsg');
function showMsg(text, ok) {
  msgBox.textContent = text;
  msgBox.className = 'mu-alert ' + (ok ? 'mu-alert-ok' : 'mu-alert-err');
  msgBox.hidden = false;
}

document.getElementById('connectForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await window.muApi('/api/dashboard_action', {
      action: 'save_connect',
      upi_id: document.getElementById('upi_id').value.trim(),
      gmail: document.getElementById('gmail').value.trim(),
      app_password: document.getElementById('app_password').value.trim(),
    });
    showMsg(res.message, true);
    document.getElementById('app_password').value = '';
  } catch (err) {
    showMsg(err.message, false);
  }
});

document.getElementById('testImapBtn').addEventListener('click', async function () {
  this.disabled = true;
  try {
    const res = await window.muApi('/api/dashboard_action', {
      action: 'test_imap',
      gmail: document.getElementById('gmail').value.trim(),
      app_password: document.getElementById('app_password').value.trim(),
    });
    showMsg(res.message, true);
    setTimeout(() => location.reload(), 1200);
  } catch (err) {
    showMsg(err.message, false);
  } finally {
    this.disabled = false;
  }
});

document.getElementById('disconnectBtn')?.addEventListener('click', async function () {
  if (!confirm('Remove your saved Gmail address and encrypted App Password?')) return;
  try {
    const res = await window.muApi('/api/dashboard_action', { action: 'disconnect_gmail' });
    showMsg(res.message, true);
    setTimeout(() => location.reload(), 900);
  } catch (err) {
    showMsg(err.message, false);
  }
});
JS;
mu_render_shell_end($js);
