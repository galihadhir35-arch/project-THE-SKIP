<?php
/**
 * API Orders List - GET /api/orders/list.php
 * Mendapatkan daftar pesanan pengguna yang login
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
            o.id,
            o.order_code,
            o.order_type,
            o.status,
            o.subtotal,
            o.shipping_fee,
            o.total,
            sr.area as shipping_area,
            sr.service_name as shipping_service,
            o.courier_name,
            o.tracking_number,
            o.recipient_name,
            o.recipient_phone,
            o.recipient_address,
            o.recipient_city,
            o.recipient_postal,
            o.created_at,
            o.custom_request_id,
            p.status as payment_status,
            p.amount as payment_amount,
            p.verified_at,
            p.submitted_at
        FROM orders o
        LEFT JOIN payments p ON p.order_id = o.id
        LEFT JOIN shipping_rates sr ON sr.id = o.shipping_rate_id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll();

    // Get items for each order
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("
            SELECT
                oi.id,
                oi.product_name_snapshot as name,
                oi.size_snapshot as size,
                oi.color_snapshot as color,
                oi.quantity,
                oi.unit_price,
                oi.variant_id,
                oi.product_id
            FROM order_items oi
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll();

        // Get status history
        $stmt = $pdo->prepare("
            SELECT new_status, old_status, note, created_at
            FROM order_status_history
            WHERE order_id = ?
            ORDER BY created_at ASC
        ");
        $stmt->execute([$order['id']]);
        $order['history'] = $stmt->fetchAll();
    }

    echo json_encode([
        'success' => true,
        'data' => $orders
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Orders List');
}