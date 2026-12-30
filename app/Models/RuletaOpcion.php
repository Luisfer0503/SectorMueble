<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RuletaOpcion extends Model
{
    use HasFactory;

    protected $table = 'ruleta_opciones';

    public const CACHE_KEY = 'ruleta_opciones_activas_v2';
    public const CACHE_TTL = 300; // 5 minutos

    private static ?Collection $activasMemoryCache = null;

    protected $fillable = [
        'posicion',
        'titulo',
        'codigo_cupon',
        'tipo_descuento',
        'descuento_valor',
        'tiempo_minutos',
        'color_bg',
        'activo',
    ];

    protected $casts = [
        'descuento_valor' => 'float',
        'tiempo_minutos' => 'integer',
        'activo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            self::limpiarCache();
        });

        static::deleted(function () {
            self::limpiarCache();
        });
    }

    /**
     * Obtiene las opciones activas de la ruleta cacheadas como arreglo plano
     * (compatible con Laravel 13 serializable_classes=false) e hidratadas a Collection.
     */
    public static function getActivas(): Collection
    {
        if (self::$activasMemoryCache !== null) {
            return self::$activasMemoryCache;
        }

        $rows = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return DB::table('ruleta_opciones')
                ->where('activo', true)
                ->orderBy('posicion', 'asc')
                ->get()
                ->map(fn ($row) => (array) $row)
                ->all();
        });

        if (!is_array($rows)) {
            Cache::forget(self::CACHE_KEY);
            $rows = [];
        }

        self::$activasMemoryCache = self::hydrate($rows);

        return self::$activasMemoryCache;
    }

    public static function limpiarCache(): void
    {
        self::$activasMemoryCache = null;
        Cache::forget(self::CACHE_KEY);
    }
}
