<?php
/**
 * Helper bersama SEMUA endpoint API (respons JSON, input, upload, storage) (orders, payments, custom, admin).
 * Hanya berisi fungsi; tidak menghasilkan output jika diakses langsung.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
mv_send_security_headers();

/** Kirim respons JSON lalu hentikan eksekusi. */
function mv_json(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Kirim respons gagal standar. */
function mv_fail(string $message, int $code = 400, array $extra = []): void
{
    mv_json(array_merge(['success' => false, 'message' => $message], $extra), $code);
}

/** Respons 500 generik: detail error hanya masuk log server. */
function mv_server_error(Throwable $e, string $context): void
{
    error_log("API {$context} Error: " . $e->getMessage());
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    mv_json(['success' => false, 'message' => 'Terjadi kesalahan server'], 500);
}

/** Body JSON (atau $_POST sebagai cadangan) sebagai array. */
function mv_input(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $raw = file_get_contents('php://input');
    $data = $raw !== '' && $raw !== false ? json_decode($raw, true) : null;
    $cache = is_array($data) ? $data : $_POST;
    return $cache;
}

/** ID resource dari body, lalu dari query string (?id=). */
function mv_resource_id(array $input, string $key = 'id'): string
{
    $v = $input[$key] ?? ($_GET[$key] ?? '');
    return is_scalar($v) ? trim((string) $v) : '';
}

/**
 * Baca parameter query string sebagai skalar. Parameter berbentuk array
 * (mis. ?q[]=x) ditolak dengan HTTP 400 agar tidak menyebabkan error 500.
 */
function mv_query_string(string $key, string $default = ''): string
{
    if (!array_key_exists($key, $_GET)) {
        return $default;
    }
    $v = $_GET[$key];
    if (!is_scalar($v)) {
        mv_fail('Parameter tidak valid', 400);
    }
    return trim((string) $v);
}

/**
 * Baca boolean dari input. Kunci yang tidak ada -> $default.
 * JSON false / 0 / "0" / "false" bermakna 0 (bukan sekadar isset()).
 */
function mv_bool(array $input, string $key, bool $default): int
{
    if (!array_key_exists($key, $input)) {
        return $default ? 1 : 0;
    }
    $v = $input[$key];
    if (is_bool($v)) {
        return $v ? 1 : 0;
    }
    $parsed = filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    return $parsed === null ? ($default ? 1 : 0) : ($parsed ? 1 : 0);
}

/** ID acak (hex) dengan prefiks; total panjang <= 36 karakter. */
function mv_id(string $prefix = ''): string
{
    return $prefix . bin2hex(random_bytes(16));
}

/** Pagination: kembalikan [page, limit, offset]. */
function mv_paging(int $defaultLimit = 20, int $maxLimit = 200): array
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min($maxLimit, max(1, (int) ($_GET['limit'] ?? $defaultLimit)));
    return [$page, $limit, ($page - 1) * $limit];
}

/** Path dasar folder storage proyek (tanpa trailing slash). */
function mv_storage_base(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
}

/** Direktori root storage (realpath) atau null bila belum ada. */
function mv_storage_root(): ?string
{
    $root = realpath(mv_storage_base());
    return $root === false ? null : $root;
}

/**
 * Resolusi path relatif (terhadap storage/) menjadi path absolut yang
 * dijamin berada di dalam storage/. Mengembalikan null jika tidak valid.
 */
function mv_storage_resolve(string $relative): ?string
{
    $root = mv_storage_root();
    if ($root === null || $relative === '' || strpos($relative, "\0") !== false) {
        return null;
    }
    $full = realpath($root . DIRECTORY_SEPARATOR . ltrim(str_replace('\\', '/', $relative), '/'));
    if ($full === false || !is_file($full)) {
        return null;
    }
    if (strpos($full, $root . DIRECTORY_SEPARATOR) !== 0) {
        return null;
    }
    return $full;
}

