<?php
declare(strict_types=1);

/**
 * MINORUPI — Public Landing Page (Merged into minorupi/public/index.php)
 * Auth-aware: logged-in visitors see "Dashboard"; logged-out see Google Sign-In.
 */
require_once __DIR__ . "/../app/bootstrap.php";
mu_send_security_headers(false);

$muUser = mu_current_user();
$isSignedIn = $muUser !== null;
$primaryCtaUrl = $isSignedIn ? "/dashboard/" : "/auth/login";
$primaryCtaLabel = $isSignedIn ? "Dashboard" : "Sign up free";
$heroCtaLabel = $isSignedIn ? "Open Dashboard" : "Start free";
$telegramUrl = (string)mu_config("telegram_url", "https://t.me/minorupi");

$config = [
    'brand'            => 'MINORUPI',
    'domain'           => 'minorupi.shop',
    'site_url'         => 'https://minorupi.shop',
    'tagline'          => 'Accept UPI payments and sell digital products from one simple link.',
    'hero_description' => 'MINORUPI is a lightweight UPI payment gateway and digital storefront built for creators and growing businesses. Create a payment link, launch a clean store, and track every order in one place — free to start, no documents.',
    'telegram_url'     => $telegramUrl,
    'signup_url'       => $primaryCtaUrl,
    'login_url'        => $isSignedIn ? '/dashboard/' : '/auth/login',
    'portal_url'       => '/docs',
    'referral_percent' => 25,

    'prices' => [
        'monthly_plan'      => 0,
        'monthly_label'     => '₹0',
        'demo_order_amount' => '1,499.00',
        'demo_received'     => '1,499',
        'demo_order_id'     => 'MU-89291',
    ],

    // Hero verification ticks (4 concise items)
    'hero_ticks' => [
        '₹0 a month',
        'No documents',
        'Every UPI app',
        'Built for businesses',
    ],

    // Demo marquee entries (clearly labelled "Demo payments")
    'demo_payments' => [
        ['name' => 'Priya S.',       'amount' => '₹899'],
        ['name' => 'Verma Traders',  'amount' => '₹2,499'],
        ['name' => 'Ananya R.',      'amount' => '₹349'],
        ['name' => 'Karan Digital',  'amount' => '₹1,499'],
        ['name' => 'Studio Bloom',   'amount' => '₹699'],
        ['name' => 'Rohan K.',       'amount' => '₹499'],
        ['name' => 'Meera Notes',    'amount' => '₹249'],
        ['name' => 'PixelCraft Co.', 'amount' => '₹1,299'],
    ],

    // Supported UPI applications (3x2 grid)
    'upi_apps' => [
        ['name' => 'Google Pay', 'short' => 'GPay',    'key' => 'gpay'],
        ['name' => 'PhonePe',    'short' => 'PhonePe', 'key' => 'phonepe'],
        ['name' => 'Paytm',      'short' => 'Paytm',   'key' => 'paytm'],
        ['name' => 'BHIM',       'short' => 'BHIM',    'key' => 'bhim'],
        ['name' => 'Amazon Pay', 'short' => 'Amazon',  'key' => 'amazon'],
        ['name' => 'CRED',       'short' => 'CRED',    'key' => 'cred'],
    ],

    // Feature cards (in exact reference order)
    'features' => [
        [
            'title' => 'Instant UPI settlements',
            'desc'  => 'Move collected payments quickly without waiting through long T+2 settlement cycles. Track balances and request withdrawals from your wallet anytime.',
            'style' => 'blue',
            'icon'  => 'bolt',
            'art'   => 'wallet',
        ],
        [
            'title' => 'Beautiful checkout',
            'desc'  => 'Choose from clean, mobile-first payment page themes that match your brand identity — included on the free starter plan.',
            'style' => 'light',
            'icon'  => 'palette',
            'art'   => 'none',
        ],
        [
            'title' => 'Built-in storefront',
            'desc'  => 'Open a digital store on your own minorupi.shop link with layouts tailored for Boutique collections or Market catalogs.',
            'style' => 'light',
            'icon'  => 'store',
            'art'   => 'none',
        ],
        [
            'title' => 'Developer-friendly API',
            'desc'  => 'Create orders, verify payment status, and receive webhook alerts straight inside your website or app.',
            'style' => 'blue',
            'icon'  => 'code',
            'art'   => 'code',
            'code'  => "POST /api/create-order\n{\n  \"amount\": 499,\n  \"order_id\": \"MU-1042\",\n  \"currency\": \"INR\"\n}",
        ],
        [
            'title' => 'Secure and reliable',
            'desc'  => 'Protected UPI order verification, automated duplicate-reference checks, and encrypted webhook signatures keep every order accountable.',
            'style' => 'light',
            'icon'  => 'shield',
            'art'   => 'none',
        ],
        [
            'title' => 'Payment links',
            'desc'  => 'Generate a shareable checkout link in seconds and send it directly on WhatsApp, Telegram, email, or Instagram.',
            'style' => 'light',
            'icon'  => 'link',
            'art'   => 'none',
        ],
    ],

    // Digital products showcase (tap any card to preview)
    'products' => [
        [
            'id'       => 'business-kit',
            'name'     => 'Business Kit',
            'price'    => '₹349',
            'category' => 'Workspace Template',
            'format'   => 'PDF + Workspace Link · Instant access',
            'ring'     => '#2d7ff9',
            'accent'   => '#4da3ff',
            'art'      => 'kit',
            'desc'     => 'Ready-to-use client tracker, proposal deck, expense sheet, and project roadmap bundle for solo founders and freelancers.',
        ],
        [
            'id'       => 'invoice-maker',
            'name'     => 'Invoice Maker Pro',
            'price'    => '₹1,499',
            'category' => 'Business Tool',
            'format'   => 'Web Template + Excel · Instant download',
            'ring'     => '#ffb524',
            'accent'   => '#ffb524',
            'art'      => 'invoice',
            'desc'     => 'GST-ready invoice builder with automatic totals, payment QR placement, customer history log, and printable PDF layout.',
        ],
        [
            'id'       => 'photo-presets',
            'name'     => 'Photo Presets',
            'price'    => '₹249',
            'category' => 'Creative Pack',
            'format'   => '24 DNG & XMP files · Mobile + Desktop',
            'ring'     => '#9b6bff',
            'accent'   => '#b491ff',
            'art'      => 'presets',
            'desc'     => 'Balanced film, street, and studio color grading presets crafted for crisp skin tones and quick one-tap mobile editing.',
        ],
        [
            'id'       => 'ebook-pack',
            'name'     => 'Creator Guide Pack',
            'price'    => '₹199',
            'category' => 'eBook Bundle',
            'format'   => '3 eBooks (PDF + ePub) · 140 pages',
            'ring'     => '#12a86b',
            'accent'   => '#2bd18e',
            'art'      => 'ebook',
            'desc'     => 'Practical playbooks covering digital product pricing, landing page structure, and audience launches from scratch.',
        ],
        [
            'id'       => 'ui-kit',
            'name'     => 'UI Component Kit',
            'price'    => '₹799',
            'category' => 'Design System',
            'format'   => 'HTML/CSS + SVG Icons · Commercial use',
            'ring'     => '#1cc5dc',
            'accent'   => '#4be1f2',
            'art'      => 'uikit',
            'desc'     => 'Lightweight responsive cards, checkout modals, forms, and navigation patterns ready to drop into landing pages.',
        ],
        [
            'id'       => 'finance-hub',
            'name'     => 'Finance Planner',
            'price'    => '₹499',
            'category' => 'Spreadsheet Pack',
            'format'   => 'Sheets + CSV · Lifetime updates',
            'ring'     => '#ff6b6b',
            'accent'   => '#ff8c8c',
            'art'      => 'finance',
            'desc'     => 'Monthly cashflow sheet, payout reconciliation tracker, and quarterly tax estimator built for small digital sellers.',
        ],
    ],

    // Sticky 3D dashboard cards (exact order & captions)
    'dashboard_slides' => [
        [
            'key'     => 'analytics',
            'caption' => 'Dashboard analytics',
            'label'   => 'Dashboard analytics',
        ],
        [
            'key'     => 'zenith',
            'caption' => 'Checkout Zenith',
            'label'   => 'Checkout · Zenith',
        ],
        [
            'key'     => 'prism',
            'caption' => 'Checkout Prism',
            'label'   => 'Checkout · Prism',
        ],
        [
            'key'     => 'boutique',
            'caption' => 'Store Boutique',
            'label'   => 'Store · Boutique',
        ],
        [
            'key'     => 'market',
            'caption' => 'Store Market',
            'label'   => 'Store · Market',
        ],
        [
            'key'     => 'developer',
            'caption' => 'Developer portal',
            'label'   => 'Developer portal',
        ],
    ],

    // Vertical timeline steps
    'steps' => [
        [
            'num'   => 1,
            'title' => 'Sign up free',
            'desc'  => 'Create your account in seconds with no documents required to start.',
        ],
        [
            'num'   => 2,
            'title' => 'Create a link or store',
            'desc'  => 'Set up a quick payment link or list a digital product with instant delivery.',
        ],
        [
            'num'   => 3,
            'title' => 'Share it anywhere',
            'desc'  => 'Drop your link on WhatsApp, Telegram, Instagram, or embed it on your site.',
        ],
        [
            'num'   => 4,
            'title' => 'Get paid and withdraw',
            'desc'  => 'Track confirmed UPI payments in your dashboard and withdraw whenever needed.',
        ],
    ],

    // Set to true ONLY after replacing 'stats' below with real verified numbers
    'show_stats' => false,

    // Placeholder stats — hidden while show_stats is false
    'stats' => [
        [
            'prefix' => '₹',
            'target' => 1,
            'decimals' => 0,
            'suffix' => ' Lakh+',
            'label'  => 'Processed monthly', // replace with real numbers
        ],
        [
            'prefix' => '',
            'target' => 1000,
            'decimals' => 0,
            'suffix' => '+',
            'label'  => 'Active businesses', // replace with real numbers
        ],
        [
            'prefix' => '',
            'target' => 99.9,
            'decimals' => 1,
            'suffix' => '%',
            'label'  => 'Uptime target', // replace with real numbers
        ],
        [
            'prefix' => '',
            'target' => 25,
            'decimals' => 0,
            'suffix' => '%',
            'label'  => 'Referral cashback', // synced with referral_percent
        ],
    ],

    // 6 original guides
    'guides' => [
        [
            'category' => 'MINORUPI Gateway',
            'title'    => 'MINORUPI Gateway: The Basics',
            'body'     => 'MINORUPI brings together a UPI payment gateway and a digital product storefront inside one clean dashboard. Rather than stitching separate checkout forms, file-delivery tools, and order trackers together, you create one link, share it with buyers, and follow every payment from request to payout in a single place.',
        ],
        [
            'category' => 'UPI Flow',
            'title'    => 'How MINORUPI Handles UPI Payments',
            'body'     => 'Every checkout page supports popular Indian UPI apps including Google Pay, PhonePe, Paytm, BHIM, Amazon Pay, and CRED. Your customer pays with whichever app is already on their phone, while MINORUPI tracks order references and marks verified orders automatically so you spend less time checking screenshots.',
        ],
        [
            'category' => 'Digital Products',
            'title'    => 'Selling Digital Products from One Link',
            'body'     => 'Whether you sell eBooks, study notes, design templates, or utility spreadsheets, MINORUPI lets you attach digital items to clean checkout pages. Pick a storefront theme such as Boutique or Market, share the URL in your bio or messages, and manage buyer access right from your dashboard.',
        ],
        [
            'category' => 'Getting Started',
            'title'    => 'Getting Started with MINORUPI',
            'body'     => 'Onboarding is designed to stay simple. Register your account, add your basic payout details, and generate your first payment link or product page without waiting days for heavy paperwork. You can explore checkout layouts and test sample flows before sharing your link publicly.',
        ],
        [
            'category' => 'API Integration',
            'title'    => 'Integrating the MINORUPI API',
            'body'     => 'If you run your own website or web app, the MINORUPI API offers clean REST endpoints to create an order, poll status, and listen for webhook events after payment confirmation. Clear request examples for cURL, PHP, HTML, and Node.js help developers ship a working integration quickly.',
        ],
        [
            'category' => 'Free Plan',
            'title'    => 'MINORUPI Free Plan, Explained',
            'body'     => 'The ₹0/month starter plan gives new sellers access to payment links, major UPI apps, and standard checkout themes with no forced trial countdown. Start collecting orders at your own pace and upgrade only when your business needs expanded features or higher limits.',
        ],
    ],

    // 10 original FAQ items (accordion, one open at a time)
    'faqs' => [
        [
            'q' => 'What is MINORUPI?',
            'a' => 'MINORUPI is a lightweight UPI payment gateway and digital storefront platform that lets creators, freelancers, and small businesses accept UPI payments and sell downloadable products from one dashboard.',
        ],
        [
            'q' => 'Is MINORUPI really free to start?',
            'a' => 'Yes. The starter plan costs ₹0 per month with no mandatory setup fee, so you can build payment links and preview your storefront before deciding on any future add-ons.',
        ],
        [
            'q' => 'Which UPI apps work with MINORUPI links?',
            'a' => 'Buyers can pay using Google Pay, PhonePe, Paytm, BHIM, Amazon Pay, CRED, or any standard UPI-enabled mobile banking app already installed on their phone.',
        ],
        [
            'q' => 'Do I need documents just to try MINORUPI?',
            'a' => 'You can sign up and explore the dashboard, payment link creator, and storefront themes without heavy onboarding paperwork. Certain payout or higher-volume tiers may ask for standard verification details.',
        ],
        [
            'q' => 'Does MINORUPI offer a Developer Portal and API?',
            'a' => 'Yes. Developers can generate API keys, create payment orders via POST /api/create-order, verify order status server-side, and connect webhooks to automate digital delivery or order updates.',
        ],
        [
            'q' => 'Can I sell eBooks, templates, or software?',
            'a' => 'Absolutely. Add your product title, price, preview artwork, and delivery link inside the dashboard to publish a clean mobile-ready product page immediately.',
        ],
        [
            'q' => 'How do payment links work on WhatsApp or Telegram?',
            'a' => 'Every link generated in MINORUPI is a short HTTPS URL. Paste it into a WhatsApp chat, Telegram channel, Instagram bio, or email and buyers land straight on your branded checkout screen.',
        ],
        [
            'q' => 'How does the referral cashback work?',
            'a' => 'Share your personal referral link from the dashboard. When a referred business activates and processes qualifying activity, you earn cashback up to the rate shown in your account configuration with no cap on referrals.',
        ],
        [
            'q' => 'How do I keep transactions safe on my website?',
            'a' => 'Always create orders and check payment statuses from your server using your private API key, validate webhook signatures before unlocking digital files, and never expose secret keys in browser JavaScript.',
        ],
        [
            'q' => 'How can I contact MINORUPI support?',
            'a' => 'Tap any "Talk to us on Telegram" button on this page to reach the support channel directly for onboarding questions, API help, or feedback.',
        ],
    ],

    // Keyword chips below FAQ
    'keywords' => [
        'MINORUPI integration',
        'MINORUPI free gateway',
        'MINORUPI login',
        'MINORUPI payment link',
        'MINORUPI API',
        'MINORUPI wallet',
        'UPI payment gateway India',
        'Free UPI gateway for website',
        'MINORUPI sign up',
        'Accept UPI payments online',
    ],

    // Footer link columns
    'footer_links' => [
        'Product' => [
            ['label' => 'Features',         'href' => '#features'],
            ['label' => 'Digital products', 'href' => '#products'],
            ['label' => 'How it works',     'href' => '#how-it-works'],
        ],
        'Developers' => [
            ['label' => 'Developer Docs',   'href' => '/docs'],
            ['label' => 'API Guides',       'href' => '#guides'],
            ['label' => 'Support',          'href' => 'https://t.me/minorupi'],
            ['label' => 'FAQ',              'href' => '#faq'],
        ],
        'Company' => [
            ['label' => 'Telegram',           'href' => 'https://t.me/minorupi'],
            ['label' => $isSignedIn ? 'Dashboard' : 'Login', 'href' => $isSignedIn ? '/dashboard/' : '/auth/login'],
            ['label' => 'Privacy Policy',     'href' => '#privacy', 'modal' => 'privacy'],
            ['label' => 'Terms & Conditions', 'href' => '#terms',   'modal' => 'terms'],
        ],
    ],
];

