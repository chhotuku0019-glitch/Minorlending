<?php
declare(strict_types=1);

/**
 * MINORUPI — Shared Responsive Layout Shell for Dashboard & Admin Panel
 * Uses the exact MINORUPI design system (Bricolage Grotesque, Figtree, Instrument Serif, navy/blue/yellow).
 */

function mu_render_shell_start(string $title, string $activeNav, array $user, bool $isAdminArea = false): void
{
    $brand = (string)mu_config('app_name', 'MINORUPI');
    $csrf = mu_csrf_token();
    $displayName = trim((string)($user['name'] ?? $user['email'] ?? 'Merchant'));
    $email = (string)($user['email'] ?? '');
    $initial = strtoupper(substr($displayName !== '' ? $displayName : 'M', 0, 1));
    $isAdmin = !empty($user['is_admin']);

    $userNav = [
        ['key' => 'overview',  'label' => 'Overview',      'href' => '/dashboard/',          'icon' => 'fa-chart-pie'],
        ['key' => 'connect',   'label' => 'Connect UPI',   'href' => '/dashboard/connect',   'icon' => 'fa-plug'],
        ['key' => 'links',     'label' => 'Payment Links', 'href' => '/dashboard/links',     'icon' => 'fa-link'],
        ['key' => 'orders',    'label' => 'Orders',        'href' => '/dashboard/orders',    'icon' => 'fa-receipt'],
        ['key' => 'logs',      'label' => 'Logs',          'href' => '/dashboard/logs',      'icon' => 'fa-wave-square'],
        ['key' => 'developer', 'label' => 'Developer',     'href' => '/dashboard/developer', 'icon' => 'fa-code'],
        ['key' => 'plans',     'label' => 'Plans',         'href' => '/dashboard/plans',     'icon' => 'fa-crown'],
        ['key' => 'profile',   'label' => 'Profile',       'href' => '/dashboard/profile',   'icon' => 'fa-user'],
    ];

    $adminNav = [
        ['key' => 'admin_overview', 'label' => 'Admin Home',  'href' => '/admin/',       'icon' => 'fa-shield-halved'],
        ['key' => 'admin_users',    'label' => 'Merchants',   'href' => '/admin/users',  'icon' => 'fa-users'],
        ['key' => 'admin_orders',   'label' => 'All Orders',  'href' => '/admin/orders', 'icon' => 'fa-table-list'],
        ['key' => 'admin_logs',     'label' => 'Audit & Logs','href' => '/admin/logs',   'icon' => 'fa-clipboard-list'],
        ['key' => 'back_dash',      'label' => 'My Dashboard','href' => '/dashboard/',   'icon' => 'fa-arrow-left'],
    ];

    $items = $isAdminArea ? $adminNav : $userNav;
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="<?php echo e($csrf); ?>">
  <title><?php echo e($title); ?> — <?php echo e($brand); ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='12' fill='%231f4fe0'/%3E%3Cpath d='M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z' fill='%23fff'/%3E%3Cpath d='M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z' fill='%23ffb524'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600;700&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="/assets/app.css">
  <style>
    .mu-shell { display: grid; grid-template-columns: 248px minmax(0, 1fr); min-height: 100vh; min-height: 100dvh; background: var(--light); }
    .mu-side { background: linear-gradient(180deg, #070d28 0%, #050a1f 100%); color: #dbe4ff; padding: 20px 14px; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; height: 100dvh; overflow-y: auto; z-index: 40; border-right: 1px solid rgba(255,255,255,0.08); }
    .mu-side-top { display: flex; align-items: center; justify-content: space-between; padding: 4px 8px 18px; }
    .mu-side-nav { display: grid; gap: 4px; flex: 1; }
    .mu-nav-link { display: flex; align-items: center; gap: 11px; padding: 11px 12px; border-radius: 13px; color: rgba(226,232,255,0.78); text-decoration: none; font-size: 14px; font-weight: 600; transition: background 0.16s ease, color 0.16s ease; }
    .mu-nav-link i { width: 18px; text-align: center; font-size: 14px; opacity: 0.85; }
    .mu-nav-link:hover { background: rgba(255,255,255,0.07); color: #fff; }
    .mu-nav-link.is-active { background: linear-gradient(135deg, #2d5ef0 0%, #1f4fe0 100%); color: #fff; box-shadow: 0 8px 20px rgba(31,79,224,0.34); }
    .mu-side-foot { margin-top: 16px; padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.1); }
    .mu-user-chip { display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 14px; background: rgba(255,255,255,0.05); }
    .mu-avatar { width: 34px; height: 34px; border-radius: 11px; background: linear-gradient(135deg, #ffc44d, #ffb524); color: #050a1f; font-weight: 800; font-size: 14px; display: grid; place-items: center; flex-shrink: 0; }
    .mu-user-meta { min-width: 0; }
    .mu-user-meta strong { display: block; font-size: 13px; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mu-user-meta span { display: block; font-size: 11.5px; color: rgba(226,232,255,0.6); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mu-main { min-width: 0; display: flex; flex-direction: column; }
    .mu-topbar { position: sticky; top: 0; z-index: 30; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 24px; background: rgba(246,247,253,0.92); backdrop-filter: blur(12px); border-bottom: 1px solid var(--border); }
    .mu-topbar-title { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .mu-topbar-title h1 { font-size: 20px; font-weight: 800; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mu-burger { display: none; width: 42px; height: 42px; border-radius: 12px; border: 1px solid var(--border); background: var(--white); color: var(--ink); align-items: center; justify-content: center; cursor: pointer; font-size: 17px; }
    .mu-content { padding: 24px; max-width: 1180px; width: 100%; margin: 0 auto; }
    .mu-grid { display: grid; gap: 16px; }
    .mu-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .mu-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .mu-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mu-kpi { background: var(--white); border: 1px solid var(--border); border-radius: 20px; padding: 18px 20px; box-shadow: var(--shadow-soft); }
    .mu-kpi-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
    .mu-kpi-val { font-family: var(--font-head); font-size: 28px; font-weight: 800; color: var(--ink); margin-top: 6px; letter-spacing: -0.03em; }
    .mu-kpi-sub { font-size: 12.5px; color: var(--muted); margin-top: 4px; }
    .mu-table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .mu-table { width: 100%; border-collapse: collapse; font-size: 13.5px; min-width: 600px; }
    .mu-table th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); padding: 10px 12px; border-bottom: 1.5px solid var(--border); font-weight: 700; white-space: nowrap; }
    .mu-table td { padding: 12px; border-bottom: 1px solid #eef1f8; color: var(--ink); vertical-align: middle; }
    .mu-table tr:last-child td { border-bottom: none; }
    .mu-mono { font-family: var(--font-mono); font-size: 12.5px; }
    .mu-btn-sm { min-height: 36px; padding: 6px 14px; font-size: 13px; }
    .mu-btn-danger { background: rgba(239,68,68,0.1); color: #b91c1c; border-color: rgba(239,68,68,0.28); }
    .mu-btn-danger:hover { background: #dc2626; color: #fff; }
    .mu-codebox { background: #070d28; color: #dbeafe; border-radius: 16px; padding: 14px 16px; font-family: var(--font-mono); font-size: 12.5px; line-height: 1.6; overflow-x: auto; white-space: pre; }
    .mu-toast { position: fixed; left: 50%; bottom: 22px; transform: translateX(-50%) translateY(16px); background: #050a1f; color: #fff; padding: 11px 18px; border-radius: 999px; font-size: 13.5px; font-weight: 700; box-shadow: 0 16px 36px rgba(5,10,31,0.36); opacity: 0; pointer-events: none; transition: opacity 0.2s ease, transform 0.2s ease; z-index: 90; }
    .mu-toast.is-show { opacity: 1; transform: translateX(-50%) translateY(0); }
    .mu-backdrop { display: none; position: fixed; inset: 0; background: rgba(5,10,31,0.56); z-index: 38; }
    @media (max-width: 960px) {
      .mu-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .mu-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 820px) {
      .mu-shell { grid-template-columns: minmax(0, 1fr); }
      .mu-side { position: fixed; left: 0; top: 0; width: 262px; transform: translateX(-100%); transition: transform 0.22s ease; }
      .mu-side.is-open { transform: translateX(0); }
      .mu-backdrop.is-open { display: block; }
      .mu-burger { display: inline-flex; }
      .mu-topbar { padding: 12px 16px; }
      .mu-content { padding: 16px; }
    }
    @media (max-width: 560px) {
      .mu-grid-4, .mu-grid-3, .mu-grid-2 { grid-template-columns: minmax(0, 1fr); }
      .mu-kpi-val { font-size: 24px; }
    }
  </style>
</head>
<body>
<div class="mu-shell">
  <div class="mu-backdrop" id="muBackdrop"></div>
  <aside class="mu-side" id="muSidebar" aria-label="Navigation">
    <div class="mu-side-top">
      <a href="/" class="mu-brand" style="color:#fff;">
        <svg width="32" height="32" viewBox="0 0 40 40" fill="none" aria-hidden="true">
          <rect width="40" height="40" rx="12" fill="#1f4fe0"/>
          <path d="M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z" fill="#fff"/>
          <path d="M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z" fill="#ffb524"/>
        </svg>
        <span><?php echo e($brand); ?></span>
      </a>
      <?php if ($isAdminArea): ?>
        <span class="mu-badge mu-badge-warn" style="color:#ffb524;background:rgba(255,181,36,0.16);">Admin</span>
      <?php endif; ?>
    </div>

    <nav class="mu-side-nav">
      <?php foreach ($items as $item): ?>
        <a href="<?php echo e($item['href']); ?>" class="mu-nav-link <?php echo $activeNav === $item['key'] ? 'is-active' : ''; ?>">
          <i class="fa-solid <?php echo e($item['icon']); ?>" aria-hidden="true"></i>
          <span><?php echo e($item['label']); ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$isAdminArea && $isAdmin): ?>
        <a href="/admin/" class="mu-nav-link" style="margin-top:8px;border:1px solid rgba(255,181,36,0.28);color:#ffd578;">
          <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
          <span>Admin Panel</span>
        </a>
      <?php endif; ?>
      <a href="/docs" class="mu-nav-link">
        <i class="fa-solid fa-book" aria-hidden="true"></i>
        <span>API Docs</span>
      </a>
    </nav>

    <div class="mu-side-foot">
      <div class="mu-user-chip">
        <div class="mu-avatar" aria-hidden="true"><?php echo e($initial); ?></div>
        <div class="mu-user-meta">
          <strong><?php echo e($displayName); ?></strong>
          <span><?php echo e($email); ?></span>
        </div>
      </div>
      <form method="post" action="/auth/logout" style="margin-top:10px;">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
        <button type="submit" class="mu-btn mu-btn-glass mu-btn-sm mu-btn-block" style="border-color:rgba(255,255,255,0.14);font-size:13px;">
          <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
          <span>Sign out</span>
        </button>
      </form>
    </div>
  </aside>

  <div class="mu-main">
    <header class="mu-topbar">
      <div class="mu-topbar-title">
        <button type="button" class="mu-burger" id="muMenuBtn" aria-label="Toggle menu">
          <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <h1><?php echo e($title); ?></h1>
      </div>
      <div style="display:flex;align-items:center;gap:10px;">
        <?php if (!$isAdminArea): ?>
          <a href="/dashboard/links" class="mu-btn mu-btn-yellow mu-btn-sm">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span>New Link</span>
          </a>
        <?php else: ?>
          <a href="/" class="mu-btn mu-btn-outline mu-btn-sm">View Site</a>
        <?php endif; ?>
      </div>
    </header>
    <main class="mu-content">
    <?php
}

function mu_render_shell_end(string $extraJs = ''): void
{
    ?>
    </main>
  </div>
</div>
<div class="mu-toast" id="muToast" role="status" aria-live="polite"></div>
<script>
window.muCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
window.muToast = function (msg) {
  const el = document.getElementById('muToast');
  if (!el) return;
  el.textContent = msg;
  el.classList.add('is-show');
  clearTimeout(window.__muToastTimer);
  window.__muToastTimer = setTimeout(() => el.classList.remove('is-show'), 2600);
};
window.muApi = async function (url, payload) {
  const res = await fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': window.muCsrf,
    },
    body: JSON.stringify(Object.assign({}, payload || {}, { csrf_token: window.muCsrf })),
  });
  let data = {};
  try { data = await res.json(); } catch (e) {}
  if (!res.ok || !data.success) {
    throw new Error(data?.error?.message || 'Request failed (' + res.status + ').');
  }
  return data;
};
window.muCopy = function (text, label) {
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(text).then(() => window.muToast(label || 'Copied!'));
  } else {
    const t = document.createElement('textarea');
    t.value = text;
    document.body.appendChild(t);
    t.select();
    document.execCommand('copy');
    t.remove();
    window.muToast(label || 'Copied!');
  }
};
(function () {
  const btn = document.getElementById('muMenuBtn');
  const side = document.getElementById('muSidebar');
  const bd = document.getElementById('muBackdrop');
  if (!btn || !side || !bd) return;
  const toggle = (open) => {
    side.classList.toggle('is-open', open);
    bd.classList.toggle('is-open', open);
  };
  btn.addEventListener('click', () => toggle(!side.classList.contains('is-open')));
  bd.addEventListener('click', () => toggle(false));
})();
</script>
<?php if ($extraJs !== ''): ?>
<script><?php echo $extraJs; ?></script>
<?php endif; ?>
</body>
</html>
    <?php
}

function mu_status_badge(string $status): string
{
    $s = strtolower(trim($status));
    return match ($s) {
        'paid', 'active', 'connected', 'delivered' => '<span class="mu-badge mu-badge-ok">' . e($s) . '</span>',
        'pending'                                  => '<span class="mu-badge mu-badge-warn">' . e($s) . '</span>',
        'expired', 'cancelled', 'revoked', 'disconnected', 'none' => '<span class="mu-badge mu-badge-muted">' . e($s) . '</span>',
        'failed', 'error', 'suspended'             => '<span class="mu-badge mu-badge-err">' . e($s) . '</span>',
        default                                    => '<span class="mu-badge mu-badge-muted">' . e($s) . '</span>',
    };
}
