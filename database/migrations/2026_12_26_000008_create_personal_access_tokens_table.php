<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `tokenable_id` bigint UNSIGNED NOT NULL,
              `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
              `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
              `abilities` text COLLATE utf8mb4_unicode_ci,
              `last_used_at` timestamp NULL DEFAULT NULL,
              `expires_at` timestamp NULL DEFAULT NULL,
              `created_at` timestamp NULL DEFAULT NULL,
              `updated_at` timestamp NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
              KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
              KEY `personal_access_tokens_expires_at_index` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `personal_access_tokens`');
    }
};
