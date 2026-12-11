<?php
/**
 * API Order Detail - GET /api/orders/detail.php?id=XXX
 * Detail pesanan milik pengguna yang login (item diambil dari snapshot order_items).
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET');
    $user = require_buyer();
    $pdo = db();

    $orderId = mv_resource_id([], 'id');
    if ($orderId === '') {
        mv_fail('Order ID wajib diisi', 400);
    }

    $stmt = $pdo->prepare("
        SELECT o.*,
               sr.area AS shipping_area, sr.service_name AS shipping_service
        FROM orders o
        LEFT JOIN shipping_rates sr ON o.shipping_rate_id = sr.id
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$orderId, $user['id']]);
    $order = $stmt->fetch();
    if (!$order) {
        mv_fail('Order tidak ditemukan', 404);
    }

    // Snapshot saat checkout: tetap tampil walau produk/varian kemudian dihapus.
    $stmt = $pdo->prepare("
        SELECT oi.id, oi.product_id, oi.variant_id,
               oi.product_name_snapshot AS name, oi.sku_snapshot AS sku,
               oi.size_snapshot AS size, oi.color_snapshot AS color,
               oi.quantity, oi.unit_price, oi.line_total,
               p.cover_image
        FROM order_items oi
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT id, order_id, method, amount, status, proof_file_name,
               submitted_at, verified_at, rejection_note, created_at, updated_at
        FROM payments
        WHERE order_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$orderId]);
    $payments = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT osh.new_status, osh.old_status, osh.note, osh.created_at,
               u.name AS changed_by_name
        FROM order_status_history osh
        LEFT JOIN users u ON osh.changed_by = u.id
        WHERE osh.order_id = ?
        ORDER BY osh.created_at ASC
    ");
    $stmt->execute([$orderId]);
    $history = $stmt->fetchAll();

    mv_json([
        'success' => true,
        'data' => [
            'order' => $order,
            'items' => $items,
            'payments' => $payments,
            'history' => $history,
        ],
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Order Detail');
}
