<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `addresses` (
              `address_id` int NOT NULL AUTO_INCREMENT,
              `user_id` int NOT NULL,
              `label` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Home',
              `recipient_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `recipient_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `full_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `city` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `postal_code` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `latitude` decimal(10,7) DEFAULT NULL,
              `longitude` decimal(10,7) DEFAULT NULL,
              `is_default` tinyint(1) NOT NULL DEFAULT '0',
              PRIMARY KEY (`address_id`),
              KEY `user_id` (`user_id`),
              CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `addresses`');
    }
};