// Keep referral stat synchronized with config referral_percent
$config['stats'][3]['target'] = (int)$config['referral_percent'];

/**
 * PHP 7.4+ safe HTML escaper
 */
if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Render clean inline SVG logo mark
 */
function render_logo_mark($size = 38, $uid = 'main')
{
    $s = (int)$size;
    $gid = 'muLogoBg_' . preg_replace('/[^a-zA-Z0-9_]/', '', (string)$uid);
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
        . '<defs><linearGradient id="' . $gid . '" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">'
        . '<stop offset="0%" stop-color="#3b5bff"/><stop offset="100%" stop-color="#172f9e"/>'
        . '</linearGradient></defs>'
        . '<rect width="40" height="40" rx="12" fill="url(#' . $gid . ')"/>'
        . '<rect x="1" y="1" width="38" height="38" rx="11" stroke="rgba(255,255,255,0.28)" stroke-width="1"/>'
        . '<path d="M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z" fill="#FFFFFF"/>'
        . '<path d="M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z" fill="#FFB524"/>'
        . '</svg>';
}

/**
 * Render inline SVG QR pattern (decorative demo code)
 */
function render_demo_qr($size = 132)
{
    $modules = [
        [1,1,1,1,1,1,1,0,1,0,1,0,0,0,1,1,1,1,1,1,1],
        [1,0,0,0,0,0,1,0,0,1,1,1,0,0,1,0,0,0,0,0,1],
        [1,0,1,1,1,0,1,0,1,1,0,1,1,0,1,0,1,1,1,0,1],
        [1,0,1,1,1,0,1,0,0,0,1,0,1,0,1,0,1,1,1,0,1],
        [1,0,1,1,1,0,1,0,1,0,0,1,0,0,1,0,1,1,1,0,1],
        [1,0,0,0,0,0,1,0,1,1,0,1,1,0,1,0,0,0,0,0,1],
        [1,1,1,1,1,1,1,0,1,0,1,0,1,0,1,1,1,1,1,1,1],
        [0,0,0,0,0,0,0,0,0,1,0,1,0,0,0,0,0,0,0,0,0],
        [1,0,1,1,0,1,1,1,1,0,1,1,1,0,1,1,0,1,0,1,1],
        [0,1,0,0,1,0,0,1,0,1,0,0,1,1,0,0,1,0,1,0,0],
        [1,1,0,1,1,0,1,0,1,1,1,0,0,1,1,0,1,1,0,1,1],
        [0,0,1,0,0,1,0,1,0,0,1,1,1,0,0,1,0,0,1,1,0],
        [1,0,1,1,0,1,1,0,1,1,0,0,1,1,1,0,1,1,0,0,1],
        [0,0,0,0,0,0,0,0,1,0,1,1,0,0,1,0,0,1,1,0,1],
        [1,1,1,1,1,1,1,0,0,1,0,1,1,1,0,1,1,0,1,1,0],
        [1,0,0,0,0,0,1,0,1,1,1,0,0,1,1,0,0,1,0,0,1],
        [1,0,1,1,1,0,1,0,0,0,1,1,1,0,1,1,1,0,1,1,1],
        [1,0,1,1,1,0,1,0,1,1,0,1,0,1,0,0,1,1,0,0,0],
        [1,0,1,1,1,0,1,0,1,0,1,0,1,1,1,1,0,0,1,1,1],
        [1,0,0,0,0,0,1,0,0,1,1,1,0,0,1,0,1,1,0,1,0],
        [1,1,1,1,1,1,1,0,1,0,0,1,1,0,1,1,0,1,1,0,1],
    ];
    $s = (int)$size;
    $svg = '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 21 21" shape-rendering="crispEdges" xmlns="http://www.w3.org/2000/svg" aria-label="Demo UPI QR code">';
    $svg .= '<rect width="21" height="21" fill="#ffffff"/>';
    foreach ($modules as $y => $row) {
        foreach ($row as $x => $bit) {
            if ($bit === 1) {
                $svg .= '<rect x="' . $x . '" y="' . $y . '" width="1" height="1" fill="#0b1330"/>';
            }
        }
    }
    $svg .= '</svg>';
    return $svg;
}

/**
 * Render clean product SVG illustration inside coloured rings
 */
function render_product_art($key)
{
    switch ($key) {
        case 'kit':
            return '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect x="26" y="42" width="66" height="44" rx="8" transform="rotate(-10 26 42)" fill="#1d4ed8"/>'
                . '<rect x="22" y="34" width="66" height="44" rx="8" transform="rotate(-4 22 34)" fill="#dbeafe" stroke="#93c5fd" stroke-width="1.5"/>'
                . '<rect x="30" y="43" width="22" height="16" rx="4" transform="rotate(-4 30 43)" fill="#2563eb"/>'
                . '<rect x="57" y="42" width="23" height="5" rx="2.5" transform="rotate(-4 57 42)" fill="#60a5fa"/>'
                . '<rect x="57" y="51" width="18" height="4" rx="2" transform="rotate(-4 57 51)" fill="#93c5fd"/>'
                . '<path d="M34 68L45 62L55 66L70 57L79 62" stroke="#1f4fe0" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
                . '<circle cx="84" cy="70" r="14" fill="#0f256b" stroke="#60a5fa" stroke-width="2"/>'
                . '<path d="M78 70.5L82.2 74.5L90.5 65.5" stroke="#ffb524" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>';
        case 'invoice':
            return '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect x="20" y="28" width="66" height="62" rx="10" fill="#eef2ff" stroke="#c7d2fe" stroke-width="2"/>'
                . '<rect x="20" y="28" width="66" height="14" rx="10" fill="#1f4fe0"/>'
                . '<circle cx="29" cy="35" r="2.2" fill="#ffb524"/><circle cx="36" cy="35" r="2.2" fill="#ffffff" opacity="0.7"/>'
                . '<rect x="28" y="49" width="28" height="6" rx="3" fill="#1e293b" opacity="0.75"/>'
                . '<rect x="28" y="60" width="48" height="5" rx="2.5" fill="#94a3b8" opacity="0.55"/>'
                . '<rect x="28" y="69" width="40" height="5" rx="2.5" fill="#94a3b8" opacity="0.45"/>'
                . '<rect x="28" y="78" width="22" height="5" rx="2.5" fill="#12a86b"/>'
                . '<circle cx="84" cy="68" r="19" fill="url(#goldCoinGrad)" stroke="#ffe08a" stroke-width="2"/>'
                . '<text x="84" y="75" text-anchor="middle" font-family="Figtree,sans-serif" font-weight="800" font-size="20" fill="#7c4700">₹</text>'
                . '</svg>';
        case 'presets':
            return '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect x="26" y="42" width="16" height="46" rx="8" transform="rotate(-32 26 42)" fill="#ef4444"/>'
                . '<rect x="38" y="34" width="16" height="50" rx="8" transform="rotate(-16 38 34)" fill="#ffb524"/>'
                . '<rect x="52" y="30" width="16" height="52" rx="8" fill="#12a86b"/>'
                . '<rect x="65" y="32" width="16" height="50" rx="8" transform="rotate(14 65 32)" fill="#3b82f6"/>'
                . '<rect x="48" y="54" width="44" height="32" rx="8" fill="#111834" stroke="#a78bfa" stroke-width="2"/>'
                . '<circle cx="70" cy="70" r="9" fill="#2e1065" stroke="#c4b5fd" stroke-width="2"/>'
                . '<circle cx="70" cy="70" r="3.5" fill="#ffb524"/>'
                . '</svg>';
        case 'ebook':
            return '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect x="30" y="25" width="52" height="68" rx="9" transform="rotate(-7 30 25)" fill="#065f46"/>'
                . '<rect x="38" y="27" width="50" height="66" rx="9" fill="#12a86b" stroke="#6ee7b7" stroke-width="2"/>'
                . '<path d="M50 27H58V48L54 44L50 48V27Z" fill="#ffb524"/>'
                . '<rect x="48" y="56" width="30" height="5" rx="2.5" fill="#ffffff"/>'
                . '<rect x="48" y="65" width="22" height="4" rx="2" fill="#d1fae5"/>'
                . '<rect x="48" y="73" width="26" height="4" rx="2" fill="#d1fae5"/>'
                . '</svg>';
        case 'uikit':
            return '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect x="24" y="28" width="42" height="30" rx="8" fill="#0e7490" stroke="#67e8f9" stroke-width="1.8"/>'
                . '<rect x="31" y="36" width="20" height="5" rx="2.5" fill="#cffafe"/>'
                . '<rect x="31" y="45" width="28" height="6" rx="3" fill="#ffb524"/>'
                . '<rect x="52" y="50" width="44" height="40" rx="9" fill="#ecfeff" stroke="#22d3ee" stroke-width="2"/>'
                . '<rect x="60" y="59" width="28" height="5" rx="2.5" fill="#0891b2"/>'
                . '<rect x="60" y="68" width="20" height="5" rx="2.5" fill="#94a3b8"/>'
                . '<rect x="60" y="77" width="14" height="7" rx="3.5" fill="#12a86b"/>'
                . '<circle cx="35" cy="76" r="11" fill="#1f4fe0" stroke="#7dd3fc" stroke-width="2"/>'
                . '<path d="M31 76H39M35 72V80" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>'
                . '</svg>';
        case 'finance':
        default:
            return '<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect x="24" y="30" width="72" height="58" rx="11" fill="#1f2937" stroke="#fb7185" stroke-width="2"/>'
                . '<rect x="34" y="61" width="9" height="17" rx="3" fill="#fda4af"/>'
                . '<rect x="48" y="52" width="9" height="26" rx="3" fill="#fb7185"/>'
                . '<rect x="62" y="45" width="9" height="33" rx="3" fill="#ffb524"/>'
                . '<rect x="76" y="39" width="9" height="39" rx="3" fill="#12a86b"/>'
                . '<path d="M34 55L52 44L66 47L82 36" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>';
    }
}

/**
 * Render UPI tile emblem (text-based geometric icons — zero external images)
 */
function render_upi_badge($key)
{
    switch ($key) {
        case 'gpay':
            return '<span class="upi-mark upi-mark-light"><span class="g-glyph">G</span><span class="g-sub">Pay</span></span>';
        case 'phonepe':
            return '<span class="upi-mark upi-mark-purple">पे</span>';
        case 'paytm':
            return '<span class="upi-mark upi-mark-light upi-mark-row"><span class="pt-dark">Pay</span><span class="pt-cyan">tm</span></span>';
        case 'bhim':
            return '<span class="upi-mark upi-mark-light"><span class="bh-txt">BHIM</span><span class="bh-upi">UPI▸</span></span>';
        case 'amazon':
            return '<span class="upi-mark upi-mark-dark"><span class="amz-txt">amazon</span><span class="amz-pay">pay</span></span>';
        case 'cred':
        default:
            return '<span class="upi-mark upi-mark-cred"><span class="cred-hex"></span><span class="cred-txt">CRED</span></span>';
    }
}

$brandName   = e($config['brand']);
$referralPct = (int)$config['referral_percent'];
$pageTitle   = $config['brand'] . ' — Accept UPI Payments & Sell Digital Products';
$pageDesc    = $config['tagline'] . ' Create payment links, launch a storefront, and integrate UPI payments free to start.';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?php echo e($pageTitle); ?></title>
<meta name="description" content="<?php echo e($pageDesc); ?>">
<link rel="canonical" href="<?php echo e($config['site_url']); ?>">

<!-- Open Graph / Social -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?php echo $brandName; ?>">
<meta property="og:title" content="<?php echo e($pageTitle); ?>">
<meta property="og:description" content="<?php echo e($pageDesc); ?>">
<meta property="og:url" content="<?php echo e($config['site_url']); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo e($pageTitle); ?>">
<meta name="twitter:description" content="<?php echo e($pageDesc); ?>">
<meta name="theme-color" content="#1b1f6b">

<!-- Inline SVG Favicon -->
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='12' fill='%231f4fe0'/%3E%3Cpath d='M9.5 28V12.5H14L20 21.2L26 12.5H30.5V28H26.2V19.6L20.9 27H19.1L13.8 19.6V28H9.5Z' fill='%23fff'/%3E%3Cpath d='M22.2 6.5L17.4 14H20.8L19.1 19.5L24.5 11.7H21L22.2 6.5Z' fill='%23ffb524'/%3E%3C/svg%3E">

<!-- Google Fonts (Allowed External Resource) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600;700&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">

<!-- Font Awesome Icons (Allowed External Resource) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

<style>
/* =========================================================
   MINORUPI Design System
   ========================================================= */
