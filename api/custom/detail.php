<?php
/**
 * API Custom Detail - GET /api/custom/detail.php?id=...
 * Milik sendiri, atau admin.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET');
    $user = require_login();
    $pdo = db();
    $id = mv_resource_id([], 'id');
    if ($id === '') mv_fail('ID custom request diperlukan', 400);

    $stmt = $pdo->prepare("
        SELECT cr.id, cr.code, cr.user_id, cr.product_id, cr.size, cr.color, cr.quantity,
               IF(cr.design_file_path IS NOT NULL AND cr.design_file_path != '', 1, 0) AS has_design,
               cr.design_file_name, cr.design_notes, cr.status,
               cr.quoted_unit_price, cr.admin_note,
               cr.created_at, cr.updated_at,
               p.name AS product_name, p.cover_image AS product_cover, p.base_price,
               (SELECT v.id FROM product_variants v
                 WHERE v.product_id = cr.product_id AND v.size = cr.size AND v.color = cr.color AND v.is_active = 1
                 LIMIT 1) AS variant_id
        FROM custom_requests cr
        JOIN products p ON p.id = cr.product_id
        WHERE cr.id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row || ((string) $row['user_id'] !== (string) $user['id'] && $user['role'] !== 'admin')) {
        mv_fail('Custom request tidak ditemukan', 404);
    }
    mv_json(['success' => true, 'data' => $row]);
} catch (Throwable $e) {
    mv_server_error($e, 'Custom Detail');
}
