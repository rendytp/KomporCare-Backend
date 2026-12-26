<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `failed_jobs` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
              `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
              `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
              `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
              `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `failed_jobs`');
    }
};
