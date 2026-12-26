<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_users_role_immutable`');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER `trg_users_role_immutable` BEFORE UPDATE ON `users` FOR EACH ROW BEGIN
              IF NEW.role <> OLD.role THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'users.role is immutable and cannot be changed';
              END IF;
            END
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS `trg_users_role_immutable`');
    }
};
