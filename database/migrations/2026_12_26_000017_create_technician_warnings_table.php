<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `technician_warnings` (
              `sp_id` int NOT NULL AUTO_INCREMENT,
              `technician_id` int NOT NULL,
              `sp_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `level` tinyint NOT NULL DEFAULT '1' COMMENT '1=Tingkat 1, 2=Tingkat 2, 3=Tingkat 3',
              `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `sp_date` date NOT NULL,
              `status` enum('active','closed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`sp_id`),
              KEY `technician_id` (`technician_id`),
              CONSTRAINT `fk_sp_technician` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `technician_warnings`');
    }
};
