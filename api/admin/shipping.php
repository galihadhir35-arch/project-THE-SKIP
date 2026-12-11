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
        $search = mv_query_string('q');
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
        $input = mv_input();

        $area = trim((string) ($input['area'] ?? ''));
        $serviceName = trim((string) ($input['service_name'] ?? ''));
        $fee = (int) ($input['fee'] ?? -1);
        $isActive = mv_bool($input, 'is_active', true);

        if ($area === '' || mb_strlen($area) > 100 || $serviceName === '' || mb_strlen($serviceName) > 100) {
            mv_fail('Area dan layanan wajib diisi (maks 100 karakter)', 400);
        }
        if ($fee < 0 || $fee > 10000000) {
            mv_fail('Tarif ongkir harus antara 0 dan 10.000.000', 400);
        }

        session_start_secure();
        $adminId = $_SESSION['user_id'];

        $rateId = 'sr_' . bin2hex(random_bytes(16));

        $stmt = $pdo->prepare("
            INSERT INTO shipping_rates (id, area, service_name, fee, is_active, updated_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$rateId, $area, $serviceName, $fee, $isActive, $adminId]);

        echo json_encode([
            'success' => true,
            'message' => 'Tarif pengiriman berhasil dibuat',
            'data' => ['id' => $rateId, 'area' => $area, 'service_name' => $serviceName, 'fee' => $fee, 'is_active' => $isActive]
        ]);
        exit;
    }

    if ($method === 'PUT') {
        // Update shipping rate (partial update safe)
        require_csrf_or_die();
        $input = mv_input();

        $rateId = mv_resource_id($input, 'id');
        if ($rateId === '') {
            mv_fail('ID tarif wajib diisi', 400);
        }

        $stmt = $pdo->prepare("SELECT id, area, service_name, fee, is_active FROM shipping_rates WHERE id = ?");
        $stmt->execute([$rateId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            mv_fail('Tarif pengiriman tidak ditemukan', 404);
        }

        $area = array_key_exists('area', $input) ? trim((string) $input['area']) : $existing['area'];
        $serviceName = array_key_exists('service_name', $input) ? trim((string) $input['service_name']) : $existing['service_name'];
        $fee = array_key_exists('fee', $input) ? (int) $input['fee'] : (int) $existing['fee'];
        $isActive = array_key_exists('is_active', $input)
            ? mv_bool($input, 'is_active', (int) $existing['is_active'] === 1)
            : (int) $existing['is_active'];

        if ($area === '' || mb_strlen($area) > 100 || $serviceName === '' || mb_strlen($serviceName) > 100) {
            mv_fail('Area dan layanan wajib diisi (maks 100 karakter)', 400);
        }
        if ($fee < 0 || $fee > 10000000) {
            mv_fail('Tarif ongkir harus antara 0 dan 10.000.000', 400);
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