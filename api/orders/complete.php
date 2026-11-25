<?php
/**
 * API Order Complete - POST /api/orders/complete.php
 * Pembeli mengonfirmasi pesanan sudah diterima (shipped -> completed).
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        mv_fail('Method not allowed', 405);
    }
    require_csrf_or_die();
    $user = require_login();
    $pdo = db();

    $orderId = mv_resource_id(mv_input(), 'order_id');
    if ($orderId === '') {
        mv_fail('Order ID wajib diisi', 400);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id, user_id, status FROM orders WHERE id = ? FOR UPDATE");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order || (string) $order['user_id'] !== (string) $user['id']) {
            $pdo->rollBack();
            mv_fail('Order tidak ditemukan', 404);
        }
        if ($order['status'] !== 'shipped') {
            $pdo->rollBack();
            mv_fail('Hanya pesanan berstatus dikirim yang dapat dikonfirmasi diterima', 409);
        }

        $pdo->prepare("UPDATE orders SET status = 'completed', updated_at = NOW() WHERE id = ?")->execute([$orderId]);
        $pdo->prepare("
            INSERT INTO order_status_history (id, order_id, old_status, new_status, changed_by, note, created_at)
            VALUES (?, ?, 'shipped', 'completed', ?, 'Pembeli mengonfirmasi pesanan diterima.', NOW())
        ")->execute([mv_id('h_'), $orderId, $user['id']]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    mv_json(['success' => true, 'message' => 'Pesanan ditandai selesai.', 'data' => ['order_id' => $orderId, 'status' => 'completed']]);

} catch (Throwable $e) {
    mv_server_error($e, 'Order Complete');
}
