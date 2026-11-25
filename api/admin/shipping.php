<?php
/**
 * API Admin Shipping Rates - GET, POST, PUT, DELETE /api/admin/shipping.php
 * Manajemen tarif pengiriman (hanya admin)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET', 'POST', 'PUT', 'DELETE');
    require_admin();
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // List shipping rates or get single
        $rateId = $_GET['id'] ?? null;

        if ($rateId) {
            $stmt = $pdo->prepare("SELECT * FROM shipping_rates WHERE id = ?");
            $stmt->execute([$rateId]);
            $rate = $stmt->fetch();

            if (!$rate) {
                mv_fail('Tarif pengiriman tidak ditemukan', 404);
            }

            echo json_encode(['success' => true, 'data' => $rate]);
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
            $where[] = "(area LIKE ? OR service_name LIKE ?)";
            $st = "%$search%";
            $params[] = $st; $params[] = $st;
        }
        if ($status !== 'all') {
            $where[] = "is_active = ?";
            $params[] = $status === 'active' ? 1 : 0;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "SELECT COUNT(*) FROM shipping_rates $whereSql";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $sql = "
            SELECT sr.*, u.name as updated_by_name
            FROM shipping_rates sr
            LEFT JOIN users u ON sr.updated_by = u.id
            $whereSql
            ORDER BY sr.area ASC, sr.service_name ASC
            LIMIT $limit OFFSET $offset
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rates = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $rates,
            'meta' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        exit;
    }

    if ($method === 'POST') {
        // Create shipping rate
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $area = trim($input['area'] ?? '');
        $serviceName = trim($input['service_name'] ?? '');
        $fee = (int)($input['fee'] ?? 0);

        if (!$area || !$serviceName || $fee < 0) {
            mv_fail('Area, layanan, dan tarif wajib diisi', 400);
        }

        session_start_secure();
        $adminId = $_SESSION['user_id'];

        $rateId = 'sr_' . bin2hex(random_bytes(16));

        $stmt = $pdo->prepare("
            INSERT INTO shipping_rates (id, area, service_name, fee, is_active, updated_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, 1, ?, NOW(), NOW())
        ");
        $stmt->execute([$rateId, $area, $serviceName, $fee, $adminId]);

        echo json_encode([
            'success' => true,
            'message' => 'Tarif pengiriman berhasil dibuat',
            'data' => ['id' => $rateId, 'area' => $area, 'service_name' => $serviceName, 'fee' => $fee]
        ]);
        exit;
    }

    if ($method === 'PUT') {
        // Update shipping rate
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $rateId = $input['id'] ?? ($_GET['id'] ?? '');
        $area = trim($input['area'] ?? '');
        $serviceName = trim($input['service_name'] ?? '');
        $fee = (int)($input['fee'] ?? 0);
        $isActive = isset($input['is_active']) ? (int)$input['is_active'] : 1;

        if (!$rateId || !$area || !$serviceName || $fee < 0) {
            mv_fail('ID, area, layanan, dan tarif wajib diisi', 400);
        }

        $stmt = $pdo->prepare("SELECT id FROM shipping_rates WHERE id = ?");
        $stmt->execute([$rateId]);
        if (!$stmt->fetch()) {
            mv_fail('Tarif pengiriman tidak ditemukan', 404);
        }

        session_start_secure();
        $adminId = $_SESSION['user_id'];

        $stmt = $pdo->prepare("
            UPDATE shipping_rates
            SET area = ?, service_name = ?, fee = ?, is_active = ?, updated_by = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$area, $serviceName, $fee, $isActive, $adminId, $rateId]);

        echo json_encode(['success' => true, 'message' => 'Tarif pengiriman berhasil diperbarui']);
        exit;
    }

    if ($method === 'DELETE') {
        // Delete shipping rate
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $rateId = $input['id'] ?? ($_GET['id'] ?? '');
        if (!$rateId) {
            mv_fail('Rate ID wajib diisi', 400);
        }

        // Check if rate is used in orders
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE shipping_rate_id = ?");
        $stmt->execute([$rateId]);
        if ((int)$stmt->fetchColumn() > 0) {
            mv_fail('Tidak dapat menghapus tarif yang sudah digunakan di order. Nonaktifkan saja.', 400);
        }

        $stmt = $pdo->prepare("DELETE FROM shipping_rates WHERE id = ?");
        $stmt->execute([$rateId]);

        echo json_encode(['success' => true, 'message' => 'Tarif pengiriman berhasil dihapus']);
        exit;
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Shipping');
}