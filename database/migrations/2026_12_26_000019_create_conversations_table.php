<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `conversations` (
              `conversation_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `type` enum('technician','support') COLLATE utf8mb4_unicode_ci NOT NULL,
              `customer_id` int NOT NULL,
              `technician_user_id` int DEFAULT NULL,
              `order_id` int DEFAULT NULL,
              `last_message_at` timestamp NULL DEFAULT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`conversation_id`),
              KEY `conversations_technician_user_id_foreign` (`technician_user_id`),
              KEY `conversations_order_id_foreign` (`order_id`),
              KEY `conversations_customer_id_last_message_at_index` (`customer_id`,`last_message_at`),
              CONSTRAINT `conversations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
              CONSTRAINT `conversations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL,
              CONSTRAINT `conversations_technician_user_id_foreign` FOREIGN KEY (`technician_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `conversations`');
    }
};
