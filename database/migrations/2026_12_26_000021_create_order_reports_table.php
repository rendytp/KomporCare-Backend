<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `order_reports` (
              `report_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `order_id` int NOT NULL,
              `diagnosis` text COLLATE utf8mb4_unicode_ci NOT NULL,
              `action_taken` text COLLATE utf8mb4_unicode_ci NOT NULL,
              `checks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`report_id`),
              UNIQUE KEY `order_reports_order_id_unique` (`order_id`),
              CONSTRAINT `order_reports_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `order_reports`');
    }
};
