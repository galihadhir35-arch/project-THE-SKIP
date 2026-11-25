<?php
/**
 * API Admin Orders - GET, PUT /api/admin/orders.php
 * Manajemen order (hanya admin)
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
        // List orders or get single
        $orderId = $_GET['id'] ?? null;

        if ($orderId) {
            $stmt = $pdo->prepare("
                SELECT o.*,
                       u.name as username, u.email,
                       sr.area, sr.service_name
                FROM orders o
                JOIN users u ON o.user_id = u.id
                LEFT JOIN shipping_rates sr ON o.shipping_rate_id = sr.id
                WHERE o.id = ?
            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                mv_fail('Order tidak ditemukan', 404);
            }

            // Get items
            $stmt = $pdo->prepare("
                SELECT oi.*, oi.product_name_snapshot AS name, oi.product_name_snapshot AS product_name,
                       oi.size_snapshot AS size, oi.color_snapshot AS color, p.cover_image
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$orderId]);
            $items = $stmt->fetchAll();

            // Get payments
            $stmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY created_at DESC");
            $stmt->execute([$orderId]);
            $payments = $stmt->fetchAll();

            // Get history
            $stmt = $pdo->prepare("
                SELECT osh.*, u.name as changed_by_name
                FROM order_status_history osh
                LEFT JOIN users u ON osh.changed_by = u.id
                WHERE osh.order_id = ?
                ORDER BY osh.created_at ASC
            ");
            $stmt->execute([$orderId]);
            $history = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => ['order' => $order, 'items' => $items, 'payments' => $payments, 'history' => $history]]);
            exit;
        }

        // List with pagination
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? 'all';

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(o.order_code LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
            $st = "%$search%";
            $params[] = $st; $params[] = $st; $params[] = $st;
        }
        if ($status !== 'all') {
            $where[] = "o.status = ?";
            $params[] = $status;
        }
        $isDate = static fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1;
        if ($isDate($_GET['from'] ?? null)) {
            $where[] = "o.created_at >= ?";
            $params[] = $_GET['from'] . ' 00:00:00';
        }
        if ($isDate($_GET['to'] ?? null)) {
            $where[] = "o.created_at <= ?";
            $params[] = $_GET['to'] . ' 23:59:59';
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Ekspor CSV: semua baris yang cocok dengan filter (tanpa paginasi)
        if (($_GET['export'] ?? '') === 'csv') {
            $stmt = $pdo->prepare("
                SELECT o.order_code, o.created_at, u.name AS pembeli, u.email, o.order_type, o.status,
                       p.status AS status_pembayaran, o.subtotal, o.shipping_fee, o.total,
                       o.recipient_name, o.recipient_phone, o.recipient_city, o.courier_name, o.tracking_number
                FROM orders o
                JOIN users u ON o.user_id = u.id
                LEFT JOIN payments p ON p.order_id = o.id
                $whereSql
                ORDER BY o.created_at DESC
            ");
            $stmt->execute($params);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="pesanan-' . date('Ymd-His') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            $cols = ['Kode','Tanggal','Pembeli','Email','Tipe','Status','Pembayaran','Subtotal','Ongkir','Total','Penerima','Telepon','Kota','Kurir','Resi'];
            fputcsv($out, $cols);
            // Cegah CSV/formula injection pada sel teks yang berasal dari pengguna
            $safe = static fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                fputcsv($out, array_map($safe, $row));
            }
            fclose($out);
            exit;
        }

        $countSql = "SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.id $whereSql";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $sql = "
            SELECT o.*,
                   u.name as username, u.email,
                   sr.area as shipping_area, sr.service_name as shipping_service,
                   p.id as payment_id, p.status as payment_status, p.amount as payment_amount,
                   p.proof_file_path as payment_proof, p.proof_file_name as payment_proof_name,
                   p.submitted_at as payment_submitted_at,
                   p.verified_at as payment_verified_at,
                   p.rejection_note as payment_rejection_note
            FROM orders o
            JOIN users u ON o.user_id = u.id
            LEFT JOIN shipping_rates sr ON o.shipping_rate_id = sr.id
            LEFT JOIN payments p ON p.order_id = o.id
            $whereSql
            ORDER BY o.created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $orders,
            'meta' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        exit;
    }

    if ($method === 'PUT') {
        // Update order status using stored procedure sp_update_order_status
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $orderId = $input['id'] ?? ($_GET['id'] ?? '');
        $newStatus = $input['status'] ?? '';
        $notes = trim($input['notes'] ?? ($input['note'] ?? ''));
        $courierName = trim($input['courier_name'] ?? '');
        $trackingNumber = trim($input['tracking_number'] ?? '');
        $paymentStatus = $input['payment_status'] ?? null;
        $paymentRejectionNote = trim($input['payment_rejection_note'] ?? '');

        if (!$orderId || !$newStatus) {
            mv_fail('Order ID dan status wajib diisi', 400);
        }

        // Get admin user
        session_start_secure();
        $adminId = $_SESSION['user_id'];

        try {
            // Call stored procedure sp_update_order_status for status change
            $stmt = $pdo->prepare("CALL sp_update_order_status(?, ?, ?, ?, ?, ?, @p_error)");
            $stmt->execute([
                $orderId,
                $newStatus,
                $courierName ?: null,
                $trackingNumber ?: null,
                $notes ?: "Status diubah menjadi $newStatus",
                $adminId
            ]);

            $stmt->closeCursor();

            // Get output parameter
            $stmt = $pdo->query("SELECT @p_error as error");
            $result = $stmt->fetch();

            if ($result['error']) {
                mv_fail($result['error'], 400);
            }

            // Handle payment status update if provided (separate from order status)
            if ($paymentStatus) {
                $validPaymentStatuses = ['awaiting_proof', 'pending_verification', 'verified', 'rejected'];
                if (in_array($paymentStatus, $validPaymentStatuses)) {
                    $paymentFields = ['status = ?', 'updated_at = NOW()'];
                    $paymentParams = [$paymentStatus];

                    if ($paymentStatus === 'verified') {
                        $paymentFields[] = 'verified_at = NOW()';
                        $paymentFields[] = 'verified_by = ?';
                        $paymentParams[] = $adminId;
                    } elseif ($paymentStatus === 'rejected' && $paymentRejectionNote) {
                        $paymentFields[] = 'rejection_note = ?';
                        $paymentParams[] = $paymentRejectionNote;
                    }

                    $paymentParams[] = $orderId;
                    $stmt = $pdo->prepare("UPDATE payments SET " . implode(', ', $paymentFields) . " WHERE order_id = ?");
                    $stmt->execute($paymentParams);
                }
            }

            echo json_encode(['success' => true, 'message' => "Status order berhasil diubah menjadi $newStatus"]);
        } catch (Exception $e) {
            throw $e;
        }
        exit;
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Orders');
}