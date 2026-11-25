<?php
/**
 * API Auth Register - POST /api/auth/register.php
 * Registrasi pengguna baru (role buyer)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('POST');
    require_csrf_or_die();
    $pdo = db();

    $input = mv_input();

    $name = trim($input['name'] ?? '');
    $email = strtolower(trim($input['email'] ?? ''));
    $password = $input['password'] ?? '';
    $confirm = $input['confirm_password'] ?? '';

    if (!$name || !$email || !$password) {
        mv_fail('Nama, email, dan password wajib diisi', 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mv_fail('Format email tidak valid', 400);
    }

    if (strlen($password) < 8) {
        mv_fail('Password minimal 8 karakter', 400);
    }

    if ($password !== $confirm) {
        mv_fail('Konfirmasi password tidak sama', 400);
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        mv_fail('Email sudah terdaftar', 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $userId = 'u_' . bin2hex(random_bytes(16));
    $stmt = $pdo->prepare("
        INSERT INTO users (id, name, email, password_hash, role, is_active, created_at)
        VALUES (?, ?, ?, ?, 'buyer', 1, NOW())
    ");
    $stmt->execute([$userId, $name, $email, $hash]);

    // Auto login after registration
    session_start_secure();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $name;
    $_SESSION['email'] = $email;
    $_SESSION['full_name'] = $name;
    $_SESSION['role'] = 'buyer';
    $_SESSION['last_activity'] = time();

    // Generate CSRF token for this session
    generate_csrf_token();

    echo json_encode([
        'success' => true,
        'message' => 'Registrasi berhasil. Selamat datang di MerchVerse!',
        'data' => [
            'id' => $userId,
            'username' => $name,
            'email' => $email,
            'full_name' => $name,
            'role' => 'buyer'
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Register');
}