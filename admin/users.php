<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin(); // hanya admin yang boleh membuka halaman ini (sebelumnya hanya dicek di API)

$pageTitle = 'Admin Pengguna - MerchVerse';
$isAdminPage = true;
$activeNav = 'admin';
$adminNav = 'users';
include "../includes/header.php";
include "../includes/admin_nav.php";
?>

<section class="section">
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Pengelolaan Akun</span>
                <h1>Kelola Pengguna</h1>
                <p class="muted">Buat, ubah, atau nonaktifkan akun pengguna (pembeli/admin).</p>
            </div>
            <button class="btn btn--primary btn--sm" id="btn-add-user" type="button">+ Tambah Pengguna</button>
        </div>

        <div class="panel">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Terdaftar</th><th>Aksi</th></tr>
                    </thead>
                    <tbody id="admin-users-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>