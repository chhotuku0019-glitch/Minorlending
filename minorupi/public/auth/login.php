<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
mu_send_security_headers(true);

// Already signed in? Redirect directly to the user's private dashboard
$user = mu_current_user();
if ($user !== null) {
    header('Location: /dashboard/');
    exit;
}

$brand = (string)mu_config('app_name', 'MINORUPI');
$csrf = mu_csrf_token();
$webConfig = [
    'apiKey'            => (string)mu_config('firebase_web_api_key', ''),
    'authDomain'        => (string)mu_config('firebase_web_auth_domain', ''),
    'projectId'         => (string)mu_config('firebase_project_id', ''),
    'appId'             => (string)mu_config('firebase_web_app_id', ''),
    'storageBucket'     => (string)mu_config('firebase_storage_bucket', ''),
    'messagingSenderId' => (string)mu_config('firebase_messaging_sender_id', ''),
];
$firebaseReady = $webConfig['apiKey'] !== '' && $webConfig['authDomain'] !== '' && $webConfig['projectId'] !== '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Sign in — <?php echo e($brand); ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='12' fill='%231f4fe0'/%3E%3Cpath d='M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z' fill='%23fff'/%3E%3Cpath d='M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z' fill='%23ffb524'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600;700&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
  <main class="mu-hero-bg">
    <div class="mu-card mu-card-dark" style="width:100%;max-width:420px;text-align:center;">
      <a href="/" class="mu-brand" style="justify-content:center;color:#fff;margin-bottom:20px;">
        <svg width="36" height="36" viewBox="0 0 40 40" fill="none" aria-hidden="true">
          <defs><linearGradient id="muLoginLogo" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#3b5bff"/><stop offset="100%" stop-color="#172f9e"/></linearGradient></defs>
          <rect width="40" height="40" rx="12" fill="url(#muLoginLogo)"/>
          <path d="M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z" fill="#fff"/>
          <path d="M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z" fill="#ffb524"/>
        </svg>
        <span><?php echo e($brand); ?></span>
      </a>

      <span class="mu-eyebrow mu-eyebrow-dark" style="margin-bottom:14px;">Google Sign-In Only</span>
      <h1 style="font-size:28px;font-weight:800;color:#fff;">Access your <span class="serif-mark">dashboard</span></h1>
      <p style="margin:12px 0 22px;font-size:14.5px;color:rgba(226,232,255,0.78);">Sign in with your verified Google account to manage payment links, UPI verification, and API keys. No passwords required.</p>

      <div id="authAlert" class="mu-alert mu-alert-err" hidden></div>

      <?php if (!$firebaseReady): ?>
        <div class="mu-alert mu-alert-warn" style="text-align:left;">
          Firebase web settings are missing. Set <code>FIREBASE_WEB_API_KEY</code>, <code>FIREBASE_WEB_AUTH_DOMAIN</code>, and <code>FIREBASE_PROJECT_ID</code> in your environment variables.
        </div>
      <?php endif; ?>

      <button type="button" id="googleSignInBtn" class="mu-btn mu-btn-yellow mu-btn-block" <?php echo $firebaseReady ? '' : 'disabled'; ?>>
        <i class="fa-brands fa-google" aria-hidden="true"></i>
        <span>Continue with Google</span>
      </button>

      <div style="margin-top:20px;font-size:12.5px;color:rgba(226,232,255,0.62);line-height:1.5;">
        Every account is isolated with its own UPI ID, encrypted Gmail credentials, orders, and API keys.
      </div>

      <div style="margin-top:18px;padding-top:16px;border-top:1px solid rgba(255,255,255,0.12);">
        <a href="/" style="color:rgba(255,255,255,0.82);font-size:13.5px;font-weight:600;text-decoration:none;">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to home
        </a>
      </div>
    </div>
  </main>

  <?php if ($firebaseReady): ?>
  <script type="module">
    import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js';
    import { getAuth, GoogleAuthProvider, signInWithPopup } from 'https://www.gstatic.com/firebasejs/10.14.1/firebase-auth.js';

    const firebaseConfig = <?php echo json_encode($webConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const csrfToken = <?php echo json_encode($csrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    const app = initializeApp(firebaseConfig);
    const auth = getAuth(app);
    const provider = new GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });

    const btn = document.getElementById('googleSignInBtn');
    const alertBox = document.getElementById('authAlert');

    function showError(msg) {
      alertBox.textContent = msg;
      alertBox.hidden = false;
    }

    btn.addEventListener('click', async () => {
      alertBox.hidden = true;
      btn.disabled = true;
      const original = btn.innerHTML;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Signing in...</span>';

      try {
        const result = await signInWithPopup(auth, provider);
        const idToken = await result.user.getIdToken(true);

        const res = await fetch('/auth/session', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({ idToken }),
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
          throw new Error(data?.error?.message || 'Sign-in verification failed.');
        }

        // Clear client Firebase Auth persistence immediately (server cookie is authoritative)
        await auth.signOut().catch(() => {});
        window.location.href = data.redirect || '/dashboard/';
      } catch (err) {
        if (err && err.code === 'auth/popup-closed-by-user') {
          showError('Sign-in popup was closed before completing.');
        } else {
          showError(err?.message || 'Could not complete Google sign-in.');
        }
        btn.disabled = false;
        btn.innerHTML = original;
      }
    });
  </script>
  <?php endif; ?>
</body>
</html>
