<?php
/**
 * API Admin Payments - GET, PUT /api/admin/payments.php
 * Verifikasi pembayaran (hanya admin)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET', 'PUT');
    require_admin();
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // List payments or get single
        $paymentId = $_GET['id'] ?? null;

        if ($paymentId) {
            $stmt = $pdo->prepare("
                SELECT p.*, o.order_code, o.user_id, u.name as username, u.email,
                       o.subtotal, o.shipping_fee, o.total, o.status as order_status
                FROM payments p
                JOIN orders o ON p.order_id = o.id
                JOIN users u ON o.user_id = u.id
                WHERE p.id = ?
            ");
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch();

            if (!$payment) {
                mv_fail('Pembayaran tidak ditemukan', 404);
            }

            echo json_encode(['success' => true, 'data' => $payment]);
            exit;
        }

        // List with pagination
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = mv_query_string('q');
        $status = $_GET['status'] ?? 'all';

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(o.order_code LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
            $st = "%$search%";
            $params[] = $st; $params[] = $st; $params[] = $st;
        }
        if ($status !== 'all') {
            $where[] = "p.status = ?";
            $params[] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "
            SELECT COUNT(*) FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON o.user_id = u.id
            $whereSql
        ";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $sql = "
            SELECT p.*, o.order_code, o.user_id, u.name as username, u.email,
                   o.subtotal, o.shipping_fee, o.total, o.status as order_status
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON o.user_id = u.id
            $whereSql
            ORDER BY p.created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $payments,
            'meta' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        exit;
    }

    if ($method === 'PUT') {
        // Update payment status (verify/reject)
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $paymentId = $input['id'] ?? ($_GET['id'] ?? '');
        $newStatus = $input['status'] ?? ''; // 'verified' or 'rejected'
        $rejectionNote = mb_substr(trim((string) ($input['rejection_note'] ?? '')), 0, 2000);

        if (!$paymentId || !$newStatus) {
            mv_fail('Payment ID dan status wajib diisi', 400);
        }

        if (!in_array($newStatus, ['verified', 'rejected'], true)) {
            mv_fail('Status tidak valid (verified/rejected)', 400);
        }

        if ($newStatus === 'rejected' && !$rejectionNote) {
            mv_fail('Catatan penolakan wajib diisi', 400);
        }

        session_start_secure();
        $adminId = $_SESSION['user_id'];

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                SELECT p.*, o.status AS order_status
                FROM payments p
                JOIN orders o ON o.id = p.order_id
                WHERE p.id = ?
                FOR UPDATE
            ");
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch();

            if (!$payment) {
                $pdo->rollBack();
                mv_fail('Pembayaran tidak ditemukan', 404);
            }

            if ($payment['status'] !== 'pending_verification') {
                $pdo->rollBack();
                mv_fail('Hanya pembayaran berstatus "menunggu verifikasi" yang dapat diverifikasi/ditolak', 409);
            }

            if (!in_array($payment['order_status'], ['awaiting_payment', 'payment_review'], true)) {
                $pdo->rollBack();
                mv_fail('Status pesanan tidak valid untuk verifikasi pembayaran', 409);
            }

            // Update payment
            $updateFields = ['status = ?', 'verified_by = ?', 'verified_at = NOW()', 'updated_at = NOW()'];
            $updateParams = [$newStatus, $adminId];

            if ($newStatus === 'rejected') {
                $updateFields[] = 'rejection_note = ?';
                $updateParams[] = $rejectionNote;
            }

            $updateParams[] = $paymentId;
            $stmt = $pdo->prepare("UPDATE payments SET " . implode(', ', $updateFields) . " WHERE id = ?");
            $stmt->execute($updateParams);

            $oldOrderStatus = $payment['order_status'];
            if ($newStatus === 'verified') {
                $stmt = $pdo->prepare("
                    UPDATE orders
                    SET status = 'processing', paid_at = IFNULL(paid_at, NOW()), updated_at = NOW()
                    WHERE id = ? AND status IN ('awaiting_payment', 'payment_review')
                ");
                $stmt->execute([$payment['order_id']]);

                if ($stmt->rowCount() > 0) {
                    $historyId = 'osh_' . bin2hex(random_bytes(16));
                    $stmt = $pdo->prepare("
                        INSERT INTO order_status_history (id, order_id, old_status, new_status, changed_by, note, created_at)
                        VALUES (?, ?, ?, 'processing', ?, 'Pembayaran terverifikasi admin', NOW())
                    ");
                    $stmt->execute([$historyId, $payment['order_id'], $oldOrderStatus, $adminId]);
                }
            } else {
                // Ditolak: kembalikan order ke "menunggu pembayaran" agar pembeli bisa unggah ulang.
                $stmt = $pdo->prepare("
                    UPDATE orders SET status = 'awaiting_payment', updated_at = NOW()
                    WHERE id = ? AND status = 'payment_review'
                ");
                $stmt->execute([$payment['order_id']]);
                if ($stmt->rowCount() > 0) {
                    $historyId = 'osh_' . bin2hex(random_bytes(16));
                    $stmt = $pdo->prepare("
                        INSERT INTO order_status_history (id, order_id, old_status, new_status, changed_by, note, created_at)
                        VALUES (?, ?, ?, 'awaiting_payment', ?, ?, NOW())
                    ");
                    $stmt->execute([$historyId, $payment['order_id'], $oldOrderStatus, $adminId, 'Bukti pembayaran ditolak: ' . $rejectionNote]);
                }
            }

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => $newStatus === 'verified' ? 'Pembayaran berhasil diverifikasi' : 'Pembayaran ditolak',
                'data' => ['id' => $paymentId, 'status' => $newStatus]
            ]);

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        exit;
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Payments');
}