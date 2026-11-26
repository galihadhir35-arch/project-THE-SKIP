<?php
/**
 * API Admin Upload Gambar Produk - POST /api/admin/upload-product-image.php
 * Menyimpan foto produk ke assets/images/products/ dan mengembalikan path relatif
 * yang dipakai field cover/cover_image pada /api/admin/products.php.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    require_admin();
    require_csrf_or_die();

    if (!isset($_FILES['cover_image'])) {
        mv_fail('Tidak ada gambar yang diunggah', 400);
    }

    [$ext] = mv_validate_image_upload(
        $_FILES['cover_image'],
        5 * 1024 * 1024,
        ['image/jpeg', 'image/png', 'image/webp'],
        ['jpg', 'jpeg', 'png', 'webp']
    );

    $dir = __DIR__ . '/../../assets/images/products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        mv_fail('Gagal membuat direktori gambar', 500);
    }

    $filename = 'product-' . date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $dir . '/' . $filename)) {
        mv_fail('Gagal menyimpan gambar', 500);
    }
    @chmod($dir . '/' . $filename, 0644);

    mv_json([
        'success' => true,
        'message' => 'Gambar produk berhasil diunggah',
        'data' => ['path' => 'images/products/' . $filename],
    ]);
} catch (Throwable $e) {
    mv_server_error($e, 'Admin Upload Product Image');
}
