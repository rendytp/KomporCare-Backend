<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            INSERT IGNORE INTO `service_categories` (`category_id`, `name`, `description`) VALUES
            (1, 'Kompor Gas Biasa', 'Kompor gas 1-2 tungku'),
            (2, 'Kompor Gas Tanam', 'Built-in hob'),
            (3, 'Instalasi Gas', 'Selang, regulator, tabung')
            SQL);
        DB::unprepared(<<<'SQL'
            INSERT IGNORE INTO `services` (`service_id`, `category_id`, `name`, `description`, `base_price`, `visit_fee`, `est_duration_min`, `is_active`) VALUES
            (1, 2, 'Servis Burner & Pembersihan', 'Pemeriksaan api dan pemantik, pembersihan tungku, serta pengecekan sambungan gas.', 50000.00, 20000.00, 45, 1),
            (2, 1, 'Ganti Pemantik (Igniter)', NULL, 40000.00, 20000.00, 30, 1),
            (3, 2, 'Servis Kompor Tanam', NULL, 90000.00, 20000.00, 60, 1),
            (4, 3, 'Ganti Selang & Regulator', NULL, 35000.00, 20000.00, 30, 1),
            (5, 3, 'Cek Kebocoran Gas', NULL, 30000.00, 20000.00, 20, 1)
            SQL);
        DB::unprepared(<<<'SQL'
            INSERT IGNORE INTO `payment_methods` (`method_id`, `type`, `name`, `admin_fee`, `is_active`) VALUES
            (1, 'cash', 'Cash (pay to technician)', 0.00, 1),
            (2, 'qris', 'QRIS', 0.00, 1)
            SQL);
    }

    public function down(): void
    {
        // Data master dibiarkan; ikut terhapus saat tabelnya di-drop.
    }
};
