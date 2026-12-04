<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoDetalle extends Model
{
    use HasFactory;

    protected $table = 'producto_detalles';

    protected $fillable = [
        'producto_id',
        'sku',
        'nombre',
        'imagen',
        'material_imagen',
        'precio',
        'stock',
        'activo',
        'ultima_pieza',
        'agotado',
        'porcentaje_descuento',
        'precio_descuento',
    ];

    protected $casts = [
        'precio'               => 'float',
        'stock'                => 'integer',
        'activo'               => 'boolean',
        'ultima_pieza'         => 'boolean',
        'agotado'              => 'boolean',
        'porcentaje_descuento' => 'integer',
        'precio_descuento'     => 'decimal:2',
    ];

    /**
     * Limpia la caché del menú dinámico al crear, actualizar o eliminar detalles de productos.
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
     * Indica si el subartículo pertenece a un mueble con promoción mensual activa.
     */
    public function tienePromoMensualActiva(): bool
    {
        $promo = Promocion::getActiva();
        if (!$promo) {
            return false;
        }
        return $promo->aplicaAProducto((int) $this->producto_id);
    }

    /**
     * Indica si el subartículo cuenta con pago a Meses Sin Intereses (MSI) habilitado por la promoción activa.
     */
    public function tieneMsiActivo(): bool
    {
        $promo = Promocion::getActiva();
        if (!$promo) {
            return false;
        }
        return $promo->tieneMsiParaProducto((int) $this->producto_id);
    }

    /**
     * Indica si el subartículo pertenece a un mueble con promoción especial seleccionada.
     */
    public function isPromoEspecial(): bool
    {
        $promo = Promocion::getActiva();
        if ($promo) {
            return $promo->tieneProducto((int) $this->producto_id);
        }
        if ($this->relationLoaded('producto')) {
            return $this->producto ? $this->producto->isPromoEspecial() : false;
        }
        return $this->producto()->first()?->isPromoEspecial() ?? false;
    }

    /**
     * Porcentaje de descuento para pago de contado.
     */
    public function getPorcentajeDescuentoContadoAttribute(): int
    {
        $promo = Promocion::getActiva();
        if ($promo && $promo->aplicaAProducto((int) $this->producto_id)) {
            return $promo->porcentajeContadoParaProducto((int) $this->producto_id);
        }
        return (int) ($this->attributes['porcentaje_descuento'] ?? 0);
    }

    /**
     * Porcentaje de descuento para pago con Meses Sin Intereses (MSI).
     */
    public function getPorcentajeDescuentoMsiAttribute(): int
    {
        $promo = Promocion::getActiva();
        if ($promo && $promo->aplicaAProducto((int) $this->producto_id)) {
            return $promo->porcentajeMsiParaProducto((int) $this->producto_id);
        }
        return 0;
    }

    /**
     * Precio con descuento de contado calculado sobre el precio base original del subartículo.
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
     * Precio con descuento MSI calculado sobre el precio base original del subartículo.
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
     * Indica si el subartículo tiene promoción activa.
     */
    public function tieneDescuento(): bool
    {
        if ($this->tienePromoMensualActiva()) {
            return $this->porcentaje_descuento_contado > 0 || $this->porcentaje_descuento_msi > 0;
        }
        return !is_null($this->attributes['porcentaje_descuento'] ?? null) && ((int) ($this->attributes['porcentaje_descuento'] ?? 0)) > 0;
    }

    /**
     * Retorna el precio final efectivo del subartículo.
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
     * Scope para filtrar únicamente subartículos activos.
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Relación con el mueble padre.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * Accessor para la URL completa de la imagen del detalle/subartículo.
     */
    public function getImagenUrlAttribute(): ?string
    {
        $val = $this->attributes['imagen'] ?? null;
        if (empty($val)) {
            return asset('storage/productos/default.png');
        }

        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
            return $val;
        }

        return asset(ltrim($val, '/'));
    }

    /**
     * Accessor para la URL completa de la muestra de material.
     */
    public function getMaterialImagenUrlAttribute(): ?string
    {
        $val = $this->attributes['material_imagen'] ?? null;
        if (empty($val)) {
            return null;
        }

        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
            return $val;
        }

        return asset(ltrim($val, '/'));
    }
}
