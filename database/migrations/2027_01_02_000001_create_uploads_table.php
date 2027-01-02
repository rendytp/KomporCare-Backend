<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Foto disimpan di database supaya tidak hilang di hosting tanpa disk permanen.
return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `uploads` (
              `upload_id` int NOT NULL AUTO_INCREMENT,
              `token` char(40) NOT NULL,
              `user_id` int NOT NULL,
              `order_id` int DEFAULT NULL,
              `mime` varchar(30) NOT NULL,
              `data` mediumblob NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`upload_id`),
              UNIQUE KEY `uploads_token_unique` (`token`),
              KEY `uploads_order_id_index` (`order_id`),
              CONSTRAINT `uploads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
              CONSTRAINT `uploads_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `uploads`');
    }
};
