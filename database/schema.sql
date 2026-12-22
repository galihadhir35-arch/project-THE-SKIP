-- ==========================================================================
-- MerchVerse Database Schema
-- MySQL/MariaDB (XAMPP compatible)
-- Berbasis PRD §13 Skema Database Awal
-- ==========================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

-- Database dibuat lebih dulu (lihat README) atau dipilih di phpMyAdmin sebelum import.
-- Baris CREATE DATABASE / USE / ALTER DATABASE dinonaktifkan agar bisa diimpor di hosting
-- yang hanya memberi satu database dengan nama sendiri (mis. kw_merchverse).
-- CREATE DATABASE IF NOT EXISTS `merchverse` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `merchverse`;

-- Pastikan collation default database & koneksi sama dengan kolom tabel (utf8mb4_unicode_ci).
-- Parameter stored procedure mewarisi collation default database; bila berbeda dari kolom,
-- perbandingan di dalam procedure gagal dengan error 1267 (illegal mix of collations).
-- ALTER DATABASE `merchverse` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ==========================================================================
-- 1. USERS
-- ==========================================================================
CREATE TABLE `users` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(190) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('buyer','admin') NOT NULL DEFAULT 'buyer',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 2. CATEGORIES
-- ==========================================================================
CREATE TABLE `categories` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 3. PRODUCTS
-- ==========================================================================
CREATE TABLE `products` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `category_id` VARCHAR(36) NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL UNIQUE,
    `description` TEXT,
    `product_type` ENUM('official','custom_base') NOT NULL DEFAULT 'official',
    `base_price` INT UNSIGNED NOT NULL DEFAULT 0,
    `cover_image` VARCHAR(500),
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `featured` TINYINT(1) NOT NULL DEFAULT 0,
    `in_stock` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_products_category` (`category_id`),
    INDEX `idx_products_type` (`product_type`),
    INDEX `idx_products_active` (`is_active`),
    INDEX `idx_products_featured` (`featured`),
    INDEX `idx_products_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 4. PRODUCT IMAGES
-- ==========================================================================
CREATE TABLE `product_images` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `product_id` VARCHAR(36) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `alt_text` VARCHAR(255),
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_product_images_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 5. PRODUCT VARIANTS
-- ==========================================================================
CREATE TABLE `product_variants` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `product_id` VARCHAR(36) NOT NULL,
    `sku` VARCHAR(100) NOT NULL UNIQUE,
    `size` VARCHAR(50) NOT NULL,
    `color` VARCHAR(50) NOT NULL,
    `price_adjustment` INT NOT NULL DEFAULT 0,
    `stock_qty` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_variants_product` (`product_id`),
    INDEX `idx_variants_sku` (`sku`),
    INDEX `idx_variants_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 6. SHIPPING RATES
