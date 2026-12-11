<?php
/**
 * API Custom Submit - POST /api/custom/submit.php
 * Kirim permintaan custom (status awal: submitted). Harga final ditetapkan admin.
 * Input: product_id, variant_id, quantity, design_file (dari upload-design.php), design_name, notes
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
    $user = require_buyer();
    $pdo = db();

    $in = mv_input();
    $productId = mv_resource_id($in, 'product_id');
    $variantId = mv_resource_id($in, 'variant_id');
    $quantity = (int) ($in['quantity'] ?? 0);
    $designFile = trim((string) ($in['design_file_path'] ?? ''));
    $designName = mb_substr(trim((string) ($in['design_name'] ?? '')), 0, 255);
    $notes = mb_substr(trim((string) ($in['notes'] ?? '')), 0, 2000);

    if ($productId === '' || $variantId === '' || $quantity < 1 || $quantity > 500) {
        mv_fail('Produk, varian, dan jumlah (1–500) wajib diisi', 400);
    }
    if ($designFile === '' || strpos($designFile, 'designs/') !== 0 || strpos($designFile, '..') !== false) {
        mv_fail('File desain tidak valid', 400);
    }
    if (mv_storage_resolve($designFile) === null) {
        mv_fail('File desain tidak ditemukan. Unggah ulang desain Anda.', 400);
    }

    $stmt = $pdo->prepare("
        SELECT p.id, p.product_type, v.size, v.color, v.stock_qty
        FROM products p JOIN product_variants v ON v.product_id = p.id
        WHERE p.id = ? AND v.id = ? AND p.is_active = 1 AND v.is_active = 1
    ");
    $stmt->execute([$productId, $variantId]);
    $item = $stmt->fetch();
    if (!$item) mv_fail('Produk atau varian tidak ditemukan', 404);
    if ($item['product_type'] !== 'custom_base') mv_fail('Produk bukan produk custom base', 400);
    if ((int) $item['stock_qty'] < $quantity) mv_fail('Jumlah melebihi stok yang tersedia', 409);

    // Batasi jumlah custom request aktif per pengguna untuk mencegah penumpukan spam/storage
    $activeStmt = $pdo->prepare("
        SELECT COUNT(*) FROM custom_requests
        WHERE user_id = ? AND status IN ('submitted', 'under_review', 'revision_requested', 'approved')
    ");
    $activeStmt->execute([$user['id']]);
    if ((int) $activeStmt->fetchColumn() >= 10) {
        mv_fail('Batas maksimal 10 permintaan custom aktif tercapai. Selesaikan atau batalkan permintaan sebelumnya.', 409);
    }

    $requestId = mv_id('cr_');
    $code = 'CR-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

    $pdo->prepare("
        INSERT INTO custom_requests
            (id, code, user_id, product_id, size, color, quantity, design_file_path, design_file_name, design_notes, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', NOW())
    ")->execute([$requestId, $code, $user['id'], $productId, $item['size'], $item['color'], $quantity, $designFile, $designName ?: null, $notes ?: null]);

    mv_json([
        'success' => true,
        'message' => 'Permintaan custom berhasil dikirim. Menunggu review admin.',
        'data' => ['request_id' => $requestId, 'code' => $code, 'status' => 'submitted'],
    ], 201);
} catch (Throwable $e) {
    mv_server_error($e, 'Custom Submit');
}
