<?php
/**
 * API Products - GET /api/products.php
 * Pencarian, filter, dan detail produk
 * Response: JSON
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET');
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method !== 'GET') {
        mv_fail('Method not allowed', 405);
    }

    // Parse query parameters
    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    $category = isset($_GET['category']) ? $_GET['category'] : 'all';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'featured';
    $type = isset($_GET['type']) ? $_GET['type'] : 'all'; // official, custom_base, all
    $limit = isset($_GET['limit']) ? min(max((int)$_GET['limit'], 1), 50) : 20;
    $offset = isset($_GET['offset']) ? max((int)$_GET['offset'], 0) : 0;
    $productId = isset($_GET['id']) ? $_GET['id'] : null;

    // Single product detail
    if ($productId) {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.id = ? AND p.is_active = 1
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            mv_fail('Produk tidak ditemukan', 404);
        }

        // Get variants
        $stmt = $pdo->prepare("
            SELECT id, sku, size, color, price_adjustment, stock_qty, is_active
            FROM product_variants
            WHERE product_id = ? AND is_active = 1
            ORDER BY size, color
        ");
        $stmt->execute([$productId]);
        $variants = $stmt->fetchAll();

        // Get images
        $stmt = $pdo->prepare("SELECT file_path, alt_text, sort_order FROM product_images WHERE product_id = ? ORDER BY sort_order");
        $stmt->execute([$productId]);
        $images = $stmt->fetchAll();

        // Field turunan yang dibutuhkan halaman detail (sebelumnya tidak ada,
        // sehingga produk selalu tampil "Stok Habis").
        $totalStock = 0;
        foreach ($variants as $v) {
            $totalStock += (int)$v['stock_qty'];
        }
        $product['category'] = $product['category_slug'];
        $product['price'] = (int)$product['base_price'];
        $product['base_price'] = (int)$product['base_price'];
        $product['total_stock'] = $totalStock;
        $product['in_stock'] = ((int)$product['in_stock'] === 1) && $totalStock > 0;

        echo json_encode([
            'success' => true,
            'data' => [
                'product' => $product,
                'variants' => $variants,
                'images' => $images,
            ]
        ]);
        exit;
    }

    // Build query for listing
    $where = ["p.is_active = 1"];
    $params = [];

    if ($type !== 'all') {
        $where[] = "p.product_type = ?";
        $params[] = $type;
    }

    if ($category !== 'all') {
        $where[] = "p.category_id = (SELECT id FROM categories WHERE slug = ?)";
        $params[] = $category;
    }

    if ($search !== '') {
        $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.slug LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    $whereSql = implode(' AND ', $where);

    // Count total
    $countSql = "SELECT COUNT(*) FROM products p WHERE $whereSql";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    // Sorting
    $orderBy = 'p.featured DESC, (COALESCE(SUM(CASE WHEN v.is_active = 1 THEN v.stock_qty ELSE 0 END), 0) > 0) DESC, p.created_at DESC';
    switch ($sort) {
        case 'price-asc':
            $orderBy = 'p.base_price ASC';
            break;
        case 'price-desc':
            $orderBy = 'p.base_price DESC';
            break;
        case 'name':
            $orderBy = 'p.name ASC';
            break;
        case 'newest':
            $orderBy = 'p.created_at DESC';
            break;
    }

    // Get products with variants stock
    $sql = "
        SELECT p.*, c.name as category_name, c.slug as category_slug,
               COALESCE(SUM(CASE WHEN v.is_active = 1 THEN v.stock_qty ELSE 0 END), 0) as total_stock
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN product_variants v ON p.id = v.product_id
        WHERE $whereSql
        GROUP BY p.id
        ORDER BY $orderBy
        LIMIT $limit OFFSET $offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Format response
    $data = [];
    foreach ($products as $p) {
        $data[] = [
            'id' => $p['id'],
            'name' => $p['name'],
            'slug' => $p['slug'],
            'category' => $p['category_slug'],
            'category_name' => $p['category_name'],
            'product_type' => $p['product_type'],
            'price' => (int)$p['base_price'],
            'base_price' => (int)$p['base_price'],
            'cover_image' => $p['cover_image'],
            'description' => $p['description'],
            'cover' => $p['cover_image'],
            'in_stock' => (int)$p['in_stock'] === 1 && (int)$p['total_stock'] > 0,
            'featured' => (bool)$p['featured'],
            'total_stock' => (int)$p['total_stock'],
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $data,
        'meta' => [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $total,
        ]
    ]);

} catch (Throwable $e) {
    mv_server_error($e, 'Products');
}
