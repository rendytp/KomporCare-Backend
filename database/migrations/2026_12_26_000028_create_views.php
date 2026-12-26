<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW `v_order_summary` AS SELECT `o`.`order_id` AS `order_id`, `o`.`order_code` AS `order_code`, `o`.`status` AS `status`, `o`.`scheduled_at` AS `scheduled_at`, `o`.`total_price` AS `total_price`, `a`.`city` AS `city` FROM (`orders` `o` join `addresses` `a` on((`a`.`address_id` = `o`.`address_id`)))
            SQL);
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW `v_payment_summary` AS SELECT `p`.`order_id` AS `order_id`, `m`.`name` AS `method`, `p`.`amount` AS `amount`, `p`.`status` AS `status`, `p`.`paid_at` AS `paid_at` FROM (`payments` `p` join `payment_methods` `m` on((`m`.`method_id` = `p`.`method_id`)))
            SQL);
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW `v_technician_public` AS SELECT `t`.`technician_id` AS `technician_id`, `u`.`full_name` AS `full_name`, `t`.`experience_year` AS `experience_year`, `t`.`verification_status` AS `verification_status`, `t`.`is_available` AS `is_available`, `t`.`rating_avg` AS `rating_avg`, `t`.`total_jobs` AS `total_jobs` FROM (`technicians` `t` join `users` `u` on((`u`.`user_id` = `t`.`user_id`)))
            SQL);
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW `v_user_public` AS SELECT `users`.`user_id` AS `user_id`, `users`.`full_name` AS `full_name`, `users`.`role` AS `role`, `users`.`is_active` AS `is_active` FROM `users`
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS `v_order_summary`');
        DB::unprepared('DROP VIEW IF EXISTS `v_payment_summary`');
        DB::unprepared('DROP VIEW IF EXISTS `v_technician_public`');
        DB::unprepared('DROP VIEW IF EXISTS `v_user_public`');
    }
};
