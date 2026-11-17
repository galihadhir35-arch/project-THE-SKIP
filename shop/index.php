<?php
// Katalog ada di /shop.php. File ini hanya meneruskan agar URL /shop/ tidak menduplikasi halaman.
require_once __DIR__ . '/../includes/helpers.php';
header('Location: ' . base_url('shop.php'));
exit;
