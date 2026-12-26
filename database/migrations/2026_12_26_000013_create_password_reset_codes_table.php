<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `password_reset_codes` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `user_id` int NOT NULL,
              `code_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
              `expires_at` datetime NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `password_reset_codes_user_id_unique` (`user_id`),
              CONSTRAINT `password_reset_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `password_reset_codes`');
    }
};
