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
        Schema::table('catalogo_codigos_postales', function (Blueprint $table) {
            $table->text('zona_cobertura')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalogo_codigos_postales', function (Blueprint $table) {
            $table->string('zona_cobertura', 150)->change();
        });
    }
};
