<?php
require_once __DIR__ . '/auth.php';
mv_send_security_headers();
session_start_secure();
$user = auth_get_current_user();
$isLoggedIn = $user !== null;
$isAdmin = $user && $user['role'] === 'admin';
$csrfToken = generate_csrf_token();
$activeNav = $activeNav ?? '';
$navActive = static fn(string ...$keys): string => in_array($activeNav, $keys, true) ? ' is-active' : '';
$displayName = (string) ($user['name'] ?? 'User');
$initial = function_exists('mb_substr') ? mb_substr($displayName, 0, 1, 'UTF-8') : substr($displayName, 0, 1);
$initial = function_exists('mb_strtoupper') ? mb_strtoupper($initial, 'UTF-8') : strtoupper($initial);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <title><?= htmlspecialchars($pageTitle ?? 'MerchVerse') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link href="https://fonts.googleapis.com/css2?family=New+Rocker&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/merchverse/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body<?= !empty($bodyClass) ? ' class="' . htmlspecialchars($bodyClass) . '"' : '' ?>>
    <!-- Floating Pill Navbar (Desktop >=992px) -->
    <header class="floating-navbar d-none d-lg-flex" role="banner">
        <nav class="nav-pill" id="nav-pill" aria-label="Navigasi utama">
            <!-- Brand -->
            <a href="/merchverse/index.php" class="nav-brand" aria-label="MerchVerse Home">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                        <polyline points="2 17 12 22 22 17"></polyline>
                        <polyline points="2 12 12 17 22 12"></polyline>
                    </svg>
                </span>
                <span class="brand-text">THE SKIP</span>
                <span class="brand-sub">MERCHVERSE</span>
            </a>

            <!-- Navigation Links -->
            <div class="nav-links">
                <a href="/merchverse/index.php" class="nav-link<?= $navActive('home') ?>" data-page="home">
                    <i class="bi bi-house-door" aria-hidden="true"></i>
                    <span>Beranda</span>
                </a>
                <a href="/merchverse/shop.php" class="nav-link<?= $navActive('shop') ?>" data-page="shop">
                    <i class="bi bi-shop" aria-hidden="true"></i>
                    <span>Katalog</span>
                </a>
                <a href="/merchverse/custom/studio.php" class="nav-link<?= $navActive('custom') ?>" data-page="custom">
                    <i class="bi bi-palette" aria-hidden="true"></i>
                    <span>Custom Studio</span>
                </a>
                <a href="/merchverse/cart/index.php" class="nav-link nav-cart<?= $navActive('cart') ?>" data-page="cart" id="navCartLink">
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    <span>Keranjang</span>
                    <span class="cart-badge" id="navCartBadge" aria-label="Jumlah item di keranjang">0</span>
                </a>
                <?php if ($isLoggedIn): ?>
                    <a href="/merchverse/orders.php" class="nav-link<?= $navActive('orders') ?>" data-page="orders">
                        <i class="bi bi-box-seam" aria-hidden="true"></i>
                        <span>Pesanan</span>
                    </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <a href="/merchverse/admin/" class="nav-link<?= $navActive('admin') ?>" data-page="admin">
                        <i class="bi bi-speedometer2" aria-hidden="true"></i>
                        <span>Admin</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- User Actions -->
            <div class="nav-actions">
                <?php if ($isLoggedIn): ?>
                    <div class="dropdown">
                        <button class="nav-user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu pengguna">
                            <span class="user-avatar" aria-hidden="true"><?= e($initial) ?></span>
                            <span class="user-name d-none d-xl-inline"><?= e($displayName) ?></span>
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-user">
                            <li><h6 class="dropdown-header"><?= htmlspecialchars($user['name']) ?></h6></li>
                            <li><span class="dropdown-item-text text-muted small"><?= htmlspecialchars($user['email']) ?></span></li>
                            <li><span class="dropdown-item-text text-muted small">Role: <?= ucfirst($user['role']) ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/merchverse/orders.php"><i class="bi bi-box-seam me-2"></i>Pesanan Saya</a></li>
                            <li><a class="dropdown-item" href="/merchverse/custom-requests.php"><i class="bi bi-palette me-2"></i>Custom Requests</a></li>
                            <li><a class="dropdown-item" href="/merchverse/profile.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                            <?php if ($isAdmin): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/merchverse/admin/"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="/merchverse/api/auth/logout.php" method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="/merchverse/login.php" class="btn btn-outline-nav" data-page="login">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Masuk</span>
                    </a>
                    <a href="/merchverse/register.php" class="btn btn-primary-nav" data-page="register">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                        <span>Daftar</span>
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Floating Bottom Tab Bar (Mobile <992px) -->
    <footer class="floating-tabbar d-lg-none" role="navigation" aria-label="Navigasi mobile">
        <a href="/merchverse/index.php" class="tab-item<?= $navActive('home') ?>" data-page="home" aria-label="Beranda">
            <i class="bi bi-house-door" aria-hidden="true"></i>
            <span>Beranda</span>
        </a>
        <a href="/merchverse/shop.php" class="tab-item<?= $navActive('shop') ?>" data-page="shop" aria-label="Toko">
            <i class="bi bi-shop" aria-hidden="true"></i>
            <span>Toko</span>
        </a>
        <a href="/merchverse/custom/studio.php" class="tab-item tab-center<?= $navActive('custom') ?>" data-page="custom" aria-label="Custom Studio">
            <div class="tab-center-btn" aria-hidden="true">
                <i class="bi bi-palette"></i>
            </div>
        </a>
        <a href="/merchverse/cart/index.php" class="tab-item<?= $navActive('cart') ?>" data-page="cart" aria-label="Keranjang">
            <i class="bi bi-bag" aria-hidden="true"></i>
            <span>Keranjang</span>
            <span class="tab-badge" id="tabCartBadge" aria-label="Jumlah item">0</span>
        </a>
        <?php if ($isLoggedIn): ?>
            <a href="/merchverse/profile.php" class="tab-item<?= $navActive('profile') ?>" data-page="profile" aria-label="Profil">
                <i class="bi bi-person" aria-hidden="true"></i>
                <span>Profil</span>
            </a>
        <?php else: ?>
            <a href="/merchverse/login.php" class="tab-item<?= $navActive('auth') ?>" data-page="login" aria-label="Masuk">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                <span>Masuk</span>
            </a>
        <?php endif; ?>
    </footer>

    <!-- Main Content Wrapper -->
    <main class="main-content" role="main">
        <div class="container-fluid px-3 px-md-4 py-4">
