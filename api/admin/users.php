<?php
/**
 * API Admin Users - GET /api/admin/users.php, POST /api/admin/users.php
 * Manajemen pengguna (hanya admin)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET', 'POST', 'PUT');
    require_admin();
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // List users with pagination
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = trim($_GET['q'] ?? '');
        $role = $_GET['role'] ?? 'all';

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(name LIKE ? OR email LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($role !== 'all') {
            $where[] = "role = ?";
            $params[] = $role;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Count total
        $countSql = "SELECT COUNT(*) FROM users $whereSql";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        // Get users
        $sql = "SELECT id, name, email, role, is_active, created_at
                FROM users $whereSql
                ORDER BY created_at DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $users,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
        exit;
    }

    if ($method === 'POST') {
        // Create user
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? 'buyer';

        if (!$name || !$email || !$password) {
            mv_fail('Nama, email, dan password wajib diisi', 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            mv_fail('Format email tidak valid', 400);
        }

        if (strlen($password) < 8) {
            mv_fail('Password minimal 8 karakter', 400);
        }

        if (!in_array($role, ['buyer', 'admin'])) {
            mv_fail('Role tidak valid', 400);
        }

        // Check uniqueness
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            mv_fail('Email sudah digunakan', 409);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $userId = 'u_' . bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("
            INSERT INTO users (id, name, email, password_hash, role, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$userId, $name, $email, $hash, $role]);

        echo json_encode([
            'success' => true,
            'message' => 'Pengguna berhasil dibuat',
            'data' => ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => $role]
        ]);
        exit;
    }

    if ($method === 'PUT') {
        // Update user
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $userId = $input['id'] ?? ($_GET['id'] ?? '');
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $role = $input['role'] ?? 'buyer';
        $isActive = isset($input['is_active']) ? (int)$input['is_active'] : 1;

        if (!$userId) {
            mv_fail('User ID wajib diisi', 400);
        }

        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            mv_fail('Pengguna tidak ditemukan', 404);
        }

        // Check email uniqueness (if changed)
        if ($email && $email !== $existing['email']) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                mv_fail('Format email tidak valid', 400);
            }
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                mv_fail('Email sudah digunakan', 409);
            }
        }

        if (!in_array($role, ['buyer', 'admin'])) {
            mv_fail('Role tidak valid', 400);
        }

        // Build update query dynamically
        $updates = [];
        $params = [];

        if ($name !== '') {
            $updates[] = "name = ?";
            $params[] = $name;
        }
        if ($email !== '') {
            $updates[] = "email = ?";
            $params[] = $email;
        }
        $updates[] = "role = ?";
        $params[] = $role;
        $updates[] = "is_active = ?";
        $params[] = $isActive;
        $updates[] = "updated_at = NOW()";

        $params[] = $userId;

        $stmt = $pdo->prepare("
            UPDATE users
            SET " . implode(', ', $updates) . "
            WHERE id = ?
        ");
        $stmt->execute($params);

        echo json_encode(['success' => true, 'message' => 'Pengguna berhasil diperbarui']);
        exit;
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Users');
}