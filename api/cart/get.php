<?php
/**
 * API Cart Get - GET /api/cart/get.php
 * Mendapatkan isi keranjang lengkap dengan total
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET');
    $user = require_buyer();
    $pdo = db();

    session_start_secure();
    $cart = $_SESSION['cart'] ?? [];

    $items = [];
    $cartCount = 0;
    $subtotal = 0;

    foreach ($cart as $key => $cartItem) {
        [$pid, $vid] = explode(':', $key);
        $stmt = $pdo->prepare("
            SELECT p.name, p.base_price, p.cover_image, v.size, v.color, v.price_adjustment, v.sku, v.stock_qty
            FROM products p
            JOIN product_variants v ON p.id = v.product_id
            WHERE p.id = ? AND v.id = ? AND p.is_active = 1 AND v.is_active = 1
        ");
        $stmt->execute([$pid, $vid]);
        $detail = $stmt->fetch();

        if ($detail) {
            $unitPrice = (int)$detail['base_price'] + (int)$detail['price_adjustment'];
            $lineTotal = $unitPrice * $cartItem['quantity'];
            $subtotal += $lineTotal;
            $cartCount += $cartItem['quantity'];
            $items[] = [
                'product_id' => $pid,
                'variant_id' => $vid,
                'name' => $detail['name'],
                'cover' => $detail['cover_image'],
                'size' => $detail['size'],
                'color' => $detail['color'],
                'sku' => $detail['sku'],
                'quantity' => $cartItem['quantity'],
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'stock' => (int)$detail['stock_qty'],
            ];
        }
    }

    // Get shipping rates
    $stmt = $pdo->query("SELECT id, area, service_name, fee FROM shipping_rates WHERE is_active = 1 ORDER BY area, fee");
    $shippingRates = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => [
            'cart_count' => $cartCount,
            'subtotal' => $subtotal,
            'items' => $items,
            'shipping_rates' => $shippingRates,
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Cart Get');
}