:root {
  --hero-a: #1b1f6b;
  --hero-b: #3b33b5;
  --primary: #1f4fe0;
  --primary-deep: #1535a8;
  --navy: #050a1f;
  --navy-card: #0c1430;
  --navy-soft: #111c42;
  --yellow: #ffb524;
  --yellow-deep: #f59e0b;
  --green: #12a86b;
  --green-dark: #0b8a57;
  --light: #f6f7fd;
  --white: #ffffff;
  --ink: #0a1026;
  --muted: #5a6484;
  --border: #e5e9f5;
  --radius-card: 24px;
  --radius-panel: 28px;
  --shadow-blue: 0 18px 45px rgba(24, 52, 160, 0.14);
  --shadow-soft: 0 10px 30px rgba(10, 16, 38, 0.06);
  --font-head: 'Bricolage Grotesque', system-ui, -apple-system, sans-serif;
  --font-body: 'Figtree', system-ui, -apple-system, sans-serif;
  --font-serif: 'Instrument Serif', Georgia, serif;
}

*, *::before, *::after {
  box-sizing: border-box;
}

html {
  scroll-behavior: smooth;
  overflow-x: clip;
  background: var(--navy);
}

body {
  margin: 0;
  font-family: var(--font-body);
  font-size: 16px;
  line-height: 1.55;
  color: var(--ink);
  background: var(--light);
  overflow-x: clip;
  -webkit-font-smoothing: antialiased;
}

img, svg {
  display: block;
  max-width: 100%;
}

button, a {
  font-family: inherit;
}

a:focus-visible, button:focus-visible, [tabindex]:focus-visible {
  outline: 3px solid var(--yellow);
  outline-offset: 2px;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.container {
  width: 100%;
  max-width: 1140px;
  margin: 0 auto;
  padding: 0 20px;
}

h1, h2, h3, h4 {
  font-family: var(--font-head);
  margin: 0;
  letter-spacing: -0.025em;
  line-height: 1.08;
}

.serif-mark {
  font-family: var(--font-serif);
  font-style: italic;
  font-weight: 400;
  font-size: 1.16em;
  letter-spacing: -0.01em;
  display: inline-block;
  position: relative;
  z-index: 1;
  padding: 0 3px;
}

.serif-mark::after {
  content: "";
  position: absolute;
  left: -2px;
  right: -2px;
  bottom: 0.06em;
  height: 0.34em;
  border-radius: 6px;
  background: rgba(255, 181, 36, 0.44);
  z-index: -1;
  transform: rotate(-1deg);
}

.is-dark .serif-mark::after {
  background: rgba(255, 181, 36, 0.34);
}

.eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 6px 13px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.09em;
  background: #e9eeff;
  color: var(--primary);
  margin-bottom: 14px;
}

.eyebrow-dark {
  background: rgba(255, 181, 36, 0.14);
  color: var(--yellow);
  border: 1px solid rgba(255, 181, 36, 0.24);
}

.section-title {
  font-size: clamp(1.95rem, 6vw, 3rem);
  font-weight: 800;
  color: var(--ink);
  text-wrap: balance;
}

.is-dark .section-title {
  color: var(--white);
}

.section-sub {
  margin: 14px 0 0;
  font-size: 15.5px;
  color: var(--muted);
  max-width: 580px;
}

.is-dark .section-sub {
  color: rgba(226, 232, 255, 0.72);
}

/* Buttons */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  min-height: 48px;
  padding: 12px 24px;
  border-radius: 999px;
  font-size: 15px;
  font-weight: 700;
  text-decoration: none;
  border: 1.5px solid transparent;
  cursor: pointer;
  transition: transform 0.18s cubic-bezier(.16,1,.3,1), opacity 0.18s ease;
  white-space: nowrap;
}

.btn:hover {
  transform: translateY(-2px);
}

.btn:active {
  transform: scale(0.97);
}

.btn-yellow {
  background: linear-gradient(135deg, #ffc44d 0%, var(--yellow) 100%);
  color: var(--navy);
  box-shadow: 0 10px 26px rgba(255, 181, 36, 0.34);
}

.btn-glass {
  background: rgba(255, 255, 255, 0.08);
  color: var(--white);
  border-color: rgba(255, 255, 255, 0.28);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
}

.btn-glass:hover {
  background: rgba(255, 255, 255, 0.14);
}

/* Scroll Progress Line */
.scroll-progress {
  position: fixed;
  top: 0;
  left: 0;
  height: 3.5px;
  width: 100%;
  z-index: 120;
  background: transparent;
  pointer-events: none;
}

.scroll-progress-bar {
  height: 100%;
  width: 100%;
  background: linear-gradient(90deg, var(--primary) 0%, var(--green) 52%, var(--yellow) 100%);
  transform-origin: left center;
  transform: scaleX(0);
  will-change: transform;
}

/* =========================================================
   1. Floating Glass Navbar
   ========================================================= */
.nav-wrap {
  position: fixed;
  top: 12px;
  left: 0;
  right: 0;
  z-index: 100;
  padding: 0 12px;
  pointer-events: none;
}

.navbar {
  max-width: 1120px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 8px 10px 8px 12px;
  border-radius: 999px;
  background: rgba(22, 30, 98, 0.72);
  border: 1px solid rgba(255, 255, 255, 0.18);
  box-shadow: 0 14px 36px rgba(5, 10, 31, 0.34);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  pointer-events: auto;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  text-decoration: none;
  color: var(--white);
  font-family: var(--font-head);
  font-weight: 800;
  font-size: 16px;
  letter-spacing: -0.02em;
  white-space: nowrap;
  flex-shrink: 0;
}

.nav-links {
  display: none;
  align-items: center;
  gap: 24px;
}

.nav-links a {
  color: rgba(255, 255, 255, 0.86);
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
  transition: opacity 0.15s ease;
  white-space: nowrap;
}

.nav-links a:hover {
  opacity: 0.72;
}

.nav-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.nav-cta {
  min-height: 40px;
  padding: 8px 14px;
  font-size: 13px;
  line-height: 1.05;
  gap: 6px;
}

.menu-toggle {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.16);
  background: rgba(255, 255, 255, 0.08);
  color: var(--white);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 16px;
  transition: transform 0.15s ease;
}

.menu-toggle:active {
  transform: scale(0.94);
}

.mobile-menu {
  max-width: 1120px;
  margin: 10px auto 0;
  padding: 14px;
  border-radius: 22px;
  background: rgba(11, 18, 52, 0.96);
  border: 1px solid rgba(255, 255, 255, 0.14);
  box-shadow: 0 24px 50px rgba(5, 10, 31, 0.5);
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  display: grid;
  gap: 4px;
  pointer-events: auto;
  opacity: 0;
  transform: translateY(-10px) scale(0.98);
  visibility: hidden;
  transition: opacity 0.22s ease, transform 0.24s cubic-bezier(.16,1,.3,1), visibility 0.22s;
}

.mobile-menu.is-open {
  opacity: 1;
  transform: translateY(0) scale(1);
  visibility: visible;
}

.mobile-menu a {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 14px;
  border-radius: 14px;
  color: var(--white);
  text-decoration: none;
  font-weight: 600;
  font-size: 15px;
}

.mobile-menu a:hover {
  background: rgba(255, 255, 255, 0.08);
}

.mobile-menu-footer {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  padding-top: 10px;
  margin-top: 6px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.mobile-menu-footer .btn {
  min-height: 44px;
  padding: 10px 14px;
  font-size: 14px;
}

/* =========================================================
   2. Hero Section
   ========================================================= */
.hero {
  position: relative;
  overflow: clip;
  padding: 98px 0 64px;
  color: var(--white);
  background:
    radial-gradient(640px 520px at 82% 8%, rgba(76, 86, 255, 0.44), transparent 65%),
    radial-gradient(480px 420px at 8% 72%, rgba(255, 181, 36, 0.1), transparent 65%),
    linear-gradient(180deg, var(--hero-b) 0%, var(--hero-a) 52%, #0c123a 84%, var(--navy) 100%);
}

.hero::before {
  content: "";
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.055) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.055) 1px, transparent 1px);
  background-size: 46px 46px;
  mask-image: linear-gradient(180deg, rgba(0,0,0,0.9) 0%, rgba(0,0,0,0.5) 75%, transparent 100%);
  -webkit-mask-image: linear-gradient(180deg, rgba(0,0,0,0.9) 0%, rgba(0,0,0,0.5) 75%, transparent 100%);
  pointer-events: none;
}

.hero-grid {
  position: relative;
  z-index: 2;
  display: grid;
  gap: 46px;
  align-items: center;
}

.hero-title {
  font-size: clamp(2.55rem, 11vw, 4.35rem);
  font-weight: 800;
  line-height: 1.01;
  letter-spacing: -0.035em;
  color: var(--white);
  margin: 0;
}

.hero-title .hl-yellow {
  color: var(--yellow);
}

.hero-desc {
  margin: 22px 0 0;
  font-size: 16px;
  line-height: 1.62;
  color: rgba(232, 236, 255, 0.84);
  max-width: 500px;
}

.hero-ctas {
  margin-top: 28px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 12px;
}

.hero-ticks {
  margin-top: 28px;
  padding: 0;
  list-style: none;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 16px;
  max-width: 420px;
}

.hero-ticks li {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  color: rgba(255, 255, 255, 0.92);
}

.hero-ticks i {
  color: var(--yellow);
  font-size: 12px;
}

/* =========================================================
   3. Hero Visual — 3D Flipping Payment Card + Floating Art
   ========================================================= */
.hero-visual {
  position: relative;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 36px 14px 44px;
}

.pay-stage {
  position: relative;
  width: 282px;
  height: 362px;
  perspective: 1200px;
  animation: floatCard 5.2s ease-in-out infinite;
  cursor: pointer;
}

.pay-card-inner {
  position: relative;
  width: 100%;
  height: 100%;
  transform-style: preserve-3d;
  transform: rotate(-3.5deg) rotateY(0deg);
  transition: transform 0.78s cubic-bezier(.22, .8, .25, 1);
  will-change: transform;
}

.pay-stage.is-success .pay-card-inner {
  transform: rotate(-1.5deg) rotateY(180deg);
}

.pay-face {
  position: absolute;
  inset: 0;
  border-radius: 26px;
  padding: 20px;
  backface-visibility: hidden;
  -webkit-backface-visibility: hidden;
  box-shadow: 0 32px 70px rgba(3, 8, 28, 0.56);
}

/* Front White Card */
.pay-front {
  background: var(--white);
  color: var(--ink);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.pay-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.pay-head-left {
  font-size: 12.5px;
  font-weight: 700;
  color: var(--ink);
}

.pay-head-right {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.demo-tag {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  padding: 3px 7px;
  border-radius: 999px;
  background: #eef2ff;
  color: var(--primary);
}

.live-indicator {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 11px;
  font-weight: 700;
  color: var(--green);
}

.live-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--green);
}

.pay-amount {
  margin-top: 8px;
  font-family: var(--font-head);
  font-size: 36px;
  font-weight: 800;
  letter-spacing: -0.03em;
  color: var(--ink);
  font-variant-numeric: tabular-nums;
  line-height: 1.05;
}

.pay-order-id {
  margin-top: 3px;
  font-size: 12px;
  font-weight: 600;
  color: var(--muted);
}

.qr-frame {
  position: relative;
  margin: 12px auto;
  width: 156px;
  height: 156px;
  padding: 12px;
  border-radius: 18px;
  border: 1.5px solid #e6ebf7;
  background: var(--white);
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.qr-scan-line {
  position: absolute;
  left: 10px;
  right: 10px;
  top: 10px;
  height: 3px;
  border-radius: 99px;
  background: linear-gradient(90deg, transparent, var(--green), transparent);
  box-shadow: 0 0 12px rgba(18, 168, 107, 0.7);
  animation: qrScan 2.6s ease-in-out infinite;
  will-change: transform;
}

.pay-chips {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 6px;
}

.pay-chips span {
  font-size: 11px;
  font-weight: 700;
  padding: 5px 10px;
  border-radius: 999px;
  background: #f1f4ff;
  color: var(--primary);
}

/* Back Green Success Card */
.pay-back {
  background: linear-gradient(155deg, #16bd79 0%, var(--green) 55%, var(--green-dark) 100%);
  color: var(--white);
  transform: rotateY(180deg);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 28px 22px;
}

.pay-back .demo-tag {
  position: absolute;
  top: 16px;
  right: 16px;
  background: rgba(255, 255, 255, 0.2);
  color: var(--white);
}

.tick-circle {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.16);
  border: 2.5px solid rgba(255, 255, 255, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 18px;
}

.tick-svg {
  width: 36px;
  height: 36px;
  opacity: 0;
  transform: scale(0.5);
  transition: transform 0.45s cubic-bezier(.16,1,.3,1) 0.35s, opacity 0.3s ease 0.35s;
}

.pay-stage.is-success .tick-svg {
  opacity: 1;
  transform: scale(1);
}

.pay-back-title {
  font-family: var(--font-head);
  font-size: 24px;
  font-weight: 800;
  line-height: 1.15;
}

.pay-back-amt {
  margin-top: 8px;
  font-size: 16px;
  font-weight: 700;
  opacity: 0.95;
}

.pay-back-sub {
  margin-top: 5px;
  font-size: 13.5px;
  font-weight: 600;
  opacity: 0.85;
}

/* Floating Badges & 3D SVG Props */
.float-badge-settled {
  position: absolute;
  left: -4px;
  top: 52px;
  z-index: 6;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 10px 15px;
  border-radius: 999px;
  background: linear-gradient(135deg, #ffd166, var(--yellow));
  color: var(--navy);
  font-size: 13px;
  font-weight: 800;
  box-shadow: 0 14px 28px rgba(255, 181, 36, 0.32);
  animation: floatSlow 4.5s ease-in-out infinite;
}

.float-chip-received {
  position: absolute;
  right: 0;
  bottom: 24px;
  z-index: 6;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 11px 16px;
  border-radius: 999px;
  background: var(--white);
  color: var(--ink);
  font-size: 13px;
  font-weight: 700;
  box-shadow: 0 16px 34px rgba(5, 10, 31, 0.35);
  animation: floatSlow 5.4s ease-in-out infinite reverse;
}

.float-chip-received strong {
  color: var(--primary);
  font-weight: 800;
  font-variant-numeric: tabular-nums;
}

.prop-coin {
  position: absolute;
  right: -6px;
  top: 0;
  width: 68px;
  height: 68px;
  z-index: 5;
  animation: floatSlow 6s ease-in-out infinite;
  filter: drop-shadow(0 16px 24px rgba(0, 0, 0, 0.4));
}

.prop-bolt {
  position: absolute;
  left: -4px;
  bottom: 0;
  width: 72px;
  height: 78px;
  z-index: 5;
  animation: floatSlow 4.8s ease-in-out infinite 0.5s;
  filter: drop-shadow(0 16px 26px rgba(255, 181, 36, 0.35));
}

.prop-shield {
  position: absolute;
  right: -12px;
  top: 148px;
  width: 60px;
  height: 68px;
  z-index: 5;
  animation: floatSlow 5.6s ease-in-out infinite 0.9s;
  filter: drop-shadow(0 14px 24px rgba(31, 79, 224, 0.45));
}

@keyframes floatCard {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-8px); }
}

@keyframes floatSlow {
  0%, 100% { transform: translateY(0) rotate(0deg); }
  50% { transform: translateY(-10px) rotate(3deg); }
}

@keyframes qrScan {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(130px); }
}

