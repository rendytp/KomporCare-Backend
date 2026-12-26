<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `jobs` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
              `attempts` tinyint UNSIGNED NOT NULL,
              `reserved_at` int UNSIGNED DEFAULT NULL,
              `available_at` int UNSIGNED NOT NULL,
              `created_at` int UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              KEY `jobs_queue_index` (`queue`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `jobs`');
    }
};
