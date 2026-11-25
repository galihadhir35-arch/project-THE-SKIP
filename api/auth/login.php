<?php
/**
 * API Auth Login - POST /api/auth/login.php
 * Login pengguna dengan email dan password
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    // Start session early for CSRF validation
    session_start_secure();

    require_csrf_or_die();
    $pdo = db();

    $input = mv_input();

    $email = strtolower(trim($input['email'] ?? ''));
    $password = $input['password'] ?? '';

    if (!$email || !$password) {
        mv_fail('Email dan password wajib diisi', 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mv_fail('Format email tidak valid', 400);
    }

    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, is_active FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        mv_fail('Email atau password salah', 401);
    }

    if (!$user['is_active']) {
        mv_fail('Akun tidak aktif', 403);
    }

    // Regenerate session ID on login for security
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();

    // Generate CSRF token for this session
    generate_csrf_token();

    echo json_encode([
        'success' => true,
        'message' => 'Login berhasil',
        'data' => [
            'id' => $user['id'],
            'username' => $user['name'],
            'email' => $user['email'],
            'full_name' => $user['full_name'] ?? $user['name'],
            'role' => $user['role']
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Login');
}