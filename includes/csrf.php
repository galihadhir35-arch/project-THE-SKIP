<?php
/**
 * MerchVerse CSRF Protection
 * Token generation & validation untuk form & AJAX
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/auth.php';
$config = require __DIR__ . '/../config.php';

$csrfConfig = $config['security'];

function csrf_token_name(): string
{
    global $csrfConfig;
    return $csrfConfig['csrf_token_name'] ?? 'csrf_token';
}

function csrf_header_name(): string
{
    global $csrfConfig;
    return $csrfConfig['csrf_header_name'] ?? 'X-CSRF-Token';
}

function generate_csrf_token(): string
{
    session_start_secure();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function rotate_csrf_token(): string
{
    session_start_secure();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function get_csrf_token(): string
{
    return generate_csrf_token();
}

function validate_csrf_token(?string $token): bool
{
    session_start_secure();

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function get_json_csrf_token(): ?string
{
    $input = file_get_contents('php://input');
    if ($input) {
        $data = json_decode($input, true);
        if (is_array($data)) {
            return $data['csrf_token'] ?? $data['_csrf'] ?? null;
        }
    }
    return null;
}

function validate_csrf_header(): bool
{
    session_start_secure();

    $header = $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', csrf_header_name()))] ?? '';
    if (!empty($header)) {
        return validate_csrf_token($header);
    }

    // Also check JSON body for API requests
    $jsonToken = get_json_csrf_token();
    if (!empty($jsonToken)) {
        return validate_csrf_token($jsonToken);
    }

    return false;
}

function csrf_input(): string
{
    $token = get_csrf_token();
    $name = csrf_token_name();
    return '<input type="hidden" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($token) . '">';
}

function csrf_meta(): string
{
    $token = get_csrf_token();
    $header = csrf_header_name();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '" data-header="' . htmlspecialchars($header) . '">';
}

function require_csrf_or_die(): void
{
    if (!validate_csrf_token($_POST[csrf_token_name()] ?? null) && !validate_csrf_header()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'CSRF token tidak valid atau hilang.',
            'errors' => ['csrf' => 'Token tidak valid']
        ]);
        exit;
    }
}