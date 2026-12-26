<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `order_services` (
              `order_service_id` int NOT NULL AUTO_INCREMENT,
              `order_id` int NOT NULL,
              `service_id` int NOT NULL,
              `qty` int NOT NULL DEFAULT '1',
              `price` decimal(12,2) NOT NULL,
              PRIMARY KEY (`order_service_id`),
              KEY `order_id` (`order_id`),
              KEY `service_id` (`service_id`),
              CONSTRAINT `order_services_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
              CONSTRAINT `order_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `order_services`');
    }
};
