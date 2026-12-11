<?php
/**
 * MerchVerse Authentication & Authorization
 * Session management, password hashing, RBAC
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

$config = require __DIR__ . '/../config.php';

/**
 * Mulai session dengan konfigurasi keamanan
 * PENTING: session_name() dan session_set_cookie_params() HARUS dipanggil SEBELUM session_start()
 */
function session_start_secure(): void
{
    global $config;

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sessionConfig = $config['session'];
    $lifetime = max(60, (int) ($sessionConfig['lifetime'] ?? 3600));
    @ini_set('session.gc_maxlifetime', (string) $lifetime);

    // Set cookie parameters BEFORE session_start
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => '/',
        'domain' => '',
        'secure' => $sessionConfig['secure'],
        'httponly' => $sessionConfig['httponly'],
        'samesite' => $sessionConfig['samesite'],
    ]);

    // Set session name BEFORE session_start
    session_name($sessionConfig['name']);
    session_start();

    // Initialize session if new
    if (!isset($_SESSION['initiated'])) {
        $_SESSION['initiated'] = true;
    }
}

/**
 * Hash password menggunakan password_hash()
 */
function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verifikasi password menggunakan password_verify()
 */
function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/**
 * Get current logged in user dari database
 */
function auth_get_current_user(): ?array
{
    global $config;
    session_start_secure();

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $lifetime = max(60, (int) ($config['session']['lifetime'] ?? 3600));
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $lifetime) {
        logout();
        return null;
    }

    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, name, email, role, is_active, password_hash FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        // Session invalid, clear it
        logout();
        return null;
    }

    // Penanda perubahan password: sesi lama (di perangkat lain) otomatis
    // tidak berlaku setelah password diubah. Tanpa kolom database baru.
    $fingerprint = hash('sha256', (string) ($user['password_hash'] ?? ''));
    if (isset($_SESSION['password_fingerprint']) && !hash_equals($_SESSION['password_fingerprint'], $fingerprint)) {
        logout();
        return null;
    }
    if (!isset($_SESSION['password_fingerprint'])) {
        $_SESSION['password_fingerprint'] = $fingerprint;
    }
    unset($user['password_hash']);

    $_SESSION['last_activity'] = time();
    return $user;
}

function mv_client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/**
 * Cek apakah attemptKey telah melampaui batas percobaan dalam jendela lockout.
 * Mengembalikan sisa detik lockout (0 jika masih diizinkan).
 */
function mv_rate_limit_remaining(PDO $pdo, string $attemptKey, ?int $maxAttempts = null, ?int $windowSeconds = null): int
{
    global $config;
    $maxAttempts = $maxAttempts ?? max(1, (int) ($config['security']['max_login_attempts'] ?? 5));
    $windowSeconds = $windowSeconds ?? max(60, (int) ($config['security']['lockout_duration'] ?? 900));
    $cutoff = time() - $windowSeconds;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, MIN(attempted_at) AS oldest FROM login_attempts WHERE attempt_key = ? AND attempted_at > ?");
        $stmt->execute([substr($attemptKey, 0, 191), $cutoff]);
        $row = $stmt->fetch();
        $cnt = (int) ($row['cnt'] ?? 0);
        if ($cnt >= $maxAttempts && !empty($row['oldest'])) {
            return max(1, ((int) $row['oldest'] + $windowSeconds) - time());
        }
    } catch (Throwable $e) {
        // Fail-closed: bila penyimpanan rate-limit gagal dibaca, tahan sementara agar tidak bisa di-bypass.
        error_log('Rate limit check failed (fail-closed): ' . $e->getMessage());
        return 60;
    }
    return 0;
}

function mv_rate_limit_record(PDO $pdo, string $attemptKey): void
{
    try {
        $pdo->prepare("INSERT INTO login_attempts (attempt_key, ip_address, attempted_at) VALUES (?, ?, ?)")
            ->execute([substr($attemptKey, 0, 191), mv_client_ip(), time()]);
        // Bersihkan entri kedaluwarsa sesekali
        if (random_int(1, 20) === 1) {
            $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < ?")->execute([time() - 86400]);
        }
    } catch (Throwable $e) {
        error_log('Rate limit record skipped: ' . $e->getMessage());
    }
}

function mv_rate_limit_clear(PDO $pdo, string $attemptKey): void
{
    try {
        $pdo->prepare("DELETE FROM login_attempts WHERE attempt_key = ?")->execute([substr($attemptKey, 0, 191)]);
    } catch (Throwable $e) {
        error_log('Rate limit clear skipped: ' . $e->getMessage());
    }
}

/**
 * Catat percobaan SEBELUM verifikasi kredensial (mengurangi race check-then-record).
 * Mengembalikan ID baris agar bisa dibuang bila percobaan ternyata berhasil.
 */
function mv_rate_limit_begin(PDO $pdo, string $attemptKey): ?int
{
    try {
        $stmt = $pdo->prepare("INSERT INTO login_attempts (attempt_key, ip_address, attempted_at) VALUES (?, ?, ?)");
        $stmt->execute([substr($attemptKey, 0, 191), mv_client_ip(), time()]);
        $id = (int) $pdo->lastInsertId();
        if (random_int(1, 20) === 1) {
            $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < ?")->execute([time() - 86400]);
        }
        return $id > 0 ? $id : null;
    } catch (Throwable $e) {
        error_log('Rate limit begin skipped: ' . $e->getMessage());
        return null;
    }
}

