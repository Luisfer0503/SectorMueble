<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Promocion extends Model
{
    use HasFactory;

    protected $table = 'promociones';

    public const MESES = [
        1  => 'Enero',
        2  => 'Febrero',
        3  => 'Marzo',
        4  => 'Abril',
        5  => 'Mayo',
        6  => 'Junio',
        7  => 'Julio',
        8  => 'Agosto',
        9  => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    public const PLAZOS_MSI_VALIDOS = [3, 6, 9, 12];

    protected $fillable = [
        'nombre',
        'mes',
        'anio',
        'descripcion',
        'porcentaje_contado',
        'porcentaje_msi',
        'meses_msi',
        'aplica_a_todos',
        'porcentaje_contado_general',
        'porcentaje_msi_general',
        'msi_en_general',
        'activa',
    ];

    protected $casts = [
        'mes'                        => 'integer',
        'anio'                       => 'integer',
        'porcentaje_contado'         => 'integer',
        'porcentaje_msi'             => 'integer',
        'meses_msi'                  => 'array',
        'aplica_a_todos'             => 'boolean',
        'porcentaje_contado_general' => 'integer',
        'porcentaje_msi_general'     => 'integer',
        'msi_en_general'             => 'boolean',
        'activa'                     => 'boolean',
    ];

    /**
     * Caché estática por solicitud y caché persistente para evitar consultas repetidas (N+1) e I/O innecesario.
     */
    public const CACHE_KEY = 'promocion_activa_cache_v2';
    public const CACHE_TTL = 300; // 5 minutos

    private static ?self $activaCache = null;
    private static bool $activaCargada = false;
    private static ?array $productosActivosMap = null;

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
     * Limpia la caché en memoria y persistente de la promoción activa.
     */
    public static function limpiarCache(): void
    {
        self::$activaCache = null;
        self::$activaCargada = false;
        self::$productosActivosMap = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Relación muchos-a-muchos con los muebles seleccionados en la promoción.
     */
    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'promocion_producto', 'promocion_id', 'producto_id')
            ->withTimestamps();
    }

    /**
     * Obtiene la promoción activa actual (cacheada como arreglo plano en Cache para compatibilidad
     * con Laravel 13 serializable_classes=false, y memoizada en memoria por petición).
     */
    public static function getActiva(): ?self
    {
        if (self::$activaCargada) {
            return self::$activaCache;
        }

        self::$activaCargada = true;

        try {
            $cached = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
                $promoRow = DB::table('promociones')
                    ->where('activa', true)
                    ->orderByDesc('updated_at')
                    ->first();

                $ids = [];
                if ($promoRow) {
                    $ids = DB::table('promocion_producto')
                        ->where('promocion_id', $promoRow->id)
                        ->pluck('producto_id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                }

                return [
                    'promo' => $promoRow ? (array) $promoRow : null,
                    'ids' => $ids,
                ];
            });

            $promoAttrs = is_array($cached) ? ($cached['promo'] ?? null) : null;
            $ids = is_array($cached) ? ($cached['ids'] ?? []) : [];

            self::$activaCache = is_array($promoAttrs)
                ? (new self())->newFromBuilder($promoAttrs)
                : null;
            self::$productosActivosMap = !empty($ids) ? array_fill_keys($ids, true) : [];

            return self::$activaCache;
        } catch (\Throwable $e) {
            self::$activaCache = null;
            self::$productosActivosMap = [];
            return null;
        }
    }

    /**
     * Retorna el mapa de IDs de productos seleccionados para la promoción activa.
     */
    public static function getProductosActivosIds(): array
    {
        self::getActiva();
        return array_keys(self::$productosActivosMap ?? []);
    }

    /**
     * Nombre legible del mes y año asignados.
     */
    public function getMesNombreAttribute(): string
    {
        $mesTxt = $this->mes ? (self::MESES[$this->mes] ?? '') : '';
        if ($mesTxt && $this->anio) {
            return "{$mesTxt} {$this->anio}";
        }
        if ($mesTxt) {
            return $mesTxt;
        }
        if ($this->anio) {
            return (string) $this->anio;
        }
        return 'Sin mes específico';
    }

    /**
     * Lista ordenada de plazos MSI válidos habilitados (ej. [3, 6, 9, 12]).
     */
    public function getMesesMsiListaAttribute(): array
    {
        $raw = $this->meses_msi;
        if (!is_array($raw)) {
            return [];
        }

        $validos = array_values(array_unique(array_filter(
            array_map('intval', $raw),
            fn (int $m) => in_array($m, self::PLAZOS_MSI_VALIDOS, true)
        )));
        sort($validos);

        return $validos;
    }

    /**
     * Mayor plazo MSI disponible (ej. 12).
     */
    public function getMaxMesesMsiAttribute(): int
    {
        $lista = $this->meses_msi_lista;
        return !empty($lista) ? max($lista) : 12;
    }

    /**
     * Indica si la promoción habilita el pago a Meses Sin Intereses.
     */
    public function tieneMsi(): bool
    {
        return !empty($this->meses_msi_lista);
    }

    /**
     * Indica si el resto del catálogo (muebles no seleccionados) también cuenta con pago a Meses Sin Intereses (MSI).
     */
    public function tieneMsiGeneral(): bool
    {
        return $this->tieneMsi() && (bool) $this->aplica_a_todos && (bool) ($this->msi_en_general ?? true);
    }

    /**
     * Indica si un mueble específico cuenta con pago a Meses Sin Intereses (MSI) en esta promoción.
     */
    public function tieneMsiParaProducto(int $productoId): bool
    {
        if (!$this->tieneMsi()) {
            return false;
        }
        if ($this->tieneProducto($productoId)) {
            return true;
        }
        return $this->tieneMsiGeneral();
    }

    /**
     * Verifica si un mueble específico está en la lista de muebles seleccionados de esta promoción.
     */
    public function tieneProducto(int $productoId): bool
    {
        if (self::$activaCache && self::$activaCache->id === $this->id && self::$productosActivosMap !== null) {
            return isset(self::$productosActivosMap[$productoId]);
        }

        if ($this->relationLoaded('productos')) {
            return $this->productos->contains('id', $productoId);
        }

        return DB::table('promocion_producto')
            ->where('promocion_id', $this->id)
            ->where('producto_id', $productoId)
            ->exists();
    }

    /**
     * Indica si esta promoción aplica a un mueble dado (ya sea porque está seleccionado o porque aplica a todos).
     */
    public function aplicaAProducto(int $productoId): bool
    {
        return $this->tieneProducto($productoId) || (bool) $this->aplica_a_todos;
    }

    /**
     * Porcentaje de descuento de Contado aplicable al mueble indicado dentro de esta promoción.
     */
    public function porcentajeContadoParaProducto(int $productoId): int
    {
        if ($this->tieneProducto($productoId)) {
            return (int) $this->porcentaje_contado;
        }
        if ($this->aplica_a_todos) {
            return (int) $this->porcentaje_contado_general;
        }
        return 0;
    }

    /**
     * Porcentaje de descuento a Meses (MSI) aplicable al mueble indicado dentro de esta promoción.
     */
    public function porcentajeMsiParaProducto(int $productoId): int
    {
        if (!$this->tieneMsiParaProducto($productoId)) {
            return 0;
        }
        if ($this->tieneProducto($productoId)) {
            return (int) $this->porcentaje_msi;
        }
        if ($this->tieneMsiGeneral()) {
            return (int) $this->porcentaje_msi_general;
        }
        return 0;
    }

    /**
     * Porcentaje máximo de Contado que ofrece la promoción (para badges de resumen).
     */
    public function getMaxPorcentajeContadoAttribute(): int
    {
        if ($this->aplica_a_todos) {
            return max((int) $this->porcentaje_contado, (int) $this->porcentaje_contado_general);
        }
        return (int) $this->porcentaje_contado;
    }

    /**
     * Porcentaje máximo de MSI que ofrece la promoción (para badges de resumen).
     */
    public function getMaxPorcentajeMsiAttribute(): int
    {
        if (!$this->tieneMsi()) {
            return 0;
        }
        if ($this->tieneMsiGeneral()) {
            return max((int) $this->porcentaje_msi, (int) $this->porcentaje_msi_general);
        }
        return (int) $this->porcentaje_msi;
    }

    /**
     * Activa esta promoción como la única promoción mensual vigente y sincroniza `productos.promo_especial`.
     */
    public function activar(): void
    {
        DB::transaction(function () {
            self::where('id', '!=', $this->id)->update(['activa' => false]);
            self::whereKey($this->id)->update(['activa' => true, 'updated_at' => now()]);
            $this->activa = true;
            $this->syncOriginalAttribute('activa');
            $this->sincronizarColumnaPromoEspecial();
        });

        self::limpiarCache();
    }

    /**
     * Desactiva esta promoción.
     */
    public function desactivar(): void
    {
        self::whereKey($this->id)->update(['activa' => false, 'updated_at' => now()]);
        $this->activa = false;
        $this->syncOriginalAttribute('activa');
        self::limpiarCache();
    }

    /**
     * Sincroniza la columna legacy `productos.promo_especial` con los muebles seleccionados de esta promoción.
     */
    public function sincronizarColumnaPromoEspecial(): void
    {
        if (!Schema::hasColumn('productos', 'promo_especial')) {
            return;
        }

        $ids = DB::table('promocion_producto')
            ->where('promocion_id', $this->id)
            ->pluck('producto_id')
            ->all();

        DB::table('productos')->update(['promo_especial' => false]);
        if (!empty($ids)) {
            DB::table('productos')->whereIn('id', $ids)->update(['promo_especial' => true]);
        }
    }
}