-- ==========================================================================
CREATE TABLE `shipping_rates` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `area` VARCHAR(100) NOT NULL,
    `service_name` VARCHAR(100) NOT NULL,
    `fee` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_by` VARCHAR(36),
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_shipping_active` (`is_active`),
    INDEX `idx_shipping_area` (`area`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 7. CUSTOM REQUESTS
-- ==========================================================================
CREATE TABLE `custom_requests` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` VARCHAR(36) NOT NULL,
    `product_id` VARCHAR(36) NOT NULL,
    `size` VARCHAR(50) NOT NULL,
    `color` VARCHAR(50) NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `design_file_path` VARCHAR(500),
    `design_file_name` VARCHAR(255),
    `design_notes` TEXT,
    `status` ENUM('submitted','under_review','revision_requested','approved','rejected','ordered') NOT NULL DEFAULT 'submitted',
    `quoted_unit_price` INT UNSIGNED DEFAULT 0,
    `admin_note` TEXT,
    `reviewed_by` VARCHAR(36),
    `reviewed_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_custom_user` (`user_id`),
    INDEX `idx_custom_status` (`status`),
    INDEX `idx_custom_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 8. ORDERS
-- ==========================================================================
CREATE TABLE `orders` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `order_code` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` VARCHAR(36) NOT NULL,
    `order_type` ENUM('official','custom') NOT NULL DEFAULT 'official',
    `custom_request_id` VARCHAR(36) NULL UNIQUE,
    `status` ENUM('awaiting_payment','payment_review','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'awaiting_payment',
    `subtotal` INT UNSIGNED NOT NULL DEFAULT 0,
    `shipping_rate_id` VARCHAR(36),
    `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 0,
    `total` INT UNSIGNED NOT NULL DEFAULT 0,
    -- Snapshot alamat penerima
    `recipient_name` VARCHAR(100) NOT NULL,
    `recipient_phone` VARCHAR(20) NOT NULL,
    `recipient_address` TEXT NOT NULL,
    `recipient_city` VARCHAR(100) NOT NULL,
    `recipient_postal` VARCHAR(10),
    `courier_name` VARCHAR(100),
    `tracking_number` VARCHAR(100),
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `paid_at` TIMESTAMP NULL,
    `shipped_at` TIMESTAMP NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`custom_request_id`) REFERENCES `custom_requests`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`shipping_rate_id`) REFERENCES `shipping_rates`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_orders_user` (`user_id`),
    INDEX `idx_orders_status` (`status`),
    INDEX `idx_orders_code` (`order_code`),
    INDEX `idx_orders_custom_request` (`custom_request_id`),
    INDEX `idx_orders_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 9. ORDER ITEMS
-- ==========================================================================
CREATE TABLE `order_items` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `order_id` VARCHAR(36) NOT NULL,
    `product_id` VARCHAR(36),
    `variant_id` VARCHAR(36),
    `product_name_snapshot` VARCHAR(200) NOT NULL,
    `sku_snapshot` VARCHAR(100),
    `size_snapshot` VARCHAR(50),
    `color_snapshot` VARCHAR(50),
    `unit_price` INT UNSIGNED NOT NULL DEFAULT 0,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `line_total` INT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_order_items_order` (`order_id`),
    INDEX `idx_order_items_product` (`product_id`),
    INDEX `idx_order_items_variant` (`variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 10. PAYMENTS
-- ==========================================================================
CREATE TABLE `payments` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `order_id` VARCHAR(36) NOT NULL UNIQUE,
    `method` VARCHAR(50) NOT NULL DEFAULT 'Transfer (Simulasi)',
    `amount` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('awaiting_proof','pending_verification','verified','rejected') NOT NULL DEFAULT 'awaiting_proof',
    `proof_file_path` VARCHAR(500),
    `proof_file_name` VARCHAR(255),
    `submitted_at` TIMESTAMP NULL,
    `verified_by` VARCHAR(36),
    `verified_at` TIMESTAMP NULL,
    `rejection_note` TEXT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_payments_order` (`order_id`),
    INDEX `idx_payments_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 11. ORDER STATUS HISTORY
