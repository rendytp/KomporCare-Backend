<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `cache_locks` (
              `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
              `expiration` int NOT NULL,
              PRIMARY KEY (`key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `cache_locks`');
    }
};
