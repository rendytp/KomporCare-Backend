<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `payment_methods` (
              `method_id` int NOT NULL AUTO_INCREMENT,
              `type` enum('cash','qris','bank_transfer','virtual_account','ewallet','retail') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `admin_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
              `is_active` tinyint(1) NOT NULL DEFAULT '1',
              PRIMARY KEY (`method_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS `payment_methods`');
    }
};
