<?php
/**
 * API Custom Revision - POST /api/custom/revision.php (multipart)
 * Unggah desain revisi untuk request berstatus revision_requested -> kembali under_review.
 * Input: request_id, design (file)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json; charset=utf-8');

$newPath = null;
try {
    mv_require_method('POST');
    require_csrf_or_die();
    $user = require_login();
    $pdo = db();
    $config = require __DIR__ . '/../../config.php';
    $up = $config['upload']['designs'];

    $requestId = trim((string) ($_POST['request_id'] ?? ''));
    if ($requestId === '') mv_fail('Request ID diperlukan', 400);
    if (!isset($_FILES['design'])) mv_fail('File desain wajib diunggah', 400);

    $stmt = $pdo->prepare("SELECT id, status, design_file_path FROM custom_requests WHERE id = ? AND user_id = ?");
    $stmt->execute([$requestId, $user['id']]);
    $row = $stmt->fetch();
    if (!$row) mv_fail('Custom request tidak ditemukan', 404);
    if ($row['status'] !== 'revision_requested') mv_fail('Request tidak dalam status revisi', 409);

    [$ext] = mv_validate_image_upload($_FILES['design'], (int) $up['max_size'], $up['allowed_mimes'], $up['allowed_extensions']);
    $newPath = mv_store_upload($_FILES['design'], 'designs', $ext);

    $pdo->prepare("
        UPDATE custom_requests
        SET design_file_path = ?, design_file_name = ?, status = 'under_review', updated_at = NOW()
        WHERE id = ?
    ")->execute([$newPath, mb_substr(basename((string) $_FILES['design']['name']), 0, 255), $requestId]);

    $oldPath = (string) ($row['design_file_path'] ?? '');
    if ($oldPath !== '' && $oldPath !== $newPath) {
        $refStmt = $pdo->prepare("SELECT COUNT(*) FROM custom_requests WHERE design_file_path = ? AND id != ?");
        $refStmt->execute([$oldPath, $requestId]);
        if ((int) $refStmt->fetchColumn() === 0) {
            mv_storage_delete($oldPath);
        }
    }

    mv_json(['success' => true, 'message' => 'Desain revisi terkirim. Admin akan meninjau ulang.', 'data' => ['status' => 'under_review']]);
} catch (Throwable $e) {
    mv_storage_delete($newPath);
    mv_server_error($e, 'Custom Revision');
}
