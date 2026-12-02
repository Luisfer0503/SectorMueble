<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('promociones')) {
            Schema::create('promociones', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 150);
                $table->unsignedTinyInteger('mes')->nullable(); // 1..12
                $table->unsignedSmallInteger('anio')->nullable();
                $table->text('descripcion')->nullable();
                $table->unsignedTinyInteger('porcentaje_contado')->default(0);
                $table->unsignedTinyInteger('porcentaje_msi')->default(0);
                $table->json('meses_msi')->nullable();
                $table->boolean('aplica_a_todos')->default(false);
                $table->unsignedTinyInteger('porcentaje_contado_general')->default(0);
                $table->unsignedTinyInteger('porcentaje_msi_general')->default(0);
                $table->boolean('activa')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('promocion_producto')) {
            Schema::create('promocion_producto', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promocion_id')->constrained('promociones')->cascadeOnDelete();
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['promocion_id', 'producto_id']);
            });
        }

        // Migrar la promoción actual existente (Buen Fin / Noviembre: 50%/35% seleccionados, 40%/30% general)
        if (DB::table('promociones')->count() === 0) {
            $now = now();
            $promoId = DB::table('promociones')->insertGetId([
                'nombre'                     => 'Promoción Noviembre / Buen Fin',
                'mes'                        => 11,
                'anio'                       => 2026,
                'descripcion'                => 'Promoción inicial migrada automáticamente: 50% Contado / 35% MSI en muebles seleccionados y 40% Contado / 30% MSI en el resto del catálogo.',
                'porcentaje_contado'         => 50,
                'porcentaje_msi'             => 35,
                'meses_msi'                  => json_encode([3, 6, 9, 12]),
                'aplica_a_todos'             => true,
                'porcentaje_contado_general' => 40,
                'porcentaje_msi_general'     => 30,
                'activa'                     => true,
                'created_at'                 => $now,
                'updated_at'                 => $now,
            ]);

            if (Schema::hasColumn('productos', 'promo_especial')) {
                $productoIds = DB::table('productos')
                    ->where('promo_especial', true)
                    ->pluck('id');

                $rows = [];
                foreach ($productoIds as $prodId) {
                    $rows[] = [
                        'promocion_id' => $promoId,
                        'producto_id'  => $prodId,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }

                if (!empty($rows)) {
                    DB::table('promocion_producto')->insert($rows);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promocion_producto');
        Schema::dropIfExists('promociones');
    }
};
