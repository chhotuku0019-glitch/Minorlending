<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/layout.php';

mu_send_security_headers(true);
$session = mu_require_auth(false);
$telegram = (string)mu_config('telegram_url', 'https://t.me/minorupi');

$plans = [
    [
        'name'    => 'Free',
        'badge'   => 'Active Now',
        'price'   => '₹0',
        'sub'     => 'Forever free starter',
        'items'   => ['Up to 500 orders / month', 'Payment links & QR checkout', 'Gmail auto-verification', 'REST API & signed webhooks'],
        'current' => true,
    ],
    [
        'name'    => 'Starter',
        'badge'   => 'Coming Soon',
        'price'   => 'TBA',
        'sub'     => 'For growing creators',
        'items'   => ['Higher monthly order quota', 'Priority webhook retries', 'Custom checkout branding', 'Email & Telegram support'],
        'current' => false,
    ],
    [
        'name'    => 'Pro',
        'badge'   => 'Coming Soon',
        'price'   => 'TBA',
        'sub'     => 'For scaling businesses',
        'items'   => ['High-volume API rate limits', 'Multiple checkout themes', 'Team access & analytics', 'Dedicated support channel'],
        'current' => false,
    ],
];

mu_render_shell_start('Plans', 'plans', $session);
?>

<section class="mu-card" style="margin-bottom:18px;background:linear-gradient(135deg,#1b1f6b 0%,#3b33b5 100%);color:#fff;border:none;">
  <span class="mu-eyebrow mu-eyebrow-dark" style="margin-bottom:10px;">Coming Soon</span>
  <h2 style="font-size:26px;color:#fff;margin-bottom:6px;">Paid plans are launching soon</h2>
  <p style="margin:0;color:rgba(226,232,255,0.84);max-width:620px;">During early access, every merchant starts on the Free tier with zero monthly fees. Need a higher order limit today? Reach out on Telegram.</p>
</section>

<section class="mu-grid mu-grid-3">
  <?php foreach ($plans as $plan): ?>
    <div class="mu-card" style="display:flex;flex-direction:column;<?php echo $plan['current'] ? 'border:2px solid var(--primary);' : ''; ?>">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
        <h3 style="font-size:20px;"><?php echo e($plan['name']); ?></h3>
        <span class="mu-badge <?php echo $plan['current'] ? 'mu-badge-ok' : 'mu-badge-warn'; ?>"><?php echo e($plan['badge']); ?></span>
      </div>
      <div style="font-family:var(--font-head);font-size:34px;font-weight:800;color:var(--navy);"><?php echo e($plan['price']); ?></div>
      <div style="font-size:13px;color:var(--muted);margin-bottom:16px;"><?php echo e($plan['sub']); ?></div>
      <ul style="list-style:none;padding:0;margin:0 0 20px;display:grid;gap:9px;font-size:14px;flex:1;">
        <?php foreach ($plan['items'] as $it): ?>
          <li><i class="fa-solid fa-check" style="color:var(--green);margin-right:8px;"></i><?php echo e($it); ?></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($plan['current']): ?>
        <button type="button" class="mu-btn mu-btn-outline mu-btn-block" disabled>Current Plan</button>
      <?php else: ?>
        <a href="<?php echo e($telegram); ?>" target="_blank" rel="noopener noreferrer" class="mu-btn mu-btn-yellow mu-btn-block">Notify Me (Coming Soon)</a>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>

<?php
mu_render_shell_end();
