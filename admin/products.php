<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin(); // hanya admin yang boleh membuka halaman ini (sebelumnya hanya dicek di API)

$pageTitle = 'Admin Produk - MerchVerse';
$isAdminPage = true;
$activeNav = 'admin';
$adminNav = 'products';
include "../includes/header.php";
include "../includes/admin_nav.php";
?>

<section class="section">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Katalog</span>
                <h1>Kelola Produk</h1>
                <p class="muted">Tambah, ubah harga/stok varian, unggulan, dan aktif/nonaktifkan produk.</p>
            </div>
            <button class="btn btn--primary btn--sm" id="btn-add-product" type="button">+ Tambah Produk</button>
        </div>

        <div class="toolbar">
            <div class="search-field">
                <span class="search-field__icon" aria-hidden="true"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="search" id="admin-product-search" class="form-control" placeholder="Cari produk, kategori, tipe&hellip;" aria-label="Cari produk">
            </div>
        </div>

        <div class="panel">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Foto</th><th>Produk</th><th>Kategori</th><th>Tipe</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody id="admin-products-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>