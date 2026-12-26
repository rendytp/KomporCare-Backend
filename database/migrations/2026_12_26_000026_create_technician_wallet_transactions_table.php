<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `technician_wallet_transactions` (
              `trx_id` int NOT NULL AUTO_INCREMENT,
              `technician_id` int NOT NULL,
              `order_id` int DEFAULT NULL,
              `type` enum('earning','commission_fee','withdrawal') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `amount` decimal(12,2) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`trx_id`),
              KEY `technician_id` (`technician_id`),
              KEY `order_id` (`order_id`),
              CONSTRAINT `technician_wallet_transactions_ibfk_1` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`),
              CONSTRAINT `technician_wallet_transactions_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `technician_wallet_transactions`');
    }
};
