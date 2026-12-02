<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'imagen_url',
        'imagen_secundaria_url',
        'modelo_3d_url',
        'categoria',
        'proveedor',
        'tipo_mueble',
        'numero_piezas',
        'calificacion',
        'destacado',
        'activo',
        'ultima_pieza',
        'agotado',
        'promo_especial',
        'porcentaje_descuento',
        'precio_descuento',
        'colores',
        'imagen_dimension_lateral',
        'imagen_dimension_frontal',
        'imagen_dimension_superior',
    ];

    protected $casts = [
        'precio_descuento'      => 'decimal:2',
        'calificacion'          => 'decimal:1',
        'destacado'             => 'boolean',
        'activo'                => 'boolean',
        'ultima_pieza'          => 'boolean',
        'agotado'               => 'boolean',
        'promo_especial'        => 'boolean',
        'porcentaje_descuento'  => 'integer',
        'colores'               => 'array',
    ];

    /**
     * Limpia la caché del menú dinámico al crear, actualizar o eliminar productos.
     */
    protected static function booted(): void
    {
        static::saved(function () {
            \App\Services\CatalogoMenuService::limpiarCache();
        });

        static::deleted(function () {
            \App\Services\CatalogoMenuService::limpiarCache();
        });
    }

    /**
     * Scope para filtrar únicamente productos activos para la tienda pública.
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Indica si el producto está marcado como agotado o todos sus subartículos están agotados.
     */
    public function isAgotado(): bool
    {
        if ($this->agotado) {
            return true;
        }

        $detalles = $this->relationLoaded('detalles') ? $this->detalles : $this->detalles()->get();
        if ($detalles->isNotEmpty()) {
            $activos = $detalles->where('activo', true);
            if ($activos->isNotEmpty()) {
                return $activos->every(fn($d) => (bool) $d->agotado || (int) $d->stock <= 0);
            }
        }

        return false;
    }

    /**
     * Indica si el producto está marcado como última pieza o alguno de sus subartículos activos es última pieza.
     */
    public function isUltimaPieza(): bool
    {
        if ($this->ultima_pieza) {
            return true;
        }

        $detalles = $this->relationLoaded('detalles') ? $this->detalles : $this->detalles()->get();
        if ($detalles->isNotEmpty()) {
            return $detalles->where('activo', true)->contains(fn($d) => (bool) $d->ultima_pieza);
        }

        return false;
    }

    /**
     * Obtiene la promoción mensual activa actual (si existe).
     */
    public static function getPromocionActiva(): ?Promocion
    {
        return Promocion::getActiva();
    }

    /**
     * Determina si existe una promoción mensual activa en la tienda.
     */
    public static function isCampanaPromocionalActiva(): bool
    {
        return Promocion::getActiva() !== null;
    }

    /**
     * Indica si este mueble tiene actualmente aplicada la promoción mensual activa.
     */
    public function tienePromoMensualActiva(): bool
    {
        $promo = Promocion::getActiva();
        if (!$promo) {
            return false;
        }
        return $promo->aplicaAProducto((int) $this->id);
    }

    /**
     * Indica si este mueble cuenta con pago a Meses Sin Intereses (MSI) habilitado por la promoción activa.
     */
    public function tieneMsiActivo(): bool
    {
        $promo = Promocion::getActiva();
        if (!$promo || !$promo->tieneMsi()) {
            return false;
        }
        return $promo->aplicaAProducto((int) $this->id);
    }

    /**
     * Indica si el producto forma parte de los muebles seleccionados de la promoción activa.
     */
    public function isPromoEspecial(): bool
    {
        $promo = Promocion::getActiva();
        if ($promo) {
            return $promo->tieneProducto((int) $this->id);
        }
        return (bool) ($this->promo_especial ?? false);
    }

    /**
     * Porcentaje de descuento para pago de contado.
     * Si la promoción mensual aplica a este mueble: usa el porcentaje configurado en la promoción activa.
     * Si no aplica: usa el porcentaje_descuento individual asignado al producto.
     */
    public function getPorcentajeDescuentoContadoAttribute(): int
    {
        $promo = Promocion::getActiva();
        if ($promo && $promo->aplicaAProducto((int) $this->id)) {
            return $promo->porcentajeContadoParaProducto((int) $this->id);
        }
        return (int) ($this->attributes['porcentaje_descuento'] ?? 0);
    }

    /**
     * Porcentaje de descuento para pago a Meses Sin Intereses (MSI).
     */
    public function getPorcentajeDescuentoMsiAttribute(): int
    {
        $promo = Promocion::getActiva();
        if ($promo && $promo->aplicaAProducto((int) $this->id)) {
            return $promo->porcentajeMsiParaProducto((int) $this->id);
        }
        return 0;
    }

    /**
     * Precio con descuento de contado calculado sobre el precio base original.
     */
    public function getPrecioContadoAttribute(): float
    {
        if ($this->tienePromoMensualActiva()) {
            $base = (float) $this->precio;
            return round($base * (1 - ($this->porcentaje_descuento_contado / 100)), 2);
        }
        return $this->precioEfectivo();
    }

    /**
     * Precio con descuento MSI calculado sobre el precio base original.
     */
    public function getPrecioMsiAttribute(): float
    {
        if ($this->tienePromoMensualActiva()) {
            $base = (float) $this->precio;
            return round($base * (1 - ($this->porcentaje_descuento_msi / 100)), 2);
        }
        return $this->precioEfectivo();
    }

    /**
     * Cuota mensual a Meses Sin Intereses (3, 6, 9 o 12 meses).
     */
    public function getMensualidadMsi(int $meses = 12): float
    {
        if ($meses <= 0) $meses = 12;
        return round($this->precio_msi / $meses, 2);
    }

    /**
     * Indica si el producto tiene promoción/descuento activo.
     */
    public function tieneDescuento(): bool
    {
        if ($this->tienePromoMensualActiva()) {
            return $this->porcentaje_descuento_contado > 0 || $this->porcentaje_descuento_msi > 0;
        }
        return !is_null($this->attributes['porcentaje_descuento'] ?? null) && ((int) ($this->attributes['porcentaje_descuento'] ?? 0)) > 0;
    }

    /**
     * Retorna el precio final efectivo.
     */
    public function precioEfectivo(): float
    {
        if ($this->tienePromoMensualActiva()) {
            return $this->precio_contado;
        }

        if ($this->tieneDescuento() && !empty($this->attributes['precio_descuento'])) {
            return (float) $this->attributes['precio_descuento'];
        }
        return (float) $this->precio;
    }

    /**
     * Accessor para porcentaje de descuento compatible con código previo.
     */
    public function getPorcentajeDescuentoAttribute($value): int
    {
        if ($this->tienePromoMensualActiva()) {
            return $this->porcentaje_descuento_contado;
        }
        return (int) ($value ?? 0);
    }

    /**
     * Accessor para precio con descuento compatible con código previo.
     */
    public function getPrecioDescuentoAttribute($value): float
    {
        if ($this->tienePromoMensualActiva()) {
            return $this->precio_contado;
        }
        return (float) ($value ?? $this->precio);
    }

    /**
     * Relación muchos-a-muchos con las promociones mensuales en las que está seleccionado.
     */
    public function promociones()
    {
        return $this->belongsToMany(Promocion::class, 'promocion_producto', 'producto_id', 'promocion_id')
            ->withTimestamps();
    }

    /**
     * Accessor para limpiar automáticamente menciones a Casa Tapier o Samar de la descripción.
     */
    public function getDescripcionAttribute($value): string
    {
        if (empty($value)) {
            return '';
        }

        $clean = preg_replace('/\.?\s*Proveedor\s*:\s*(CASA TAPIER|SAMAR MUEBLES|SAMAR|CASA TAPIER\.)/i', '', $value);
        $clean = preg_replace('/CASA\s+TAPIER/i', '', $clean);
        $clean = preg_replace('/SAMAR\s+MUEBLES/i', '', $clean);
        $clean = preg_replace('/\bSAMAR\b/i', '', $clean);
        $clean = preg_replace('/\s+/', ' ', $clean);
        $clean = preg_replace('/\s+([,\.])/', '$1', $clean);
        $clean = preg_replace('/([,\.])\s*([,\.])+/', '$1', $clean);

        return trim($clean);
    }

    /**
     * Accessor para la imagen principal del producto.
     * Toma prioritariamente la imagen del primer acabado/subartículo registrado en producto_detalles.
     */
    public function getImagenUrlAttribute($value): string
    {
        $primerDetalle = null;
        if ($this->relationLoaded('detalles')) {
            $primerDetalle = $this->detalles->where('activo', true)->first() ?? $this->detalles->first();
        } else {
            $primerDetalle = $this->detalles()->where('activo', true)->first() ?? $this->detalles()->first();
        }

        if ($primerDetalle && !empty($primerDetalle->imagen)) {
            return $primerDetalle->imagen_url;
        }

        if (empty($value)) {
            return asset('storage/productos/default.png');
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return asset(ltrim($value, '/'));
    }

    /**
     * Accessor para la URL de la imagen secundaria del producto.
     */
    public function getImagenSecundariaUrlAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return asset(ltrim($value, '/'));
    }

    /**
     * Retorna la lista estructurada de acabados (material e imagen de mueble por acabado).
     */
    public function getAcabadosListaAttribute(): array
    {
        $raw = $this->colores;
        if (!empty($raw) && is_array($raw)) {
            $formatted = [];
            foreach ($raw as $index => $item) {
                $matImg = !empty($item['material_imagen']) ? asset(ltrim($item['material_imagen'], '/')) : (!empty($item['hex']) ? null : null);
                $muebleImg = !empty($item['mueble_imagen']) ? asset(ltrim($item['mueble_imagen'], '/')) : (!empty($item['imagen']) ? asset(ltrim($item['imagen'], '/')) : $this->imagen_url);

                $formatted[] = [
                    'key' => 'acabado_' . $index,
                    'nombre' => $item['nombre'] ?? ('Acabado ' . ($index + 1)),
                    'material_imagen' => $matImg,
                    'mueble_imagen' => $muebleImg,
                ];
            }
            return $formatted;
        }

        // Acabados por defecto si aún no se han configurado
        return [
            [
                'key' => 'acabado_0',
                'nombre' => 'Madera Natural',
                'material_imagen' => null,
                'mueble_imagen' => $this->imagen_url,
            ],
        ];
    }

    /**
     * Alias de retrocompatibilidad.
     */
    public function getColoresListaAttribute(): array
    {
        return $this->getAcabadosListaAttribute();
    }

    /**
     * Accessors para las URLs de imágenes de dimensiones
     */
    public function getImagenDimensionLateralUrlAttribute(): ?string
    {
        $val = $this->getRawOriginal('imagen_dimension_lateral');
        if (empty($val)) return null;
        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) return $val;
        return asset(ltrim($val, '/'));
    }

    public function getImagenDimensionFrontalUrlAttribute(): ?string
    {
        $val = $this->getRawOriginal('imagen_dimension_frontal');
        if (empty($val)) return null;
        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) return $val;
        return asset(ltrim($val, '/'));
    }

    public function getImagenDimensionSuperiorUrlAttribute(): ?string
    {
        $val = $this->getRawOriginal('imagen_dimension_superior');
        if (empty($val)) return null;
        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) return $val;
        return asset(ltrim($val, '/'));
    }

    /**
     * Relación HasMany con los subartículos/detalles del mueble.
     */
    public function detalles()
    {
        return $this->hasMany(ProductoDetalle::class, 'producto_id');
    }

    /**
     * Obtiene dinámicamente el precio principal del mueble desde el primer subartículo (producto_detalles).
     */
    public function getPrecioAttribute(): float
    {
        if ($this->relationLoaded('detalles')) {
            $primerDetalle = $this->detalles->where('activo', true)->first() ?? $this->detalles->first();
            if ($primerDetalle && $primerDetalle->precio !== null) {
                return (float) $primerDetalle->precio;
            }
        }

        $primerDetalle = $this->detalles()->where('activo', true)->first() ?? $this->detalles()->first();
        if ($primerDetalle && $primerDetalle->precio !== null) {
            return (float) $primerDetalle->precio;
        }

        return 0.00;
    }

    /**
     * Obtiene dinámicamente el stock total del mueble sumando el inventario de sus subartículos (producto_detalles).
     */
    public function getStockAttribute(): int
    {
        if ($this->relationLoaded('detalles')) {
            return (int) $this->detalles->where('activo', true)->sum('stock');
        }
        return (int) $this->detalles()->where('activo', true)->sum('stock');
    }

    /**
     * Genera un SKU formateado estructurado según las reglas del negocio:
     * Ejemplo: CT-01KT01-TBTX-LO
     * [PROVEEDOR]-[TIPO][MODELO][PIEZAS]-[MATERIAL]
     */
    public static function generarSkuFormateado(Producto $producto, ?string $materialNombre): string
    {
        // 1. Proveedor (CT o MS)
        $provCode = ($producto->proveedor === 'Muebles Samar') ? 'MS' : 'CT';

        // 2. Código de Tipo de Mueble (2 dígitos)
        $tipoCode = sprintf('%02d', (int) ($producto->tipo_mueble ?? 1));

        // 3. Primeras 2 consonantes del nombre del mueble (modelo)
        $cleanNombre = \Illuminate\Support\Str::ascii($producto->nombre ?? '');
        preg_match_all('/[BCDFGHJKLMNPQRSTVWXYZ]/i', $cleanNombre, $matches);
        $consonantes = $matches[0] ?? [];
        $modeloCode = strtoupper(implode('', array_slice($consonantes, 0, 2)));
        if (strlen($modeloCode) < 2) {
            $onlyLetters = strtoupper(preg_replace('/[^A-Z]/i', '', $cleanNombre));
            $modeloCode = str_pad(substr($onlyLetters, 0, 2), 2, 'X');
        }

        // 4. Número de piezas (2 dígitos, por defecto 01)
        $piezasCode = sprintf('%02d', (int) ($producto->numero_piezas ?? 1));

        // 5. Código del material (primeras consonantes de la 1ra palabra + iniciales de palabras restantes)
        $matCode = 'NAT';
        if (!empty($materialNombre) && trim($materialNombre) !== '') {
            $cleanMat = preg_replace('/[^A-Za-z0-9\s]/', '', \Illuminate\Support\Str::ascii($materialNombre));
            $words = array_values(array_filter(explode(' ', trim($cleanMat))));

            if (count($words) === 1) {
                preg_match_all('/[BCDFGHJKLMNPQRSTVWXYZ]/i', $words[0], $mMat);
                $consMat = strtoupper(implode('', $mMat[0] ?? []));
                $matCode = strlen($consMat) >= 2 ? substr($consMat, 0, 4) : strtoupper(substr($words[0], 0, 3));
            } elseif (count($words) >= 2) {
                $w1 = $words[0];
                preg_match_all('/[BCDFGHJKLMNPQRSTVWXYZ]/i', $w1, $m1);
                $w1Cons = strtoupper(implode('', $m1[0] ?? []));
                $part1 = strlen($w1Cons) >= 2 ? substr($w1Cons, 0, 4) : strtoupper(substr($w1, 0, 3));

                $restInitials = '';
                for ($i = 1; $i < count($words); $i++) {
                    $restInitials .= strtoupper(substr($words[$i], 0, 1));
                }

                $matCode = $part1 . '-' . $restInitials;
            }
        }

        return "{$provCode}-{$tipoCode}{$modeloCode}{$piezasCode}-{$matCode}";
    }
}
