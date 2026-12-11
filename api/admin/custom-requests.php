<?php
/**
 * API Admin Custom Requests - GET, PUT /api/admin/custom-requests.php
 * Manajemen permintaan custom (hanya admin)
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
        // List custom requests or get single
        $requestId = $_GET['id'] ?? null;

        if ($requestId) {
            $stmt = $pdo->prepare("
                SELECT cr.*, u.name as username, u.email,
                       p.name as product_name, p.product_type
                FROM custom_requests cr
                JOIN users u ON cr.user_id = u.id
                JOIN products p ON cr.product_id = p.id
                WHERE cr.id = ?
            ");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                mv_fail('Permintaan custom tidak ditemukan', 404);
            }

            echo json_encode(['success' => true, 'data' => $request]);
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
            $where[] = "(u.name LIKE ? OR u.email LIKE ? OR p.name LIKE ?)";
            $st = "%$search%";
            $params[] = $st; $params[] = $st; $params[] = $st;
        }
        if ($status !== 'all') {
            $where[] = "cr.status = ?";
            $params[] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "SELECT COUNT(*) FROM custom_requests cr
                     JOIN users u ON cr.user_id = u.id
                     JOIN products p ON cr.product_id = p.id
                     $whereSql";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $sql = "
            SELECT cr.*, u.name as username, u.email,
                   p.name as product_name, p.product_type
            FROM custom_requests cr
            JOIN users u ON cr.user_id = u.id
            JOIN products p ON cr.product_id = p.id
            $whereSql
            ORDER BY cr.created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $requests,
            'meta' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        exit;
    }

    if ($method === 'PUT') {
        // Update custom request status and final pricing
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $requestId = $input['id'] ?? ($_GET['id'] ?? '');
        $newStatus = $input['status'] ?? '';
        $finalPrice = isset($input['quoted_unit_price']) ? (int)$input['quoted_unit_price'] : null;
        $adminNotes = mb_substr(trim((string) ($input['admin_note'] ?? '')), 0, 2000);
        $rejectionReason = mb_substr(trim((string) ($input['rejection_reason'] ?? '')), 0, 2000);
        if ($newStatus === 'rejected' && $rejectionReason === '') {
            $rejectionReason = $adminNotes;
        }

        if (!$requestId || !$newStatus) {
            mv_fail('Request ID dan status wajib diisi', 400);
        }

        $validStatuses = ['submitted', 'under_review', 'revision_requested', 'approved', 'rejected', 'ordered'];
        if (!in_array($newStatus, $validStatuses)) {
            mv_fail('Status tidak valid', 400);
        }

        if ($newStatus === 'approved' && (!$finalPrice || $finalPrice <= 0 || $finalPrice > 100000000)) {
            mv_fail('Harga final per unit harus antara 1 dan 100.000.000 untuk status approved', 400);
        }
        if ($finalPrice !== null && ($finalPrice < 0 || $finalPrice > 100000000)) {
            mv_fail('Harga final per unit tidak valid', 400);
        }

        if ($newStatus === 'revision_requested' && $adminNotes === '') {
            mv_fail('Catatan revisi wajib diisi', 400);
        }
        if ($newStatus === 'rejected' && !$rejectionReason) {
            mv_fail('Alasan penolakan wajib diisi', 400);
        }

        // Transisi status mengikuti alur bisnis yang sudah dipakai UI/buyer.
        $allowedTransitions = [
            'submitted' => ['submitted', 'under_review', 'approved', 'revision_requested', 'rejected'],
            'under_review' => ['under_review', 'approved', 'revision_requested', 'rejected'],
            'revision_requested' => ['revision_requested', 'under_review', 'approved', 'rejected'],
            'approved' => ['approved', 'under_review', 'revision_requested', 'rejected'],
            'rejected' => ['rejected', 'under_review'],
            'ordered' => ['ordered'],
        ];

        session_start_secure();
        $adminId = $_SESSION['user_id'];

        $pdo->beginTransaction();
        try {
            // Kunci baris agar dua admin yang menyimpan bersamaan tidak saling menimpa.
            $stmt = $pdo->prepare("SELECT id, status FROM custom_requests WHERE id = ? FOR UPDATE");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                $pdo->rollBack();
                mv_fail('Permintaan custom tidak ditemukan', 404);
            }

            $currentStatus = (string) $request['status'];
            if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
                $pdo->rollBack();
                mv_fail("Transisi status dari {$currentStatus} ke {$newStatus} tidak diizinkan", 409);
            }

            $updateFields = ['status = ?', 'updated_at = NOW()'];
            $updateParams = [$newStatus];

            if ($finalPrice !== null) {
                $updateFields[] = 'quoted_unit_price = ?';
                $updateParams[] = $finalPrice;
            }
            if ($adminNotes) {
                $updateFields[] = 'admin_note = ?';
                $updateParams[] = $adminNotes;
            }
            if ($rejectionReason) {
                $updateFields[] = 'admin_note = ?';
                $updateParams[] = $rejectionReason;
            }
            if (in_array($newStatus, ['under_review', 'approved', 'rejected'])) {
                $updateFields[] = 'reviewed_by = ?';
                $updateParams[] = $adminId;
                $updateFields[] = 'reviewed_at = NOW()';
            }

            $updateParams[] = $requestId;
            $stmt = $pdo->prepare("UPDATE custom_requests SET " . implode(', ', $updateFields) . " WHERE id = ?");
            $stmt->execute($updateParams);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        echo json_encode([
            'success' => true,
            'message' => "Status permintaan custom berhasil diubah menjadi $newStatus",
            'data' => ['id' => $requestId, 'status' => $newStatus, 'quoted_unit_price' => $finalPrice]
        ]);
        exit;
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Custom Requests');
}