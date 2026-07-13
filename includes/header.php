<?php
$s          = getAllSettings();
$logo       = logoImage();
$eateryName = $s['eatery_name']  ?? 'Akure Delight Eatery';
$tagline    = $s['tagline']      ?? 'Taste the Best of Akure';
$phone      = $s['phone']        ?? '08012345678';
$phone2     = $s['phone2']       ?? '';
$address    = $s['address']      ?? 'Akure, Ondo State';
$openTime   = $s['opening_time'] ?? '07:00';
$closeTime  = $s['closing_time'] ?? '22:00';
$whatsapp   = $s['whatsapp']     ?? '2348012345678';
$themeP     = $s['theme_primary']   ?? '#e63946';
$themeS     = $s['theme_secondary'] ?? '#f4a261';
$themeD     = $s['theme_dark']      ?? '#1d1d2c';
$openDisplay = date('g:iA', strtotime($openTime));
$closeDisplay= date('g:iA', strtotime($closeTime));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?><?= htmlspecialchars($eateryName) ?></title>
    <meta name="description" content="<?= htmlspecialchars($tagline) ?> — Fresh bakery, hearty meals, authentic shawarma, and delicious pizzas in Akure, Ondo State.">
    <meta name="theme-color" content="<?= htmlspecialchars($themeP) ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken()) ?>">
    <meta name="base-url" content="<?= htmlspecialchars(BASE_URL) ?>">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <!-- Dynamic Theme -->
    <style>
    :root {
        --primary:   <?= htmlspecialchars($themeP) ?>;
        --secondary: <?= htmlspecialchars($themeS) ?>;
        --dark:      <?= htmlspecialchars($themeD) ?>;
    }
    </style>
    <?= $extraHead ?? '' ?>
</head>
<body>

<!-- TOP BAR -->
<div class="top-bar d-none d-md-flex">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center py-1">
            <div class="d-flex gap-4 small">
                <span><i class="bi bi-geo-alt-fill me-1"></i><?= htmlspecialchars($address) ?></span>
                <span><i class="bi bi-clock-fill me-1"></i>Mon–Sun: <?= $openDisplay ?> – <?= $closeDisplay ?></span>
            </div>
            <div class="d-flex gap-3 small align-items-center">
                <a href="<?= BASE_URL ?>/about"><i class="bi bi-info-circle me-1"></i>About</a>
                <a href="tel:<?= htmlspecialchars($phone) ?>"><i class="bi bi-telephone-fill me-1"></i><?= htmlspecialchars($phone) ?></a>
                <a href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
            </div>
        </div>
    </div>
</div>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/">
            <?php if ($logo): ?>
            <img src="<?= $logo ?>" alt="<?= htmlspecialchars($eateryName) ?>" class="navbar-logo">
            <?php else: ?>
            <div class="brand-icon"><i class="bi bi-cup-hot-fill"></i></div>
            <div>
                <div class="brand-name"><?= htmlspecialchars($eateryName) ?></div>
                <div class="brand-sub">Eatery</div>
            </div>
            <?php endif; ?>
        </a>

        <div class="d-flex align-items-center gap-2 d-lg-none">
            <!-- Mobile cart -->
            <a href="<?= BASE_URL ?>/cart" class="btn btn-cart position-relative">
                <i class="bi bi-bag-fill"></i>
                <span class="cart-badge" id="cartBadgeMobile"><?= cartCount() ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
                    aria-controls="navMenu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto gap-1">
                <?php
                $curPage = basename($_SERVER['PHP_SELF'], '.php');
                ?>
                <li class="nav-item"><a class="nav-link <?= $curPage==='index'?'active':'' ?>" href="<?= BASE_URL ?>/"><i class="bi bi-house me-1"></i>Home</a></li>
                <li class="nav-item"><a class="nav-link <?= $curPage==='menu'?'active':'' ?>" href="<?= BASE_URL ?>/menu"><i class="bi bi-journal-text me-1"></i>Menu</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-grid me-1"></i>Categories
                    </a>
                    <ul class="dropdown-menu shadow-sm">
                        <?php foreach (getCategories() as $cat): ?>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/menu?category=<?= $cat['slug'] ?>">
                            <i class="bi <?= $cat['icon'] ?> me-2 text-primary"></i><?= htmlspecialchars($cat['name']) ?>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link <?= $curPage==='reservations'?'active':'' ?>" href="<?= BASE_URL ?>/reservations"><i class="bi bi-calendar-check me-1"></i>Reserve</a></li>
                <li class="nav-item"><a class="nav-link <?= $curPage==='track-order'?'active':'' ?>" href="<?= BASE_URL ?>/track-order"><i class="bi bi-search me-1"></i>Track Order</a></li>
                <li class="nav-item"><a class="nav-link <?= $curPage==='contact'?'active':'' ?>" href="<?= BASE_URL ?>/contact"><i class="bi bi-chat-dots me-1"></i>Contact</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                <!-- Desktop cart -->
                <a href="<?= BASE_URL ?>/cart" class="btn btn-cart position-relative d-none d-lg-flex">
                    <i class="bi bi-bag-fill"></i>
                    <span class="cart-badge" id="cartBadge"><?= cartCount() ?></span>
                </a>
                <!-- Auth -->
                <?php if (isLoggedIn()): ?>
                <div class="dropdown">
                    <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars(explode(' ',$_SESSION['user_name'] ?? 'Account')[0]) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/my-orders"><i class="bi bi-receipt me-2"></i>My Orders</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
                <?php else: ?>
                <a href="<?= BASE_URL ?>/login" class="btn btn-outline-primary btn-sm"><i class="bi bi-person me-1"></i>Login</a>
                <a href="<?= BASE_URL ?>/register" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- FLASH MESSAGE -->
<div class="container mt-2" id="flashContainer">
<?php showFlash(); ?>
</div>
