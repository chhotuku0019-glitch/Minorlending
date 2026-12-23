<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
mu_send_security_headers(false);

$brand = (string)mu_config('app_name', 'MINORUPI');
$base = mu_base_url();
$user = mu_current_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Developer API Docs — <?php echo e($brand); ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='12' fill='%231f4fe0'/%3E%3Cpath d='M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z' fill='%23fff'/%3E%3Cpath d='M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z' fill='%23ffb524'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600;700&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="/assets/app.css">
  <style>
    .docs-top { background: linear-gradient(135deg, #1b1f6b 0%, #3b33b5 100%); color: #fff; padding: 28px 20px 54px; }
    .docs-nav { max-width: 980px; margin: 0 auto 30px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .docs-hero { max-width: 980px; margin: 0 auto; }
    .docs-hero h1 { font-size: clamp(32px, 6vw, 48px); font-weight: 800; margin: 14px 0 10px; }
    .docs-body { max-width: 980px; margin: -28px auto 60px; padding: 0 18px; display: grid; gap: 20px; }
    .docs-code { background: #070d28; color: #dbeafe; border-radius: 16px; padding: 16px; font-family: var(--font-mono); font-size: 12.5px; line-height: 1.6; overflow-x: auto; white-space: pre; }
    .docs-ep { display: inline-flex; align-items: center; gap: 8px; font-family: var(--font-mono); font-size: 13px; background: #eef2ff; color: #1e3a8a; padding: 6px 12px; border-radius: 10px; font-weight: 700; margin: 6px 0 12px; }
    .docs-ep span { background: #1f4fe0; color: #fff; padding: 2px 8px; border-radius: 6px; font-size: 11px; }
    .docs-ep span.get { background: #12a86b; }
    .docs-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0; }
    .docs-tab { border: 1px solid var(--border); background: #fff; color: var(--ink); padding: 7px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; cursor: pointer; }
    .docs-tab.is-active { background: var(--primary); border-color: var(--primary); color: #fff; }
  </style>
</head>
<body>
  <header class="docs-top">
    <nav class="docs-nav">
      <a href="/" class="mu-brand" style="color:#fff;">
        <svg width="32" height="32" viewBox="0 0 40 40" fill="none" aria-hidden="true">
          <rect width="40" height="40" rx="12" fill="#1f4fe0"/>
          <path d="M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z" fill="#fff"/>
          <path d="M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z" fill="#ffb524"/>
        </svg>
        <span><?php echo e($brand); ?></span>
      </a>
      <a href="<?php echo $user ? '/dashboard/developer' : '/auth/login'; ?>" class="mu-btn mu-btn-yellow" style="min-height:42px;padding:8px 18px;font-size:14px;">
        <?php echo $user ? 'Get API Key' : 'Sign in'; ?>
      </a>
    </nav>
    <div class="docs-hero">
      <span class="mu-eyebrow mu-eyebrow-dark">Developer Documentation</span>
      <h1>Simple REST API for <span class="serif-mark">UPI verification</span></h1>
      <p style="max-width:640px;color:rgba(226,232,255,0.85);margin:0;">Create payment orders, poll verified status, and receive HMAC-SHA256 signed webhooks directly from your server. Always keep API keys on your backend — never inside browser JavaScript.</p>
    </div>
  </header>

  <main class="docs-body">
    <section class="mu-card">
      <h2 style="font-size:22px;margin-bottom:8px;">1. Authentication</h2>
      <p style="color:var(--muted);margin:0 0 10px;">Create an API key from <strong>Dashboard → Developer</strong>. Send it on every request using either header:</p>
      <div class="docs-code">Authorization: Bearer mu_live_YOUR_API_KEY
# OR
X-API-Key: mu_live_YOUR_API_KEY</div>
    </section>

    <section class="mu-card">
      <h2 style="font-size:22px;margin-bottom:6px;">2. Create Order</h2>
      <div class="docs-ep"><span>POST</span> <?php echo e($base); ?>/api/create-order</div>
      <div class="docs-tabs" role="tablist">
        <button type="button" class="docs-tab is-active" data-tab="curl">cURL</button>
        <button type="button" class="docs-tab" data-tab="php">PHP</button>
        <button type="button" class="docs-tab" data-tab="python">Python</button>
        <button type="button" class="docs-tab" data-tab="node">Node.js</button>
      </div>
      <div class="docs-code" data-panel="curl">curl -X POST <?php echo e($base); ?>/api/create-order \
  -H "Authorization: Bearer mu_live_YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": "499.00",
    "external_id": "INV-1042",
    "note": "Digital eBook",
    "redirect_url": "https://yoursite.com/thank-you",
    "webhook_url": "https://yoursite.com/webhooks/minorupi"
  }'</div>
      <div class="docs-code" data-panel="php" hidden>&lt;?php
$ch = curl_init('<?php echo e($base); ?>/api/create-order');
curl_setopt_array($ch, [
  CURLOPT_POST =&gt; true,
  CURLOPT_RETURNTRANSFER =&gt; true,
  CURLOPT_HTTPHEADER =&gt; [
    'Authorization: Bearer ' . getenv('MINORUPI_API_KEY'),
    'Content-Type: application/json',
  ],
  CURLOPT_POSTFIELDS =&gt; json_encode([
    'amount' =&gt; '499.00',
    'external_id' =&gt; 'INV-1042',
    'note' =&gt; 'Digital eBook',
  ]),
]);
$res = json_decode(curl_exec($ch), true);
header('Location: ' . $res['order']['pay_url']);</div>
      <div class="docs-code" data-panel="python" hidden>import os, requests

resp = requests.post(
    "<?php echo e($base); ?>/api/create-order",
    headers={"Authorization": f"Bearer {os.environ['MINORUPI_API_KEY']}"},
    json={
        "amount": "499.00",
        "external_id": "INV-1042",
        "note": "Digital eBook",
    },
    timeout=15,
)
print(resp.json()["order"]["pay_url"])</div>
      <div class="docs-code" data-panel="node" hidden>const res = await fetch('<?php echo e($base); ?>/api/create-order', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${process.env.MINORUPI_API_KEY}`,
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    amount: '499.00',
    external_id: 'INV-1042',
    note: 'Digital eBook',
  }),
});
const { order } = await res.json();
console.log(order.pay_url);</div>
    </section>

    <section class="mu-card">
      <h2 style="font-size:22px;margin-bottom:6px;">3. Other Endpoints</h2>
      <div class="docs-ep"><span class="get">GET</span> /api/order-status?order_id=MU-XXXX</div>
      <p style="color:var(--muted);margin:0 0 12px;">Fetch current status (`pending`, `paid`, `expired`, `cancelled`), exact expected amount, and verified UTR.</p>

      <div class="docs-ep"><span>POST</span> /api/check-order</div>
      <p style="color:var(--muted);margin:0 0 12px;">Body: <code>{"order_id":"MU-XXXX"}</code> — triggers a cooldown-gated Gmail verification check for your account.</p>

      <div class="docs-ep"><span>POST</span> /api/cancel-order</div>
      <p style="color:var(--muted);margin:0;">Body: <code>{"order_id":"MU-XXXX"}</code> — cancels a pending order owned by your account.</p>
    </section>

    <section class="mu-card">
      <h2 style="font-size:22px;margin-bottom:6px;">4. Verify Webhook Signatures</h2>
      <p style="color:var(--muted);margin:0 0 10px;">Every webhook includes <code>X-MinorUPI-Timestamp</code> and <code>X-MinorUPI-Signature: sha256=&lt;hex&gt;</code>. Always verify using a timing-safe comparison against your webhook secret from <strong>Dashboard → Developer</strong>:</p>
      <div class="docs-code">&lt;?php
$rawBody   = file_get_contents('php://input');
$timestamp = $_SERVER['HTTP_X_MINORUPI_TIMESTAMP'] ?? '';
$signature = $_SERVER['HTTP_X_MINORUPI_SIGNATURE'] ?? '';
$secret    = getenv('MINORUPI_WEBHOOK_SECRET');

$expected = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
if (!hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}
$event = json_decode($rawBody, true);
// Fulfill order using $event['data']['order_id']</div>
    </section>
  </main>

  <script>
    document.querySelectorAll('.docs-tab').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-tab');
        document.querySelectorAll('.docs-tab').forEach(b => b.classList.toggle('is-active', b === btn));
        document.querySelectorAll('[data-panel]').forEach(p => {
          p.hidden = p.getAttribute('data-panel') !== target;
        });
      });
    });
  </script>
</body>
</html>