/** Hapus file di dalam storage/ secara aman berdasarkan path relatifnya. */
function mv_storage_delete(?string $relative): void
{
    if ($relative === null || $relative === '') {
        return;
    }
    $full = mv_storage_resolve($relative);
    if ($full !== null && is_file($full)) {
        @unlink($full);
    }
}

/** Kirim file gambar dari storage ke browser (inline). */
function mv_send_image(string $relative, ?string $downloadName = null): void
{
    $full = mv_storage_resolve($relative);
    if ($full === null) {
        header('Content-Type: application/json; charset=utf-8');
        mv_fail('File tidak ditemukan', 404);
    }
    $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
    $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    if (!isset($types[$ext])) {
        header('Content-Type: application/json; charset=utf-8');
        mv_fail('Tipe file tidak diizinkan', 403);
    }
    header('Content-Type: ' . $types[$ext]);
    header('Content-Length: ' . filesize($full));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=300');
    if ($downloadName) {
        header('Content-Disposition: inline; filename="' . addslashes(basename($downloadName)) . '"');
    }
    readfile($full);
    exit;
}

/**
 * Validasi file gambar upload (ukuran, MIME asli, ekstensi).
 * Mengembalikan [ext, mime] atau memanggil mv_fail().
 */
function mv_validate_image_upload(array $file, int $maxSize, array $allowedMimes, array $allowedExts): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        mv_fail('Gagal mengunggah file', 400);
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        mv_fail('File upload tidak valid', 400);
    }
    if ((int) $file['size'] > $maxSize) {
        mv_fail('Ukuran file melebihi batas (maks ' . round($maxSize / 1048576) . ' MB)', 413);
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowedMimes, true)) {
        mv_fail('Tipe file tidak diizinkan. Gunakan JPG, PNG, atau WebP', 415);
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        mv_fail('Ekstensi file tidak diizinkan', 415);
    }
    // Pastikan ekstensi konsisten dengan isi file
    $mimeToExt = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
    if (!in_array($ext, $mimeToExt[$mime] ?? [], true)) {
        mv_fail('Ekstensi file tidak sesuai dengan isi file', 415);
    }
    return [$ext, $mime];
}

/** Simpan file upload ke storage/<subdir>/Y/m/<acak>.<ext>; kembalikan path relatif terhadap storage/. */
function mv_store_upload(array $file, string $subdir, string $ext): string
{
    $relative = trim($subdir, '/') . '/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
    $absolute = mv_storage_base() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $dir = dirname($absolute);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        mv_fail('Gagal membuat direktori upload', 500);
    }
    if (!move_uploaded_file($file['tmp_name'], $absolute)) {
        mv_fail('Gagal menyimpan file', 500);
    }
    @chmod($absolute, 0644);
    return $relative;
}

/**
 * Panggil sp_create_order dan kembalikan [order_id, order_code, error].
 */
function mv_call_create_order(PDO $pdo, string $userId, string $type, array $items, string $rateId, array $recipient, ?string $customRequestId): array
{
    $stmt = $pdo->prepare("CALL sp_create_order(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_order_id, @p_order_code, @p_error)");
    $stmt->execute([
        $userId,
        $type,
        json_encode($items, JSON_UNESCAPED_UNICODE),
        $rateId,
        $recipient['name'],
        $recipient['phone'],
        $recipient['address'],
        $recipient['city'],
        $recipient['postal'],
        $customRequestId,
    ]);
    $stmt->closeCursor();
    $row = $pdo->query("SELECT @p_order_id AS order_id, @p_order_code AS order_code, @p_error AS error")->fetch();
    return [$row['order_id'] ?? null, $row['order_code'] ?? null, $row['error'] ?? ''];
}


/** Pastikan method HTTP sesuai; selain itu balas 405. */
function mv_require_method(string ...$methods): string
{
    $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($m, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        mv_fail('Method not allowed', 405);
    }
    return $m;
}