/* =========================================================
   4. Demo Payments Ticker
   ========================================================= */
.ticker {
  background: var(--navy);
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  color: var(--white);
  display: flex;
  align-items: center;
  overflow: hidden;
  height: 50px;
}

.ticker-label {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 0 16px;
  height: 100%;
  background: #0a1230;
  border-right: 1px solid rgba(255, 255, 255, 0.1);
  font-size: 12.5px;
  font-weight: 700;
  white-space: nowrap;
  z-index: 2;
}

.ticker-viewport {
  flex: 1;
  overflow: hidden;
  display: flex;
  mask-image: linear-gradient(90deg, transparent, #000 4%, #000 96%, transparent);
  -webkit-mask-image: linear-gradient(90deg, transparent, #000 4%, #000 96%, transparent);
}

.ticker-track {
  display: flex;
  align-items: center;
  gap: 34px;
  padding-left: 24px;
  white-space: nowrap;
  animation: marquee 26s linear infinite;
  will-change: transform;
}

.ticker-item {
  font-size: 13.5px;
  font-weight: 600;
  color: rgba(255, 255, 255, 0.88);
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.ticker-item strong {
  color: var(--yellow);
  font-weight: 800;
  font-variant-numeric: tabular-nums;
}

@keyframes marquee {
  0% { transform: translateX(0); }
  100% { transform: translateX(-50%); }
}

/* =========================================================
   5. UPI Apps Section
   ========================================================= */
.sec-light {
  background: var(--white);
  padding: 72px 0;
}

.sec-soft {
  background: var(--light);
  padding: 72px 0;
}

.sec-navy {
  background: var(--navy);
  color: var(--white);
  padding: 76px 0;
}

.upi-chips {
  margin-top: 24px;
  display: flex;
  flex-wrap: wrap;
  gap: 9px;
}

.upi-chip {
  padding: 8px 15px;
  border-radius: 999px;
  background: var(--white);
  border: 1.5px solid #e1e6f4;
  color: #21305c;
  font-size: 13.5px;
  font-weight: 700;
}

.upi-panel {
  margin-top: 32px;
  padding: 24px 18px;
  border-radius: var(--radius-panel);
  background:
    radial-gradient(420px 260px at 18% 0%, rgba(114, 152, 255, 0.45), transparent 65%),
    radial-gradient(360px 240px at 90% 100%, rgba(16, 42, 148, 0.7), transparent 65%),
    linear-gradient(155deg, #2d62f0 0%, var(--primary) 55%, #1637b4 100%);
  box-shadow: 0 26px 56px rgba(31, 79, 224, 0.28);
}

.upi-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.upi-tile {
  background: rgba(255, 255, 255, 0.14);
  border: 1px solid rgba(255, 255, 255, 0.24);
  border-radius: 20px;
  padding: 16px 8px 14px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  text-align: center;
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  transition: transform 0.2s cubic-bezier(.16,1,.3,1);
}

.upi-tile:hover {
  transform: translateY(-3px);
}

.upi-tile-name {
  font-size: 11.5px;
  font-weight: 700;
  color: var(--white);
  line-height: 1.15;
}

.upi-mark {
  width: 52px;
  height: 52px;
  border-radius: 15px;
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  font-family: var(--font-head);
  font-weight: 800;
  line-height: 1;
  box-shadow: 0 8px 18px rgba(5, 10, 31, 0.22);
}

.upi-mark-light { background: #ffffff; }
.upi-mark-purple { background: #5f259f; color: #fff; font-size: 26px; }
.upi-mark-dark { background: #0f172a; color: #fff; }
.upi-mark-cred { background: #090b10; color: #fff; border: 1px solid rgba(255,255,255,0.22); }

.g-glyph { font-size: 21px; color: #4285f4; line-height: 0.95; }
.g-sub { font-size: 10px; font-weight: 700; color: #3c4043; }
.upi-mark-row { flex-direction: row; }
.pt-dark { font-size: 11px; color: #002970; display: inline; }
.pt-cyan { font-size: 11px; color: #00baf2; display: inline; }
.bh-txt { font-size: 11px; font-weight: 800; color: #0f4c81; }
.bh-upi { font-size: 9.5px; font-weight: 800; color: #f97316; margin-top: 2px; }
.amz-txt { font-size: 9.5px; font-weight: 700; color: #fff; }
.amz-pay { font-size: 11px; font-weight: 800; color: #ffb524; margin-top: 2px; }
.cred-hex { width: 14px; height: 15px; border: 2px solid #fff; border-radius: 3px 3px 7px 7px; margin-bottom: 3px; }
.cred-txt { font-size: 8.5px; letter-spacing: 0.08em; font-weight: 800; }

/* =========================================================
   6. Features Stacked Cards
   ========================================================= */
.features-grid {
  margin-top: 34px;
  display: grid;
  gap: 18px;
}

.feat-card {
  position: relative;
  border-radius: var(--radius-card);
  padding: 26px 24px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  min-height: 186px;
}

.feat-card--light {
  background: var(--white);
  color: var(--ink);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-soft);
}

.feat-card--blue {
  background: linear-gradient(145deg, #2758e8 0%, var(--primary) 55%, #1637ae 100%);
  color: var(--white);
  box-shadow: 0 22px 44px rgba(31, 79, 224, 0.24);
}

.feat-icon {
  width: 48px;
  height: 48px;
  border-radius: 15px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 19px;
  margin-bottom: 22px;
}

.feat-card--light .feat-icon {
  background: var(--primary);
  color: var(--white);
  box-shadow: 0 10px 22px rgba(31, 79, 224, 0.24);
}

.feat-card--blue .feat-icon {
  background: var(--yellow);
  color: var(--navy);
  box-shadow: 0 10px 22px rgba(255, 181, 36, 0.28);
}

.feat-card h3 {
  font-size: 21px;
  font-weight: 800;
  margin-bottom: 9px;
}

.feat-card p {
  margin: 0;
  font-size: 14.5px;
  line-height: 1.58;
  color: var(--muted);
  max-width: 440px;
}

.feat-card--blue p {
  color: rgba(235, 240, 255, 0.88);
}

.feat-wallet-art {
  margin-top: 8px;
  align-self: flex-end;
  width: 118px;
  height: 92px;
  flex-shrink: 0;
}

.feat-card--wallet {
  padding-bottom: 18px;
}

.feat-card--wallet .feat-wallet-wrap {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.code-box {
  margin-top: 20px;
  border-radius: 16px;
  background: #0a1026;
  border: 1px solid rgba(255, 255, 255, 0.14);
  padding: 15px 16px;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

.code-box pre {
  margin: 0;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 12.5px;
  line-height: 1.55;
  color: #cbd5ff;
  white-space: pre;
}

/* =========================================================
   7. Digital Products Auto-Swipe Carousel
   ========================================================= */
.prod-scroller {
  margin-top: 30px;
  display: flex;
  gap: 16px;
  overflow-x: auto;
  padding: 6px 20px 20px;
  margin-left: -20px;
  margin-right: -20px;
  scroll-snap-type: x mandatory;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: none;
}

.prod-scroller::-webkit-scrollbar {
  display: none;
}

.prod-card {
  flex: 0 0 218px;
  scroll-snap-align: center;
  border-radius: 22px;
  background: #0b122b;
  border: 1px solid rgba(255, 255, 255, 0.1);
  padding: 22px 18px 20px;
  text-align: center;
  color: var(--white);
  cursor: pointer;
  transition: transform 0.22s cubic-bezier(.16,1,.3,1), border-color 0.22s ease;
}

.prod-card:hover {
  transform: translateY(-4px);
  border-color: rgba(255, 255, 255, 0.26);
}

.prod-ring {
  width: 126px;
  height: 126px;
  border-radius: 50%;
  margin: 0 auto 18px;
  padding: 8px;
  border: 3.5px solid var(--ring-color, #2d7ff9);
  background: radial-gradient(circle at center, rgba(255, 255, 255, 0.08) 0%, rgba(11, 18, 43, 0.9) 76%);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 0 24px rgba(31, 79, 224, 0.18);
}

.prod-ring svg {
  width: 100%;
  height: 100%;
}

.prod-name {
  font-family: var(--font-head);
  font-size: 16.5px;
  font-weight: 800;
  color: var(--white);
  line-height: 1.25;
}

.prod-price {
  margin-top: 6px;
  font-size: 15px;
  font-weight: 800;
  color: var(--accent-color, var(--yellow));
  font-variant-numeric: tabular-nums;
}

/* =========================================================
   8. Sticky 3D Dashboard Stack
   ========================================================= */
.dash-section {
  background: var(--navy);
  color: var(--white);
  position: relative;
}

.dash-track {
  position: relative;
  height: 360vh;
}

.dash-sticky {
  position: sticky;
  top: 68px;
  min-height: calc(100vh - 68px);
  display: flex;
  align-items: center;
  padding: 28px 0 36px;
}

.dash-layout {
  width: 100%;
  display: grid;
  gap: 24px;
  align-items: center;
}

.dash-caption {
  margin-top: 18px;
  font-family: var(--font-head);
  font-size: 21px;
  font-weight: 800;
  color: var(--yellow);
  min-height: 28px;
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.dash-pills {
  margin-top: 16px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.dash-dot-btn {
  padding: 6px 12px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.16);
  background: rgba(255, 255, 255, 0.04);
  color: rgba(255, 255, 255, 0.72);
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  transition: transform 0.18s ease, opacity 0.18s ease, background-color 0.18s ease;
}

.dash-dot-btn.is-active {
  background: var(--yellow);
  color: var(--navy);
  border-color: var(--yellow);
}

.dash-stage {
  position: relative;
  width: 100%;
  height: 290px;
  perspective: 1100px;
}

.dash-card {
  position: absolute;
  inset: 0;
  border-radius: 24px;
  padding: 16px;
  background: linear-gradient(155deg, #162458 0%, #0d1638 100%);
  border: 1px solid rgba(255, 255, 255, 0.14);
  box-shadow: 0 28px 60px rgba(0, 0, 0, 0.5);
  display: flex;
  flex-direction: column;
  gap: 12px;
  transform-origin: center bottom;
  will-change: transform, opacity;
  transition: transform 0.12s linear, opacity 0.12s linear;
}

.dash-card-label {
  align-self: flex-start;
  padding: 5px 12px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.12);
  color: var(--white);
  font-size: 11.5px;
  font-weight: 700;
}

/* CSS UI Mockups inside Dashboard Stack */
.mock-shell {
  flex: 1;
  border-radius: 14px;
  overflow: hidden;
  background: #ffffff;
  color: #0f172a;
  display: flex;
  flex-direction: column;
  padding: 12px;
  gap: 10px;
}

.mock-dark {
  background: #0a1026;
  color: #e2e8f0;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.mock-prism {
  background: linear-gradient(135deg, #edf2ff 0%, #dce6ff 100%);
}

.mock-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11px;
  font-weight: 800;
  padding-bottom: 6px;
  border-bottom: 1px solid #e5e9f5;
}

.mock-dark .mock-topbar {
  border-color: rgba(255, 255, 255, 0.12);
}

.mock-kpis {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.mock-kpi {
  background: #f4f6fc;
  border-radius: 9px;
  padding: 7px 8px;
}

.mock-kpi span {
  display: block;
  font-size: 9px;
  color: #64748b;
  font-weight: 600;
}

.mock-kpi strong {
  display: block;
  font-size: 13px;
  color: #0f172a;
  font-family: var(--font-head);
  margin-top: 2px;
}

.mock-chart {
  flex: 1;
  background: #f8faff;
  border-radius: 10px;
  padding: 8px;
  display: flex;
  align-items: flex-end;
}

.mock-checkout-grid {
  flex: 1;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  align-items: center;
}

.mock-qr-box {
  background: #f4f6fc;
  border-radius: 10px;
  padding: 10px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}

.mock-qr-box small {
  font-size: 9px;
  font-weight: 700;
  color: #475569;
}

.mock-pay-btns {
  display: grid;
  gap: 6px;
}

.mock-pay-btns div {
  padding: 7px 9px;
  border-radius: 8px;
  font-size: 10px;
  font-weight: 800;
  background: #eef2ff;
  color: var(--primary);
  display: flex;
  justify-content: space-between;
}

.mock-store-grid {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}

.mock-store-item {
  border-radius: 10px;
  background: #f7f5f2;
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.mock-store-thumb {
  flex: 1;
  min-height: 54px;
  border-radius: 7px;
}

.mock-store-line {
  height: 6px;
  border-radius: 4px;
  background: #cbd5e1;
  width: 78%;
}

.mock-store-price {
  height: 6px;
  border-radius: 4px;
  background: var(--primary);
  width: 42%;
}

.mock-market-grid {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 6px;
}

.mock-dev-cols {
  flex: 1;
  display: grid;
  grid-template-columns: 0.9fr 1.3fr;
  gap: 10px;
}

.mock-dev-box {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  padding: 9px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 10px;
  line-height: 1.5;
  color: #93c5fd;
  overflow: hidden;
}

/* =========================================================
   9. How It Works Timeline
   ========================================================= */
.timeline {
  position: relative;
  margin-top: 38px;
  max-width: 680px;
  padding-left: 60px;
  display: grid;
  gap: 30px;
}

.tl-line-bg,
.tl-line-fill {
  position: absolute;
  left: 20px;
  top: 20px;
  bottom: 24px;
  width: 3px;
  border-radius: 99px;
}

.tl-line-bg {
  background: #dfe5f6;
}

.tl-line-fill {
  background: linear-gradient(180deg, var(--primary) 0%, #3b6aff 100%);
  transform-origin: top center;
  transform: scaleY(0);
  will-change: transform;
}

.tl-step {
  position: relative;
}

.tl-circle {
  position: absolute;
  left: -60px;
  top: 0;
  width: 42px;
  height: 42px;
  border-radius: 50%;
  background: #e9eef9;
  color: #7c89ab;
  font-family: var(--font-head);
  font-size: 16px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.25s ease, color 0.25s ease, transform 0.25s cubic-bezier(.16,1,.3,1);
}

.tl-step.is-active .tl-circle {
  background: var(--primary);
  color: var(--white);
  transform: scale(1.06);
  box-shadow: 0 8px 20px rgba(31, 79, 224, 0.3);
}

.tl-step h3 {
  font-size: 19px;
  font-weight: 800;
  color: var(--ink);
  margin-bottom: 5px;
}

.tl-step p {
  margin: 0;
  font-size: 15px;
  color: var(--muted);
}

/* =========================================================
   10. Stats Band
   ========================================================= */
.stats-band {
  position: relative;
  overflow: hidden;
  padding: 58px 0 46px;
  color: var(--white);
  background:
    radial-gradient(circle at 82% 20%, rgba(120, 154, 255, 0.32), transparent 52%),
    linear-gradient(155deg, #2556ea 0%, var(--primary) 55%, #1637b2 100%);
}

.stats-band::before,
.stats-band::after {
  content: "";
  position: absolute;
  border-radius: 50%;
  border: 2px dotted rgba(255, 255, 255, 0.18);
  pointer-events: none;
}

.stats-band::before {
  width: 340px;
  height: 340px;
  top: -120px;
  right: -90px;
}

.stats-band::after {
  width: 240px;
  height: 240px;
  bottom: -95px;
  left: -70px;
}

.stats-grid {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 28px 20px;
}

.stat-val {
  font-family: var(--font-head);
  font-size: clamp(2rem, 8.5vw, 3.1rem);
  font-weight: 800;
  line-height: 1.04;
  letter-spacing: -0.03em;
  font-variant-numeric: tabular-nums;
}

.stat-label {
  margin-top: 6px;
  font-size: 13.5px;
  font-weight: 600;
  color: rgba(232, 238, 255, 0.85);
}

.stats-note {
  position: relative;
  z-index: 2;
  margin: 26px 0 0;
  font-size: 12px;
  color: rgba(226, 232, 255, 0.68);
}

/* =========================================================
   11. Referral Section
   ========================================================= */
.referral-grid {
  display: grid;
  gap: 28px;
  align-items: center;
}

.ref-card {
  position: relative;
  border-radius: 26px;
  padding: 28px 22px;
  background: linear-gradient(145deg, #101c4b 0%, #09112f 100%);
  border: 1px solid rgba(255, 255, 255, 0.12);
  box-shadow: 0 24px 50px rgba(0, 0, 0, 0.42);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  overflow: hidden;
}

.ref-pct {
  font-family: var(--font-head);
  font-size: clamp(3rem, 12vw, 4.4rem);
  font-weight: 800;
  line-height: 1;
  color: var(--yellow);
  letter-spacing: -0.04em;
  font-variant-numeric: tabular-nums;
}

.ref-card h3 {
  margin-top: 6px;
  font-size: 20px;
  font-weight: 800;
  color: var(--white);
}

.ref-card p {
  margin: 8px 0 0;
  font-size: 13.5px;
  color: rgba(220, 228, 255, 0.72);
  max-width: 240px;
}

.gift-svg {
  width: 112px;
  height: 112px;
  flex-shrink: 0;
  animation: floatSlow 5.2s ease-in-out infinite;
  filter: drop-shadow(0 16px 24px rgba(0, 0, 0, 0.45));
}

/* =========================================================
   12. Guides Section
   ========================================================= */
.guides-list {
  margin-top: 28px;
  display: grid;
}

.guide-item {
  padding: 28px 0;
  border-bottom: 1px solid var(--border);
}

.guide-item:last-child {
  border-bottom: none;
}

.guide-cat {
  font-size: 12.5px;
  font-weight: 700;
  color: var(--primary);
  margin-bottom: 6px;
}

.guide-item h3 {
  font-size: 21px;
  font-weight: 800;
  color: var(--ink);
  margin-bottom: 10px;
  line-height: 1.2;
}

.guide-item p {
  margin: 0;
  font-size: 15px;
  line-height: 1.65;
  color: #3f4a6b;
}

/* =========================================================
   13. FAQ Accordion
   ========================================================= */
.faq-list {
  margin-top: 30px;
  border-top: 1px solid var(--border);
}

.faq-item {
  border-bottom: 1px solid var(--border);
}

.faq-btn {
  width: 100%;
  background: transparent;
  border: 0;
  padding: 20px 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  text-align: left;
  cursor: pointer;
  color: var(--ink);
  font-family: var(--font-head);
  font-size: 16.5px;
  font-weight: 700;
  line-height: 1.3;
}

.faq-plus {
  flex-shrink: 0;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: #eaf0ff;
  color: var(--primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  transition: transform 0.24s cubic-bezier(.16,1,.3,1), background-color 0.2s ease, color 0.2s ease;
}

.faq-item.is-open .faq-plus {
  transform: rotate(45deg);
  background: var(--primary);
  color: var(--white);
}

.faq-panel {
  display: none;
  padding: 0 0 20px;
  opacity: 0;
  transform: translateY(-4px);
}

.faq-item.is-open .faq-panel {
  display: block;
  opacity: 1;
  transform: translateY(0);
  transition: opacity 0.24s ease, transform 0.24s ease;
}

.faq-panel p {
  margin: 0;
  font-size: 15px;
  line-height: 1.62;
  color: var(--muted);
  max-width: 720px;
}

/* =========================================================
   14. Keyword Chips
   ========================================================= */
.keywords-sec {
  background: var(--white);
  padding: 36px 0 58px;
}

.kw-wrap {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 9px;
}

.kw-chip {
  padding: 8px 14px;
  border-radius: 999px;
  border: 1px solid #e2e7f4;
  background: var(--light);
  color: #4b5675;
  font-size: 12.5px;
  font-weight: 600;
}

/* =========================================================
   15. Final CTA Band
   ========================================================= */
.final-cta {
  position: relative;
  overflow: hidden;
  padding: 78px 0;
  text-align: center;
  color: var(--white);
  background:
    radial-gradient(500px 320px at 50% 0%, rgba(120, 154, 255, 0.35), transparent 70%),
    linear-gradient(160deg, #2758eb 0%, var(--primary) 55%, #122e9c 100%);
}

.final-cta::before {
  content: "";
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,0.06) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,0.06) 1px, transparent 1px);
  background-size: 40px 40px;
  pointer-events: none;
}

.final-cta-inner {
  position: relative;
  z-index: 2;
  max-width: 620px;
  margin: 0 auto;
}

.final-cta h2 {
  font-size: clamp(2rem, 8vw, 3.25rem);
  font-weight: 800;
  color: var(--white);
  text-wrap: balance;
}

.final-cta p {
  margin: 16px auto 0;
  font-size: 16px;
  color: rgba(232, 238, 255, 0.88);
  max-width: 480px;
}

.final-cta-btns {
  margin-top: 28px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

/* =========================================================
   16. Footer
   ========================================================= */
.footer {
  background: var(--navy);
  color: rgba(226, 232, 255, 0.78);
  padding: 58px 0 36px;
}

.footer-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 34px 24px;
}

.footer-brand p {
  margin: 14px 0 0;
  font-size: 14px;
  line-height: 1.6;
  color: rgba(220, 228, 255, 0.68);
  max-width: 260px;
}

.footer h4 {
  font-size: 14.5px;
  font-weight: 800;
  color: var(--white);
  margin-bottom: 14px;
  letter-spacing: 0;
}

.footer ul {
  margin: 0;
  padding: 0;
  list-style: none;
  display: grid;
  gap: 10px;
}

.footer li a,
.footer li button {
  background: none;
  border: 0;
  padding: 0;
  color: rgba(220, 228, 255, 0.72);
  text-decoration: none;
  font-size: 14px;
  cursor: pointer;
  text-align: left;
  transition: opacity 0.15s ease;
}

.footer li a:hover,
.footer li button:hover {
  color: var(--white);
}

.footer-bottom {
  margin-top: 44px;
  padding-top: 24px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 13px;
  color: rgba(220, 228, 255, 0.56);
}

/* =========================================================
   Floating Back-to-Top Button with Yellow Ring
   ========================================================= */
.btt-btn {
  position: fixed;
  right: 18px;
  bottom: 20px;
  z-index: 95;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  border: 0;
  padding: 0;
  background: #0a1230;
  color: var(--white);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 14px 30px rgba(5, 10, 31, 0.44);
  opacity: 0;
  transform: translateY(16px) scale(0.9);
  pointer-events: none;
  transition: opacity 0.24s ease, transform 0.24s cubic-bezier(.16,1,.3,1);
}

.btt-btn.is-visible {
  opacity: 1;
  transform: translateY(0) scale(1);
  pointer-events: auto;
}

.btt-btn svg {
  position: absolute;
  inset: 0;
  width: 52px;
  height: 52px;
  transform: rotate(-90deg);
}

.btt-btn i {
  position: relative;
  z-index: 2;
  font-size: 15px;
}

/* =========================================================
   Modals (Product Preview, Referral Copy, Legal Info)
   ========================================================= */
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 200;
  background: rgba(5, 10, 31, 0.72);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.22s ease, visibility 0.22s ease;
}

.modal-backdrop.is-open {
  opacity: 1;
  visibility: visible;
}

.modal-box {
  position: relative;
  width: 100%;
  max-width: 440px;
  border-radius: 26px;
  background: #0c1430;
  color: var(--white);
  border: 1px solid rgba(255, 255, 255, 0.16);
  padding: 26px 24px 24px;
  box-shadow: 0 30px 70px rgba(0, 0, 0, 0.6);
  transform: translateY(16px) scale(0.97);
  transition: transform 0.24s cubic-bezier(.16,1,.3,1);
}

.modal-backdrop.is-open .modal-box {
  transform: translateY(0) scale(1);
}

.modal-close {
  position: absolute;
  top: 14px;
  right: 14px;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.18);
  background: rgba(255, 255, 255, 0.08);
  color: var(--white);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-art {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  margin: 4px auto 16px;
  padding: 10px;
  border: 3.5px solid var(--yellow);
  background: rgba(255, 255, 255, 0.05);
}

.modal-art svg {
  width: 100%;
  height: 100%;
}

.modal-meta {
  font-size: 12px;
  font-weight: 700;
  color: var(--yellow);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.modal-box h3 {
  margin-top: 6px;
  font-size: 24px;
  color: var(--white);
}

.modal-price {
  margin-top: 6px;
  font-family: var(--font-head);
  font-size: 22px;
  font-weight: 800;
  color: var(--green);
}

.modal-desc {
  margin: 12px 0 0;
  font-size: 14.5px;
  line-height: 1.58;
  color: rgba(226, 232, 255, 0.8);
}

.modal-format {
  margin-top: 12px;
  font-size: 12.5px;
  color: rgba(226, 232, 255, 0.62);
}

.modal-actions {
  margin-top: 22px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.copy-row {
  margin-top: 16px;
  display: flex;
  gap: 8px;
}

.copy-row input {
  flex: 1;
  min-width: 0;
  border-radius: 12px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  background: rgba(255, 255, 255, 0.06);
  color: var(--white);
  padding: 10px 12px;
  font-size: 13px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}

/* Toast */
.toast {
  position: fixed;
  left: 50%;
  bottom: 24px;
  z-index: 260;
  background: var(--green);
  color: var(--white);
  padding: 10px 18px;
  border-radius: 999px;
  font-size: 13.5px;
  font-weight: 700;
  box-shadow: 0 12px 26px rgba(18, 168, 107, 0.4);
  transform: translate(-50%, 16px);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.toast.is-show {
  opacity: 1;
  transform: translate(-50%, 0);
}

/* Scroll Reveal */
.reveal {
  opacity: 0;
  transform: translateY(20px);
  transition: opacity 0.55s ease, transform 0.55s cubic-bezier(.16,1,.3,1);
}

.reveal.is-in {
  opacity: 1;
  transform: translateY(0);
}

/* =========================================================
   Responsive Breakpoints (Tablet & Desktop 2-3 Columns)
   ========================================================= */
@media (min-width: 520px) {
  .feat-card--wallet .feat-wallet-wrap {
    flex-direction: row;
    align-items: flex-end;
  }
  .feat-wallet-art {
    margin-top: 0;
  }
}

@media (min-width: 700px) {
  .hero-ctas, .final-cta-btns {
    flex-direction: row;
    flex-wrap: wrap;
    justify-content: center;
  }
  .hero-ctas {
    justify-content: flex-start;
  }
  .pay-stage {
    width: 310px;
    height: 386px;
  }
  .features-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .guides-list {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 44px;
  }
  .guide-item:nth-last-child(-n+2) {
    border-bottom: none;
  }
  .footer-bottom {
    flex-direction: row;
    justify-content: space-between;
  }
}

@media (min-width: 920px) {
  .nav-links {
    display: flex;
  }
  .menu-toggle {
    display: none;
  }
  .nav-cta {
    padding: 9px 18px;
    font-size: 13.5px;
  }
  .hero {
    padding: 134px 0 88px;
  }
  .hero-grid {
    grid-template-columns: 1.08fr 0.92fr;
    gap: 48px;
  }
  .upi-panel {
    padding: 36px;
  }
  .upi-grid {
    gap: 18px;
  }
  .upi-tile {
    padding: 24px 12px 20px;
  }
  .upi-mark {
    width: 60px;
    height: 60px;
  }
  .dash-layout {
    grid-template-columns: 0.92fr 1.08fr;
    gap: 46px;
  }
  .dash-stage {
    height: 340px;
  }
  .stats-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
    text-align: center;
  }
  .referral-grid {
    grid-template-columns: 1.05fr 0.95fr;
    gap: 42px;
  }
  .guides-list {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    column-gap: 38px;
  }
  .guide-item:nth-last-child(-n+3) {
    border-bottom: none;
  }
  .footer-grid {
    grid-template-columns: 1.4fr 1fr 1fr 1fr;
  }
  .prod-scroller {
    margin-left: 0;
    margin-right: 0;
    padding-left: 4px;
    padding-right: 4px;
  }
}

/* Accessibility: Reduced Motion */
@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto; }
  *, *::before, *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
  .reveal {
    opacity: 1;
    transform: none;
  }
}
</style>
</head>
<body>

<!-- Shared SVG Gradients -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <linearGradient id="goldCoinGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#ffe794"/>
      <stop offset="50%" stop-color="#ffb524"/>
      <stop offset="100%" stop-color="#d97706"/>
    </linearGradient>
    <linearGradient id="boltGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#fff0a6"/>
      <stop offset="45%" stop-color="#ffc33b"/>
      <stop offset="100%" stop-color="#f59e0b"/>
    </linearGradient>
    <linearGradient id="shieldGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#60a5fa"/>
      <stop offset="55%" stop-color="#1f4fe0"/>
      <stop offset="100%" stop-color="#0f256b"/>
    </linearGradient>
    <linearGradient id="walletBody" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3b6eff"/>
      <stop offset="100%" stop-color="#17328f"/>
    </linearGradient>
  </defs>
</svg>

<!-- Scroll Progress Bar -->
<div class="scroll-progress" aria-hidden="true">
  <div class="scroll-progress-bar" id="scrollProgressBar"></div>
</div>

<!-- 1. Floating Glass Navbar -->
<div class="nav-wrap">
  <header class="navbar" role="banner">
    <a href="#top" class="brand" aria-label="<?php echo $brandName; ?> home">
      <?php echo render_logo_mark(34, 'nav'); ?>
      <span><?php echo $brandName; ?></span>
    </a>

    <nav class="nav-links" aria-label="Primary navigation">
      <a href="#features">Features</a>
      <a href="#products">Products</a>
      <a href="#dashboard">Dashboard</a>
      <a href="#guides">Guides</a>
      <a href="#faq">FAQ</a>
    </nav>

    <div class="nav-actions">
      <a href="<?php echo e($config['signup_url']); ?>" class="btn btn-yellow nav-cta">
        <i class="fa-solid fa-bolt" aria-hidden="true"></i>
        <span><?php echo e($primaryCtaLabel); ?></span>
      </a>
      <button type="button" class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
    </div>
  </header>

  <nav class="mobile-menu" id="mobileMenu" aria-label="Mobile menu">
    <a href="#upi-apps">UPI apps <i class="fa-solid fa-chevron-right"></i></a>
    <a href="#features">Features <i class="fa-solid fa-chevron-right"></i></a>
    <a href="#products">Digital products <i class="fa-solid fa-chevron-right"></i></a>
    <a href="#dashboard">Dashboard <i class="fa-solid fa-chevron-right"></i></a>
    <a href="#how-it-works">How it works <i class="fa-solid fa-chevron-right"></i></a>
    <a href="#guides">Guides <i class="fa-solid fa-chevron-right"></i></a>
    <a href="#faq">FAQ <i class="fa-solid fa-chevron-right"></i></a>
    <div class="mobile-menu-footer">
      <?php if ($isSignedIn): ?>
        <a href="/dashboard/" class="btn btn-yellow" style="grid-column:1 / -1">Open Dashboard</a>
      <?php else: ?>
        <a href="<?php echo e($config['login_url']); ?>" class="btn btn-glass">Login</a>
        <a href="<?php echo e($config['signup_url']); ?>" class="btn btn-yellow">Start free</a>
      <?php endif; ?>
    </div>
  </nav>
</div>

<main id="top">

  <!-- 2. Hero Section -->
  <section class="hero">
    <div class="container">
      <div class="hero-grid">
        <div>
          <h1 class="hero-title">
            Accept UPI payments.<br>
            Sell <span class="hl-yellow">digital products.</span>
          </h1>
          <p class="hero-desc"><?php echo e($config['hero_description']); ?></p>

          <div class="hero-ctas">
            <a href="<?php echo e($config['signup_url']); ?>" class="btn btn-yellow">
              <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
              <span><?php echo e($heroCtaLabel); ?></span>
            </a>
            <a href="<?php echo e($config['telegram_url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-glass">
              <i class="fa-brands fa-telegram" aria-hidden="true"></i>
              <span>Talk to us on Telegram</span>
            </a>
          </div>

          <ul class="hero-ticks" aria-label="Key benefits">
            <?php foreach ($config['hero_ticks'] as $tick): ?>
              <li><i class="fa-solid fa-check" aria-hidden="true"></i><span><?php echo e($tick); ?></span></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- 3. Hero Visual (3D Flipping Payment Card) -->
        <div class="hero-visual">
          <!-- Floating Gold Coin -->
          <svg class="prop-coin" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="42" cy="42" r="32" fill="#b45309"/>
            <circle cx="38" cy="38" r="32" fill="url(#goldCoinGrad)"/>
            <circle cx="38" cy="38" r="24" stroke="#fff3c4" stroke-width="2" stroke-opacity="0.7"/>
            <text x="38" y="48" text-anchor="middle" font-family="Figtree,sans-serif" font-weight="800" font-size="30" fill="#7c4700">₹</text>
          </svg>

          <!-- Floating Shield -->
          <svg class="prop-shield" viewBox="0 0 70 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M35 5L62 16V37C62 55 50 67 35 74C20 67 8 55 8 37V16L35 5Z" fill="url(#shieldGrad)" stroke="#dbeafe" stroke-width="3"/>
            <path d="M24 39L32 47L47 30" stroke="#ffffff" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>

          <!-- Floating Lightning Bolt -->
          <svg class="prop-bolt" viewBox="0 0 80 88" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M48 6L15 48H38L31 82L66 37H42L48 6Z" fill="#d97706" transform="translate(3,3)"/>
            <path d="M48 6L15 48H38L31 82L66 37H42L48 6Z" fill="url(#boltGrad)" stroke="#fff7d6" stroke-width="2" stroke-linejoin="round"/>
          </svg>

          <!-- Badges -->
          <div class="float-badge-settled">
            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
            <span>Settled in 2 sec</span>
          </div>

          <div class="float-chip-received">
            <span>Received today</span>
            <strong id="heroReceivedAmt">₹<?php echo e($config['prices']['demo_received']); ?></strong>
          </div>

          <!-- Flip Card -->
          <div class="pay-stage" id="heroPayCard" role="button" tabindex="0" aria-label="Toggle demo payment status preview">
            <div class="pay-card-inner">
              <div class="pay-face pay-front">
                <div>
                  <div class="pay-head">
                    <span class="pay-head-left">Payment request</span>
                    <span class="pay-head-right">
                      <span class="demo-tag">Demo</span>
                      <span class="live-indicator"><span class="live-dot"></span>Live</span>
                    </span>
                  </div>
                  <div class="pay-amount">₹<?php echo e($config['prices']['demo_order_amount']); ?></div>
                  <div class="pay-order-id">Order ID: <?php echo e($config['prices']['demo_order_id']); ?></div>
                </div>

                <div class="qr-frame">
                  <?php echo render_demo_qr(132); ?>
                  <span class="qr-scan-line" aria-hidden="true"></span>
                </div>

                <div class="pay-chips">
                  <span>GPay</span>
                  <span>PhonePe</span>
                  <span>Paytm</span>
                  <span>BHIM</span>
                </div>
              </div>

              <div class="pay-face pay-back">
                <span class="demo-tag">Demo</span>
                <div class="tick-circle">
                  <svg class="tick-svg" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M9 21L16.5 28.5L31 12" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </div>
                <div class="pay-back-title">Payment successful</div>
                <div class="pay-back-amt">₹<?php echo e($config['prices']['demo_received']); ?> received</div>
                <div class="pay-back-sub">Settled in 2 sec</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. Live Demo Payments Ticker -->
  <div class="ticker" aria-label="Demo payments marquee">
    <div class="ticker-label">
      <span class="live-dot" aria-hidden="true"></span>
      <span>Demo payments</span>
    </div>
    <div class="ticker-viewport">
      <div class="ticker-track">
        <?php for ($loop = 0; $loop < 2; $loop++): ?>
          <?php foreach ($config['demo_payments'] as $pay): ?>
            <span class="ticker-item"<?php echo $loop === 1 ? ' aria-hidden="true"' : ''; ?>>
              <?php echo e($pay['name']); ?> received <strong><?php echo e($pay['amount']); ?></strong>
            </span>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>
  </div>

  <!-- 5. UPI Apps Section -->
  <section class="sec-light" id="upi-apps">
    <div class="container">
      <div class="reveal">
        <span class="eyebrow"><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i> UPI Apps</span>
        <h2 class="section-title">Every UPI app, <span class="serif-mark">one link</span></h2>
        <p class="section-sub">Your customer pays with the app already on their phone. Nothing extra to install, nothing complex to set up on your side.</p>
      </div>

      <div class="upi-chips reveal">
        <?php foreach ($config['upi_apps'] as $app): ?>
          <span class="upi-chip"><?php echo e($app['name']); ?></span>
        <?php endforeach; ?>
      </div>

      <div class="upi-panel reveal">
        <div class="upi-grid">
          <?php foreach ($config['upi_apps'] as $app): ?>
            <div class="upi-tile">
              <?php echo render_upi_badge($app['key']); ?>
              <span class="upi-tile-name"><?php echo e($app['name']); ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 6. Features Section -->
  <section class="sec-soft" id="features">
    <div class="container">
      <div class="reveal">
        <span class="eyebrow"><i class="fa-solid fa-bolt" aria-hidden="true"></i> Features</span>
        <h2 class="section-title">Everything a payment gateway <span class="serif-mark">should do</span></h2>
      </div>

      <div class="features-grid">
        <?php foreach ($config['features'] as $feat): ?>
          <?php
            $isBlue = ($feat['style'] === 'blue');
            $cardClass = 'feat-card reveal ' . ($isBlue ? 'feat-card--blue' : 'feat-card--light');
            if ($feat['art'] === 'wallet') {
                $cardClass .= ' feat-card--wallet';
            }
          ?>
          <article class="<?php echo $cardClass; ?>">
            <div>
              <div class="feat-icon" aria-hidden="true">
                <i class="fa-solid fa-<?php echo e($feat['icon']); ?>"></i>
              </div>
              <h3><?php echo e($feat['title']); ?></h3>
              <?php if ($feat['art'] === 'wallet'): ?>
                <div class="feat-wallet-wrap">
                  <p><?php echo e($feat['desc']); ?></p>
                  <svg class="feat-wallet-art" viewBox="0 0 130 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <circle cx="88" cy="20" r="9" fill="url(#goldCoinGrad)"/>
                    <circle cx="106" cy="36" r="7" fill="url(#goldCoinGrad)"/>
                    <rect x="26" y="34" width="84" height="54" rx="14" transform="rotate(-10 26 34)" fill="#0f256b"/>
                    <rect x="22" y="38" width="84" height="52" rx="14" transform="rotate(-10 22 38)" fill="url(#walletBody)" stroke="#93c5fd" stroke-width="2"/>
                    <rect x="74" y="48" width="32" height="18" rx="7" transform="rotate(-10 74 48)" fill="#60a5fa"/>
                    <circle cx="84" cy="57" r="4" fill="#ffb524"/>
                  </svg>
                </div>
              <?php else: ?>
                <p><?php echo e($feat['desc']); ?></p>
              <?php endif; ?>
            </div>

            <?php if ($feat['art'] === 'code' && !empty($feat['code'])): ?>
              <div class="code-box" tabindex="0" aria-label="Sample API request">
                <pre><?php echo e($feat['code']); ?></pre>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 7. Digital Products Carousel (Navy) -->
  <section class="sec-navy is-dark" id="products">
    <div class="container">
      <div class="reveal">
        <h2 class="section-title">Sell digital products from one link</h2>
        <p class="section-sub">eBooks, courses, templates, and software. Tap any card to preview how a product looks in your store.</p>
      </div>

      <div class="prod-scroller" id="prodScroller" aria-label="Digital product previews">
        <?php foreach ($config['products'] as $p): ?>
          <button
            type="button"
            class="prod-card"
            data-name="<?php echo e($p['name']); ?>"
            data-price="<?php echo e($p['price']); ?>"
            data-category="<?php echo e($p['category']); ?>"
            data-format="<?php echo e($p['format']); ?>"
            data-desc="<?php echo e($p['desc']); ?>"
            data-ring="<?php echo e($p['ring']); ?>"
            data-id="<?php echo e($p['id']); ?>"
            style="--ring-color: <?php echo e($p['ring']); ?>; --accent-color: <?php echo e($p['accent']); ?>;"
          >
            <div class="prod-ring">
              <?php echo render_product_art($p['art']); ?>
            </div>
            <div class="prod-name"><?php echo e($p['name']); ?></div>
            <div class="prod-price"><?php echo e($p['price']); ?></div>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 8. Sticky 3D Dashboard Stack (Navy) -->
  <section class="dash-section is-dark" id="dashboard">
    <div class="dash-track" id="dashTrack">
      <div class="dash-sticky">
        <div class="container">
          <div class="dash-layout">
            <div>
              <span class="eyebrow eyebrow-dark"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Dashboard</span>
              <h2 class="section-title">Your whole business in <span class="serif-mark">one dashboard</span></h2>
              <p class="section-sub">Scroll to flip through checkout themes, storefronts, and the developer portal.</p>
              <div class="dash-caption" id="dashCaption"><?php echo e($config['dashboard_slides'][0]['caption']); ?></div>

              <div class="dash-pills" role="tablist" aria-label="Dashboard screens">
                <?php foreach ($config['dashboard_slides'] as $idx => $slide): ?>
                  <button
                    type="button"
                    class="dash-dot-btn<?php echo $idx === 0 ? ' is-active' : ''; ?>"
                    data-slide-idx="<?php echo (int)$idx; ?>"
                    role="tab"
                    aria-selected="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                  >
                    <?php echo e($slide['caption']); ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="dash-stage" id="dashStage" aria-live="polite">
              <?php foreach ($config['dashboard_slides'] as $idx => $slide): ?>
                <div class="dash-card" data-idx="<?php echo (int)$idx; ?>">
                  <span class="dash-card-label"><?php echo e($slide['label']); ?></span>

                  <?php if ($slide['key'] === 'analytics'): ?>
                    <div class="mock-shell">
                      <div class="mock-topbar">
                        <span><?php echo $brandName; ?> Analytics</span>
                        <span style="color:var(--green)">Demo view</span>
                      </div>
                      <div class="mock-kpis">
                        <div class="mock-kpi"><span>Orders</span><strong>148</strong></div>
                        <div class="mock-kpi"><span>Volume</span><strong>₹42,850</strong></div>
                        <div class="mock-kpi"><span>Success</span><strong>98.6%</strong></div>
                      </div>
                      <div class="mock-chart">
                        <svg viewBox="0 0 260 80" width="100%" height="100%" preserveAspectRatio="none" aria-hidden="true">
                          <path d="M0 68 L38 56 L74 60 L112 36 L152 40 L198 18 L260 22 L260 80 L0 80 Z" fill="rgba(31,79,224,0.16)"/>
                          <path d="M0 68 L38 56 L74 60 L112 36 L152 40 L198 18 L260 22" fill="none" stroke="#1f4fe0" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                      </div>
                    </div>

                  <?php elseif ($slide['key'] === 'zenith'): ?>
                    <div class="mock-shell">
                      <div class="mock-topbar">
                        <span><?php echo $brandName; ?> · Zenith</span>
                        <span style="color:var(--primary)">₹1,499.00</span>
                      </div>
                      <div class="mock-checkout-grid">
                        <div class="mock-qr-box">
                          <?php echo render_demo_qr(74); ?>
                          <small>Scan to pay</small>
                        </div>
                        <div class="mock-pay-btns">
                          <div><span>Google Pay</span><span>→</span></div>
                          <div><span>PhonePe</span><span>→</span></div>
                          <div><span>Paytm</span><span>→</span></div>
                          <div style="background:var(--primary);color:#fff"><span>Pay via UPI</span><span>02:54</span></div>
                        </div>
                      </div>
                    </div>

                  <?php elseif ($slide['key'] === 'prism'): ?>
                    <div class="mock-shell mock-prism">
                      <div class="mock-topbar">
                        <span><?php echo $brandName; ?> · Prism</span>
                        <span style="color:var(--primary)">₹499.00</span>
                      </div>
                      <div class="mock-checkout-grid">
                        <div class="mock-pay-btns">
                          <div style="background:#fff"><span>Order</span><span>MU-4402</span></div>
                          <div style="background:#fff"><span>GPay / PhonePe</span><span>✓</span></div>
                          <div style="background:#ffb524;color:#050a1f"><span>Instant Checkout</span><span>→</span></div>
                        </div>
                        <div class="mock-qr-box" style="background:#fff">
                          <?php echo render_demo_qr(74); ?>
                          <small>Secure UPI QR</small>
                        </div>
                      </div>
                    </div>

                  <?php elseif ($slide['key'] === 'boutique'): ?>
                    <div class="mock-shell">
                      <div class="mock-topbar">
                        <span>Boutique Storefront</span>
                        <span><?php echo e($config['domain']); ?>/studio</span>
                      </div>
                      <div class="mock-store-grid">
                        <div class="mock-store-item">
                          <div class="mock-store-thumb" style="background:linear-gradient(135deg,#e2d5c4,#c4a886)"></div>
                          <div class="mock-store-line"></div>
                          <div class="mock-store-price"></div>
                        </div>
                        <div class="mock-store-item">
                          <div class="mock-store-thumb" style="background:linear-gradient(135deg,#dbeafe,#93c5fd)"></div>
                          <div class="mock-store-line"></div>
                          <div class="mock-store-price"></div>
                        </div>
                        <div class="mock-store-item">
                          <div class="mock-store-thumb" style="background:linear-gradient(135deg,#fde68a,#f59e0b)"></div>
                          <div class="mock-store-line"></div>
                          <div class="mock-store-price"></div>
                        </div>
                      </div>
                    </div>

                  <?php elseif ($slide['key'] === 'market'): ?>
                    <div class="mock-shell">
                      <div class="mock-topbar">
                        <span>Market Catalog</span>
                        <span style="color:var(--green)">6 items live</span>
                      </div>
                      <div class="mock-market-grid">
                        <div class="mock-store-item"><div class="mock-store-thumb" style="background:#1f4fe0;min-height:46px"></div><div class="mock-store-price"></div></div>
                        <div class="mock-store-item"><div class="mock-store-thumb" style="background:#ffb524;min-height:46px"></div><div class="mock-store-price"></div></div>
                        <div class="mock-store-item"><div class="mock-store-thumb" style="background:#12a86b;min-height:46px"></div><div class="mock-store-price"></div></div>
                        <div class="mock-store-item"><div class="mock-store-thumb" style="background:#8b5cf6;min-height:46px"></div><div class="mock-store-price"></div></div>
                      </div>
                      <div style="display:flex;gap:6px">
                        <span style="font-size:9px;font-weight:700;background:#eef2ff;color:var(--primary);padding:4px 9px;border-radius:99px">Templates</span>
                        <span style="font-size:9px;font-weight:700;background:#eef2ff;color:var(--primary);padding:4px 9px;border-radius:99px">eBooks</span>
                        <span style="font-size:9px;font-weight:700;background:#eef2ff;color:var(--primary);padding:4px 9px;border-radius:99px">Presets</span>
                      </div>
                    </div>

                  <?php else: ?>
                    <div class="mock-shell mock-dark">
                      <div class="mock-topbar">
                        <span>Developer Portal</span>
                        <span style="color:var(--yellow)">API Ready</span>
                      </div>
                      <div class="mock-dev-cols">
                        <div class="mock-dev-box">
                          <div style="color:#fff;font-weight:700;margin-bottom:6px">API Keys</div>
                          <div>mu_live_••••9a</div>
                          <div style="color:#12a86b;margin-top:6px">Webhook: Active</div>
                          <div style="color:#94a3b8;margin-top:4px">POST /create-order</div>
                        </div>
                        <div class="mock-dev-box" style="color:#e2e8f0">
<span style="color:#ffb524">POST</span> /api/create-order
{
  "order_id": "MU-1042",
  "amount": 499,
  "status": "pending"
}
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 9. How It Works Timeline (White) -->
  <section class="sec-light" id="how-it-works">
    <div class="container">
      <div class="reveal">
        <span class="eyebrow"><i class="fa-solid fa-rocket" aria-hidden="true"></i> How it works</span>
        <h2 class="section-title">Live in under <span class="serif-mark">five minutes</span></h2>
      </div>

      <div class="timeline" id="timeline">
        <span class="tl-line-bg" aria-hidden="true"></span>
        <span class="tl-line-fill" id="tlLineFill" aria-hidden="true"></span>
        <?php foreach ($config['steps'] as $s): ?>
          <div class="tl-step<?php echo $s['num'] === 1 ? ' is-active' : ''; ?>">
            <span class="tl-circle"><?php echo (int)$s['num']; ?></span>
            <h3><?php echo e($s['title']); ?></h3>
            <p><?php echo e($s['desc']); ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 10. Stats Band (Hidden until $config['show_stats'] is true with real numbers) -->
  <?php if (!empty($config['show_stats']) && !empty($config['stats'])): ?>
  <section class="stats-band" id="stats" aria-label="Platform highlights">
    <div class="container">
      <div class="stats-grid">
        <?php foreach ($config['stats'] as $st): ?>
          <div>
            <div
              class="stat-val count-up"
              data-prefix="<?php echo e($st['prefix']); ?>"
              data-target="<?php echo e($st['target']); ?>"
              data-decimals="<?php echo (int)$st['decimals']; ?>"
              data-suffix="<?php echo e($st['suffix']); ?>"
            >
              <?php echo e($st['prefix'] . $st['target'] . $st['suffix']); ?>
            </div>
            <div class="stat-label"><?php echo e($st['label']); ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- 11. Referral Section (Navy) -->
  <section class="sec-navy is-dark" id="referral">
    <div class="container">
      <div class="referral-grid">
        <div class="reveal">
          <h2 class="section-title">Invite a business, earn cashback</h2>
          <p class="section-sub">Every business you refer to <?php echo $brandName; ?> earns you <?php echo $referralPct; ?>% cashback. Share your referral link from the dashboard and watch rewards add up.</p>
          <div style="margin-top:24px">
            <button type="button" class="btn btn-yellow" id="openRefBtn">
              <i class="fa-solid fa-gift" aria-hidden="true"></i>
              <span>Get my referral link</span>
            </button>
          </div>
        </div>

        <div class="ref-card reveal">
          <div>
            <div
              class="ref-pct count-up"
              data-prefix=""
              data-target="<?php echo $referralPct; ?>"
              data-decimals="0"
              data-suffix="%"
            ><?php echo $referralPct; ?>%</div>
            <h3>Referral cashback</h3>
            <p>Paid to your <?php echo $brandName; ?> wallet. No cap on how many businesses you invite.</p>
          </div>

          <svg class="gift-svg" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect x="20" y="50" width="80" height="54" rx="12" fill="url(#walletBody)"/>
            <rect x="14" y="34" width="92" height="22" rx="8" fill="#2d63f5" stroke="#93c5fd" stroke-width="1.5"/>
            <rect x="52" y="34" width="16" height="70" fill="url(#goldCoinGrad)"/>
            <rect x="14" y="42" width="92" height="7" fill="#ffc957" opacity="0.5"/>
            <path d="M60 34C48 34 32 24 38 14C44 6 58 20 60 34Z" fill="url(#goldCoinGrad)" stroke="#fff3c4" stroke-width="1.5"/>
            <path d="M60 34C72 34 88 24 82 14C76 6 62 20 60 34Z" fill="url(#goldCoinGrad)" stroke="#fff3c4" stroke-width="1.5"/>
            <circle cx="96" cy="20" r="3" fill="#ffe794"/>
            <circle cx="24" cy="22" r="2.5" fill="#ffe794"/>
          </svg>
        </div>
      </div>
    </div>
  </section>

  <!-- 12. Guides Section -->
  <section class="sec-light" id="guides">
    <div class="container">
      <div class="reveal">
        <h2 class="section-title">Guides to the <?php echo $brandName; ?> gateway</h2>
      </div>

      <div class="guides-list">
        <?php foreach ($config['guides'] as $guide): ?>
          <article class="guide-item reveal">
            <div class="guide-cat"><?php echo e($guide['category']); ?></div>
            <h3><?php echo e($guide['title']); ?></h3>
            <p><?php echo e($guide['body']); ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 13. FAQ Accordion -->
  <section class="sec-soft" id="faq">
    <div class="container">
      <div class="reveal">
        <span class="eyebrow"><i class="fa-solid fa-circle-question" aria-hidden="true"></i> FAQ</span>
        <h2 class="section-title">Questions, <span class="serif-mark">answered</span></h2>
      </div>

      <div class="faq-list" id="faqList">
        <?php foreach ($config['faqs'] as $i => $item): ?>
          <div class="faq-item">
            <button
              type="button"
              class="faq-btn"
              aria-expanded="false"
              aria-controls="faq-ans-<?php echo (int)$i; ?>"
              id="faq-q-<?php echo (int)$i; ?>"
            >
              <span><?php echo e($item['q']); ?></span>
              <span class="faq-plus" aria-hidden="true"><i class="fa-solid fa-plus"></i></span>
            </button>
            <div class="faq-panel" id="faq-ans-<?php echo (int)$i; ?>" role="region" aria-labelledby="faq-q-<?php echo (int)$i; ?>">
              <p><?php echo e($item['a']); ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 14. Keyword Chips -->
  <section class="keywords-sec" aria-label="Related topics">
    <div class="container">
      <div class="kw-wrap">
        <?php foreach ($config['keywords'] as $kw): ?>
          <span class="kw-chip"><?php echo e($kw); ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 15. Final CTA Band -->
  <section class="final-cta">
    <div class="container">
      <div class="final-cta-inner reveal">
        <h2>Ready to accept UPI payments?</h2>
        <p>Use <?php echo $brandName; ?> to launch payment links, sell digital products, and track orders in one clean dashboard — free to start.</p>
        <div class="final-cta-btns">
          <a href="<?php echo e($config['signup_url']); ?>" class="btn btn-yellow">
            <i class="fa-solid fa-rocket" aria-hidden="true"></i>
            <span><?php echo $isSignedIn ? 'Go to Dashboard' : 'Start for ' . e($config['prices']['monthly_label']) . '/month'; ?></span>
          </a>
          <a href="<?php echo e($config['telegram_url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-glass">
            <i class="fa-brands fa-telegram" aria-hidden="true"></i>
            <span>Talk to us on Telegram</span>
          </a>
        </div>
      </div>
    </div>
  </section>

</main>

<!-- 16. Footer -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="#top" class="brand">
          <?php echo render_logo_mark(34, 'footer'); ?>
          <span><?php echo $brandName; ?></span>
        </a>
        <p><?php echo e($config['tagline']); ?></p>
      </div>

      <?php foreach ($config['footer_links'] as $colTitle => $links): ?>
        <div>
          <h4><?php echo e($colTitle); ?></h4>
          <ul>
            <?php foreach ($links as $lnk): ?>
              <li>
                <?php if (!empty($lnk['modal'])): ?>
                  <button type="button" data-legal-modal="<?php echo e($lnk['modal']); ?>"><?php echo e($lnk['label']); ?></button>
                <?php else: ?>
                  <a href="<?php echo e($lnk['href']); ?>"<?php echo strpos($lnk['href'], 'http') === 0 ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo e($lnk['label']); ?></a>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?php echo date('Y'); ?> <?php echo $brandName; ?>. All rights reserved.</span>
      <span>Built for Indian creators &amp; businesses.</span>
    </div>
  </div>
</footer>

<!-- Floating Back-to-Top Button with Yellow Scroll Ring -->
<button type="button" class="btt-btn" id="bttBtn" aria-label="Back to top">
  <svg viewBox="0 0 52 52" aria-hidden="true">
    <circle cx="26" cy="26" r="23" fill="none" stroke="rgba(255,255,255,0.16)" stroke-width="3"/>
    <circle id="bttRing" cx="26" cy="26" r="23" fill="none" stroke="#ffb524" stroke-width="3" stroke-linecap="round" stroke-dasharray="144.51" stroke-dashoffset="144.51"/>
  </svg>
  <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
</button>

<!-- Product Preview Modal -->
<div class="modal-backdrop" id="productModal" role="dialog" aria-modal="true" aria-labelledby="prodModalTitle" aria-hidden="true">
  <div class="modal-box">
    <button type="button" class="modal-close" data-close-modal="productModal" aria-label="Close preview">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="modal-art" id="prodModalArt"></div>
    <div class="modal-meta" id="prodModalCat">Template</div>
    <h3 id="prodModalTitle">Product Name</h3>
    <div class="modal-price" id="prodModalPrice">₹0</div>
    <p class="modal-desc" id="prodModalDesc"></p>
    <div class="modal-format" id="prodModalFormat"></div>
    <div class="modal-actions">
      <a href="<?php echo e($config['signup_url']); ?>" class="btn btn-yellow">
        <i class="fa-solid fa-bolt" aria-hidden="true"></i>
        <span>Sell something like this</span>
      </a>
      <button type="button" class="btn btn-glass" data-close-modal="productModal">Close preview</button>
    </div>
  </div>
</div>

<!-- Referral Modal -->
<div class="modal-backdrop" id="refModal" role="dialog" aria-modal="true" aria-labelledby="refModalTitle" aria-hidden="true">
  <div class="modal-box">
    <button type="button" class="modal-close" data-close-modal="refModal" aria-label="Close referral popup">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="modal-meta">Referral program</div>
    <h3 id="refModalTitle">Earn <?php echo $referralPct; ?>% cashback</h3>
    <p class="modal-desc">Create your free <?php echo $brandName; ?> account to activate your personal referral link. Sample link preview:</p>
    <div class="copy-row">
      <input type="text" id="refLinkInput" value="<?php echo e($config['site_url']); ?>/?ref=YOURCODE" readonly aria-label="Sample referral link">
      <button type="button" class="btn btn-yellow" id="copyRefBtn" style="min-height:42px;padding:0 16px">Copy</button>
    </div>
    <div class="modal-actions">
      <a href="<?php echo e($config['signup_url']); ?>" class="btn btn-glass"><?php echo $isSignedIn ? 'Go to Dashboard' : 'Continue with Google'; ?></a>
    </div>
  </div>
</div>

<!-- Legal Notice Modal (Privacy / Terms) -->
<div class="modal-backdrop" id="legalModal" role="dialog" aria-modal="true" aria-labelledby="legalModalTitle" aria-hidden="true">
  <div class="modal-box">
    <button type="button" class="modal-close" data-close-modal="legalModal" aria-label="Close notice">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="modal-meta"><?php echo $brandName; ?></div>
    <h3 id="legalModalTitle">Privacy Policy</h3>
    <p class="modal-desc" id="legalModalBody"></p>
    <div class="modal-actions">
      <button type="button" class="btn btn-yellow" data-close-modal="legalModal">Understood</button>
    </div>
  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite">Link copied</div>

<script>
(function () {
  'use strict';

  var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 1. Mobile Menu Toggle */
  var menuToggle = document.getElementById('menuToggle');
  var mobileMenu = document.getElementById('mobileMenu');

  function setMenu(open) {
    if (!mobileMenu || !menuToggle) return;
    mobileMenu.classList.toggle('is-open', open);
    menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    menuToggle.innerHTML = open ? '<i class="fa-solid fa-xmark" aria-hidden="true"></i>' : '<i class="fa-solid fa-bars" aria-hidden="true"></i>';
  }

  if (menuToggle && mobileMenu) {
    menuToggle.addEventListener('click', function () {
      setMenu(!mobileMenu.classList.contains('is-open'));
    });
    mobileMenu.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () { setMenu(false); });
    });
  }

  /* 2. Hero Payment Card Auto-Flip */
  var payCard = document.getElementById('heroPayCard');
  var receivedEl = document.getElementById('heroReceivedAmt');
  var baseAmt = <?php echo json_encode('₹' . $config['prices']['demo_received'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var altAmt  = '₹2,398';

  function togglePayCard(forceState) {
    if (!payCard) return;
    var next = typeof forceState === 'boolean' ? forceState : !payCard.classList.contains('is-success');
    payCard.classList.toggle('is-success', next);
    if (receivedEl) {
      receivedEl.textContent = next ? altAmt : baseAmt;
    }
  }

  if (payCard) {
    payCard.addEventListener('click', function () { togglePayCard(); });
    payCard.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') {
        ev.preventDefault();
        togglePayCard();
      }
    });
    if (!prefersReduced) {
      setInterval(function () {
        togglePayCard();
      }, 4200);
    }
  }

  /* 3. Reveal on Scroll (IntersectionObserver) */
  var revealEls = document.querySelectorAll('.reveal');
  if (prefersReduced || !('IntersectionObserver' in window)) {
    revealEls.forEach(function (el) { el.classList.add('is-in'); });
  } else {
    var revealObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          revealObs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.14 });
    revealEls.forEach(function (el) { revealObs.observe(el); });
  }

  /* 4. Digital Products Gentle Auto-Scroll */
  var prodScroller = document.getElementById('prodScroller');
  if (prodScroller && !prefersReduced) {
    var paused = false;
    var scrollTimer = null;
    var dir = 1;

    function pauseBriefly() {
      paused = true;
      clearTimeout(scrollTimer);
      scrollTimer = setTimeout(function () { paused = false; }, 2600);
    }

    prodScroller.addEventListener('mouseenter', function () { paused = true; });
    prodScroller.addEventListener('mouseleave', function () { paused = false; });
    prodScroller.addEventListener('touchstart', pauseBriefly, { passive: true });
    prodScroller.addEventListener('wheel', pauseBriefly, { passive: true });

    setInterval(function () {
      if (paused) return;
      var maxScroll = prodScroller.scrollWidth - prodScroller.clientWidth;
      if (maxScroll <= 4) return;
      var step = 234;
      var target = prodScroller.scrollLeft + step * dir;
      if (target >= maxScroll - 4) {
        dir = -1;
        target = maxScroll;
      } else if (target <= 4) {
        dir = 1;
        target = 0;
      }
      prodScroller.scrollTo({ left: target, behavior: 'smooth' });
    }, 3400);
  }

  /* 5. Count-Up Numbers */
  var countEls = document.querySelectorAll('.count-up');
  function animateCount(el) {
    var prefix = el.getAttribute('data-prefix') || '';
    var suffix = el.getAttribute('data-suffix') || '';
    var target = parseFloat(el.getAttribute('data-target') || '0');
    var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);

    if (prefersReduced) {
      el.textContent = prefix + target.toLocaleString('en-IN', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
      return;
    }

    var start = null;
    var duration = 1200;
    function frame(ts) {
      if (!start) start = ts;
      var t = Math.min((ts - start) / duration, 1);
      var eased = 1 - Math.pow(1 - t, 3);
      var val = target * eased;
      var formatted = decimals > 0
        ? val.toFixed(decimals)
        : Math.round(val).toLocaleString('en-IN');
      el.textContent = prefix + formatted + suffix;
      if (t < 1) {
        requestAnimationFrame(frame);
      } else {
        var finalText = decimals > 0
          ? target.toFixed(decimals)
          : Math.round(target).toLocaleString('en-IN');
        el.textContent = prefix + finalText + suffix;
      }
    }
    requestAnimationFrame(frame);
  }

  if ('IntersectionObserver' in window) {
    var countObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          animateCount(entry.target);
          countObs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.35 });
    countEls.forEach(function (el) { countObs.observe(el); });
  } else {
    countEls.forEach(animateCount);
  }

  /* 6. FAQ Accordion (Strictly one open at a time) */
  var faqItems = document.querySelectorAll('#faqList .faq-item');
  faqItems.forEach(function (item) {
    var btn = item.querySelector('.faq-btn');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var willOpen = !item.classList.contains('is-open');
      faqItems.forEach(function (other) {
        other.classList.remove('is-open');
        var ob = other.querySelector('.faq-btn');
        if (ob) ob.setAttribute('aria-expanded', 'false');
      });
      if (willOpen) {
        item.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  /* 7. Scroll Sync: Progress Line, Back-to-Top Ring, Sticky 3D Dashboard Stack, Timeline Fill */
  var progressBar = document.getElementById('scrollProgressBar');
  var bttBtn = document.getElementById('bttBtn');
  var bttRing = document.getElementById('bttRing');
  var ringCircumference = 2 * Math.PI * 23;

  var dashTrack = document.getElementById('dashTrack');
  var dashCards = document.querySelectorAll('#dashStage .dash-card');
  var dashCaption = document.getElementById('dashCaption');
  var dashDots = document.querySelectorAll('.dash-dot-btn');
  var dashCaptions = <?php echo json_encode(array_column($config['dashboard_slides'], 'caption'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

  var timeline = document.getElementById('timeline');
  var tlFill = document.getElementById('tlLineFill');
  var tlSteps = document.querySelectorAll('#timeline .tl-step');

  var lastActiveSlide = 0;

  function renderDashStack(progress) {
    var total = dashCards.length;
    if (!total) return;
    var activeFloat = progress * (total - 1);
    var activeIndex = Math.max(0, Math.min(total - 1, Math.round(activeFloat)));

    if (activeIndex !== lastActiveSlide) {
      lastActiveSlide = activeIndex;
      if (dashCaption) dashCaption.textContent = dashCaptions[activeIndex] || '';
      dashDots.forEach(function (dot, i) {
        var on = i === activeIndex;
        dot.classList.toggle('is-active', on);
        dot.setAttribute('aria-selected', on ? 'true' : 'false');
      });
    }

    dashCards.forEach(function (card, i) {
      var rel = i - activeFloat;
      if (rel < -0.1) {
        // Card flipped out upwards / away
        var out = Math.min(1, Math.abs(rel));
        card.style.opacity = String(Math.max(0, 1 - out * 1.45));
        card.style.transform = 'translate3d(0,' + (-34 - out * 36) + 'px,' + (-60 - out * 40) + 'px) rotateX(' + (16 + out * 20) + 'deg) scale(' + (0.95 - out * 0.06) + ')';
        card.style.zIndex = String(total + 2);
      } else {
        var depth = Math.min(3.2, rel);
        var ty = depth * 18;
        var tz = -depth * 42;
        var sc = Math.max(0.82, 1 - depth * 0.055);
        var op = Math.max(0, 1 - depth * 0.28);
        card.style.opacity = String(op);
        card.style.transform = 'translate3d(0,' + ty + 'px,' + tz + 'px) scale(' + sc + ')';
        card.style.zIndex = String(total - i);
      }
    });
  }

  dashDots.forEach(function (dot) {
    dot.addEventListener('click', function () {
      if (!dashTrack) return;
      var idx = parseInt(dot.getAttribute('data-slide-idx') || '0', 10);
      var total = dashCards.length;
      var rect = dashTrack.getBoundingClientRect();
      var startY = window.scrollY + rect.top;
      var scrollable = Math.max(1, dashTrack.offsetHeight - window.innerHeight);
      var ratio = total > 1 ? idx / (total - 1) : 0;
      window.scrollTo({ top: startY - 68 + scrollable * ratio, behavior: 'smooth' });
    });
  });

  function updateScroll() {
    var scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
    var docHeight = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    var pct = Math.max(0, Math.min(1, scrollTop / docHeight));

    if (progressBar) {
      progressBar.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
    }

    if (bttBtn && bttRing) {
      bttBtn.classList.toggle('is-visible', scrollTop > 420);
      bttRing.style.strokeDashoffset = (ringCircumference * (1 - pct)).toFixed(2);
    }

    if (dashTrack) {
      var dRect = dashTrack.getBoundingClientRect();
      var dScroll = Math.max(1, dashTrack.offsetHeight - window.innerHeight);
      var dProg = Math.max(0, Math.min(1, (-dRect.top + 68) / dScroll));
      renderDashStack(dProg);
    }

    if (timeline && tlFill) {
      var tRect = timeline.getBoundingClientRect();
      var triggerY = window.innerHeight * 0.68;
      var raw = (triggerY - tRect.top) / Math.max(1, tRect.height - 40);
      var tProg = Math.max(0, Math.min(1, raw));
      tlFill.style.transform = 'scaleY(' + tProg.toFixed(3) + ')';

      tlSteps.forEach(function (step, idx) {
        var threshold = idx / Math.max(1, tlSteps.length - 0.5);
        step.classList.toggle('is-active', tProg >= threshold - 0.08);
      });
    }
  }

  var ticking = false;
  window.addEventListener('scroll', function () {
    if (!ticking) {
      window.requestAnimationFrame(function () {
        updateScroll();
        ticking = false;
      });
      ticking = true;
    }
  }, { passive: true });
  window.addEventListener('resize', updateScroll);
  updateScroll();

  if (bttBtn) {
    bttBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: prefersReduced ? 'auto' : 'smooth' });
    });
  }

  /* 8. Modals (Product Preview, Referral, Legal) */
  function openModal(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.add('is-open');
    el.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closeModal(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('is-open');
    el.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.modal-backdrop.is-open')) {
      document.body.style.overflow = '';
    }
  }

  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(btn.getAttribute('data-close-modal'));
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
    backdrop.addEventListener('click', function (ev) {
      if (ev.target === backdrop) closeModal(backdrop.id);
    });
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      setMenu(false);
      document.querySelectorAll('.modal-backdrop.is-open').forEach(function (m) { closeModal(m.id); });
    }
  });

  /* Product Card Preview Click */
  var prodModalArt = document.getElementById('prodModalArt');
  var prodModalCat = document.getElementById('prodModalCat');
  var prodModalTitle = document.getElementById('prodModalTitle');
  var prodModalPrice = document.getElementById('prodModalPrice');
  var prodModalDesc = document.getElementById('prodModalDesc');
  var prodModalFormat = document.getElementById('prodModalFormat');

  document.querySelectorAll('.prod-card').forEach(function (card) {
    card.addEventListener('click', function () {
      var ringEl = card.querySelector('.prod-ring');
      if (prodModalArt && ringEl) {
        prodModalArt.innerHTML = ringEl.innerHTML;
        prodModalArt.style.borderColor = card.getAttribute('data-ring') || '#ffb524';
      }
      if (prodModalCat) prodModalCat.textContent = card.getAttribute('data-category') || '';
      if (prodModalTitle) prodModalTitle.textContent = card.getAttribute('data-name') || '';
      if (prodModalPrice) prodModalPrice.textContent = card.getAttribute('data-price') || '';
      if (prodModalDesc) prodModalDesc.textContent = card.getAttribute('data-desc') || '';
      if (prodModalFormat) prodModalFormat.textContent = card.getAttribute('data-format') || '';
      openModal('productModal');
    });
  });

  /* Referral Modal + Copy */
  var openRefBtn = document.getElementById('openRefBtn');
  var copyRefBtn = document.getElementById('copyRefBtn');
  var refLinkInput = document.getElementById('refLinkInput');
  var toast = document.getElementById('toast');
  var toastTimer = null;

  function showToast(msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('is-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('is-show'); }, 2200);
  }

  if (openRefBtn) {
    openRefBtn.addEventListener('click', function () { openModal('refModal'); });
  }

  if (copyRefBtn && refLinkInput) {
    copyRefBtn.addEventListener('click', function () {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(refLinkInput.value).then(function () {
          showToast('Sample referral link copied');
        }).catch(function () {
          refLinkInput.select();
          showToast('Press Ctrl+C to copy');
        });
      } else {
        refLinkInput.select();
        showToast('Press Ctrl+C to copy');
      }
    });
  }

  /* Legal Modals */
  var legalTitle = document.getElementById('legalModalTitle');
  var legalBody = document.getElementById('legalModalBody');
  var legalContent = {
    privacy: {
      title: 'Privacy Policy',
      body: 'This starter landing page does not set tracking cookies or store personal data in a database. Before launching your live gateway, replace this notice with your official Privacy Policy detailing data collection, retention, and contact details.'
    },
    terms: {
      title: 'Terms & Conditions',
      body: 'This template is configured with sample demo content and placeholder stats. Before accepting live payments, replace this notice with your official Terms & Conditions covering settlement timelines, refunds, prohibited goods, and support procedures.'
    }
  };

  document.querySelectorAll('[data-legal-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var key = btn.getAttribute('data-legal-modal');
      var entry = legalContent[key] || legalContent.privacy;
      if (legalTitle) legalTitle.textContent = entry.title;
      if (legalBody) legalBody.textContent = entry.body;
      openModal('legalModal');
    });
  });
})();
</script>
</body>
</html>