/** Hapus satu baris percobaan (dipakai bila login berhasil). */
function mv_rate_limit_discard(PDO $pdo, ?int $attemptId): void
{
    if (!$attemptId) {
        return;
    }
    try {
        $pdo->prepare("DELETE FROM login_attempts WHERE id = ?")->execute([$attemptId]);
    } catch (Throwable $e) {
        error_log('Rate limit discard skipped: ' . $e->getMessage());
    }
}

/**
 * Login user - set session
 */
function login_user(string $email, string $password): ?array
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, is_active FROM users WHERE email = ?");
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user || !$user['is_active']) {
        return null;
    }

    if (!verify_password($password, $user['password_hash'])) {
        return null;
    }

    session_start_secure();
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['login_time'] = time();
    $_SESSION['password_fingerprint'] = hash('sha256', (string) $user['password_hash']);

    // Generate CSRF token for this session
    generate_csrf_token();

    return [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

/**
 * Register new buyer
 */
function register_user(string $name, string $email, string $password): ?array
{
    $pdo = db();

    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([strtolower(trim($email))]);
    if ($stmt->fetch()) {
        return null; // Email already exists
    }

    $userId = 'u_' . bin2hex(random_bytes(16));
    $passwordHash = hash_password($password);

    $stmt = $pdo->prepare("INSERT INTO users (id, name, email, password_hash, role, is_active, created_at) VALUES (?, ?, ?, ?, 'buyer', 1, NOW())");
    $stmt->execute([$userId, trim($name), strtolower(trim($email)), $passwordHash]);

    return [
        'id' => $userId,
        'name' => trim($name),
        'email' => strtolower(trim($email)),
        'role' => 'buyer',
    ];
}

/**
 * Logout - destroy session
 */
function logout(): void
{
    session_start_secure();
    $_SESSION = [];
    session_destroy();
}

/**
 * True bila request berasal dari endpoint API (/api/...).
 * Endpoint API harus membalas JSON, bukan redirect HTML.
 */
function is_api_request(): bool
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return strpos($script, '/api/') !== false;
}

/** Balas JSON error lalu berhenti (dipakai guard di endpoint API). */
function api_abort(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Require login - redirect jika belum login (halaman) / 401 JSON (API)
 */
function require_login(?string $redirectUrl = null): array
{
    $user = auth_get_current_user();

    if (!$user) {
        if (is_api_request()) {
            api_abort(401, 'Silakan login terlebih dahulu');
        }
        $next = $redirectUrl ?? ($_SERVER['REQUEST_URI'] ?? '');
        $base = base_url();
        if ($base !== '/' && strpos($next, $base) === 0) {
            $next = substr($next, strlen($base));
        }
        $next = ltrim((string) $next, '/');
        $loginUrl = base_url('login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''));
        header('Location: ' . $loginUrl);
        exit;
    }

    return $user;
}

/**
 * Require admin role
 */
function require_admin(): array
{
    $user = require_login();

    if ($user['role'] !== 'admin') {
        if (is_api_request()) {
            api_abort(403, 'Akses khusus admin');
        }
        header('Location: ' . base_url('index.php'));
        exit;
    }

    return $user;
}

/**
 * Require buyer role (or admin can access buyer pages)
 */
function require_buyer(): array
{
    $user = require_login();

    if ($user['role'] !== 'buyer' && $user['role'] !== 'admin') {
        if (is_api_request()) {
            api_abort(403, 'Akses ditolak');
        }
        header('Location: ' . base_url('index.php'));
        exit;
    }

    return $user;
}

/**
 * Check if current user is admin
 */
function is_admin(): bool
{
    $user = auth_get_current_user();
    return $user && $user['role'] === 'admin';
}

/**
 * Check if current user is buyer
 */
function is_buyer(): bool
{
    $user = auth_get_current_user();
    return $user && $user['role'] === 'buyer';
}

/**
 * Check if user owns resource (order, custom request, etc)
 */
function user_owns(string $resourceUserId): bool
{
    $user = auth_get_current_user();
    if (!$user) return false;
    if ($user['role'] === 'admin') return true; // Admin can access all
    return $user['id'] === $resourceUserId;
}

/**
 * Get user by ID
 */
function get_user_by_id(string $userId): ?array
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, name, email, role, is_active, created_at FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

/**
 * Get users (for admin)
 */
function get_users(int $limit = 50, int $offset = 0): array
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, name, email, role, is_active, created_at FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->execute([$limit, $offset]);
    return $stmt->fetchAll();
}

/**
 * Update user (admin only)
 */
function update_user(string $userId, array $data): bool
{
    $pdo = db();
    $allowed = ['name', 'email', 'role', 'is_active'];
    $updates = [];
    $params = [];

    foreach ($data as $key => $value) {
        if (in_array($key, $allowed)) {
            $updates[] = "`$key` = ?";
            $params[] = $value;
        }
    }

    if (empty($updates)) return false;

    $params[] = $userId;
    $sql = "UPDATE users SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

/**
 * Change password
 */
function change_password(string $userId, string $currentPassword, string $newPassword): bool
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || !verify_password($currentPassword, $user['password_hash'])) {
        return false;
    }

    $newHash = hash_password($newPassword);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
    return $stmt->execute([$newHash, $userId]);
}

/**
 * Admin reset password (tanpa perlu password lama)
 */
function admin_reset_password(string $userId, string $newPassword): bool
{
    $pdo = db();
    $newHash = hash_password($newPassword);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
    return $stmt->execute([$newHash, $userId]);
}