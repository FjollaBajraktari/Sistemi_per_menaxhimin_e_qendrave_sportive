<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
$isLoggedIn = !empty($_SESSION['user_id']);
$userRole = strtolower(trim((string)($_SESSION['roli'] ?? $_SESSION['role'] ?? '')));
$userName = (string)($_SESSION['emri'] ?? $_SESSION['username'] ?? $_SESSION['email'] ?? '');
?>
<header class="site-nav-wrap">
    <nav class="site-nav" aria-label="Navigimi kryesor">
        <a href="index.php" class="nav-brand">Qendra Sportive</a>

        <div class="nav-right-group">
            <div class="nav-links">
                <a href="index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Fushat</a>
                <a href="trainers.php" class="nav-link <?= $currentPage === 'trainers.php' ? 'active' : '' ?>">Trajnerët</a>
                <?php if ($isLoggedIn): ?>
                    <a href="rezervo.php" class="nav-link <?= $currentPage === 'rezervo.php' ? 'active' : '' ?>">Rezervo</a>
                    <?php if ($userRole === 'admin' || $userRole === 'administrator'): ?>
                        <a href="admin.php" class="nav-link <?= $currentPage === 'admin.php' ? 'active' : '' ?>">Admin</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="nav-auth">
                <?php if ($isLoggedIn): ?>
                    <?php if ($userName !== ''): ?>
                        <span class="nav-user"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-btn-outline">Dil</a>
                <?php else: ?>
                    <a href="login.php" class="nav-btn-outline">Kyçu</a>
                    <a href="register.php" class="nav-btn-solid">Regjistrohu</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<style>
    .site-nav-wrap {
        background-color: #ffffff;
        border-bottom: 1px solid #e5dfd3;
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .site-nav-wrap a {
        text-decoration: none !important;
    }

    .site-nav {
        max-width: 1180px;
        margin: 0 auto;
        padding: 12px 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .nav-brand {
        font-size: 1.15rem;
        font-weight: 800;
        color: #1c1917;
        letter-spacing: -0.01em;
    }

    .nav-right-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
    }

    .nav-links {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .nav-link {
        padding: 7px 12px;
        border-radius: 9px;
        font-size: 0.92rem;
        font-weight: 600;
        color: #292524;
        transition: all 0.15s ease;
    }

    .nav-link:hover {
        background-color: #f6f3ec;
        color: #1c1917;
    }

    .nav-link.active {
        background-color: #e6f2ed;
        color: #1f6f54;
        font-weight: 700;
    }

    .nav-auth {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-user {
        font-size: 0.85rem;
        font-weight: 600;
        color: #686058;
        padding: 4px 6px;
    }

    .nav-btn-outline {
        padding: 7px 13px;
        border-radius: 9px;
        border: 1px solid #dfd8ca;
        background-color: #ffffff;
        color: #292524;
        font-size: 0.88rem;
        font-weight: 600;
        transition: all 0.15s ease;
    }

    .nav-btn-outline:hover {
        background-color: #f6f3ec;
    }

    .nav-btn-solid {
        padding: 7px 14px;
        border-radius: 9px;
        border: 1px solid #1f6f54;
        background-color: #1f6f54;
        color: #ffffff;
        font-size: 0.88rem;
        font-weight: 700;
        transition: all 0.15s ease;
    }

    .nav-btn-solid:hover {
        background-color: #175641;
        border-color: #175641;
        color: #ffffff;
    }
</style>