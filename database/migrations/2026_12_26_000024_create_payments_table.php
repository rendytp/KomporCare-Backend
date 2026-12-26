<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `payments` (
              `payment_id` int NOT NULL AUTO_INCREMENT,
              `order_id` int NOT NULL,
              `method_id` int NOT NULL,
              `amount` decimal(12,2) NOT NULL,
              `status` enum('pending','paid','failed','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
              `expired_at` datetime DEFAULT NULL,
              `reference_no` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `qr_string` text COLLATE utf8mb4_unicode_ci,
              `paid_at` datetime DEFAULT NULL,
              `collected_by` int DEFAULT NULL,
              `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`payment_id`),
              UNIQUE KEY `uq_payments_order` (`order_id`),
              KEY `idx_payments_method` (`method_id`),
              KEY `idx_payments_reference` (`reference_no`),
              KEY `fk_payments_collected_by` (`collected_by`),
              CONSTRAINT `fk_payments_collected_by` FOREIGN KEY (`collected_by`) REFERENCES `technicians` (`technician_id`),
              CONSTRAINT `fk_payments_method` FOREIGN KEY (`method_id`) REFERENCES `payment_methods` (`method_id`),
              CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `payments`');
    }
};
