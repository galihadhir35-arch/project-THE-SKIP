<?php
/**
 * API Custom List - GET /api/custom/list.php
 * Mendapatkan daftar custom request pengguna yang login
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET');
    $user = require_login();
    $pdo = db();
    $userId = $user['id'];

    $stmt = $pdo->prepare("
        SELECT
            cr.id,
            cr.code,
            cr.product_id,
            cr.size,
            cr.color,
            cr.quantity,
            IF(cr.design_file_path IS NOT NULL AND cr.design_file_path != '', 1, 0) AS has_design,
            cr.design_file_name,
            cr.design_notes,
            cr.status,
            cr.quoted_unit_price,
            cr.admin_note,
            cr.created_at,
            cr.updated_at,
            p.name as product_name,
            p.cover_image as product_cover,
            p.product_type
        FROM custom_requests cr
        JOIN products p ON p.id = cr.product_id
        WHERE cr.user_id = ?
        ORDER BY cr.created_at DESC
    ");
    $stmt->execute([$userId]);
    $requests = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $requests
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Custom List');
}