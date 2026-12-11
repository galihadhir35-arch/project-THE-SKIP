-- Perbaikan: sp_update_order_status membaca status, validasi transisi, transaksi FOR UPDATE, dan restock official-only.
-- Jalankan di database yang sudah terlanjur dibuat:  mysql -u root merchverse < database/fix_sp_update_order_status.sql
USE `merchverse`;
-- Parameter procedure mewarisi collation default database; samakan dengan kolom tabel
-- agar perbandingan di dalam procedure tidak gagal dengan error 1267.
ALTER DATABASE `merchverse` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
DROP PROCEDURE IF EXISTS `sp_update_order_status`;
DELIMITER //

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

    -- Order custom dibatalkan: buka kembali custom request agar bisa dipesan ulang
    -- dan lepaskan UNIQUE custom_request_id pada order yang dibatalkan.
    IF p_new_status = 'cancelled' AND v_order_type = 'custom' AND v_custom_request_id IS NOT NULL THEN
        UPDATE `custom_requests`
        SET `status` = 'approved', `updated_at` = NOW()
        WHERE `id` = v_custom_request_id AND `status` = 'ordered';

        UPDATE `orders` SET `custom_request_id` = NULL WHERE `id` = p_order_id;
    END IF;

    -- Rollback stok jika dibatalkan (hanya untuk order official)
    IF p_new_status = 'cancelled' AND v_old_status NOT IN ('cancelled','completed') AND v_order_type = 'official' THEN
        UPDATE `product_variants` pv
        JOIN `order_items` oi ON pv.`id` = oi.`variant_id`
        SET pv.`stock_qty` = pv.`stock_qty` + oi.`quantity`
        WHERE oi.`order_id` = p_order_id AND oi.`variant_id` IS NOT NULL;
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
