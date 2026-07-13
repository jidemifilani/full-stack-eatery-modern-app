<?php
if (!defined('IN_ADMIN')) { header('Location: ../index.php'); exit; }
$s          = getAllSettings();
$logo       = logoImage();
$eateryName = $s['eatery_name'] ?? 'Akure Delight Eatery';
$pending    = (int)getDB()->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$pendingRes = (int)getDB()->query("SELECT COUNT(*) FROM reservations WHERE status='pending'")->fetchColumn();
$cur        = basename($_SERVER['PHP_SELF']);
$adminName  = $_SESSION['admin_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($adminTitle ?? 'Admin') ?> — Admin Panel</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<style>
:root {
    --primary:   <?= htmlspecialchars($s['theme_primary']   ?? '#e63946') ?>;
    --secondary: <?= htmlspecialchars($s['theme_secondary'] ?? '#f4a261') ?>;
    --dark:      <?= htmlspecialchars($s['theme_dark']      ?? '#1d1d2c') ?>;
}
</style>
<?= $extraHead ?? '' ?>
</head>
<body class="admin-body">

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- SIDEBAR -->
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <?php if ($logo): ?>
        <img src="<?= $logo ?>" alt="logo" style="height:36px;object-fit:contain;border-radius:8px;">
        <?php else: ?>
        <div class="brand-icon"><i class="bi bi-cup-hot-fill"></i></div>
        <?php endif; ?>
        <div>
            <div class="brand-name"><?= htmlspecialchars(mb_strimwidth($eateryName, 0, 18, '…')) ?></div>
            <div class="brand-sub">Admin Panel</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link <?= $cur==='index.php'?'active':'' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="nav-section">Orders</div>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="nav-link <?= $cur==='orders.php'?'active':'' ?>">
            <i class="bi bi-bag-check"></i> All Orders
            <?php if ($pending): ?><span class="badge bg-danger"><?= $pending ?></span><?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>/admin/reservations.php" class="nav-link <?= $cur==='reservations.php'?'active':'' ?>">
            <i class="bi bi-calendar-check"></i> Reservations
            <?php if ($pendingRes): ?><span class="badge bg-warning text-dark"><?= $pendingRes ?></span><?php endif; ?>
        </a>

        <div class="nav-section">Menu</div>
        <a href="<?= BASE_URL ?>/admin/menu.php" class="nav-link <?= $cur==='menu.php'?'active':'' ?>">
            <i class="bi bi-journal-text"></i> Menu Items
        </a>
        <a href="<?= BASE_URL ?>/admin/categories.php" class="nav-link <?= $cur==='categories.php'?'active':'' ?>">
            <i class="bi bi-grid-3x3-gap"></i> Categories
        </a>

        <div class="nav-section">Content</div>
        <a href="<?= BASE_URL ?>/admin/reviews.php" class="nav-link <?= $cur==='reviews.php'?'active':'' ?>">
            <i class="bi bi-chat-quote"></i> Reviews
        </a>

        <div class="nav-section">Config</div>
        <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-link <?= $cur==='settings.php'?'active':'' ?>">
            <i class="bi bi-gear"></i> Settings
        </a>

        <hr class="sidebar-divider">
        <a href="<?= BASE_URL ?>/" class="nav-link" target="_blank">
            <i class="bi bi-box-arrow-up-right"></i> View Site
        </a>
        <a href="<?= BASE_URL ?>/admin/logout.php" class="nav-link" style="color:#fc8181;">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </nav>
</aside>

<!-- MAIN -->
<div class="admin-main">
    <!-- TOPBAR -->
    <div class="admin-topbar">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <h5 class="topbar-title me-auto"><?= htmlspecialchars($adminTitle ?? 'Dashboard') ?></h5>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-sm btn-outline-secondary position-relative">
            <i class="bi bi-bag-check"></i>
            <?php if ($pending): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem"><?= $pending ?></span><?php endif; ?>
        </a>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($adminName) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/admin/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="admin-content">
        <?php showFlash(); ?>
