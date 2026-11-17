<?php
// Riwayat pesanan ada di /orders.php. File ini hanya meneruskan agar tidak ada halaman duplikat.
require_once __DIR__ . '/../includes/helpers.php';
header('Location: ' . base_url('orders.php'));
exit;
