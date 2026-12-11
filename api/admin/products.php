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

            $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY size, color");
            $stmt->execute([$productId]);
            $variants = $stmt->fetchAll();

            $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order");
            $stmt->execute([$productId]);
            $images = $stmt->fetchAll();

            // Field datar yang dipakai formulir admin
            $product['category'] = $product['category_slug'];
            $product['price'] = (int)$product['base_price'];
            $product['cover'] = $product['cover_image'];
            $product['active'] = ((int)$product['is_active'] === 1);
            foreach ($variants as &$v) {
                $v['stock'] = (int)$v['stock_qty'];
            }
            unset($v);

            echo json_encode(['success' => true, 'data' => ['product' => $product, 'variants' => $variants, 'images' => $images]]);
            exit;
        }

        // List with pagination
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $search = mv_query_string('q');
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

        // Field alias yang dipakai render() tabel admin
        foreach ($products as &$p) {
            $p['cover'] = $p['cover_image'];
            $p['category'] = $p['category_slug'];
            $p['price'] = (int)$p['base_price'];
            $p['active'] = ((int)$p['is_active'] === 1);
        }
        unset($p);

        echo json_encode([
            'success' => true,
            'data' => $products,
            'meta' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        exit;
    }

    // Helper slugify
    $slugify = static function (string $name): string {
        $s = strtolower(trim($name));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        $s = trim($s, '-');
        return $s === '' ? 'produk' : $s;
    };

    $ensureUniqueSlug = static function (string $base, ?string $excludeId = null) use ($pdo): string {
        $slug = $base;
        $i = 2;
        while (true) {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ?" . ($excludeId ? " AND id != ?" : ""));
            $params = $excludeId ? [$slug, $excludeId] : [$slug];
            $stmt->execute($params);
            if (!$stmt->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . $i;
            $i++;
        }
    };

    if ($method === 'POST') {
        require_csrf_or_die();
        $input = mv_input();

        $name = trim($input['name'] ?? '');
        $categorySlug = trim($input['category'] ?? $input['category_id'] ?? '');
        $productType = $input['product_type'] ?? 'official';
        $price = (int)($input['price'] ?? $input['base_price'] ?? 0);
        $description = trim($input['description'] ?? '');
        $cover = trim($input['cover'] ?? $input['cover_image'] ?? '');
        $featured = filter_var($input['featured'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        $active = array_key_exists('active', $input) ? (filter_var($input['active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0) : 1;
        $isInStock = array_key_exists('in_stock', $input) ? (filter_var($input['in_stock'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0) : 1;
        $variants = $input['variants'] ?? [];

        if ($name === '' || mb_strlen($name) > 200) {
            mv_fail('Nama produk wajib diisi (maks 200 karakter)', 400);
        }
        if (!in_array($productType, ['official', 'custom_base'], true)) {
            mv_fail('Tipe produk tidak valid', 400);
        }
        if ($price <= 0 || $price > 100000000) {
            mv_fail('Harga dasar harus antara 1 dan 100.000.000', 400);
        }
        if (mb_strlen($cover) > 500) {
            mv_fail('Path gambar maksimal 500 karakter', 400);
        }
        if (!is_array($variants) || count($variants) === 0) {
            mv_fail('Minimal satu varian diperlukan', 400);
        }

        // resolve category
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? OR id = ?");
        $stmt->execute([$categorySlug, $categorySlug]);
        $cat = $stmt->fetch();
        if (!$cat) {
            mv_fail('Kategori tidak valid', 400);
        }
        $categoryId = $cat['id'];

        // validate variants
        foreach ($variants as $v) {
            $sku = trim($v['sku'] ?? '');
            $size = trim($v['size'] ?? '');
            $color = trim($v['color'] ?? '');
            $stock = (int)($v['stock'] ?? $v['stock_qty'] ?? 0);
            $adj = (int)($v['price_adjustment'] ?? 0);
            if ($size === '' || $color === '') {
                mv_fail('Ukuran dan warna varian wajib diisi', 400);
            }
            if ($stock < 0 || $stock > 1000000) {
                mv_fail('Stok harus antara 0 dan 1.000.000', 400);
            }
            if ($price + $adj <= 0 || $price + $adj > 100000000) {
                mv_fail('Harga efektif varian (harga dasar + penyesuaian) harus antara 1 dan 100.000.000', 400);
            }
        }

        // check sku uniqueness
        $skus = [];
        foreach ($variants as $v) {
            $sku = trim($v['sku'] ?? '');
            if ($sku === '') {
                $base = $slugify($name);
                $size = trim($v['size'] ?? '');
                $color = trim($v['color'] ?? '');
                $sku = $base . '-' . strtolower(preg_replace('/[^a-z0-9]+/', '', $size . $color));
            }
            if (in_array($sku, $skus, true)) {
                mv_fail('SKU varian duplikat: ' . $sku, 409);
            }
            $skus[] = $sku;
            $stmt = $pdo->prepare("SELECT id FROM product_variants WHERE sku = ?");
            $stmt->execute([$sku]);
            if ($stmt->fetch()) {
                mv_fail('SKU sudah digunakan: ' . $sku, 409);
            }
        }

        $slug = $ensureUniqueSlug($slugify($name));

        $pdo->beginTransaction();
        try {
            $productId = 'p_' . bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("
                INSERT INTO products (id, name, slug, category_id, product_type, base_price, description, cover_image, featured, in_stock, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$productId, $name, $slug, $categoryId, $productType, $price, $description, $cover ?: null, $featured, $isInStock, $active]);

            foreach ($variants as $v) {
                $sku = trim($v['sku'] ?? '');
                if ($sku === '') {
                    $base = $slug;
                    $size = trim($v['size'] ?? '');
                    $color = trim($v['color'] ?? '');
                    $sku = $base . '-' . strtolower(preg_replace('/[^a-z0-9]+/', '', $size . $color));
                }
                $size = trim($v['size'] ?? '');
                $color = trim($v['color'] ?? '');
                $stock = (int)($v['stock'] ?? $v['stock_qty'] ?? 0);
                $adj = (int)($v['price_adjustment'] ?? 0);
                $variantId = trim($v['id'] ?? '') ?: ('v_' . bin2hex(random_bytes(16)));
                $stmt = $pdo->prepare("
                    INSERT INTO product_variants (id, product_id, sku, size, color, price_adjustment, stock_qty, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                ");
                $stmt->execute([$variantId, $productId, $sku, $size, $color, $adj, $stock]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        mv_json(['success' => true, 'message' => 'Produk berhasil dibuat', 'data' => ['id' => $productId, 'slug' => $slug]], 201);
    }

    if ($method === 'PUT') {
        require_csrf_or_die();
        $input = mv_input();

        $productId = $input['id'] ?? ($_GET['id'] ?? '');
        if (!$productId) {
            mv_fail('Product ID wajib diisi', 400);
        }

        $stmt = $pdo->prepare("SELECT id, slug, name, category_id, product_type, base_price, description, cover_image, featured, is_active, in_stock FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            mv_fail('Produk tidak ditemukan', 404);
        }

        // Toggle-only support: if only 'active' (or is_active) provided, update status only
        $onlyToggle = array_key_exists('active', $input) && count($input) <= 2 && !array_key_exists('name', $input) && !array_key_exists('base_price', $input) && !array_key_exists('price', $input);
        if ($onlyToggle) {
            $active = filter_var($input['active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            $pdo->prepare("UPDATE products SET is_active = ?, updated_at = NOW() WHERE id = ?")->execute([$active, $productId]);
            mv_json(['success' => true, 'message' => 'Status produk diperbarui']);
        }

        $name = array_key_exists('name', $input) ? trim($input['name']) : $existing['name'];
        $categorySlug = array_key_exists('category', $input) ? trim($input['category']) : (array_key_exists('category_id', $input) ? trim($input['category_id']) : null);
        $productType = $input['product_type'] ?? $existing['product_type'];
        $price = (int)($input['price'] ?? $input['base_price'] ?? $existing['base_price']);
        $description = array_key_exists('description', $input) ? trim($input['description']) : $existing['description'];
        $cover = array_key_exists('cover', $input) ? trim($input['cover']) : (array_key_exists('cover_image', $input) ? trim($input['cover_image']) : $existing['cover_image']);
        $featured = array_key_exists('featured', $input) ? (filter_var($input['featured'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0) : (int)$existing['featured'];
        $active = array_key_exists('active', $input) ? (filter_var($input['active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0) : (int)$existing['is_active'];
        $isInStock = array_key_exists('in_stock', $input) ? (filter_var($input['in_stock'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0) : (int)$existing['in_stock'];
        $slug = array_key_exists('slug', $input) ? trim($input['slug']) : $existing['slug'];
        $variants = array_key_exists('variants', $input) ? $input['variants'] : null;

        if ($name === '' || mb_strlen($name) > 200) {
            mv_fail('Nama produk wajib diisi (maks 200 karakter)', 400);
        }
        if (!in_array($productType, ['official', 'custom_base'], true)) {
            mv_fail('Tipe produk tidak valid', 400);
        }
        if ($price <= 0 || $price > 100000000) {
            mv_fail('Harga dasar harus antara 1 dan 100.000.000', 400);
        }
        if (mb_strlen((string) $cover) > 500) {
            mv_fail('Path gambar maksimal 500 karakter', 400);
        }

        if ($categorySlug !== null && $categorySlug !== '') {
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? OR id = ?");
            $stmt->execute([$categorySlug, $categorySlug]);
            $cat = $stmt->fetch();
            if (!$cat) {
                mv_fail('Kategori tidak valid', 400);
            }
            $categoryId = $cat['id'];
        } else {
            $categoryId = $existing['category_id'];
        }

        if ($slug !== $existing['slug']) {
            $slug = $ensureUniqueSlug($slugify($slug), $productId);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                UPDATE products
                SET name = ?, slug = ?, category_id = ?, product_type = ?, base_price = ?,
                    description = ?, cover_image = ?, featured = ?, in_stock = ?, is_active = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$name, $slug, $categoryId, $productType, $price, $description, $cover ?: null, $featured, $isInStock, $active, $productId]);

            if (is_array($variants)) {
                // deactivate variants not in list
                $keepIds = [];
                foreach ($variants as $v) {
                    $vid = trim($v['id'] ?? '');
                    if ($vid !== '') $keepIds[] = $vid;
                }
                if ($keepIds) {
                    $placeholders = implode(',', array_fill(0, count($keepIds), '?'));
                    $stmt = $pdo->prepare("UPDATE product_variants SET is_active = 0 WHERE product_id = ? AND id NOT IN ($placeholders)");
                    $stmt->execute(array_merge([$productId], $keepIds));
                } else {
                    $pdo->prepare("UPDATE product_variants SET is_active = 0 WHERE product_id = ?")->execute([$productId]);
                }

                foreach ($variants as $v) {
                    $vid = trim($v['id'] ?? '');
                    $sku = trim($v['sku'] ?? '');
                    $size = trim($v['size'] ?? '');
                    $color = trim($v['color'] ?? '');
                    $stock = (int)($v['stock'] ?? $v['stock_qty'] ?? 0);
                    $adj = (int)($v['price_adjustment'] ?? 0);

                    if ($size === '' || $color === '') {
                        throw new InvalidArgumentException('Ukuran dan warna varian wajib diisi');
                    }
                    if ($stock < 0 || $stock > 1000000) {
                        throw new InvalidArgumentException('Stok harus antara 0 dan 1.000.000');
                    }
                    if ($price + $adj <= 0 || $price + $adj > 100000000) {
                        throw new InvalidArgumentException('Harga efektif varian harus antara 1 dan 100.000.000');
                    }
                    if ($sku === '') {
                        $sku = $slug . '-' . strtolower(preg_replace('/[^a-z0-9]+/', '', $size . $color));
                    }

                    if ($vid !== '') {
                        // update existing (pertahankan is_active kecuali dikirim eksplisit)
                        $stmt = $pdo->prepare("SELECT id FROM product_variants WHERE sku = ? AND id != ?");
                        $stmt->execute([$sku, $vid]);
                        if ($stmt->fetch()) {
                            throw new InvalidArgumentException('SKU sudah digunakan: ' . $sku);
                        }
                        $hasActiveFlag = array_key_exists('is_active', $v) || array_key_exists('active', $v);
                        if ($hasActiveFlag) {
                            $vActive = array_key_exists('is_active', $v)
                                ? mv_bool($v, 'is_active', true)
                                : mv_bool($v, 'active', true);
                            $stmt = $pdo->prepare("
                                UPDATE product_variants
                                SET sku = ?, size = ?, color = ?, price_adjustment = ?, stock_qty = ?, is_active = ?, updated_at = NOW()
                                WHERE id = ? AND product_id = ?
                            ");
                            $stmt->execute([$sku, $size, $color, $adj, $stock, $vActive, $vid, $productId]);
                        } else {
                            $stmt = $pdo->prepare("
                                UPDATE product_variants
                                SET sku = ?, size = ?, color = ?, price_adjustment = ?, stock_qty = ?, updated_at = NOW()
                                WHERE id = ? AND product_id = ?
                            ");
                            $stmt->execute([$sku, $size, $color, $adj, $stock, $vid, $productId]);
                        }
                    } else {
                        $stmt = $pdo->prepare("SELECT id FROM product_variants WHERE sku = ?");
                        $stmt->execute([$sku]);
                        if ($stmt->fetch()) {
                            throw new InvalidArgumentException('SKU sudah digunakan: ' . $sku);
                        }
                        $newId = 'v_' . bin2hex(random_bytes(16));
                        $stmt = $pdo->prepare("
                            INSERT INTO product_variants (id, product_id, sku, size, color, price_adjustment, stock_qty, is_active, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                        ");
                        $stmt->execute([$newId, $productId, $sku, $size, $color, $adj, $stock]);
                    }
                }
            }

            $pdo->commit();
        } catch (InvalidArgumentException $e) {
            $pdo->rollBack();
            mv_fail($e->getMessage(), 400);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        mv_json(['success' => true, 'message' => 'Produk berhasil diperbarui']);
    }

    if ($method === 'DELETE') {
        require_csrf_or_die();
        $input = mv_input();
        $productId = $input['id'] ?? ($_GET['id'] ?? '');
        if (!$productId) {
            mv_fail('Product ID wajib diisi', 400);
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
        $stmt->execute([$productId]);
        if ((int)$stmt->fetchColumn() > 0) {
            mv_fail('Tidak dapat menghapus produk yang sudah memiliki order. Nonaktifkan saja.', 409);
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM custom_requests WHERE product_id = ?");
        $stmt->execute([$productId]);
        if ((int)$stmt->fetchColumn() > 0) {
            mv_fail('Tidak dapat menghapus produk yang masih dirujuk custom request. Nonaktifkan saja.', 409);
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$productId]);
            $pdo->prepare("DELETE FROM product_images WHERE product_id = ?")->execute([$productId]);
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$productId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        mv_json(['success' => true, 'message' => 'Produk berhasil dihapus']);
    }

    mv_fail('Method not allowed', 405);

} catch (Throwable $e) {
    mv_server_error($e, 'Admin Products');
}