<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `technician_services` (
              `technician_id` int NOT NULL,
              `service_id` int NOT NULL,
              PRIMARY KEY (`technician_id`,`service_id`),
              KEY `service_id` (`service_id`),
              CONSTRAINT `technician_services_ibfk_1` FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`) ON DELETE CASCADE,
              CONSTRAINT `technician_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `technician_services`');
    }
};
