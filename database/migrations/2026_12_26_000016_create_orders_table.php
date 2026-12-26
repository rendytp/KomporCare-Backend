<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `orders` (
              `order_id` int NOT NULL AUTO_INCREMENT,
              `order_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `customer_id` int NOT NULL,
              `technician_id` int DEFAULT NULL,
              `address_id` int NOT NULL,
              `scheduled_at` datetime NOT NULL,
              `complaint_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `status` enum('waiting_payment','pending','accepted','on_the_way','in_progress','completed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'waiting_payment',
              `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
              `transport_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
              `total_price` decimal(12,2) NOT NULL DEFAULT '0.00',
              `cancel_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `completed_at` datetime DEFAULT NULL,
              `service_finished_at` datetime DEFAULT NULL,
              PRIMARY KEY (`order_id`),
              UNIQUE KEY `order_code` (`order_code`),
              KEY `address_id` (`address_id`),
              KEY `idx_orders_status` (`status`),
              KEY `idx_orders_customer` (`customer_id`),
              KEY `idx_orders_technician` (`technician_id`),
              CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`),
              CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`),
              CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `orders`');
    }
};
