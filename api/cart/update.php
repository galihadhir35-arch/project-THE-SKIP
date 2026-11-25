<?php
/**
 * API Cart Update - POST /api/cart/update.php
 * Memperbarui kuantitas item keranjang atau menghapus item
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    require_csrf_or_die();
    $user = require_buyer();
    $pdo = db();

    $input = mv_input();

    $productId = $input['product_id'] ?? '';
    $variantId = $input['variant_id'] ?? '';
    $quantity = isset($input['quantity']) ? (int)$input['quantity'] : 1;
    $action = $input['action'] ?? 'update'; // update | remove

    if (!$productId || !$variantId) {
        mv_fail('Produk dan varian wajib diisi', 400);
    }

    session_start_secure();
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $cartKey = $productId . ':' . $variantId;

    if (!isset($_SESSION['cart'][$cartKey])) {
        mv_fail('Item tidak ada di keranjang', 404);
    }

    if ($action === 'remove' || $quantity < 1) {
        unset($_SESSION['cart'][$cartKey]);
    } else {
        // Validate stock
        $stmt = $pdo->prepare("SELECT stock_qty FROM product_variants WHERE id = ? AND is_active = 1");
        $stmt->execute([$variantId]);
        $variant = $stmt->fetch();

        if (!$variant) {
            mv_fail('Varian tidak ditemukan', 404);
        }

        if ($quantity > $variant['stock_qty']) {
            mv_fail('Kuantitas melebihi stok', 409, ['errors' => ['quantity' => "Stok tersedia: {$variant['stock_qty']}"]]);
        }

        $_SESSION['cart'][$cartKey]['quantity'] = $quantity;
    }

    // Calculate cart totals
    $cartCount = 0;
    $subtotal = 0;
    $items = [];

    foreach ($_SESSION['cart'] as $key => $cartItem) {
        [$pid, $vid] = explode(':', $key);
        $stmt = $pdo->prepare("
            SELECT p.name, p.base_price, v.size, v.color, v.price_adjustment, v.sku
            FROM products p
            JOIN product_variants v ON p.id = v.product_id
            WHERE p.id = ? AND v.id = ?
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
                'size' => $detail['size'],
                'color' => $detail['color'],
                'sku' => $detail['sku'],
                'quantity' => $cartItem['quantity'],
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }
    }

    // Get shipping rates for checkout preview
    $stmt = $pdo->query("SELECT id, area, service_name, fee FROM shipping_rates WHERE is_active = 1 ORDER BY area, fee");
    $shippingRates = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'message' => $action === 'remove' ? 'Item dihapus dari keranjang' : 'Keranjang diperbarui',
        'data' => [
            'cart_count' => $cartCount,
            'subtotal' => $subtotal,
            'items' => $items,
            'shipping_rates' => $shippingRates,
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Cart Update');
}