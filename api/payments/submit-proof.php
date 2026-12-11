<?php
/**
 * API Payments Submit Proof - POST /api/payments/submit-proof.php
 * Pembeli mengunggah bukti pembayaran (simulasi) untuk pesanannya.
 * Boleh dikirim ulang bila admin menolak bukti sebelumnya.
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

$storedRelative = null;

try {
    mv_require_method('POST');
    require_csrf_or_die();
    $user = require_buyer();
    $pdo = db();
    $config = require __DIR__ . '/../../config.php';
    $up = $config['upload']['payment_proofs'];

    $orderId = trim((string) ($_POST['order_id'] ?? ''));
    if ($orderId === '') {
        mv_fail('Order ID wajib diisi', 400);
    }

    // Batasi frekuensi unggah ulang bukti per pengguna (anti-spam storage).
    $limitKey = 'upload_proof:' . $user['id'];
    $wait = mv_rate_limit_remaining($pdo, $limitKey, 20, 3600);
    if ($wait > 0) {
        $mins = max(1, (int) ceil($wait / 60));
        mv_fail("Terlalu banyak unggahan bukti pembayaran. Coba lagi dalam {$mins} menit.", 429);
    }
    if (!isset($_FILES['payment_proof'])) {
        mv_fail('Bukti pembayaran wajib diunggah', 400);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            SELECT o.id, o.order_code, o.status AS order_status, p.id AS payment_id, p.status AS payment_status
            FROM orders o
            JOIN payments p ON p.order_id = o.id
            WHERE o.id = ? AND o.user_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$orderId, $user['id']]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            mv_fail('Order tidak ditemukan', 404);
        }
        if (!in_array($row['order_status'], ['awaiting_payment', 'payment_review'], true)
            || !in_array($row['payment_status'], ['awaiting_proof', 'rejected', 'pending_verification'], true)) {
            $pdo->rollBack();
            mv_fail('Order tidak dalam status menunggu pembayaran', 409);
        }

        // Validasi file (ukuran, MIME asli, ekstensi) dengan helper bersama.
        [$ext] = mv_validate_image_upload($_FILES['payment_proof'], (int) $up['max_size'], $up['allowed_mimes'], $up['allowed_extensions']);
        $relative = mv_store_upload($_FILES['payment_proof'], 'payment-proofs', $ext);
        $storedRelative = $relative;

        $pdo->prepare("
            UPDATE payments
            SET proof_file_path = ?, proof_file_name = ?, status = 'pending_verification',
                submitted_at = NOW(), rejection_note = NULL, updated_at = NOW()
            WHERE id = ?
        ")->execute([$relative, mb_substr(basename((string) $_FILES['payment_proof']['name']), 0, 255), $row['payment_id']]);

        if ($row['order_status'] !== 'payment_review') {
            $pdo->prepare("UPDATE orders SET status = 'payment_review', updated_at = NOW() WHERE id = ?")->execute([$orderId]);
            $pdo->prepare("
                INSERT INTO order_status_history (id, order_id, old_status, new_status, changed_by, note, created_at)
                VALUES (?, ?, ?, 'payment_review', ?, 'Bukti pembayaran diunggah, menunggu verifikasi admin.', NOW())
            ")->execute([mv_id('h_'), $orderId, $row['order_status'], $user['id']]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        mv_storage_delete($storedRelative);
        throw $e;
    }

    mv_rate_limit_record($pdo, $limitKey);
    mv_json([
        'success' => true,
        'message' => 'Bukti pembayaran berhasil dikirim. Menunggu verifikasi admin.',
        'data' => [
            'order_id' => $orderId,
            'order_code' => $row['order_code'],
            'status' => 'payment_review',
            'payment_status' => 'pending_verification',
        ],
    ]);

} catch (Throwable $e) {
    mv_storage_delete($storedRelative);
    mv_server_error($e, 'Payments Submit Proof');
}
