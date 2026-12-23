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

mu_render_shell_start('Profile & Account', 'profile', $session);
?>

<div class="mu-grid mu-grid-2" style="align-items:start;">
  <section class="mu-card">
    <h2 style="font-size:18px;margin-bottom:14px;">Merchant Profile</h2>
    <div id="profMsg" class="mu-alert" hidden></div>
    <form id="profileForm">
      <div class="mu-field">
        <label>Verified Google Email</label>
        <input class="mu-input" type="email" value="<?php echo e((string)($session['email'] ?? '')); ?>" disabled>
      </div>
      <div class="mu-field">
        <label for="profName">Display Name</label>
        <input class="mu-input" id="profName" type="text" maxlength="80" value="<?php echo e((string)($userDoc['name'] ?? $session['name'] ?? '')); ?>" required>
      </div>
      <div class="mu-field">
        <label for="profBiz">Business / Store Name (shown on pay page)</label>
        <input class="mu-input" id="profBiz" type="text" maxlength="80" value="<?php echo e((string)($userDoc['business_name'] ?? '')); ?>" placeholder="e.g. My Digital Store">
      </div>
      <button type="submit" class="mu-btn mu-btn-primary">Save Profile</button>
    </form>
  </section>

  <section class="mu-card" style="border-color:rgba(239,68,68,0.28);">
    <h2 style="font-size:18px;color:#b91c1c;margin-bottom:8px;">Delete Account</h2>
    <p style="font-size:14px;color:var(--muted);margin:0 0 14px;">Deleting your account permanently removes your profile, encrypted Gmail App Password, webhook secret, and revokes all API keys.</p>
    <div class="mu-field">
      <label for="deleteConfirm">Type <code>DELETE</code> to confirm</label>
      <input class="mu-input" id="deleteConfirm" type="text" placeholder="DELETE" autocomplete="off">
    </div>
    <button type="button" id="deleteBtn" class="mu-btn mu-btn-outline mu-btn-danger">Permanently Delete Account</button>
  </section>
</div>

<?php
$js = <<<'JS'
const msgBox = document.getElementById('profMsg');
document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await window.muApi('/api/dashboard_action', {
      action: 'save_profile',
      name: document.getElementById('profName').value.trim(),
      business_name: document.getElementById('profBiz').value.trim(),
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

document.getElementById('deleteBtn').addEventListener('click', async () => {
  const val = document.getElementById('deleteConfirm').value.trim();
  if (val !== 'DELETE') {
    window.muToast('Type DELETE first to confirm.');
    return;
  }
  try {
    const res = await window.muApi('/api/dashboard_action', { action: 'delete_account', confirm: val });
    window.location.href = res.redirect || '/';
  } catch (err) {
    window.muToast(err.message);
  }
});
JS;
mu_render_shell_end($js);
