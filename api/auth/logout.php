<?php
/**
 * API Auth Logout - POST /api/auth/logout.php
 * - Dipanggil via fetch/AJAX (JSON)  -> balas JSON
 * - Dipanggil via <form> biasa       -> redirect ke beranda (bukan menampilkan JSON mentah)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

$contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
$isFormPost = strpos($contentType, 'application/x-www-form-urlencoded') !== false
    || strpos($contentType, 'multipart/form-data') !== false;

try {
    mv_require_method('GET', 'POST');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        if ($isFormPost || ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            header('Location: ' . base_url('index.php'));
            exit;
        }
        api_abort(405, 'Method not allowed');
    }

    require_csrf_or_die();

    session_start_secure();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();

    if ($isFormPost) {
        header('Location: ' . base_url('index.php'));
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'message' => 'Logout berhasil']);

} catch (Throwable $e) {
    mv_server_error($e, 'Auth Logout');
}
