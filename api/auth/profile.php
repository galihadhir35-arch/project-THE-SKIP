<?php
/**
 * API Auth Profile Update - PUT /api/auth/profile.php
 * Memperbarui profil pengguna (nama, email)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('PUT');
    require_login();
    require_csrf_or_die();

    $pdo = db();
    $userId = (string)$_SESSION['user_id'];

    $input = mv_input();

    $name = trim($input['name'] ?? '');
    $email = strtolower(trim($input['email'] ?? ''));

    if (!$name || strlen($name) < 2) {
        mv_fail('Nama minimal 2 karakter', 400);
    }

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        mv_fail('Format email tidak valid', 400);
    }

    // Check if email already exists for another user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    if ($stmt->fetch()) {
        mv_fail('Email sudah digunakan pengguna lain', 409);
    }

    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$name, $email, $userId]);

    // Update session
    $_SESSION['full_name'] = $name;
    $_SESSION['email'] = $email;

    echo json_encode([
        'success' => true,
        'message' => 'Profil berhasil diperbarui',
        'data' => [
            'id' => $userId,
            'username' => $name,
            'email' => $email,
            'full_name' => $name,
            'role' => $_SESSION['role'] ?? 'buyer'
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Profile Update');
}