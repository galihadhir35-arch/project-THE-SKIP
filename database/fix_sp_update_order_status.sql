-- Perbaikan: sp_update_order_status membaca kolom orders.payment_status yang tidak ada.
-- Jalankan di database yang sudah terlanjur dibuat:  mysql -u root merchverse < database/fix_sp_update_order_status.sql
USE `merchverse`;
DROP PROCEDURE IF EXISTS `sp_update_order_status`;
DELIMITER //

-- Procedure: Update order status dengan history & stok rollback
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

    SET p_error = '';

    SELECT `status`, `order_type`, `custom_request_id`
    INTO v_old_status, v_order_type, v_custom_request_id
    FROM `orders` WHERE `id` = p_order_id FOR UPDATE;

    -- Status pembayaran ada di tabel payments (bukan kolom orders)
    SELECT `status` INTO v_payment_status FROM `payments` WHERE `order_id` = p_order_id LIMIT 1;

    IF v_old_status IS NULL THEN
        SET p_error = 'Order tidak ditemukan';
        LEAVE sp_update_order_status_block;
    END IF;

    -- Validasi transisi status
    IF p_new_status IN ('processing','shipped','completed') AND IFNULL(v_payment_status, '') != 'verified' THEN
        SET p_error = 'Pembayaran belum terverifikasi. Verifikasi bukti pembayaran terlebih dahulu.';
        LEAVE sp_update_order_status_block;
    END IF;

    START TRANSACTION;

    -- Rollback stok jika dibatalkan
    IF p_new_status = 'cancelled' AND v_old_status NOT IN ('cancelled','completed') THEN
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
