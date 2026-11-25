<?php
/**
 * API Custom Design Viewer - GET /api/custom/file.php?id=<custom_request_id>
 * Menyajikan file desain dari storage/ (akses langsung diblokir .htaccess)
 * hanya untuk pemilik request atau admin.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';

try {
    mv_require_method('GET');
    $user = require_login();
    $pdo = db();

    $id = trim((string) ($_GET['id'] ?? ''));
    if ($id === '') {
        header('Content-Type: application/json; charset=utf-8');
        mv_fail('ID custom request diperlukan', 400);
    }

    $stmt = $pdo->prepare("SELECT user_id, design_file_path, design_file_name FROM custom_requests WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row || empty($row['design_file_path'])
        || ((string) $row['user_id'] !== (string) $user['id'] && $user['role'] !== 'admin')) {
        header('Content-Type: application/json; charset=utf-8');
        mv_fail('File desain tidak ditemukan', 404);
    }

    mv_send_image($row['design_file_path'], $row['design_file_name'] ?: null);

} catch (Throwable $e) {
    header('Content-Type: application/json; charset=utf-8');
    mv_server_error($e, 'Custom File');
}
