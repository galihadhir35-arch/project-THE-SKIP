<?php
/**
 * API Custom Action - POST /api/custom/action.php
 * Pembeli menolak penawaran (decline). Penerimaan dilakukan lewat checkout
 * (checkout/create-order.php dengan custom_request_id) agar alamat & ongkir ikut diisi.
 * Input: request_id, action = decline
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
    $user = require_login();
    $pdo = db();

    $in = mv_input();
    $requestId = mv_resource_id($in, 'request_id');
    $action = (string) ($in['action'] ?? '');
    if ($requestId === '') mv_fail('Request ID diperlukan', 400);
    if ($action !== 'decline') mv_fail('Aksi tidak valid. Terima penawaran lewat checkout.', 400);

    $stmt = $pdo->prepare("SELECT id, status FROM custom_requests WHERE id = ? AND user_id = ?");
    $stmt->execute([$requestId, $user['id']]);
    $row = $stmt->fetch();
    if (!$row) mv_fail('Custom request tidak ditemukan', 404);
    if ($row['status'] !== 'approved') mv_fail('Hanya penawaran berstatus disetujui yang dapat ditolak', 409);

    $pdo->prepare("UPDATE custom_requests SET status = 'rejected', updated_at = NOW() WHERE id = ?")->execute([$requestId]);
    mv_json(['success' => true, 'message' => 'Penawaran ditolak.']);
} catch (Throwable $e) {
    mv_server_error($e, 'Custom Action');
}
