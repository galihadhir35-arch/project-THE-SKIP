<?php
/**
 * API Custom Upload Design - POST /api/custom/upload-design.php
 * Unggah desain (JPG/PNG/WebP, maks 5 MB). Mengembalikan path relatif untuk dipakai di submit.php.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    require_csrf_or_die();
    require_buyer();
    $config = require __DIR__ . '/../../config.php';
    $up = $config['upload']['designs'];

    if (!isset($_FILES['design'])) {
        mv_fail('Tidak ada file yang diunggah', 400);
    }
    [$ext, $mime] = mv_validate_image_upload($_FILES['design'], (int) $up['max_size'], $up['allowed_mimes'], $up['allowed_extensions']);
    $relative = mv_store_upload($_FILES['design'], 'designs', $ext);

    mv_json([
        'success' => true,
        'message' => 'File desain berhasil diunggah',
        'data' => [
            'file_path' => $relative,
            'original_name' => mb_substr(basename((string) $_FILES['design']['name']), 0, 255),
            'mime_type' => $mime,
            'size' => (int) $_FILES['design']['size'],
        ],
    ]);
} catch (Throwable $e) {
    mv_server_error($e, 'Custom Upload Design');
}
