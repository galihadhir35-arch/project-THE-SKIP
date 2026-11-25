<?php
/**
 * API Cart Add - POST /api/cart/add.php
 * Menambah item ke keranjang (validasi stok server-side)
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
    $quantity = max(1, (int)($input['quantity'] ?? 1));

    if (!$productId || !$variantId) {
        mv_fail('Produk dan varian wajib diisi', 400);
    }

    // Validate product & variant
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.product_type, p.base_price,
               v.id as variant_id, v.sku, v.size, v.color, v.price_adjustment, v.stock_qty, v.is_active
        FROM products p
        JOIN product_variants v ON p.id = v.product_id
        WHERE p.id = ? AND v.id = ? AND p.is_active = 1 AND v.is_active = 1
    ");
    $stmt->execute([$productId, $variantId]);
    $item = $stmt->fetch();

    if (!$item) {
        mv_fail('Produk atau varian tidak ditemukan', 404);
    }

    if ($item['product_type'] === 'custom_base') {
        mv_fail('Produk custom dipesan melalui Custom Studio', 400);
    }

    // Check stock
    if ($item['stock_qty'] < $quantity) {
        mv_fail('Stok tidak mencukupi', 409, ['errors' => ['quantity' => "Stok tersedia: {$item['stock_qty']}"]]);
    }

    // Get or create cart session (we'll use a simple approach: store in session for now)
    // In production, you might want a carts table. For this MVP, we'll use server-side session cart.
    session_start_secure();

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $cartKey = $productId . ':' . $variantId;

    if (isset($_SESSION['cart'][$cartKey])) {
        $newQty = $_SESSION['cart'][$cartKey]['quantity'] + $quantity;
        if ($newQty > $item['stock_qty']) {
            mv_fail('Kuantitas melebihi stok', 409, ['errors' => ['quantity' => "Maksimal {$item['stock_qty']} item"]]);
        }
        $_SESSION['cart'][$cartKey]['quantity'] = $newQty;
    } else {
        $_SESSION['cart'][$cartKey] = [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $quantity,
        ];
    }

    // Hitung total item di keranjang (item baru sudah termasuk di session)
    $cartCount = 0;
    foreach ($_SESSION['cart'] as $cartItem) {
        $cartCount += $cartItem['quantity'];
    }

    // Return updated cart info
    $stmt = $pdo->prepare("SELECT base_price FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    $unitPrice = (int)$product['base_price'] + (int)$item['price_adjustment'];

    echo json_encode([
        'success' => true,
        'message' => "{$item['name']} ditambahkan ke keranjang",
        'data' => [
            'cart_count' => $cartCount,
            'added' => [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $quantity,
            ]
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Cart Add');
}