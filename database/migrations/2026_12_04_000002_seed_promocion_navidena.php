<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('promociones') || !Schema::hasTable('promocion_producto') || !Schema::hasTable('productos')) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($now) {
            // Buscar los 5 muebles por nombre para que funcione en local y producción aunque cambien los IDs
            $productos = DB::table('productos')->select('id', 'nombre', 'categoria')->get();

            $targetIds = [];
            foreach ($productos as $prod) {
                $nombre = mb_strtolower(trim((string) $prod->nombre), 'UTF-8');
                $categoria = mb_strtolower(trim((string) $prod->categoria), 'UTF-8');

                $esSofaMilan = (str_contains($nombre, 'milán') || str_contains($nombre, 'milan'))
                    && (str_contains($nombre, 'sofá') || str_contains($nombre, 'sofa') || str_contains($categoria, 'sala'));
                $esBombay = str_contains($nombre, 'bombay');
                $esBimba = str_contains($nombre, 'bimba');
                $esAura = str_contains($nombre, 'aura');
                $esZenit = str_contains($nombre, 'zenit');

                if ($esSofaMilan || $esBombay || $esBimba || $esAura || $esZenit) {
                    $targetIds[] = (int) $prod->id;
                }
            }

            $targetIds = array_values(array_unique($targetIds));

            $datosPromo = [
                'nombre'                     => 'Promoción Navideña',
                'mes'                        => 12,
                'anio'                       => 2026,
                'descripcion'                => 'Promoción Navideña: 30% de descuento en pago de contado o 20% + 12 MSI en Sofá Milán, Sofá Cama Bombay, Sillón Bimba, Cama Aura y Banca Zenit. Todo lo demás con 10% de descuento en pago de contado.',
                'porcentaje_contado'         => 30,
                'porcentaje_msi'             => 20,
                'meses_msi'                  => json_encode([12]),
                'aplica_a_todos'             => true,
                'porcentaje_contado_general' => 10,
                'porcentaje_msi_general'     => 0,
                'activa'                     => true,
                'updated_at'                 => $now,
            ];

            if (Schema::hasColumn('promociones', 'msi_en_general')) {
                $datosPromo['msi_en_general'] = false;
            }

            $existente = DB::table('promociones')
                ->where('nombre', 'Promoción Navideña')
                ->where('mes', 12)
                ->where('anio', 2026)
                ->first();

            // Desactivar cualquier otra promoción activa
            DB::table('promociones')->update(['activa' => false]);

            if ($existente) {
                $promoId = (int) $existente->id;
                DB::table('promociones')->where('id', $promoId)->update($datosPromo);
            } else {
                $datosPromo['created_at'] = $now;
                $promoId = (int) DB::table('promociones')->insertGetId($datosPromo);
            }

            // Sincronizar los 5 muebles seleccionados en la tabla pivote
            DB::table('promocion_producto')->where('promocion_id', $promoId)->delete();

            if (!empty($targetIds)) {
                $rows = [];
                foreach ($targetIds as $prodId) {
                    $rows[] = [
                        'promocion_id' => $promoId,
                        'producto_id'  => $prodId,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }
                DB::table('promocion_producto')->insert($rows);
            }

            // Sincronizar columna legacy productos.promo_especial
            if (Schema::hasColumn('productos', 'promo_especial')) {
                DB::table('productos')->update(['promo_especial' => false]);
                if (!empty($targetIds)) {
                    DB::table('productos')->whereIn('id', $targetIds)->update(['promo_especial' => true]);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('promociones')) {
            return;
        }

        $promo = DB::table('promociones')
            ->where('nombre', 'Promoción Navideña')
            ->where('mes', 12)
            ->where('anio', 2026)
            ->first();

        if ($promo) {
            DB::table('promocion_producto')->where('promocion_id', $promo->id)->delete();
            DB::table('promociones')->where('id', $promo->id)->delete();
        }
    }
};
