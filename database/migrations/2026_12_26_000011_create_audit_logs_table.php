<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `audit_logs` (
              `log_id` bigint NOT NULL AUTO_INCREMENT,
              `user_id` int DEFAULT NULL,
              `event_type` enum('login_success','login_failed','logout','register','account_locked','password_change','order_created','order_cancelled','payment_confirmed','payment_failed','data_export') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `entity` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `entity_id` int DEFAULT NULL,
              `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `user_agent` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `detail` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`log_id`),
              KEY `idx_audit_event` (`event_type`,`created_at`),
              KEY `idx_audit_user` (`user_id`,`created_at`),
              CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `audit_logs`');
    }
};
