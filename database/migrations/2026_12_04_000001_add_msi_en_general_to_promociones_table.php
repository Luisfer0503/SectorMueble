<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('promociones') && !Schema::hasColumn('promociones', 'msi_en_general')) {
            Schema::table('promociones', function (Blueprint $table) {
                $table->boolean('msi_en_general')->default(true)->after('porcentaje_msi_general');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('promociones') && Schema::hasColumn('promociones', 'msi_en_general')) {
            Schema::table('promociones', function (Blueprint $table) {
                $table->dropColumn('msi_en_general');
            });
        }
    }
};
