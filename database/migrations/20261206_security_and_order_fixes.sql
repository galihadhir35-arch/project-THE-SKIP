-- Migrasi 2026-12-06: Perbaikan integritas status order (F-02, F-03), tabel login_attempts (F-05),
-- dan normalisasi collation stored procedure agar cocok dengan kolom tabel (utf8mb4_unicode_ci).
-- Jalankan pada database aktif setelah backup:
--   mysql --default-character-set=utf8mb4 -u root merchverse < database/migrations/20261206_security_and_order_fixes.sql
--
-- Query diagnostik sebelum/sesudah (hanya baca) untuk mengecek apakah ada order custom berstatus cancelled
-- yang pernah mengembalikan stok secara tidak semestinya:
--   SELECT o.id, o.order_code, o.created_at, oi.variant_id, oi.quantity
--   FROM orders o
--   JOIN order_items oi ON oi.order_id = o.id
--   WHERE o.order_type = 'custom' AND o.status = 'cancelled';

USE `merchverse`;

-- Kolom tabel memakai utf8mb4_unicode_ci, sedangkan parameter stored procedure mewarisi
-- collation default database saat procedure dibuat. Bila database masih utf8mb4_general_ci,
-- perbandingan seperti WHERE id = p_order_id gagal dengan error 1267 (illegal mix of collations).
-- Samakan collation database + koneksi sebelum membuat ulang procedure.
ALTER DATABASE `merchverse` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `attempt_key` VARCHAR(191) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `attempted_at` INT UNSIGNED NOT NULL,
    INDEX `idx_login_attempts_key_time` (`attempt_key`, `attempted_at`),
    INDEX `idx_login_attempts_time` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Normalisasi bila tabel sudah terlanjur dibuat dengan collation lama.
ALTER TABLE `login_attempts` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- sp_create_order ikut dibuat ulang: procedure lama bisa memiliki parameter ber-collation
-- general_ci sehingga checkout gagal (error 1267) pada database yang belum dinormalisasi.
DROP PROCEDURE IF EXISTS `sp_create_order`;
DROP PROCEDURE IF EXISTS `sp_update_order_status`;
DELIMITER //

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

    SELECT `status` INTO v_payment_status FROM `payments` WHERE `order_id` = p_order_id LIMIT 1 FOR UPDATE;

    IF v_old_status IS NULL THEN
        ROLLBACK;
        SET p_error = 'Order tidak ditemukan';
        LEAVE sp_update_order_status_block;
    END IF;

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

    IF p_new_status IN ('processing','shipped','completed') AND IFNULL(v_payment_status, '') != 'verified' THEN
        ROLLBACK;
        SET p_error = 'Pembayaran belum terverifikasi. Verifikasi bukti pembayaran terlebih dahulu.';
        LEAVE sp_update_order_status_block;
    END IF;

    -- Order custom dibatalkan: buka kembali custom request agar bisa dipesan ulang
    -- dan lepaskan UNIQUE custom_request_id pada order yang dibatalkan.
    IF p_new_status = 'cancelled' AND v_order_type = 'custom' AND v_custom_request_id IS NOT NULL THEN
        UPDATE `custom_requests`
        SET `status` = 'approved', `updated_at` = NOW()
        WHERE `id` = v_custom_request_id AND `status` = 'ordered';

        UPDATE `orders` SET `custom_request_id` = NULL WHERE `id` = p_order_id;
    END IF;

    IF p_new_status = 'cancelled' AND v_old_status NOT IN ('cancelled','completed') AND v_order_type = 'official' THEN
        UPDATE `product_variants` pv
        JOIN `order_items` oi ON pv.`id` = oi.`variant_id`
        SET pv.`stock_qty` = pv.`stock_qty` + oi.`quantity`
        WHERE oi.`order_id` = p_order_id AND oi.`variant_id` IS NOT NULL;
    END IF;

    UPDATE `orders`
    SET `status` = p_new_status,
        `courier_name` = IFNULL(p_courier_name, `courier_name`),
        `tracking_number` = IFNULL(p_tracking_number, `tracking_number`),
        `updated_at` = NOW(),
        `paid_at` = IF(p_new_status = 'processing' AND `paid_at` IS NULL, NOW(), `paid_at`),
        `shipped_at` = IF(p_new_status = 'shipped', NOW(), `shipped_at`)
    WHERE `id` = p_order_id;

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
