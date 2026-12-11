<?php
/**
 * API Checkout Create Order - POST /api/checkout/create-order.php
 *
 * Dua mode:
 *  1. Keranjang (default)      -> item diambil dari session cart, harga dari DB.
 *  2. Custom (custom_request_id) -> item dari custom request milik user yang
 *                                   sudah di-approve admin (harga = quoted_unit_price).
 *
 * Harga SELALU dihitung server; unit_price dari klien diabaikan.
 * Pembuatan order + pengurangan stok dilakukan atomik oleh sp_create_order.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        mv_fail('Method not allowed', 405);
    }
    require_csrf_or_die();
    $user = require_buyer();
    $pdo = db();

    $input = mv_input();

    // Penerima: dukung objek bersarang "recipient" (dipakai front-end) maupun field datar.
    $rec = is_array($input['recipient'] ?? null) ? $input['recipient'] : [];
    $pick = static function (string $key, string $flat) use ($rec, $input): string {
        $v = $rec[$key] ?? ($input[$flat] ?? '');
        return is_scalar($v) ? trim((string) $v) : '';
    };
    $recipient = [
        'name'    => $pick('name', 'recipient_name'),
        'phone'   => $pick('phone', 'recipient_phone'),
        'address' => $pick('address', 'recipient_address'),
        'city'    => $pick('city', 'recipient_city'),
        'postal'  => $pick('postal', 'recipient_postal'),
    ];
    $rateId = mv_resource_id($input, 'shipping_rate_id');
    $customRequestId = mv_resource_id($input, 'custom_request_id');

    $errors = [];
    if (mb_strlen($recipient['name']) < 2 || mb_strlen($recipient['name']) > 100) $errors[] = 'Nama penerima wajib diisi (2–100 karakter).';
    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $recipient['phone'])) $errors[] = 'Nomor kontak tidak valid (8–20 digit).';
    if (mb_strlen($recipient['address']) < 8) $errors[] = 'Alamat pengiriman terlalu singkat.';
    if (mb_strlen($recipient['city']) < 2 || mb_strlen($recipient['city']) > 100) $errors[] = 'Kota/area wajib diisi.';
    if (mb_strlen($recipient['postal']) > 10) $errors[] = 'Kode pos maksimal 10 karakter.';
    if ($rateId === '') $errors[] = 'Pilih tarif pengiriman.';
    if ($errors) {
        mv_fail($errors[0], 400, ['errors' => $errors]);
    }

    $stmt = $pdo->prepare("SELECT id FROM shipping_rates WHERE id = ? AND is_active = 1");
    $stmt->execute([$rateId]);
    if (!$stmt->fetch()) {
        mv_fail('Metode pengiriman tidak valid', 400);
    }

    $items = [];
    $orderType = 'official';

    if ($customRequestId !== '') {
        // ---- Mode custom ----
        $orderType = 'custom';
        $stmt = $pdo->prepare("
            SELECT cr.id, cr.user_id, cr.product_id, cr.size, cr.color, cr.quantity, cr.status, cr.quoted_unit_price,
                   p.name AS product_name
            FROM custom_requests cr
            JOIN products p ON p.id = cr.product_id
            WHERE cr.id = ?
        ");
        $stmt->execute([$customRequestId]);
        $cr = $stmt->fetch();
        if (!$cr || (string) $cr['user_id'] !== (string) $user['id']) {
            mv_fail('Custom request tidak ditemukan', 404);
        }
        if ($cr['status'] !== 'approved' || (int) $cr['quoted_unit_price'] <= 0) {
            mv_fail('Penawaran belum disetujui admin atau sudah diproses', 409);
        }
        $stmt = $pdo->prepare("SELECT id, sku FROM product_variants WHERE product_id = ? AND size = ? AND color = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$cr['product_id'], $cr['size'], $cr['color']]);
        $variant = $stmt->fetch();
        if (!$variant) {
            mv_fail('Varian untuk custom request ini tidak tersedia lagi', 409);
        }
        $items[] = [
            'product_id' => $cr['product_id'],
            'variant_id' => $variant['id'],
            'quantity'   => (int) $cr['quantity'],
            'unit_price' => (int) $cr['quoted_unit_price'],
            'name'       => $cr['product_name'] . ' — Custom',
            'size'       => $cr['size'],
            'color'      => $cr['color'],
        ];
    } else {
        // ---- Mode keranjang ----
        session_start_secure();
        $cart = $_SESSION['cart'] ?? [];
        if (!$cart) {
            mv_fail('Keranjang kosong', 400);
        }
        $q = $pdo->prepare("
            SELECT p.id AS product_id, p.name, p.base_price, p.product_type,
                   v.id AS variant_id, v.size, v.color, v.price_adjustment, v.stock_qty
            FROM products p
            JOIN product_variants v ON v.product_id = p.id
            WHERE p.id = ? AND v.id = ? AND p.is_active = 1 AND v.is_active = 1
        ");
        foreach ($cart as $key => $cartItem) {
            [$pid, $vid] = array_pad(explode(':', (string) $key, 2), 2, '');
            $q->execute([$pid, $vid]);
            $d = $q->fetch();
            if (!$d || $d['product_type'] !== 'official') {
                mv_fail('Ada produk di keranjang yang sudah tidak tersedia. Muat ulang keranjang Anda.', 409);
            }
            $qty = max(1, (int) $cartItem['quantity']);
            if ($d['stock_qty'] < $qty) {
                mv_fail("Stok tidak mencukupi untuk {$d['name']} ({$d['size']}/{$d['color']}). Tersedia: {$d['stock_qty']}", 409);
            }
            $items[] = [
                'product_id' => $d['product_id'],
                'variant_id' => $d['variant_id'],
                'quantity'   => $qty,
                'unit_price' => (int) $d['base_price'] + (int) $d['price_adjustment'],
                'name'       => $d['name'],
                'size'       => $d['size'],
                'color'      => $d['color'],
            ];
        }
    }

    // sp_create_order mengelola transaksinya sendiri (jangan dibungkus beginTransaction()).
    try {
        [$orderId, $orderCode, $error] = mv_call_create_order(
            $pdo, (string) $user['id'], $orderType, $items, $rateId, $recipient, $customRequestId !== '' ? $customRequestId : null
        );
    } catch (PDOException $e) {
        // Pelanggaran UNIQUE (mis. custom_request_id sudah dipakai) -> 409, bukan 500.
        if (($e->errorInfo[1] ?? 0) === 1062 || $e->getCode() === '23000') {
            mv_fail('Pesanan untuk custom request ini sudah pernah dibuat.', 409);
        }
        throw $e;
    }
    if ($error !== '' && $error !== null) {
        mv_fail($error, 409);
    }
    if (!$orderId) {
        mv_fail('Gagal membuat pesanan', 500);
    }

    if ($orderType === 'official') {
        $_SESSION['cart'] = [];
    }

    $stmt = $pdo->prepare("SELECT subtotal, shipping_fee, total, status, created_at FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch() ?: [];

    mv_json([
        'success' => true,
        'message' => 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.',
        'data' => [
            'order_id'     => $orderId,
            'order_code'   => $orderCode,
            'subtotal'     => (int) ($order['subtotal'] ?? 0),
            'shipping_fee' => (int) ($order['shipping_fee'] ?? 0),
            'total'        => (int) ($order['total'] ?? 0),
            'status'       => $order['status'] ?? 'awaiting_payment',
            'created_at'   => $order['created_at'] ?? date('Y-m-d H:i:s'),
        ],
    ], 201);

} catch (Throwable $e) {
    mv_server_error($e, 'Checkout Create Order');
}
