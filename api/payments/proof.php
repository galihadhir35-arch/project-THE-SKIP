<?php
/**
 * API Payment Proof Viewer - GET /api/payments/proof.php?order_id=XXX
 * Menyajikan gambar bukti pembayaran dari storage/ (yang diblokir akses langsung)
 * hanya untuk pemilik order atau admin.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';

try {
    mv_require_method('GET');
    $user = require_login();
    $pdo = db();

    $orderId = trim((string) ($_GET['order_id'] ?? ''));
    if ($orderId === '') {
        header('Content-Type: application/json; charset=utf-8');
        mv_fail('Order ID wajib diisi', 400);
    }

    $stmt = $pdo->prepare("
        SELECT o.user_id, p.proof_file_path, p.proof_file_name
        FROM orders o
        JOIN payments p ON p.order_id = o.id
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $row = $stmt->fetch();

    if (!$row || empty($row['proof_file_path'])
        || ((string) $row['user_id'] !== (string) $user['id'] && $user['role'] !== 'admin')) {
        header('Content-Type: application/json; charset=utf-8');
        mv_fail('Bukti pembayaran tidak ditemukan', 404);
    }

    mv_send_image($row['proof_file_path'], $row['proof_file_name'] ?: null);

} catch (Throwable $e) {
    header('Content-Type: application/json; charset=utf-8');
    mv_server_error($e, 'Payment Proof');
}