-- ==========================================================================
CREATE TABLE `order_status_history` (
    `id` VARCHAR(36) NOT NULL PRIMARY KEY,
    `order_id` VARCHAR(36) NOT NULL,
    `old_status` VARCHAR(50),
    `new_status` VARCHAR(50) NOT NULL,
    `changed_by` VARCHAR(36),
    `note` TEXT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_history_order` (`order_id`),
    INDEX `idx_history_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- 12. LOGIN ATTEMPTS (Rate limiting & lockout)
-- ==========================================================================
CREATE TABLE `login_attempts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `attempt_key` VARCHAR(191) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `attempted_at` INT UNSIGNED NOT NULL,
    INDEX `idx_login_attempts_key_time` (`attempt_key`, `attempted_at`),
    INDEX `idx_login_attempts_time` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- TRIGGERS (Optional - untuk auto-update timestamps di MySQL versi lama)
-- ==========================================================================
-- MySQL 5.7+ sudah support ON UPDATE CURRENT_TIMESTAMP di definisi kolom

-- ==========================================================================
-- VIEWS (Optional - untuk query yang sering dipakai)
-- ==========================================================================

-- View: Produk dengan varian & stok total
CREATE OR REPLACE VIEW `v_products_with_stock` AS
SELECT
    p.*,
    c.name AS category_name,
    c.slug AS category_slug,
    COALESCE(SUM(CASE WHEN v.is_active = 1 THEN v.stock_qty ELSE 0 END), 0) AS total_stock,
    MIN(CASE WHEN v.is_active = 1 AND v.stock_qty > 0 THEN v.price_adjustment END) AS min_price_adj,
    MAX(CASE WHEN v.is_active = 1 AND v.stock_qty > 0 THEN v.price_adjustment END) AS max_price_adj
FROM `products` p
LEFT JOIN `categories` c ON p.category_id = c.id
LEFT JOIN `product_variants` v ON p.id = v.product_id
WHERE p.is_active = 1
GROUP BY p.id;

-- View: Order detail lengkap untuk buyer
CREATE OR REPLACE VIEW `v_order_detail` AS
SELECT
    o.id,
    o.order_code,
    o.user_id,
    o.order_type,
    o.custom_request_id,
    o.status,
    o.subtotal,
    o.shipping_rate_id,
    o.shipping_fee,
    o.total,
    o.recipient_name,
    o.recipient_phone,
    o.recipient_address,
    o.recipient_city,
    o.recipient_postal,
    o.courier_name,
    o.tracking_number,
    o.created_at,
    o.updated_at,
    u.name AS buyer_name,
    u.email AS buyer_email,
    sr.area AS shipping_area,
    sr.service_name AS shipping_service,
    sr.fee AS shipping_rate_fee,
    p.status AS payment_status,
    p.proof_file_path,
    p.proof_file_name,
    p.submitted_at AS payment_submitted_at,
    p.verified_at AS payment_verified_at,
    p.rejection_note AS payment_rejection_note
FROM `orders` o
LEFT JOIN `users` u ON o.user_id = u.id
LEFT JOIN `shipping_rates` sr ON o.shipping_rate_id = sr.id
LEFT JOIN `payments` p ON o.id = p.order_id;

-- ==========================================================================
-- STORED PROCEDURES (Optional - untuk operasi kompleks)
-- ==========================================================================

DELIMITER //

-- Procedure: Create order dengan transaksi & reservasi stok
CREATE PROCEDURE `sp_create_order`(
    IN p_user_id VARCHAR(36),
    IN p_order_type ENUM('official','custom'),
    IN p_items JSON, -- Array of {product_id, variant_id, quantity, unit_price, name, size, color}
    IN p_shipping_rate_id VARCHAR(36),
    IN p_recipient_name VARCHAR(100),
    IN p_recipient_phone VARCHAR(20),
    IN p_recipient_address TEXT,
    IN p_recipient_city VARCHAR(100),
    IN p_recipient_postal VARCHAR(10),
    IN p_custom_request_id VARCHAR(36),
    OUT p_order_id VARCHAR(36),
    OUT p_order_code VARCHAR(50),
    OUT p_error VARCHAR(255)
)
sp_create_order_block: BEGIN
    DECLARE v_subtotal INT UNSIGNED DEFAULT 0;
    DECLARE v_shipping_fee INT UNSIGNED DEFAULT 0;
    DECLARE v_total INT UNSIGNED DEFAULT 0;
    DECLARE v_order_id VARCHAR(36);
    DECLARE v_order_code VARCHAR(50);
    DECLARE v_year VARCHAR(2);
    DECLARE v_seq VARCHAR(6);
    DECLARE v_attempts INT DEFAULT 0;
    DECLARE v_item_count INT DEFAULT 0;
    DECLARE i INT DEFAULT 0;
    DECLARE v_product_id VARCHAR(36);
    DECLARE v_variant_id VARCHAR(36);
    DECLARE v_quantity INT;
    DECLARE v_unit_price INT;
    DECLARE v_name VARCHAR(200);
    DECLARE v_size VARCHAR(50);
    DECLARE v_color VARCHAR(50);
    DECLARE v_stock INT;

    SET p_error = '';
    SET v_order_id = UUID();
    SET v_year = DATE_FORMAT(NOW(), '%y');

    -- Generate unique order code
    code_loop: LOOP
        SET v_seq = LPAD(FLOOR(RAND() * 900000) + 100000, 6, '0');
        SET v_order_code = CONCAT('MV-', v_year, v_seq);
        IF NOT EXISTS (SELECT 1 FROM `orders` WHERE `order_code` = v_order_code) THEN
            LEAVE code_loop;
        END IF;
        SET v_attempts = v_attempts + 1;
        IF v_attempts > 100 THEN
            SET p_error = 'Gagal generate kode order unik';
            LEAVE code_loop;
        END IF;
    END LOOP;

    IF p_error != '' THEN
        SET p_order_id = NULL;
        SET p_order_code = NULL;
        LEAVE sp_create_order_block;
    END IF;

    -- Get shipping fee
    SELECT `fee` INTO v_shipping_fee FROM `shipping_rates` WHERE `id` = p_shipping_rate_id AND `is_active` = 1;
    IF v_shipping_fee IS NULL THEN SET v_shipping_fee = 0; END IF;

    START TRANSACTION;

    -- Cegah satu custom request dibuatkan lebih dari satu order (kolom UNIQUE).
    IF p_custom_request_id IS NOT NULL AND EXISTS (
        SELECT 1 FROM `orders` WHERE `custom_request_id` = p_custom_request_id
    ) THEN
        ROLLBACK;
        SET p_error = 'Custom request ini sudah pernah dibuatkan pesanan.';
        SET p_order_id = NULL;
        SET p_order_code = NULL;
        LEAVE sp_create_order_block;
    END IF;

    -- Validate stock for official orders
    IF p_order_type = 'official' THEN
        SET v_item_count = JSON_LENGTH(p_items);
        SET i = 0;
        WHILE i < v_item_count DO
            SET v_product_id = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', i, '].product_id')));
            SET v_variant_id = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', i, '].variant_id')));
            SET v_quantity = CAST(JSON_EXTRACT(p_items, CONCAT('$[', i, '].quantity')) AS UNSIGNED);

            SELECT `stock_qty` INTO v_stock FROM `product_variants` WHERE `id` = v_variant_id AND `is_active` = 1 FOR UPDATE;
            IF v_stock IS NULL OR v_stock < v_quantity THEN
                ROLLBACK;
                SET p_error = CONCAT('Stok tidak mencukupi untuk varian ', v_variant_id);
                SET p_order_id = NULL;
                SET p_order_code = NULL;
                LEAVE sp_create_order_block;
            END IF;
            SET i = i + 1;
        END WHILE;
    END IF;

    -- Calculate subtotal
    SET v_item_count = JSON_LENGTH(p_items);
    SET i = 0;
    WHILE i < v_item_count DO
        SET v_unit_price = CAST(JSON_EXTRACT(p_items, CONCAT('$[', i, '].unit_price')) AS UNSIGNED);
        SET v_quantity = CAST(JSON_EXTRACT(p_items, CONCAT('$[', i, '].quantity')) AS UNSIGNED);
        SET v_subtotal = v_subtotal + (v_unit_price * v_quantity);
        SET i = i + 1;
    END WHILE;

    SET v_total = v_subtotal + v_shipping_fee;

    -- Insert order
    INSERT INTO `orders` (
        `id`, `order_code`, `user_id`, `order_type`, `custom_request_id`,
        `status`, `subtotal`, `shipping_rate_id`, `shipping_fee`, `total`,
        `recipient_name`, `recipient_phone`, `recipient_address`, `recipient_city`, `recipient_postal`,
        `created_at`, `updated_at`
    ) VALUES (
        v_order_id, v_order_code, p_user_id, p_order_type, p_custom_request_id,
        'awaiting_payment', v_subtotal, p_shipping_rate_id, v_shipping_fee, v_total,
        p_recipient_name, p_recipient_phone, p_recipient_address, p_recipient_city, p_recipient_postal,
        NOW(), NOW()
    );

    -- Insert order items & reduce stock
    SET i = 0;
    WHILE i < v_item_count DO
        SET v_product_id = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', i, '].product_id')));
        SET v_variant_id = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', i, '].variant_id')));
        SET v_quantity = CAST(JSON_EXTRACT(p_items, CONCAT('$[', i, '].quantity')) AS UNSIGNED);
        SET v_unit_price = CAST(JSON_EXTRACT(p_items, CONCAT('$[', i, '].unit_price')) AS UNSIGNED);
        SET v_name = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', i, '].name')));
        SET v_size = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', i, '].size')));
        SET v_color = JSON_UNQUOTE(JSON_EXTRACT(p_items, CONCAT('$[', i, '].color')));

        INSERT INTO `order_items` (
            `id`, `order_id`, `product_id`, `variant_id`,
            `product_name_snapshot`, `sku_snapshot`, `size_snapshot`, `color_snapshot`,
            `unit_price`, `quantity`, `line_total`
        ) VALUES (
            UUID(), v_order_id, v_product_id, v_variant_id,
            v_name,
            (SELECT `sku` FROM `product_variants` WHERE `id` = v_variant_id),
            v_size, v_color,
            v_unit_price, v_quantity, v_unit_price * v_quantity
        );

        -- Reduce stock for official orders
        IF p_order_type = 'official' AND v_variant_id != '' THEN
            UPDATE `product_variants` SET `stock_qty` = `stock_qty` - v_quantity WHERE `id` = v_variant_id;
        END IF;

        SET i = i + 1;
    END WHILE;

    -- Insert initial history
    INSERT INTO `order_status_history` (`id`, `order_id`, `old_status`, `new_status`, `note`, `created_at`)
    VALUES (UUID(), v_order_id, NULL, 'awaiting_payment', 'Pesanan dibuat.', NOW());

    -- Create payment record
    INSERT INTO `payments` (`id`, `order_id`, `method`, `amount`, `status`, `created_at`, `updated_at`)
    VALUES (UUID(), v_order_id, 'Transfer (Simulasi)', v_total, 'awaiting_proof', NOW(), NOW());

    -- If custom order, update custom request status
    IF p_order_type = 'custom' AND p_custom_request_id IS NOT NULL THEN
        UPDATE `custom_requests` SET `status` = 'ordered', `updated_at` = NOW() WHERE `id` = p_custom_request_id;
    END IF;

    COMMIT;

    SET p_order_id = v_order_id;
    SET p_order_code = v_order_code;
END sp_create_order_block //

-- Procedure: Update order status dengan history, validasi transisi & stok rollback
CREATE PROCEDURE `sp_update_order_status`(
    IN p_order_id VARCHAR(36),
    IN p_new_status VARCHAR(50),
    IN p_courier_name VARCHAR(100),
    IN p_tracking_number VARCHAR(100),
    IN p_note TEXT,
    IN p_changed_by VARCHAR(36),
    OUT p_error VARCHAR(255)
)
sp_update_order_status_block: BEGIN
    DECLARE v_old_status VARCHAR(50);
    DECLARE v_payment_status VARCHAR(50);
    DECLARE v_order_type VARCHAR(20);
    DECLARE v_custom_request_id VARCHAR(36);
    DECLARE v_allowed TINYINT(1) DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_error = 'Terjadi kesalahan database saat memperbarui status pesanan';
    END;

    SET p_error = '';

    IF p_new_status NOT IN ('awaiting_payment','payment_review','processing','shipped','completed','cancelled') THEN
        SET p_error = 'Status pesanan tidak valid';
        LEAVE sp_update_order_status_block;
    END IF;

    START TRANSACTION;

    SELECT `status`, `order_type`, `custom_request_id`
    INTO v_old_status, v_order_type, v_custom_request_id
    FROM `orders` WHERE `id` = p_order_id FOR UPDATE;

    -- Status pembayaran ada di tabel payments (bukan kolom orders)
    SELECT `status` INTO v_payment_status FROM `payments` WHERE `order_id` = p_order_id LIMIT 1 FOR UPDATE;

    IF v_old_status IS NULL THEN
        ROLLBACK;
        SET p_error = 'Order tidak ditemukan';
        LEAVE sp_update_order_status_block;
    END IF;

    -- Matriks transisi status (completed & cancelled adalah status final)
    IF p_new_status = v_old_status THEN
        SET v_allowed = 1;
    ELSEIF v_old_status = 'awaiting_payment' AND p_new_status IN ('payment_review','cancelled') THEN
        SET v_allowed = 1;
    ELSEIF v_old_status = 'payment_review' AND p_new_status IN ('processing','awaiting_payment','cancelled') THEN
        SET v_allowed = 1;
    ELSEIF v_old_status = 'processing' AND p_new_status IN ('shipped','cancelled') THEN
        SET v_allowed = 1;
    ELSEIF v_old_status = 'shipped' AND p_new_status = 'completed' THEN
        SET v_allowed = 1;
    ELSE
        SET v_allowed = 0;
    END IF;

    IF v_allowed = 0 THEN
        ROLLBACK;
        SET p_error = CONCAT('Transisi status dari ', v_old_status, ' ke ', p_new_status, ' tidak diizinkan.');
        LEAVE sp_update_order_status_block;
    END IF;

    -- Validasi pembayaran untuk tahap pemrosesan/pengiriman/selesai
    IF p_new_status IN ('processing','shipped','completed') AND IFNULL(v_payment_status, '') != 'verified' THEN
        ROLLBACK;
        SET p_error = 'Pembayaran belum terverifikasi. Verifikasi bukti pembayaran terlebih dahulu.';
        LEAVE sp_update_order_status_block;
    END IF;

    -- Rollback stok jika dibatalkan (hanya untuk order official yang memang mengurangi stok saat checkout)
    IF p_new_status = 'cancelled' AND v_old_status NOT IN ('cancelled','completed') AND v_order_type = 'official' THEN
        UPDATE `product_variants` pv
        JOIN `order_items` oi ON pv.`id` = oi.`variant_id`
        SET pv.`stock_qty` = pv.`stock_qty` + oi.`quantity`
        WHERE oi.`order_id` = p_order_id AND oi.`variant_id` IS NOT NULL;
    END IF;

    -- Order custom dibatalkan: buka kembali custom request agar bisa dipesan ulang
    -- dan lepaskan UNIQUE custom_request_id pada order yang dibatalkan.
    IF p_new_status = 'cancelled' AND v_order_type = 'custom' AND v_custom_request_id IS NOT NULL THEN
        UPDATE `custom_requests`
        SET `status` = 'approved', `updated_at` = NOW()
        WHERE `id` = v_custom_request_id AND `status` = 'ordered';

        UPDATE `orders` SET `custom_request_id` = NULL WHERE `id` = p_order_id;
    END IF;

    -- Update order
    UPDATE `orders`
    SET `status` = p_new_status,
        `courier_name` = IFNULL(p_courier_name, `courier_name`),
        `tracking_number` = IFNULL(p_tracking_number, `tracking_number`),
        `updated_at` = NOW(),
        `paid_at` = IF(p_new_status = 'processing' AND `paid_at` IS NULL, NOW(), `paid_at`),
        `shipped_at` = IF(p_new_status = 'shipped', NOW(), `shipped_at`)
    WHERE `id` = p_order_id;

    -- Insert history
    IF v_old_status != p_new_status THEN
        INSERT INTO `order_status_history` (`id`, `order_id`, `old_status`, `new_status`, `changed_by`, `note`, `created_at`)
        VALUES (UUID(), p_order_id, v_old_status, p_new_status, p_changed_by, p_note, NOW());
    ELSEIF p_note IS NOT NULL AND p_note != '' THEN
        INSERT INTO `order_status_history` (`id`, `order_id`, `old_status`, `new_status`, `changed_by`, `note`, `created_at`)
        VALUES (UUID(), p_order_id, v_old_status, p_new_status, p_changed_by, p_note, NOW());
    END IF;

    COMMIT;
END sp_update_order_status_block //

DELIMITER ;

-- ==========================================================================
-- END OF SCHEMA
-- ==========================================================================