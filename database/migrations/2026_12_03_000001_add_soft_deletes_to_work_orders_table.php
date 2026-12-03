<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SCRUM-90 (Sprint 2): SPK yang dibatalkan admin di-soft delete (riwayat tetap ada).
 * Index unik report_id & spk_number diganti index biasa karena keunikan SPK aktif
 * sekarang dijaga di validasi aplikasi (abaikan baris yang sudah soft delete).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->softDeletes();

            // Index biasa dibuat dulu supaya foreign key report_id tetap punya index saat unique dilepas.
            $table->index('report_id', 'work_orders_report_id_index');
            $table->index('spk_number', 'work_orders_spk_number_index');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropUnique('work_orders_report_id_unique');
            $table->dropUnique('work_orders_spk_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->unique('report_id', 'work_orders_report_id_unique');
            $table->unique('spk_number', 'work_orders_spk_number_unique');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropIndex('work_orders_report_id_index');
            $table->dropIndex('work_orders_spk_number_index');
            $table->dropSoftDeletes();
        });
    }
};
