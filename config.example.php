<?php
/**
 * MerchVerse Configuration Example
 * Salin file ini ke config.php dan isi dengan nilai lokal Anda.
 * JANGAN commit config.php ke Git (sudah ada di .gitignore).
 */

return [
    // Database
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'merchverse',
        'user' => 'root',
        'pass' => '', // XAMPP default: kosong
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ],
    ],

    // Application
    'app' => [
        'name' => 'MerchVerse',
        'env' => 'development', // development | production
        'debug' => false,
        'timezone' => 'Asia/Jakarta',
        'base_url' => '/merchverse/', // Sesuaikan dengan path instalasi Anda
    ],

    // Session
    'session' => [
        'name' => 'MV_SESSION',
        'lifetime' => 3600, // 1 jam
        'secure' => false, // true jika pakai HTTPS
        'httponly' => true,
        'samesite' => 'Lax', // Lax | Strict | None
    ],

    // Security
    'security' => [
        'csrf_token_name' => 'csrf_token',
        'csrf_header_name' => 'X-CSRF-Token',
        'password_min_length' => 8,
        'max_login_attempts' => 5,
        'lockout_duration' => 900, // 15 menit
    ],

    // File Upload
    'upload' => [
        'designs' => [
            'path' => __DIR__ . '/storage/designs',
            'url_path' => '/merchverse/storage/designs',
            'max_size' => 5 * 1024 * 1024, // 5 MB
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        ],
        'payment_proofs' => [
            'path' => __DIR__ . '/storage/payment-proofs',
            'url_path' => '/merchverse/storage/payment-proofs',
            'max_size' => 5 * 1024 * 1024, // 5 MB
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        ],
    ],

    // Custom Print Fee (dari PRD)
    'custom' => [
        'print_fee' => 35000,
    ],

    // Pagination
    'pagination' => [
        'default_per_page' => 12,
        'max_per_page' => 50,
    ],
];