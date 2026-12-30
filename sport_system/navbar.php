<?php
require_once __DIR__ . '/auth.php';

$currentPage = basename((string)($_SERVER['PHP_SELF'] ?? ''));
$currentTab  = strtolower(trim((string)($_GET['tab'] ?? '')));
$isLoggedIn  = auth_is_logged_in();
$isAdmin     = auth_is_admin();

$isZoneTab   = ($currentPage === 'index.php' && in_array($currentTab, ['zone', 'fushat', 'zonemap'], true));
$isHomeTab   = ($currentPage === 'index.php' && !$isZoneTab);

$pageLabels = [
    'trainers.php'   => 'Trajnerët',
    'login.php'      => 'Kyçu',
    'register.php'   => 'Krijo llogari',
    'admin.php'      => 'Admin',
    'rezervo.php'    => 'Rezervo',
    'facilities.php' => 'Zone Map & Fushat',
];

if (isset($navBrandLabel) && is_string($navBrandLabel) && trim($navBrandLabel) !== '') {
    $brandTagText = trim($navBrandLabel);
} elseif ($isZoneTab) {
    $brandTagText = 'Zone Map & Fushat';
} elseif ($currentPage === 'index.php') {
    $brandTagText = 'Ballina';
} else {
    $brandTagText = $pageLabels[$currentPage] ?? 'Ballina';
}

if (!function_exists('nav_icon')) {
    function nav_icon(string $name): string
    {
        return match ($name) {
            'brand' => '<svg class="nav-ico nav-ico-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a14 14 0 0 0 0 18"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/></svg>',
            'home' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/></svg>',
            'zone' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18 3 20V6l6-2 6 2 6-2v14l-6 2-6-2Z"/><path d="M9 4v14"/><path d="M15 6v14"/></svg>',
            'trainers' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
            'admin' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 7v6c0 5 3.4 8.2 8 9 4.6-.8 8-4 8-9V7l-8-4Z"/><path d="m9.5 12 1.7 1.7 3.5-3.5"/></svg>',
            'login' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>',
            'register' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M16 11h6"/></svg>',
            'logout' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>',
            'reserve' => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>',
            default => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/></svg>',
        };
    }
}

$brandIconKey = match ($brandTagText) {
    'Zone Map & Fushat' => 'zone',
    'Trajnerët'         => 'trainers',
    'Kyçu'              => 'login',
    'Krijo llogari'     => 'register',
    'Admin'             => 'admin',
    'Rezervo'           => 'reserve',
    default             => 'home',
};
?>
<style>
    .site-navbar {
        position: sticky;
        top: 0;
        z-index: 900;
        background-color: #081b12;
        border-bottom: 1px solid #235c40;
        backdrop-filter: blur(8px);
    }
    .site-navbar-inner {
        max-width: 1200px;
        margin: 0 auto;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .site-brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: #ffffff;
        font-weight: 800;
        font-size: 1.05rem;
        text-decoration: none !important;
    }
    .site-brand-logo {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(132, 204, 22, 0.16);
        border: 1px solid #84cc16;
        color: #a3e635;
        flex-shrink: 0;
    }
    .site-brand-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 9px;
        border-radius: 999px;
        background-color: rgba(132, 204, 22, 0.16);
        border: 1px solid #84cc16;
        color: #a3e635;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }
    .site-nav-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .nav-link-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid #235c40;
        background-color: #123524;
        color: #ffffff;
        font-size: 0.88rem;
        font-weight: 700;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .nav-link-pill:hover {
        border-color: #86efac;
        color: #86efac;
    }
    .nav-link-pill.active {
        background-color: rgba(134, 239, 172, 0.16);
        border-color: #86efac;
        color: #86efac;
        box-shadow: inset 0 -2px 0 #84cc16;
    }
    .nav-btn-lime {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 15px;
        border-radius: 10px;
        border: 1px solid #a3e635;
        background-color: #84cc16;
        color: #07170e;
        font-size: 0.88rem;
        font-weight: 800;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .nav-btn-lime:hover {
        background-color: #65a30d;
        border-color: #bef264;
        color: #ffffff;
    }
    .nav-btn-lime.active {
        outline: 2px solid #bef264;
        outline-offset: 1px;
    }
    .nav-ico {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
    }
    .site-brand-tag .nav-ico {
        width: 12px;
        height: 12px;
    }
    .nav-ico-brand {
        width: 17px;
        height: 17px;
    }
</style>

<header class="site-navbar">
    <div class="site-navbar-inner">
        <a href="index.php?tab=ballina" class="site-brand">
            <span class="site-brand-logo"><?= nav_icon('brand') ?></span>
            <span>Qendra Sportive</span>
            <span id="navBrandTag" class="site-brand-tag">
                <?= nav_icon($brandIconKey) ?>
                <span><?= htmlspecialchars($brandTagText, ENT_QUOTES, 'UTF-8') ?></span>
            </span>
        </a>

        <nav class="site-nav-actions" aria-label="Navigimi kryesor">
            <a
                id="navBallina"
                href="index.php?tab=ballina"
                class="nav-link-pill <?= $isHomeTab ? 'active' : '' ?>"
            ><?= nav_icon('home') ?><span>Ballina</span></a>
            <a
                id="navFushat"
                href="index.php?tab=fushat#panelFushat"
                class="nav-link-pill <?= $isZoneTab ? 'active' : '' ?>"
            ><?= nav_icon('zone') ?><span>Zone Map &amp; Fushat</span></a>
            <a
                href="trainers.php"
                class="nav-link-pill <?= $currentPage === 'trainers.php' ? 'active' : '' ?>"
            ><?= nav_icon('trainers') ?><span>Trajnerët</span></a>

            <?php if ($isLoggedIn): ?>
                <?php if ($isAdmin): ?>
                    <a href="admin.php" class="nav-link-pill <?= $currentPage === 'admin.php' ? 'active' : '' ?>"><?= nav_icon('admin') ?><span>Admin</span></a>
                <?php endif; ?>
                <a href="logout.php" class="nav-btn-lime"><?= nav_icon('logout') ?><span>Dil</span></a>
            <?php else: ?>
                <a href="login.php" class="nav-link-pill <?= $currentPage === 'login.php' ? 'active' : '' ?>"><?= nav_icon('login') ?><span>Kyçu</span></a>
                <a href="register.php" class="nav-btn-lime <?= $currentPage === 'register.php' ? 'active' : '' ?>"><?= nav_icon('register') ?><span>Krijo llogari</span></a>
            <?php endif; ?>
        </nav>
    </div>
</header>
