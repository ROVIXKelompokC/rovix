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
                if (! Schema::hasColumn('reports', 'archived_at')) {
                    $table->timestamp('archived_at')->nullable()->index()->after('status');
                }
                if (! Schema::hasColumn('reports', 'archive_reason')) {
                    $table->string('archive_reason', 255)->nullable()->after('archived_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reports')) {
            Schema::table('reports', function (Blueprint $table) {
                if (Schema::hasColumn('reports', 'archive_reason')) {
                    $table->dropColumn('archive_reason');
                }
                if (Schema::hasColumn('reports', 'archived_at')) {
                    $table->dropColumn('archived_at');
                }
            });
        }
    }
};
