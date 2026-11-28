<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Laporan pekerjaan yang diisi teknisi saat menyelesaikan servis.
        Schema::create('order_reports', function (Blueprint $table) {
            $table->id('report_id');
            $table->integer('order_id')->unique();
            $table->text('diagnosis');
            $table->text('action_taken');
            $table->string('checks', 500)->nullable(); // pemeriksaan akhir, dipisah ";"
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
        });

        // Suku cadang tambahan (mis. nozel) yang ditagihkan di luar layanan terpilih.
        Schema::create('order_parts', function (Blueprint $table) {
            $table->id('part_id');
            $table->integer('order_id');
            $table->string('name', 60);
            $table->unsignedSmallInteger('qty')->default(1);
            $table->decimal('price', 12, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_parts');
        Schema::dropIfExists('order_reports');
    }
};
