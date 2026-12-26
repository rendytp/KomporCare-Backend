<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `job_batches` (
              `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `total_jobs` int NOT NULL,
              `pending_jobs` int NOT NULL,
              `failed_jobs` int NOT NULL,
              `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
              `options` mediumtext COLLATE utf8mb4_unicode_ci,
              `cancelled_at` int DEFAULT NULL,
              `created_at` int NOT NULL,
              `finished_at` int DEFAULT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `job_batches`');
    }
};
