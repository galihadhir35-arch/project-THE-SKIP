<?php
$adminNav = $adminNav ?? '';
$adminTabs = [
    'dashboard' => ['label' => 'Dashboard', 'href' => '/merchverse/admin/dashboard.php'],
    'products' => ['label' => 'Produk', 'href' => '/merchverse/admin/products.php'],
    'orders' => ['label' => 'Pesanan', 'href' => '/merchverse/admin/orders.php'],
    'custom' => ['label' => 'Custom Request', 'href' => '/merchverse/admin/custom-requests.php'],
    'payments' => ['label' => 'Pembayaran', 'href' => '/merchverse/admin/payments.php'],
    'shipping' => ['label' => 'Ongkir', 'href' => '/merchverse/admin/shipping.php'],
    'users' => ['label' => 'Pengguna', 'href' => '/merchverse/admin/users.php'],
];
?>
<div class="admin-bar">
    <div class="container admin-bar__inner">
        <div class="admin-bar__title">
            <span class="badge badge--attention">Admin</span>
            <span>Panel Pengelolaan</span>
        </div>
        <nav class="admin-nav" aria-label="Navigasi admin">
            <?php foreach ($adminTabs as $key => $tab): ?>
                <a href="<?= htmlspecialchars($tab['href']) ?>" class="admin-nav__link <?= $adminNav === $key ? 'is-active' : '' ?>">
                    <?= htmlspecialchars($tab['label']) ?>
                    <span class="admin-nav__badge" data-admin-badge="<?= htmlspecialchars($key) ?>" hidden></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</div>