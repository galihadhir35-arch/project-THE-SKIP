<?php
/**
 * API Admin Products - GET, POST, PUT, DELETE /api/admin/products.php
 * CRUD produk (hanya admin)
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    mv_require_method('GET', 'POST', 'PUT', 'DELETE');
    require_admin();
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // List products or get single
        $productId = $_GET['id'] ?? null;

        if ($productId) {
            $stmt = $pdo->prepare("
                SELECT p.*, c.name as category_name, c.slug as category_slug
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.id = ?
            ");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();

            if (!$product) {
                mv_fail('Produk tidak ditemukan', 404);
            }

            // Get variants
            $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY size, color");
            $stmt->execute([$productId]);
            $variants = $stmt->fetchAll();

            // Get images
            $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order");
            $stmt->execute([$productId]);
            $images = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => ['product' => $product, 'variants' => $variants, 'images' => $images]]);
            exit;
        }

        // List with pagination
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = trim($_GET['q'] ?? '');
        $category = $_GET['category'] ?? 'all';
        $type = $_GET['type'] ?? 'all';

        $where = [];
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
            $where[] = "(p.name LIKE ? OR p.slug LIKE ? OR p.description LIKE ?)";
            $st = "%$search%";
            $params[] = $st; $params[] = $st; $params[] = $st;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "SELECT COUNT(*) FROM products p $whereSql";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $sql = "
            SELECT p.*, c.name as category_name, c.slug as category_slug,
                   COALESCE(SUM(CASE WHEN v.is_active = 1 THEN v.stock_qty ELSE 0 END), 0) as total_stock
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN product_variants v ON p.id = v.product_id
            $whereSql
            GROUP BY p.id
            ORDER BY p.created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $products,
            'meta' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        exit;
    }

    if ($method === 'POST') {
        // Create product
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $name = trim($input['name'] ?? '');
        $slug = trim($input['slug'] ?? '');
        $categoryId = $input['category_id'] ?? '';
        $productType = $input['product_type'] ?? 'official';
        $basePrice = (int)($input['base_price'] ?? 0);
        $description = trim($input['description'] ?? '');
        $coverImage = trim($input['cover_image'] ?? '');
        $featured = isset($input['featured']) ? 1 : 0;
        $inStock = isset($input['in_stock']) ? 1 : 0;

        if (!$name || !$slug || !$categoryId || $basePrice <= 0) {
            mv_fail('Nama, slug, kategori, dan harga wajib diisi', 400);
        }

        if (!in_array($productType, ['official', 'custom_base'])) {
            mv_fail('Tipe produk tidak valid', 400);
        }

        // Check slug uniqueness
        $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            mv_fail('Slug sudah digunakan', 409);
        }

        $productId = 'p_' . bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("
            INSERT INTO products (id, name, slug, category_id, product_type, base_price, description, cover_image, featured, in_stock, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$productId, $name, $slug, $categoryId, $productType, $basePrice, $description, $coverImage, $featured, $inStock]);

        echo json_encode(['success' => true, 'message' => 'Produk berhasil dibuat', 'data' => ['id' => $productId]]);
        exit;
    }

    if ($method === 'PUT') {
        // Update product
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $productId = $input['id'] ?? ($_GET['id'] ?? '');
        if (!$productId) {
            mv_fail('Product ID wajib diisi', 400);
        }

        $name = trim($input['name'] ?? '');
        $slug = trim($input['slug'] ?? '');
        $categoryId = $input['category_id'] ?? '';
        $productType = $input['product_type'] ?? 'official';
        $basePrice = (int)($input['base_price'] ?? 0);
        $description = trim($input['description'] ?? '');
        $coverImage = trim($input['cover_image'] ?? '');
        $featured = isset($input['featured']) ? 1 : 0;
        $inStock = isset($input['in_stock']) ? 1 : 0;
        $isActive = isset($input['is_active']) ? 1 : 0;

        if (!$name || !$slug || !$categoryId || $basePrice <= 0) {
            mv_fail('Nama, slug, kategori, dan harga wajib diisi', 400);
        }

        // Check slug uniqueness (excluding self)
        $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $productId]);
        if ($stmt->fetch()) {
            mv_fail('Slug sudah digunakan', 409);
        }

        $stmt = $pdo->prepare("
            UPDATE products
            SET name = ?, slug = ?, category_id = ?, product_type = ?, base_price = ?,
                description = ?, cover_image = ?, featured = ?, in_stock = ?, is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$name, $slug, $categoryId, $productType, $basePrice, $description, $coverImage, $featured, $inStock, $isActive, $productId]);

        echo json_encode(['success' => true, 'message' => 'Produk berhasil diperbarui']);
        exit;
    }

    if ($method === 'DELETE') {
        // Delete product
        require_csrf_or_die();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) $input = $_POST;

        $productId = $input['id'] ?? ($_GET['id'] ?? '');
        if (!$productId) {
            mv_fail('Product ID wajib diisi', 400);
        }

        // Check if product has orders
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
        $stmt->execute([$productId]);
        if ((int)$stmt->fetchColumn() > 0) {
            mv_fail('Tidak dapat menghapus produk yang sudah memiliki order. Nonaktifkan saja.', 400);
        }

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$productId]);

        echo json_encode(['success' => true, 'message' => 'Produk berhasil dihapus']);
        exit;
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Products');
}