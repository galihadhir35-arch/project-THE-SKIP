<?php
/**
 * API Custom Estimate - POST /api/custom/estimate.php
 * Estimasi harga custom dari tabel harga server (bukan dari klien).
 * Input: product_id, variant_id (atau size+color), quantity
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
    require_buyer();
    $pdo = db();
    $config = require __DIR__ . '/../../config.php';

    $in = mv_input();
    $productId = mv_resource_id($in, 'product_id');
    $variantId = mv_resource_id($in, 'variant_id');
    $quantity = max(1, (int) ($in['quantity'] ?? 1));
    if ($productId === '' || $variantId === '') {
        mv_fail('Produk dan varian wajib diisi', 400);
    }

    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.product_type, p.base_price,
               v.id AS variant_id, v.size, v.color, v.price_adjustment, v.stock_qty
        FROM products p
        JOIN product_variants v ON v.product_id = p.id
        WHERE p.id = ? AND v.id = ? AND p.is_active = 1 AND v.is_active = 1
    ");
    $stmt->execute([$productId, $variantId]);
    $item = $stmt->fetch();

    if (!$item) mv_fail('Produk atau varian tidak ditemukan', 404);
    if ($item['product_type'] !== 'custom_base') mv_fail('Produk bukan produk custom base', 400);
    if ((int) $item['stock_qty'] < $quantity) {
        mv_fail('Stok tidak mencukupi', 409, ['errors' => ['quantity' => "Stok tersedia: {$item['stock_qty']}"]]);
    }

    $printFee = (int) ($config['custom']['print_fee'] ?? 35000);
    $basePrice = (int) $item['base_price'] + (int) $item['price_adjustment'];
    $perUnit = $basePrice + $printFee;

    mv_json([
        'success' => true,
        'data' => [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'product_name' => $item['name'],
            'size' => $item['size'],
            'color' => $item['color'],
            'quantity' => $quantity,
            'base_price' => $basePrice,
            'print_fee' => $printFee,
            'estimated_per_unit' => $perUnit,
            'estimated_total' => $perUnit * $quantity,
            'note' => 'Estimasi bukan harga final. Admin menetapkan harga final per unit saat review desain.',
        ],
    ]);
} catch (Throwable $e) {
    mv_server_error($e, 'Custom Estimate');
}
