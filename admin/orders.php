<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin(); // hanya admin yang boleh membuka halaman ini (sebelumnya hanya dicek di API)

$pageTitle = 'Admin Pesanan - MerchVerse';
$isAdminPage = true;
$activeNav = 'admin';
$adminNav = 'orders';
include "../includes/header.php";
include "../includes/admin_nav.php";
?>

<section class="section">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Pemenuhan</span>
                <h1>Kelola Pesanan</h1>
                <p class="muted">Perbarui status, kurir, dan nomor resi. Pesanan hanya dapat diproses setelah pembayaran terverifikasi.</p>
            </div>
            <div class="admin-filters">
                <input type="search" id="admin-order-search" class="form-control form-control--sm" placeholder="Cari kode, nama, email&hellip;" aria-label="Cari pesanan">
                            <select id="admin-order-filter" class="form-control form-control--sm" aria-label="Filter status pesanan">
                    <option value="all">Semua status</option>
                    <option value="awaiting_payment">Menunggu Pembayaran</option>
                    <option value="payment_review">Verifikasi Pembayaran</option>
                    <option value="processing">Diproses</option>
                    <option value="shipped">Dikirim</option>
                    <option value="completed">Selesai</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
                <label class="visually-hidden" for="admin-order-from">Dari tanggal</label>
                <input type="date" id="admin-order-from" class="form-control form-control--sm" aria-label="Dari tanggal">
                <label class="visually-hidden" for="admin-order-to">Sampai tanggal</label>
                <input type="date" id="admin-order-to" class="form-control form-control--sm" aria-label="Sampai tanggal">
                <a id="admin-order-export" class="btn btn--outline btn--sm" href="/merchverse/api/admin/orders.php?export=csv">Ekspor CSV</a>
            </div>
        </div>

        <div class="panel">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Kode</th><th>Pembeli</th><th>Tipe</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Resi</th><th>Aksi</th></tr>
                    </thead>
                    <tbody id="admin-orders-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>