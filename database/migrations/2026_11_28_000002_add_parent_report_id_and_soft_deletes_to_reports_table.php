<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reports')) {
            Schema::table('reports', function (Blueprint $table) {
                if (! Schema::hasColumn('reports', 'parent_report_id')) {
                    $table->unsignedInteger('parent_report_id')->nullable()->index()->after('district_id');
                    $table->foreign('parent_report_id')
                        ->references('id')
                        ->on('reports')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('reports', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reports')) {
            Schema::table('reports', function (Blueprint $table) {
                if (Schema::hasColumn('reports', 'parent_report_id')) {
                    $table->dropForeign(['parent_report_id']);
                    $table->dropColumn('parent_report_id');
                }

                if (Schema::hasColumn('reports', 'deleted_at')) {
                    $table->dropSoftDeletes();
                }
            });
        }
    }
};
