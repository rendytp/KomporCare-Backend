<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `technicians` (
              `technician_id` int NOT NULL AUTO_INCREMENT,
              `user_id` int NOT NULL,
              `id_card_encrypted` varbinary(255) DEFAULT NULL,
              `experience_year` tinyint DEFAULT '0',
              `service_city` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Batam',
              `service_areas` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `verification_status` enum('pending','verified','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
              `is_available` tinyint(1) NOT NULL DEFAULT '0',
              `current_lat` decimal(10,7) DEFAULT NULL,
              `current_lng` decimal(10,7) DEFAULT NULL,
              `rating_avg` decimal(3,2) NOT NULL DEFAULT '0.00',
              `total_jobs` int NOT NULL DEFAULT '0',
              PRIMARY KEY (`technician_id`),
              UNIQUE KEY `user_id` (`user_id`),
              KEY `idx_tech_available` (`is_available`,`verification_status`),
              CONSTRAINT `technicians_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `technicians`');
    }
};
