<?php
declare(strict_types=1);

/**
 * MINORUPI — Public UPI Checkout / Payment Page
 * Displays ONLY public order info: merchant display name, UPI ID, exact expected amount,
 * locally-generated QR code (zero third-party QR image leak), UPI app button, countdown,
 * live status polling, and success/expired/cancelled screens.
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/imap.php';
require_once __DIR__ . '/../app/parser.php';
require_once __DIR__ . '/../app/webhook.php';
require_once __DIR__ . '/../app/orders.php';
require_once __DIR__ . '/../app/verify.php';

mu_send_security_headers(true);

$orderId = trim((string)($_GET['id'] ?? $_GET['order_id'] ?? ''));
$orderDoc = null;
if ($orderId !== '' && preg_match('/^[A-Za-z0-9._\-]{3,64}$/', $orderId)) {
    try {
        $orderDoc = MinorUpiFirebase::getDoc('orders/' . $orderId);
        if ($orderDoc !== null) {
            $orderDoc = MinorUpiOrders::finalizeIfOverdue($orderDoc);
        }
    } catch (Throwable) {
        $orderDoc = null;
    }
}

$brand = (string)mu_config('app_name', 'MINORUPI');
if ($orderDoc === null):
    http_response_code(404);
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Payment Link Not Found — <?php echo e($brand); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Figtree:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
  <main class="mu-hero-bg">
    <div class="mu-card mu-card-dark" style="max-width:420px;width:100%;text-align:center;">
      <h1 style="font-size:28px;color:#fff;margin-bottom:10px;">Link not found</h1>
      <p style="color:rgba(226,232,255,0.78);margin:0 0 22px;">This payment link does not exist or may have been removed.</p>
      <a href="/" class="mu-btn mu-btn-yellow">Back to <?php echo e($brand); ?></a>
    </div>
  </main>
</body>
</html>
    <?php
    exit;
endif;

$public = MinorUpiOrders::toPublicPayPayload($orderDoc);
$upiUri = MinorUpiOrders::buildUpiUri($orderDoc);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Pay ₹<?php echo e($public['expected_amount']); ?> — <?php echo e($public['merchant_name']); ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='12' fill='%231f4fe0'/%3E%3Cpath d='M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z' fill='%23fff'/%3E%3Cpath d='M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z' fill='%23ffb524'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="/assets/app.css">
  <style>
    .pay-wrap { width: 100%; max-width: 440px; position: relative; z-index: 2; }
    .pay-card { background: #fff; color: var(--ink); border-radius: 26px; overflow: hidden; box-shadow: 0 32px 72px rgba(3, 8, 28, 0.56); }
    .pay-head { background: linear-gradient(135deg, #1b1f6b 0%, #1f4fe0 100%); color: #fff; padding: 20px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .pay-merchant { font-family: var(--font-head); font-size: 16px; font-weight: 800; }
    .pay-oid { font-size: 11.5px; opacity: 0.78; font-family: var(--font-mono); margin-top: 2px; }
    .pay-timer { background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28); padding: 6px 12px; border-radius: 999px; font-family: var(--font-mono); font-size: 13px; font-weight: 700; white-space: nowrap; }
    .pay-body { padding: 22px; text-align: center; }
    .pay-amt-label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); }
    .pay-amt { font-family: var(--font-head); font-size: 38px; font-weight: 800; color: var(--navy); letter-spacing: -0.03em; margin: 4px 0; }
    .pay-exact-note { display: inline-block; background: #fff7e0; color: #92400e; border: 1px solid #fde68a; border-radius: 10px; padding: 6px 11px; font-size: 12px; font-weight: 600; margin-bottom: 14px; }
    .pay-qr-box { width: 220px; height: 220px; margin: 0 auto 14px; padding: 12px; border-radius: 20px; background: #fff; border: 2px solid var(--border); display: grid; place-items: center; position: relative; overflow: hidden; }
    .pay-qr-box img, .pay-qr-box canvas { max-width: 100%; height: auto; border-radius: 8px; }
    .pay-scan-line { position: absolute; left: 10px; right: 10px; height: 2px; background: linear-gradient(90deg, transparent, #1f4fe0, transparent); animation: muScan 2.6s ease-in-out infinite; pointer-events: none; }
    @keyframes muScan { 0%, 100% { top: 14px; opacity: 0.2; } 50% { top: calc(100% - 16px); opacity: 0.9; } }
    .pay-upi-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; background: var(--light); border: 1px solid var(--border); border-radius: 12px; padding: 10px 12px; margin: 12px 0; font-size: 13px; }
    .pay-upi-row code { font-family: var(--font-mono); font-weight: 700; color: var(--navy); word-break: break-all; text-align: left; }
    .pay-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin: 14px 0 6px; }
    .pay-chip { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: #eef2ff; color: #1e3a8a; }
    .pay-pulse { display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 700; color: var(--primary); margin-top: 10px; }
    .pay-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--green); animation: muPulse 1.4s infinite; }
    @keyframes muPulse { 0% { box-shadow: 0 0 0 0 rgba(18,168,107,0.55); } 70% { box-shadow: 0 0 0 8px rgba(18,168,107,0); } 100% { box-shadow: 0 0 0 0 rgba(18,168,107,0); } }
    .pay-check { width: 78px; height: 78px; margin: 8px auto 14px; border-radius: 50%; background: #e6f9f0; display: grid; place-items: center; color: var(--green); font-size: 38px; animation: muPop 0.36s cubic-bezier(.16,1,.3,1); }
    @keyframes muPop { from { transform: scale(0.6); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    .pay-foot { padding: 12px 18px; background: #f8faff; border-top: 1px solid var(--border); font-size: 11.5px; color: var(--muted); text-align: center; }
    .pay-meta-box { background: var(--light); border-radius: 12px; padding: 12px; margin: 14px 0; text-align: left; font-size: 13px; display: grid; gap: 6px; }
    .pay-meta-row { display: flex; justify-content: space-between; gap: 10px; }
  </style>
</head>
<body>
  <main class="mu-hero-bg">
    <div class="pay-wrap">
      <div class="pay-card">
        <div class="pay-head">
          <div>
            <div class="pay-merchant"><?php echo e($public['merchant_name']); ?></div>
            <div class="pay-oid"><?php echo e($public['order_id']); ?></div>
          </div>
          <div class="pay-timer" id="payTimer">--:--</div>
        </div>

        <div class="pay-body" id="statePending" <?php echo $public['status'] === 'pending' ? '' : 'hidden'; ?>>
          <div class="pay-amt-label">Scan &amp; pay exact amount</div>
          <div class="pay-amt">₹<?php echo e($public['expected_amount']); ?></div>
          <?php if ($public['paise_offset'] > 0): ?>
            <div class="pay-exact-note">
              Please pay exact <strong>₹<?php echo e($public['expected_amount']); ?></strong> (includes ₹0.<?php echo e(str_pad((string)$public['paise_offset'], 2, '0', STR_PAD_LEFT)); ?> auto-match tag).
            </div>
          <?php endif; ?>
          <?php if ($public['note'] !== ''): ?>
            <p style="margin:0 0 12px;font-size:13.5px;color:var(--muted);"><?php echo e($public['note']); ?></p>
          <?php endif; ?>

          <div class="pay-qr-box" aria-label="UPI Payment QR Code">
            <div id="qrTarget"></div>
            <div class="pay-scan-line" aria-hidden="true"></div>
          </div>

          <a href="<?php echo e($upiUri); ?>" class="mu-btn mu-btn-primary mu-btn-block">
            <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i>
            <span>Open UPI App to Pay</span>
          </a>

          <div class="pay-upi-row">
            <code><?php echo e($public['upi_id']); ?></code>
            <button type="button" class="mu-btn mu-btn-outline" style="min-height:32px;padding:4px 12px;font-size:12px;" id="copyUpiBtn">Copy</button>
          </div>

          <div class="pay-chips">
            <span class="pay-chip">GPay</span>
            <span class="pay-chip">PhonePe</span>
            <span class="pay-chip">Paytm</span>
            <span class="pay-chip">BHIM</span>
            <span class="pay-chip">CRED</span>
          </div>

          <div class="pay-pulse">
            <span class="pay-dot" aria-hidden="true"></span>
            <span id="pollText">Waiting for payment confirmation...</span>
          </div>
        </div>

        <div class="pay-body" id="statePaid" <?php echo $public['status'] === 'paid' ? '' : 'hidden'; ?>>
          <div class="pay-check"><i class="fa-solid fa-check" aria-hidden="true"></i></div>
          <h1 style="font-size:26px;color:var(--navy);">Payment successful!</h1>
          <p style="color:var(--muted);margin:6px 0 12px;font-size:14.5px;">Your payment to <?php echo e($public['merchant_name']); ?> has been verified.</p>
          <div class="pay-meta-box">
            <div class="pay-meta-row"><span>Order ID</span><strong class="mu-mono"><?php echo e($public['order_id']); ?></strong></div>
            <div class="pay-meta-row"><span>Amount</span><strong>₹<?php echo e($public['expected_amount']); ?></strong></div>
            <div class="pay-meta-row"><span>UTR / Ref</span><strong class="mu-mono" id="paidUtr"><?php echo e($public['utr'] ?: 'Verified'); ?></strong></div>
          </div>
          <div id="redirectWrap" <?php echo $public['redirect_url'] !== '' ? '' : 'hidden'; ?>>
            <a id="redirectBtn" href="<?php echo e($public['redirect_url'] ?: '#'); ?>" class="mu-btn mu-btn-yellow mu-btn-block">Continue to Merchant</a>
            <p style="font-size:12px;color:var(--muted);margin:8px 0 0;">Redirecting in <span id="redirSec">5</span>s...</p>
          </div>
        </div>

        <div class="pay-body" id="stateClosed" <?php echo in_array($public['status'], ['expired', 'cancelled'], true) ? '' : 'hidden'; ?>>
          <div style="width:72px;height:72px;margin:8px auto 14px;border-radius:50%;background:#fee2e2;color:#dc2626;display:grid;place-items:center;font-size:32px;">
            <i class="fa-solid fa-clock" aria-hidden="true"></i>
          </div>
          <h1 style="font-size:24px;color:var(--navy);" id="closedTitle"><?php echo $public['status'] === 'cancelled' ? 'Payment cancelled' : 'Payment link expired'; ?></h1>
          <p style="color:var(--muted);margin:8px 0 18px;font-size:14px;">Please do not pay on this link. Request a fresh payment link from <?php echo e($public['merchant_name']); ?>.</p>
          <a href="/" class="mu-btn mu-btn-outline">Back to <?php echo e($brand); ?></a>
        </div>

        <div class="pay-foot">
          Secured verification powered by <strong><?php echo e($brand); ?></strong>
        </div>
      </div>
    </div>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script>
  (function () {
    const order = <?php echo json_encode($public, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const upiUri = <?php echo json_encode($upiUri, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    // Generate QR strictly inside the browser so UPI ID and amount never leave the client
    const qrTarget = document.getElementById('qrTarget');
    if (qrTarget && typeof QRCode !== 'undefined') {
      new QRCode(qrTarget, {
        text: upiUri,
        width: 192,
        height: 192,
        colorDark: '#050a1f',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M
      });
    } else if (qrTarget) {
      qrTarget.textContent = 'Tap "Open UPI App to Pay" below';
      qrTarget.style.fontSize = '13px';
      qrTarget.style.color = '#5a6484';
    }

    const copyBtn = document.getElementById('copyUpiBtn');
    if (copyBtn) {
      copyBtn.addEventListener('click', () => {
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(order.upi_id).then(() => {
            copyBtn.textContent = 'Copied';
            setTimeout(() => (copyBtn.textContent = 'Copy'), 1600);
          });
        }
      });
    }

    const elPending = document.getElementById('statePending');
    const elPaid = document.getElementById('statePaid');
    const elClosed = document.getElementById('stateClosed');
    const elTimer = document.getElementById('payTimer');
    const elPaidUtr = document.getElementById('paidUtr');
    const elClosedTitle = document.getElementById('closedTitle');
    const elRedirWrap = document.getElementById('redirectWrap');
    const elRedirBtn = document.getElementById('redirectBtn');
    const elRedirSec = document.getElementById('redirSec');

    const expiresMs = Date.parse(order.expires_at);
    const graceMs = Date.parse(order.grace_expires_at || '') || (expiresMs + 60000);
    const pollText = document.getElementById('pollText');
    let stopped = order.status !== 'pending';

    function startRedirect(url) {
      if (!url || (!url.startsWith('https://') && !url.startsWith('http://'))) return;
      elRedirWrap.hidden = false;
      elRedirBtn.setAttribute('href', url);
      let s = 5;
      const t = setInterval(() => {
        s--;
        if (elRedirSec) elRedirSec.textContent = String(Math.max(0, s));
        if (s <= 0) {
          clearInterval(t);
          window.location.href = url;
        }
      }, 1000);
    }

    if (order.status === 'paid' && order.redirect_url) {
      startRedirect(order.redirect_url);
    }

    function updateCountdown() {
      if (stopped || !Number.isFinite(expiresMs)) {
        if (elTimer) elTimer.textContent = order.status === 'paid' ? 'PAID' : '00:00';
        return;
      }
      const now = Date.now();
      const left = Math.max(0, Math.floor((expiresMs - now) / 1000));
      const m = String(Math.floor(left / 60)).padStart(2, '0');
      const s = String(left % 60).padStart(2, '0');
      if (now <= expiresMs) {
        if (elTimer) elTimer.textContent = m + ':' + s;
      } else if (now <= graceMs) {
        // Inside 60s grace window — keep polling so late alerts still match
        if (elTimer) elTimer.textContent = 'VERIFY';
        if (pollText) pollText.textContent = 'Window ended — running final payment verification...';
      } else {
        if (elTimer) elTimer.textContent = 'CHECK';
        if (pollText) pollText.textContent = 'Completing final verification check...';
      }
    }

    updateCountdown();
    setInterval(updateCountdown, 1000);

    async function pollStatus() {
      if (stopped) return;
      try {
        const res = await fetch('/api/pay_status?order_id=' + encodeURIComponent(order.order_id), {
          credentials: 'same-origin',
          cache: 'no-store'
        });
        const data = await res.json();
        if (!data || !data.success || !data.order) return;
        const st = data.order.status;
        if (st === 'paid') {
          stopped = true;
          elPending.hidden = true;
          elPaid.hidden = false;
          if (elTimer) elTimer.textContent = 'PAID';
          if (elPaidUtr) elPaidUtr.textContent = data.order.utr || 'Verified';
          if (data.order.redirect_url) startRedirect(data.order.redirect_url);
        } else if (st === 'expired' || st === 'cancelled') {
          stopped = true;
          elPending.hidden = true;
          elClosed.hidden = false;
          if (elClosedTitle) elClosedTitle.textContent = st === 'cancelled' ? 'Payment cancelled' : 'Payment link expired';
        }
      } catch (e) {}
    }

    if (!stopped) {
      setTimeout(pollStatus, 2500);
      setInterval(pollStatus, 4500);
    }
  })();
  </script>
</body>
</html>
