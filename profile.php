<?php
$pageTitle = 'Profil Saya - MerchVerse';
$activeNav = 'profile';
include "includes/header.php";
?>

<section class="section">
    <div class="container">
        <div class="page-head">
            <div>
                <h1>Profil Saya</h1>
                <p class="muted">Kelola informasi akun dan preferensi Anda.</p>
            </div>
        </div>

        <div class="panel" style="max-width: 600px;">
            <h2 class="panel__title">Informasi Akun</h2>

            <div class="alert alert--error" id="profile-error" hidden></div>
            <div class="alert alert--success" id="profile-success" hidden></div>

            <form id="profile-form">
                <div class="form-group">
                    <label for="profile-name">Nama Lengkap</label>
                    <input id="profile-name" type="text" class="form-control" required autocomplete="name">
                </div>

                <div class="form-group">
                    <label for="profile-email">Email</label>
                    <input id="profile-email" type="email" class="form-control" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="profile-username">Username</label>
                    <input id="profile-username" type="text" class="form-control" required autocomplete="username" readonly>
                    <p class="form-hint">Username tidak dapat diubah setelah registrasi.</p>
                </div>

                <div class="form-group">
                    <label for="profile-role">Role</label>
                    <input id="profile-role" type="text" class="form-control" readonly>
                    <p class="form-hint">Role ditentukan sistem (buyer/admin).</p>
                </div>

                <button type="submit" class="btn btn--primary mt-m">Simpan Perubahan</button>
            </form>

            <hr class="mt-l mb-l">

            <h3 class="mb-s">Ubah Password</h3>
            <form id="password-form">
                <div class="form-group">
                    <label for="current-password">Password Saat Ini</label>
                    <input id="current-password" type="password" class="form-control" required autocomplete="current-password">
                </div>

                <div class="form-group">
                    <label for="new-password">Password Baru</label>
                    <input id="new-password" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="confirm-new-password">Konfirmasi Password Baru</label>
                    <input id="confirm-new-password" type="password" class="form-control" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn--outline mt-m">Ubah Password</button>
            </form>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>