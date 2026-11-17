<?php
// Halaman daftar permintaan custom ada di custom/status.php (dipakai juga oleh JS).
// File ini dipertahankan agar tautan lama di menu pengguna tetap berfungsi.
require_once __DIR__ . '/includes/helpers.php';
header('Location: ' . base_url('custom/status.php'));
exit;
