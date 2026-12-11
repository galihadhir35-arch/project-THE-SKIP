<?php
/**
 * MerchVerse Database Connection
 * PDO singleton dengan prepared statements
 */

require_once __DIR__ . '/../config.php';

$dbConfig = require __DIR__ . '/../config.php';
$db = $dbConfig['db'];

// Samakan zona waktu PHP dan MySQL (NOW() vs date()) sesuai config.php
date_default_timezone_set($dbConfig['app']['timezone'] ?? 'Asia/Jakarta');

// Pastikan display_errors mengikuti config app.debug agar detail internal tidak bocor ke respons
$isDebug = !empty($dbConfig['app']['debug']);
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('display_startup_errors', $isDebug ? '1' : '0');
error_reporting($isDebug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_STRICT));

$pdo = null;

function getPDO(): PDO
{
    global $pdo, $db, $dbConfig;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset={$db['charset']}";

    try {
        $pdo = new PDO($dsn, $db['user'], $db['pass'], $db['options']);
        $pdo->exec("SET time_zone = '" . (new DateTime('now'))->format('P') . "'");
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        throw new Exception("Database connection failed");
    }
}

function db(): PDO
{
    return getPDO();
}