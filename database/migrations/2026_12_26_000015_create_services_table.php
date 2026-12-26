<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `services` (
              `service_id` int NOT NULL AUTO_INCREMENT,
              `category_id` int NOT NULL,
              `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `base_price` decimal(12,2) NOT NULL,
              `visit_fee` decimal(12,2) NOT NULL DEFAULT '20000.00',
              `est_duration_min` int DEFAULT NULL,
              `is_active` tinyint(1) NOT NULL DEFAULT '1',
              PRIMARY KEY (`service_id`),
              KEY `category_id` (`category_id`),
              CONSTRAINT `services_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`category_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `services`');
    }
};
