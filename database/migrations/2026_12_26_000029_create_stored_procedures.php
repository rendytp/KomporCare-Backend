<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_confirm_cash_payment`');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE `sp_confirm_cash_payment` (IN `p_order_id` INT, IN `p_technician_id` INT)   BEGIN
              DECLARE v_owner      INT;
              DECLARE v_status     VARCHAR(20);
              DECLARE v_total      DECIMAL(12,2);
              DECLARE v_pay_id     INT;
              DECLARE v_pay_status VARCHAR(20);
              DECLARE v_pay_type   VARCHAR(20);
              DECLARE v_commission DECIMAL(12,2);
              DECLARE v_tech_user  INT;

              DECLARE EXIT HANDLER FOR SQLEXCEPTION
              BEGIN
                ROLLBACK;
                RESIGNAL;
              END;

              START TRANSACTION;

              SELECT technician_id, status, total_price
                INTO v_owner, v_status, v_total
              FROM orders
              WHERE order_id = p_order_id
              FOR UPDATE;

              IF v_status IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order tidak ditemukan';
              END IF;
              IF v_owner IS NULL OR v_owner <> p_technician_id THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order bukan milik teknisi ini (cek technician_id vs user_id)';
              END IF;
              IF v_status <> 'in_progress' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status order bukan in_progress';
              END IF;

              SELECT p.payment_id, p.status, m.type
                INTO v_pay_id, v_pay_status, v_pay_type
              FROM payments p
              JOIN payment_methods m ON m.method_id = p.method_id
              WHERE p.order_id = p_order_id
              ORDER BY p.payment_id DESC
              LIMIT 1
              FOR UPDATE;

              IF v_pay_id IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order tidak punya data payment';
              END IF;
              IF v_pay_type <> 'cash' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Metode pembayaran bukan tunai';
              END IF;
              IF v_pay_status <> 'pending' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pembayaran sudah diproses';
              END IF;

              UPDATE payments
              SET status = 'paid', paid_at = NOW(), collected_by = p_technician_id
              WHERE payment_id = v_pay_id;

              UPDATE orders SET status = 'completed', completed_at = NOW()
              WHERE order_id = p_order_id;

              INSERT INTO order_status_history (order_id, status, note)
              VALUES (p_order_id, 'completed', 'Cash received by technician');

              -- komisi platform 10% (teknisi memegang uang tunai)
              SET v_commission = ROUND(v_total * 0.10, 2);
              INSERT INTO technician_wallet_transactions (technician_id, order_id, type, amount)
              VALUES (p_technician_id, p_order_id, 'commission_fee', v_commission);

              UPDATE technicians SET total_jobs = total_jobs + 1
              WHERE technician_id = p_technician_id;

              SELECT user_id INTO v_tech_user FROM technicians WHERE technician_id = p_technician_id;
              INSERT INTO audit_logs (user_id, event_type, entity, entity_id)
              VALUES (v_tech_user, 'payment_confirmed', 'orders', p_order_id);

              COMMIT;
            END
            SQL);
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_create_order`');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE `sp_create_order` (IN `p_customer_id` INT, IN `p_address_id` INT, IN `p_scheduled_at` DATETIME, IN `p_service_id` INT, IN `p_qty` INT, IN `p_method_id` INT, IN `p_note` TEXT)   BEGIN
              DECLARE v_price    DECIMAL(12,2);
              DECLARE v_fee      DECIMAL(12,2);
              DECLARE v_type     VARCHAR(20);
              DECLARE v_status   VARCHAR(20);
              DECLARE v_subtotal DECIMAL(12,2);
              DECLARE v_order_id INT;
              DECLARE v_code     VARCHAR(20);

              DECLARE EXIT HANDLER FOR SQLEXCEPTION
              BEGIN
                ROLLBACK;
                RESIGNAL;
              END;

              START TRANSACTION;

              -- the address must belong to this customer
              IF NOT EXISTS (SELECT 1 FROM addresses
                             WHERE address_id = p_address_id AND user_id = p_customer_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Address does not belong to customer';
              END IF;

              SELECT base_price INTO v_price
              FROM services WHERE service_id = p_service_id AND is_active = 1;
              IF v_price IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Service not found or inactive';
              END IF;

              SELECT type, admin_fee INTO v_type, v_fee
              FROM payment_methods WHERE method_id = p_method_id AND is_active = 1;
              IF v_type IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment method not found or inactive';
              END IF;

              SET v_subtotal = v_price * p_qty;
              SET v_status   = IF(v_type = 'cash', 'pending', 'waiting_payment');
              SET v_code     = CONCAT('ORD-', DATE_FORMAT(NOW(), '%Y%m%d'), '-',
                                      UPPER(LEFT(REPLACE(UUID(), '-', ''), 6)));

              INSERT INTO orders (order_code, customer_id, address_id, scheduled_at,
                                  complaint_note, status, subtotal, total_price)
              VALUES (v_code, p_customer_id, p_address_id, p_scheduled_at,
                      p_note, v_status, v_subtotal, v_subtotal);
              SET v_order_id = LAST_INSERT_ID();

              INSERT INTO order_services (order_id, service_id, qty, price)
              VALUES (v_order_id, p_service_id, p_qty, v_price);

              INSERT INTO payments (order_id, method_id, amount, status, expired_at)
              VALUES (v_order_id, p_method_id, v_subtotal + v_fee, 'pending',
                      IF(v_type = 'cash', NULL, DATE_ADD(NOW(), INTERVAL 1 HOUR)));

              INSERT INTO order_status_history (order_id, status, note)
              VALUES (v_order_id, v_status, 'Order created');

              INSERT INTO audit_logs (user_id, event_type, entity, entity_id)
              VALUES (p_customer_id, 'order_created', 'orders', v_order_id);

              COMMIT;

              SELECT v_order_id AS order_id, v_code AS order_code, v_status AS status;
            END
            SQL);
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_register_user`');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE `sp_register_user` (IN `p_full_name` VARCHAR(100), IN `p_email` VARCHAR(100), IN `p_phone` VARCHAR(20), IN `p_password_hash` VARCHAR(255), IN `p_role` VARCHAR(20))   BEGIN
              DECLARE v_id INT;

              DECLARE EXIT HANDLER FOR SQLEXCEPTION
              BEGIN
                ROLLBACK;
                RESIGNAL;
              END;

              IF p_role NOT IN ('customer','technician') THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only customer or technician can self-register';
              END IF;

              START TRANSACTION;
              INSERT INTO users (full_name, email, phone, password_hash, role)
              VALUES (p_full_name, p_email, p_phone, p_password_hash, p_role);
              SET v_id = LAST_INSERT_ID();
              INSERT INTO audit_logs (user_id, event_type, entity, entity_id)
              VALUES (v_id, 'register', 'users', v_id);
              COMMIT;

              SELECT v_id AS user_id;
            END
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_confirm_cash_payment`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_create_order`');
        DB::unprepared('DROP PROCEDURE IF EXISTS `sp_register_user`');
    }
};
