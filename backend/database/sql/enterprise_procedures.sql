-- ============================================================================
-- TEFA Polinela E-Commerce: Enterprise Database Logic (MySQL 8 / PostgreSQL)
-- Covers: Stored Function (F63, F70), Stored Procedure OUT+SIGNAL (F64, F65),
--         Scheduled Event (F68), and Cursor Batch Procedure (F69)
-- ============================================================================

DELIMITER //

-- F63: Stored Function untuk menghitung diskon bersih transaksi
CREATE FUNCTION fn_calculate_discount(p_subtotal DECIMAL(15,2), p_percent DECIMAL(5,2))
RETURNS DECIMAL(15,2)
DETERMINISTIC
BEGIN
    IF p_subtotal < 0 OR p_percent < 0 OR p_percent > 100 THEN
        RETURN 0.00;
    END IF;
    RETURN ROUND(p_subtotal * (p_percent / 100), 2);
END //

-- F70: Stored Function validasi format nomor WhatsApp Indonesia (awalan 62)
CREATE FUNCTION fn_is_valid_wa_number(p_phone VARCHAR(30))
RETURNS TINYINT(1)
DETERMINISTIC
BEGIN
    RETURN p_phone REGEXP '^62[0-9]{8,13}$';
END //

-- F64 & F65: Stored Procedure dengan parameter OUT dan penanganan kesalahan SIGNAL
CREATE PROCEDURE sp_process_order_status(
    IN p_order_id BIGINT,
    IN p_new_status VARCHAR(30),
    OUT p_result_code INT,
    OUT p_result_message VARCHAR(255)
)
BEGIN
    DECLARE v_current_status VARCHAR(30);

    SELECT status INTO v_current_status FROM orders WHERE id = p_order_id;
    IF v_current_status IS NULL THEN
        SET p_result_code = 404;
        SET p_result_message = 'Pesanan tidak ditemukan.';
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan tidak ditemukan.';
    END IF;

    IF v_current_status = 'cancelled' THEN
        SET p_result_code = 422;
        SET p_result_message = 'Pesanan yang sudah dibatalkan tidak dapat diubah.';
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pesanan sudah dibatalkan.';
    END IF;

    UPDATE orders SET status = p_new_status, updated_at = NOW() WHERE id = p_order_id;
    SET p_result_code = 200;
    SET p_result_message = CONCAT('Status pesanan diperbarui ke ', p_new_status);
END //

-- F69: Prosedur Batch dengan Cursor untuk menandai pesanan melewati tenggat
CREATE PROCEDURE sp_mark_overdue_orders()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_order_id BIGINT;
    DECLARE cur_overdue CURSOR FOR
        SELECT id FROM orders WHERE status = 'submitted' AND due_at < NOW();
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    OPEN cur_overdue;
    read_loop: LOOP
        FETCH cur_overdue INTO v_order_id;
        IF done THEN
            LEAVE read_loop;
        END IF;
        INSERT INTO order_status_logs (order_id, from_status, to_status, reason, created_at)
        VALUES (v_order_id, 'submitted', 'submitted', 'Melewati batas waktu pembayaran (batch cursor)', NOW());
    END LOOP;
    CLOSE cur_overdue;
END //

-- F68: Scheduled Event untuk rekap harian tengah malam
CREATE EVENT IF NOT EXISTS ev_daily_tefa_recap
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    CALL sp_mark_overdue_orders();
END //

DELIMITER ;
