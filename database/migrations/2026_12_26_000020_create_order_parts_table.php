<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `order_parts` (
              `part_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `order_id` int NOT NULL,
              `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
              `qty` smallint UNSIGNED NOT NULL DEFAULT '1',
              `price` decimal(12,2) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`part_id`),
              KEY `order_parts_order_id_index` (`order_id`),
              CONSTRAINT `order_parts_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `order_parts`');
    }
};
