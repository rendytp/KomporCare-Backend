<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `chat_messages` (
              `message_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `conversation_id` bigint UNSIGNED NOT NULL,
              `sender_id` int DEFAULT NULL,
              `sender_role` enum('customer','technician','support','system') COLLATE utf8mb4_unicode_ci NOT NULL,
              `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
              `is_read` tinyint(1) NOT NULL DEFAULT '0',
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`message_id`),
              KEY `chat_messages_conversation_id_message_id_index` (`conversation_id`,`message_id`),
              CONSTRAINT `chat_messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`conversation_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `chat_messages`');
    }
};
