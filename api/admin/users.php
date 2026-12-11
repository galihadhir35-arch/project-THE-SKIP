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
    $currentAdmin = require_admin();
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $userId = trim((string) ($_GET['id'] ?? ''));
        if ($userId !== '') {
            $stmt = $pdo->prepare("SELECT id, name, email, role, is_active, created_at FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            if (!$u) {
                mv_fail('Pengguna tidak ditemukan', 404);
            }
            mv_json(['success' => true, 'data' => $u]);
        }

        // List users with pagination
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = mv_query_string('q');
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
                'total_pages' => (int) ceil($total / $limit)
            ]
        ]);
        exit;
    }

    if ($method === 'POST') {
        // Create user
        require_csrf_or_die();
        $input = mv_input();

        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $role = $input['role'] ?? 'buyer';
        $isActive = mv_bool($input, 'is_active', true);

        if (!$name || !$email || !$password) {
            mv_fail('Nama, email, dan password wajib diisi', 400);
        }
        if (mb_strlen($name) > 100 || mb_strlen($email) > 190) {
            mv_fail('Nama maksimal 100 karakter dan email maksimal 190 karakter', 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            mv_fail('Format email tidak valid', 400);
        }
        if (strlen($password) < 8 || strlen($password) > 128) {
            mv_fail('Password harus 8–128 karakter', 400);
        }
        if (!in_array($role, ['buyer', 'admin'], true)) {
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
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $name, $email, $hash, $role, $isActive]);

        echo json_encode([
            'success' => true,
            'message' => 'Pengguna berhasil dibuat',
            'data' => ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => $role, 'is_active' => $isActive]
        ]);
        exit;
    }

    if ($method === 'PUT') {
        // Update user (partial update safe + proteksi self-demote & admin aktif terakhir)
        require_csrf_or_die();
        $input = mv_input();

        $userId = mv_resource_id($input, 'id');
        if ($userId === '') {
            mv_fail('User ID wajib diisi', 400);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, name, email, role, is_active FROM users WHERE id = ? FOR UPDATE");
            $stmt->execute([$userId]);
            $existing = $stmt->fetch();
            if (!$existing) {
                $pdo->rollBack();
                mv_fail('Pengguna tidak ditemukan', 404);
            }

            $newName = array_key_exists('name', $input) ? trim((string) $input['name']) : $existing['name'];
            $newEmail = array_key_exists('email', $input) ? strtolower(trim((string) $input['email'])) : $existing['email'];
            $newRole = array_key_exists('role', $input) ? (string) $input['role'] : $existing['role'];
            $newActive = array_key_exists('is_active', $input)
                ? mv_bool($input, 'is_active', (int) $existing['is_active'] === 1)
                : (int) $existing['is_active'];

            if ($newName === '' || mb_strlen($newName) > 100) {
                $pdo->rollBack();
                mv_fail('Nama wajib diisi (maks 100 karakter)', 400);
            }
            if ($newEmail === '' || mb_strlen($newEmail) > 190 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $pdo->rollBack();
                mv_fail('Format email tidak valid (maks 190 karakter)', 400);
            }
            if (!in_array($newRole, ['buyer', 'admin'], true)) {
                $pdo->rollBack();
                mv_fail('Role tidak valid', 400);
            }

            if ($newEmail !== $existing['email']) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$newEmail, $userId]);
                if ($stmt->fetch()) {
                    $pdo->rollBack();
                    mv_fail('Email sudah digunakan', 409);
                }
            }

            if ((string) $userId === (string) $currentAdmin['id']) {
                if ($newRole !== 'admin') {
                    $pdo->rollBack();
                    mv_fail('Tidak dapat menurunkan role akun Anda sendiri', 409);
                }
                if ($newActive === 0) {
                    $pdo->rollBack();
                    mv_fail('Tidak dapat menonaktifkan akun Anda sendiri', 409);
                }
            }

            $wasActiveAdmin = ($existing['role'] === 'admin' && (int) $existing['is_active'] === 1);
            $willBeActiveAdmin = ($newRole === 'admin' && $newActive === 1);
            if ($wasActiveAdmin && !$willBeActiveAdmin) {
                $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id != ? FOR UPDATE");
                $cntStmt->execute([$userId]);
                if ((int) $cntStmt->fetchColumn() === 0) {
                    $pdo->rollBack();
                    mv_fail('Tidak dapat menurunkan atau menonaktifkan admin aktif terakhir', 409);
                }
            }

            $stmt = $pdo->prepare("
                UPDATE users
                SET name = ?, email = ?, role = ?, is_active = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$newName, $newEmail, $newRole, $newActive, $userId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        echo json_encode(['success' => true, 'message' => 'Pengguna berhasil diperbarui']);
        exit;
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Users');
}