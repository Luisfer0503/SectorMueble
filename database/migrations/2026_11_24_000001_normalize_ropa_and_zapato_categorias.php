<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Normalizar todas las categorías en la tabla 'zapatos' a MAYÚSCULAS sin espacios sobrantes
        if (Schema::hasTable('zapatos')) {
            $zapatos = DB::table('zapatos')->whereNotNull('categoria')->get(['id', 'categoria']);
            foreach ($zapatos as $z) {
                $norm = mb_strtoupper(trim($z->categoria), 'UTF-8');
                if ($norm !== $z->categoria) {
                    DB::table('zapatos')->where('id', $z->id)->update(['categoria' => $norm]);
                }
            }
        }

        // 2. Normalizar todas las categorías en la tabla 'ropas' a MAYÚSCULAS
        if (Schema::hasTable('ropas')) {
            $ropas = DB::table('ropas')->whereNotNull('categoria')->get(['id', 'categoria']);
            foreach ($ropas as $r) {
                $norm = mb_strtoupper(trim($r->categoria), 'UTF-8');
                if ($norm !== $r->categoria) {
                    DB::table('ropas')->where('id', $r->id)->update(['categoria' => $norm]);
                }
            }
        }

        // 3. Normalizar tabla 'zapato_categorias' y asegurar que todas las categorías existentes estén registradas
        if (Schema::hasTable('zapato_categorias')) {
            $zc = DB::table('zapato_categorias')->get(['id', 'nombre']);
            foreach ($zc as $item) {
                $norm = mb_strtoupper(trim($item->nombre), 'UTF-8');
                if ($norm !== $item->nombre) {
                    DB::table('zapato_categorias')->where('id', $item->id)->update(['nombre' => $norm]);
                }
            }

            if (Schema::hasTable('zapatos')) {
                $uniqueZapatosCats = DB::table('zapatos')->whereNotNull('categoria')->distinct()->pluck('categoria');
                foreach ($uniqueZapatosCats as $cat) {
                    $norm = mb_strtoupper(trim($cat), 'UTF-8');
                    if (!empty($norm)) {
                        $exists = DB::table('zapato_categorias')->where('nombre', $norm)->exists();
                        if (!$exists) {
                            DB::table('zapato_categorias')->insert([
                                'nombre'     => $norm,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        }

        // 4. Normalizar tabla 'ropa_categorias' y registrar categorías huérfanas
        if (Schema::hasTable('ropa_categorias')) {
            $rc = DB::table('ropa_categorias')->get(['id', 'nombre']);
            foreach ($rc as $item) {
                $norm = mb_strtoupper(trim($item->nombre), 'UTF-8');
                if ($norm !== $item->nombre) {
                    DB::table('ropa_categorias')->where('id', $item->id)->update(['nombre' => $norm]);
                }
            }

            if (Schema::hasTable('ropas')) {
                $uniqueRopaCats = DB::table('ropas')->whereNotNull('categoria')->distinct()->pluck('categoria');
                foreach ($uniqueRopaCats as $cat) {
                    $norm = mb_strtoupper(trim($cat), 'UTF-8');
                    if (!empty($norm)) {
                        $exists = DB::table('ropa_categorias')->where('nombre', $norm)->exists();
                        if (!$exists) {
                            DB::table('ropa_categorias')->insert([
                                'nombre'     => $norm,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructivo
    }
};
