<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Support\Facades\Cache;

class CatalogoMenuService
{
    public const CACHE_KEY = 'menu_categorias_conteo';
    public const CACHE_TTL = 300; // 5 minutos

    /**
     * Mapeo de categorías oficiales y sus variaciones / sinónimos.
     */
    public static array $oficialesMap = [
        'Salas'            => ['Salas', 'Salón', 'Salon', 'Muebles Auxiliares', 'Auxiliares'],
        'Dormitorio'       => ['Dormitorio', 'Dormitorios', 'Recámaras', 'Recamaras', 'Recámara', 'Recamara'],
        'Comedor'          => ['Comedor', 'Comedores'],
        'Sillas y Bancos'  => ['Sillas y Bancos', 'Sillas', 'Bancos', 'Silla', 'Banco'],
        'Oficina'          => ['Oficina', 'Oficinas'],
        'Exterior'         => ['Exterior', 'Exteriores', 'Jardín', 'Jardin'],
        'Últimas Piezas'   => ['Últimas Piezas', 'Ultimas Piezas', 'Última Pieza', 'Ultima Pieza', 'ultimas-piezas', 'ultimas_piezas', 'ultimas piezas'],
    ];

    /**
     * Quita acentos para coincidencias insensibles a diacríticos (estilo MySQL utf8mb4_unicode_ci).
     */
    public static function quitarAcentos(string $str): string
    {
        return str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'Á', 'É', 'Í', 'Ó', 'Ú', 'ñ', 'Ñ'],
            ['a', 'e', 'i', 'o', 'u', 'A', 'E', 'I', 'O', 'U', 'n', 'N'],
            $str
        );
    }

    /**
     * Obtiene la estructura del menú filtrada (solo categorías y subcategorías con artículos > 0).
     */
    public static function obtenerMenu(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return self::calcularMenu();
        });
    }

    /**
     * Invalida la caché del menú cuando se alteran productos.
     */
    public static function limpiarCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Calcula en una sola pasada en memoria los conteos reales de categorías y subcategorías.
     */
    public static function calcularMenu(): array
    {
        $productos = Producto::activo()
            ->select('id', 'nombre', 'descripcion', 'categoria', 'ultima_pieza')
            ->with(['detalles' => function ($q) {
                $q->where('activo', true)->select('id', 'producto_id', 'ultima_pieza', 'activo');
            }])
            ->get();

        $menuConfig = [
            'salas' => [
                'nombre'        => 'Sala',
                'nombre_plural' => 'Salas',
                'categoria'     => 'Salas',
                'subcategorias' => [
                    ['nombre' => 'Sofás y salas modulares', 'categoria' => 'Salas', 'buscar' => 'Sofá'],
                    ['nombre' => 'Mesas de centro y laterales', 'categoria' => 'Salas', 'buscar' => 'Mesa'],
                    ['nombre' => 'Sillones', 'categoria' => 'Salas', 'buscar' => 'Sillón'],
                    ['nombre' => 'Credenzas', 'categoria' => 'Salas', 'buscar' => 'Credenza'],
                ]
            ],
            'recamaras' => [
                'nombre'        => 'Recámara',
                'nombre_plural' => 'Recámaras',
                'categoria'     => 'Dormitorio',
                'subcategorias' => [
                    ['nombre' => 'Camas', 'categoria' => 'Dormitorio', 'buscar' => 'Base'],
                    ['nombre' => 'Burós', 'categoria' => 'Dormitorio', 'buscar' => 'Buró'],
                    ['nombre' => 'Divanes', 'categoria' => 'Dormitorio', 'buscar' => 'Diván'],
                ]
            ],
            'comedor' => [
                'nombre'        => 'Comedor',
                'nombre_plural' => 'Comedor',
                'categoria'     => 'Comedor',
                'subcategorias' => [
                    ['nombre' => 'Sillas', 'categoria' => 'Sillas y Bancos', 'buscar' => null],
                    ['nombre' => 'Mesas', 'categoria' => 'Comedor', 'buscar' => 'Mesa'],
                ]
            ],
            'ultimas_piezas' => [
                'nombre'        => 'Últimas Piezas',
                'nombre_plural' => 'Últimas Piezas',
                'categoria'     => 'Últimas Piezas',
                'subcategorias' => []
            ],
        ];

        $resultado = [];

        foreach ($menuConfig as $key => $cfg) {
            $totalCat = $productos->filter(function ($p) use ($cfg) {
                return self::coincideProducto($p, $cfg['categoria'], null);
            })->count();

            $subValidas = [];
            foreach ($cfg['subcategorias'] as $sub) {
                $countSub = $productos->filter(function ($p) use ($sub) {
                    return self::coincideProducto($p, $sub['categoria'], $sub['buscar'] ?? null);
                })->count();

                // Solo incluimos la subcategoría si tiene al menos 1 artículo asignado
                if ($countSub > 0) {
                    $sub['total'] = $countSub;
                    $subValidas[] = $sub;
                }
            }

            $resultado[$key] = [
                'nombre'        => $cfg['nombre'],
                'nombre_plural' => $cfg['nombre_plural'] ?? $cfg['nombre'],
                'categoria'     => $cfg['categoria'],
                'total'         => $totalCat,
                'subcategorias' => $subValidas,
                'visible'       => ($totalCat > 0),
            ];
        }

        // Detectar cualquier otra categoría existente con productos que no esté en el menú principal
        $categoriasCubiertas = ['salas', 'dormitorio', 'comedor', 'sillas y bancos', 'últimas piezas', 'ultimas piezas'];
        $otrasCategorias = [];
        $rawCategorias = $productos->pluck('categoria')->unique()->filter();

        foreach ($rawCategorias as $rawCat) {
            $catTrim = trim((string)$rawCat);
            $catLower = mb_strtolower($catTrim);

            // Verificar si ya está cubierta por los oficiales principales
            $yaCubierta = in_array($catLower, $categoriasCubiertas, true);
            if (!$yaCubierta) {
                foreach (self::$oficialesMap as $oficial => $variaciones) {
                    if (in_array($catLower, array_map('mb_strtolower', $variaciones), true)) {
                        $yaCubierta = true;
                        break;
                    }
                }
            }

            if (!$yaCubierta && !isset($otrasCategorias[$catLower])) {
                $totalOtra = $productos->filter(fn($p) => mb_strtolower(trim((string)$p->categoria)) === $catLower)->count();
                if ($totalOtra > 0) {
                    $otrasCategorias[$catLower] = [
                        'nombre'        => $catTrim,
                        'nombre_plural' => $catTrim,
                        'categoria'     => $catTrim,
                        'total'         => $totalOtra,
                        'subcategorias' => [],
                        'visible'       => true,
                    ];
                }
            }
        }

        $resultado['otras'] = array_values($otrasCategorias);

        return $resultado;
    }

    /**
     * Comprueba si un producto pertenece a la categoría y/o cumple con el término de búsqueda.
     */
    protected static function coincideProducto($prod, string $categoria, ?string $buscar): bool
    {
        // 1. Filtrado por Categoría
        if ($categoria === 'Últimas Piezas') {
            $esUltima = (bool) $prod->ultima_pieza ||
                mb_stripos((string)$prod->categoria, 'última') !== false ||
                mb_stripos((string)$prod->categoria, 'ultima') !== false ||
                ($prod->detalles && $prod->detalles->contains(fn($d) => (bool) $d->ultima_pieza));

            if (!$esUltima) {
                return false;
            }
        } elseif (!empty($categoria)) {
            $oficiales = self::$oficialesMap[$categoria] ?? [$categoria];
            $validNorm = array_map(fn($v) => mb_strtolower(trim($v)), $oficiales);
            $catNorm = mb_strtolower(trim((string)$prod->categoria));

            if (!in_array($catNorm, $validNorm, true)) {
                return false;
            }
        }

        // 2. Filtrado por término de búsqueda (subcategoría)
        if (!empty($buscar)) {
            $bNorm = mb_strtolower(self::quitarAcentos(trim($buscar)));
            $nomNorm = mb_strtolower(self::quitarAcentos((string)$prod->nombre));
            $descNorm = mb_strtolower(self::quitarAcentos((string)$prod->descripcion));
            $catProdNorm = mb_strtolower(self::quitarAcentos((string)$prod->categoria));

            $match = (str_contains($nomNorm, $bNorm)) ||
                     (str_contains($descNorm, $bNorm)) ||
                     (str_contains($catProdNorm, $bNorm));

            if (!$match) {
                return false;
            }
        }

        return true;
    }
}
