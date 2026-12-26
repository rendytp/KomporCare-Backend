<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `reviews` (
              `review_id` int NOT NULL AUTO_INCREMENT,
              `order_id` int NOT NULL,
              `customer_id` int NOT NULL,
              `technician_id` int NOT NULL,
              `rating` tinyint NOT NULL,
              `comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `tags` varchar(255) DEFAULT NULL,
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`review_id`),
              UNIQUE KEY `order_id` (`order_id`),
              KEY `customer_id` (`customer_id`),
              KEY `technician_id` (`technician_id`),
              CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
              CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`),
              CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `reviews`');
    }
};
