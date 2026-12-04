<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Accesorio extends Model
{
    use HasFactory;

    protected $table = 'accesorios';

    protected $fillable = [
        'clave',
        'categoria',
        'nombre',
        'codigo_barras',
        'cantidad',
        'precio',
        'imagen_url',
        'detalles_ia',
    ];

    protected $casts = [
        'cantidad'    => 'integer',
        'precio'      => 'decimal:2',
        'detalles_ia' => 'array',
    ];

    /**
     * Genera la Clave Alterna para Accesorios: Categoría concatenada del Nombre,
     * sin exceder 30 caracteres.
     * Si en la misma categoría existe un registro previo con el mismo nombre pero DIFERENTE precio,
     * se concatena el precio al final respetando siempre el límite de 30 caracteres.
     */
    public function getClaveAlternaAttribute(): string
    {
        return self::generarClaveAlterna(
            $this->categoria,
            $this->nombre,
            $this->precio
        );
    }

    /**
     * Limpia un texto eliminando acentos y caracteres no alfanuméricos, retornando MAYÚSCULAS.
     */
    public static function limpiarTextoClave(?string $texto): string
    {
        $sinAcentos = str_replace(
            ['Á','É','Í','Ó','Ú','á','é','í','ó','ú','Ñ','ñ','Ü','ü'],
            ['A','E','I','O','U','A','E','I','O','U','N','N','U','U'],
            (string)($texto ?? '')
        );

        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $sinAcentos));
    }

    /**
     * Genera la Clave Alterna (Categoría + Nombre, máx. 30 caracteres).
     */
    public static function generarClaveAlterna($categoria, $nombre, $precio = null, $ignoreId = null): string
    {
        $cleanCategoria = self::limpiarTextoClave($categoria);
        $cleanNombre    = self::limpiarTextoClave($nombre);

        $concatenado = $cleanCategoria . $cleanNombre;
        $baseClave   = substr($concatenado, 0, 30);

        if (empty($categoria) || $precio === null) {
            return $baseClave;
        }

        $floatPrecio = (float)$precio;

        $queryBase = self::query()
            ->where('categoria', $categoria)
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [strtolower(trim((string)$nombre))]);

        if (!empty($ignoreId)) {
            $queryBase->where('id', '!=', $ignoreId);
        }

        $firstBase = $queryBase->orderBy('id', 'asc')->first();

        if ($firstBase) {
            $precioBase = (float)$firstBase->precio;
            if (abs($floatPrecio - $precioBase) >= 0.01) {
                $precioClean = ($floatPrecio == (int)$floatPrecio)
                    ? (string)(int)$floatPrecio
                    : str_replace('.', '', (string)$floatPrecio);
                $maxBaseLen = max(0, 30 - strlen($precioClean));
                return substr($concatenado, 0, $maxBaseLen) . $precioClean;
            }
        }

        return $baseClave;
    }

    /**
     * Retorna la Descripción formateada para vista y reportes.
     */
    public function getDescripcionCompletaAttribute(): string
    {
        $catClean = strtoupper(str_replace(
            ['Á','É','Í','Ó','Ú','á','é','í','ó','ú'],
            ['A','E','I','O','U','A','E','I','O','U'],
            trim((string)($this->categoria ?? ''))
        ));
        $nomClean = strtoupper(str_replace(
            ['Á','É','Í','Ó','Ú','á','é','í','ó','ú'],
            ['A','E','I','O','U','A','E','I','O','U'],
            trim((string)($this->nombre ?? ''))
        ));

        $desc = (!empty($catClean) && !str_starts_with($nomClean, $catClean))
            ? "{$catClean} {$nomClean}"
            : $nomClean;

        return preg_replace('/\s+/', ' ', trim($desc));
    }

    /**
     * Retorna la Descripción formateada para SICAR incluyendo el código de barras si existe.
     */
    public function getDescripcionSicarAttribute(): string
    {
        $parts = [$this->descripcion_completa];

        if (!empty($this->codigo_barras)) {
            $parts[] = "BARCODE {$this->codigo_barras}";
        }

        $desc = implode(' ', $parts);
        return strtoupper(str_replace(
            ['Á','É','Í','Ó','Ú','á','é','í','ó','ú'],
            ['A','E','I','O','U','A','E','I','O','U'],
            preg_replace('/\s+/', ' ', trim($desc))
        ));
    }

    /**
     * Genera el prefijo de la Clave SICAR basado en el nombre de la categoría.
     * Ejemplo: "ELECTRONICA" => "ELECTRONICA", "ACCESORIOS CELULAR" => "ACCESORIOSCEL"
     */
    public static function generarPrefijoCategoria(?string $categoria, string $fallback = 'ACCESORIO'): string
    {
        $clean = strtoupper(str_replace(
            ['Á','É','Í','Ó','Ú','á','é','í','ó','ú','Ñ','ñ'],
            ['A','E','I','O','U','A','E','I','O','U','N','N'],
            $categoria ?? ''
        ));
        $clean = preg_replace('/[^A-Z0-9\s]/', '', $clean);
        $allWords = array_values(array_filter(explode(' ', trim($clean))));

        $stopWords = ['DE', 'DEL', 'PARA', 'Y', 'EL', 'LA', 'LOS', 'LAS', 'EN', 'CON', 'POR', 'O'];
        $words = (count($allWords) > 1)
            ? array_values(array_filter($allWords, fn($w) => !in_array($w, $stopWords)))
            : $allWords;

        if (empty($words)) {
            $words = !empty($allWords) ? $allWords : [$fallback];
        }

        if (count($words) === 1) {
            return substr($words[0], 0, 15);
        }

        $prefix = substr($words[0], 0, 10);
        for ($i = 1; $i < count($words); $i++) {
            $w = $words[$i];
            if (in_array($w, ['NINA', 'NINAS'])) {
                $prefix .= 'NINA';
            } elseif (in_array($w, ['NINO', 'NINOS'])) {
                $prefix .= 'NINO';
            } else {
                $prefix .= substr($w, 0, 3);
            }
        }

        return substr($prefix, 0, 20);
    }

    /**
     * Genera la siguiente Clave SICAR única y secuencial para la categoría.
     * Formato: PREFIJO + 8 dígitos (ej. ELECTRONICA00000001)
     */
    public static function generarSiguienteClave(?string $categoria, ?int $ignoreId = null): string
    {
        $prefix = self::generarPrefijoCategoria($categoria, 'ACCESORIO');

        $query = self::where('clave', 'like', "{$prefix}%");
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        $clavesExistentes = $query->pluck('clave')->toArray();

        $maxNum = 0;
        foreach ($clavesExistentes as $c) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', $c, $m)) {
                $num = (int)$m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $siguienteNum = $maxNum + 1;
        $siguienteClave = $prefix . sprintf('%08d', $siguienteNum);

        while (self::where('clave', $siguienteClave)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $siguienteNum++;
            $siguienteClave = $prefix . sprintf('%08d', $siguienteNum);
        }

        return $siguienteClave;
    }

    /**
     * Obtiene la clave persistente del accesorio o la genera y guarda si no la tiene aún.
     * Una vez asignada, NUNCA cambia para evitar inconsistencias en SICAR.
     */
    public function obtenerOAsignarClave(): string
    {
        if (!empty($this->clave)) {
            return $this->clave;
        }

        $nuevaClave = self::generarSiguienteClave($this->categoria ?? 'ELECTRONICA', $this->id);
        $this->clave = $nuevaClave;
        $this->save();

        return $nuevaClave;
    }

    /**
     * Accessor para formatear siempre la URL completa de la imagen del accesorio.
     */
    public function getImagenUrlAttribute($value): string
    {
        if (empty($value)) {
            return asset('storage/accesorios/default.png');
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return asset(ltrim($value, '/'));
    }

    /**
     * Calcula el valor total de inventario de este ítem (cantidad * precio).
     */
    public function valorTotal(): float
    {
        return (float) ($this->cantidad * $this->precio);
    }
}
