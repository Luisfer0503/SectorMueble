<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Support\Facades\Cache;

class CatalogoMenuService
{
    public const CACHE_KEY = 'menu_categorias_conteo';
    public const CACHE_TTL = 300; // 5 minutos

    private static ?array $memoryCache = null;

    /**
     * Mapeo de categorías oficiales y sus variaciones / sinónimos.
     */
    public static array $oficialesMap = [
        'Salas'            => ['Salas', 'Salón', 'Salon', 'Muebles Auxiliares', 'Auxiliares'],
        'Dormitorio'       => ['Dormitorio', 'Dormitorios', 'Recámaras', 'Recamaras', 'Recámara', 'Recamara'],
        'Comedor'          => ['Comedor', 'Comedores', 'Sillas y Bancos', 'Sillas', 'Bancos', 'Silla', 'Banco'],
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
     * Memoizado en memoria por solicitud para evitar lecturas repetidas en múltiples vistas/parciales.
     */
    public static function obtenerMenu(): array
    {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        self::$memoryCache = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return self::calcularMenu();
        });

        return self::$memoryCache;
    }

    /**
     * Invalida la caché del menú cuando se alteran productos.
     */
    public static function limpiarCache(): void
    {
        self::$memoryCache = null;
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
                    ['nombre' => 'Sofás y modulares', 'slug' => 'sofas', 'categoria' => 'Salas', 'buscar' => 'sofa'],
                    ['nombre' => 'Sillones', 'slug' => 'sillones', 'categoria' => 'Salas', 'buscar' => 'sillon'],
                    ['nombre' => 'Mesas de centro', 'slug' => 'mesas_centro', 'categoria' => 'Salas', 'buscar' => 'mesa'],
                    ['nombre' => 'Credenzas', 'slug' => 'credenzas', 'categoria' => 'Salas', 'buscar' => 'credenza'],
                ]
            ],
            'recamaras' => [
                'nombre'        => 'Recámara',
                'nombre_plural' => 'Recámaras',
                'categoria'     => 'Dormitorio',
                'subcategorias' => [
                    ['nombre' => 'Camas y cabeceras', 'slug' => 'camas', 'categoria' => 'Dormitorio', 'buscar' => 'cama'],
                    ['nombre' => 'Burós', 'slug' => 'buros', 'categoria' => 'Dormitorio', 'buscar' => 'buro'],
                    ['nombre' => 'Divanes y sofás cama', 'slug' => 'divanes', 'categoria' => 'Dormitorio', 'buscar' => 'divan'],
                ]
            ],
            'comedor' => [
                'nombre'        => 'Comedor',
                'nombre_plural' => 'Comedor',
                'categoria'     => 'Comedor',
                'subcategorias' => [
                    ['nombre' => 'Mesas', 'slug' => 'mesas', 'categoria' => 'Comedor', 'buscar' => 'mesas'],
                    ['nombre' => 'Sillas y Bancos', 'slug' => 'sillas', 'categoria' => 'Comedor', 'buscar' => 'sillas'],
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
        $catNorm = mb_strtolower(trim((string)$prod->categoria));
        $nomNorm = mb_strtolower(self::quitarAcentos((string)$prod->nombre));
        $descNorm = mb_strtolower(self::quitarAcentos((string)$prod->descripcion));

        // 1. Filtrado por Categoría
        if ($categoria === 'Últimas Piezas') {
            $esUltima = (bool) $prod->ultima_pieza ||
                mb_stripos((string)$prod->categoria, 'última') !== false ||
                mb_stripos((string)$prod->categoria, 'ultima') !== false ||
                ($prod->detalles && $prod->detalles->contains(fn($d) => (bool) $d->ultima_pieza));

            if (!$esUltima) {
                return false;
            }
        } elseif ($categoria === 'Comedor') {
            $esComedor = in_array($catNorm, ['comedor', 'comedores', 'sillas y bancos', 'sillas', 'bancos', 'silla', 'banco'], true);
            if (!$esComedor) {
                return false;
            }

            if (!empty($buscar)) {
                $bNorm = mb_strtolower(trim($buscar));
                $esCatSilla = in_array($catNorm, ['sillas y bancos', 'sillas', 'bancos', 'silla', 'banco'], true);
                $esTextoSilla = str_contains($nomNorm, 'silla') || str_contains($nomNorm, 'banco') || str_contains($nomNorm, 'taburete') || str_contains($descNorm, 'silla');

                if ($bNorm === 'sillas' || $bNorm === 'silla' || $bNorm === 'sillas y bancos') {
                    return $esCatSilla || $esTextoSilla;
                }
                if ($bNorm === 'mesas' || $bNorm === 'mesa') {
                    return !$esCatSilla && !$esTextoSilla;
                }
            }
            return true;
        } elseif (!empty($categoria)) {
            $oficiales = self::$oficialesMap[$categoria] ?? [$categoria];
            $validNorm = array_map(fn($v) => mb_strtolower(trim($v)), $oficiales);

            if (!in_array($catNorm, $validNorm, true)) {
                return false;
            }
        }

        // 2. Filtrado por término de búsqueda (subcategoría)
        if (!empty($buscar)) {
            $bNorm = mb_strtolower(self::quitarAcentos(trim($buscar)));

            if ($bNorm === 'sofa') {
                return str_contains($nomNorm, 'sofa') || str_contains($nomNorm, 'modular') || str_contains($nomNorm, 'loveseat') || str_contains($descNorm, 'sofa');
            }
            if ($bNorm === 'sillon') {
                return str_contains($nomNorm, 'sillon') || str_contains($descNorm, 'sillon');
            }
            if ($bNorm === 'cama') {
                return str_contains($nomNorm, 'cama') || str_contains($nomNorm, 'base') || str_contains($nomNorm, 'cabecera') || str_contains($descNorm, 'recamara');
            }
            if ($bNorm === 'buro') {
                return str_contains($nomNorm, 'buro') || str_contains($descNorm, 'buro');
            }
            if ($bNorm === 'divan') {
                return str_contains($nomNorm, 'divan') || str_contains($nomNorm, 'sofa cama') || str_contains($descNorm, 'sofa cama');
            }

            $catProdNorm = mb_strtolower(self::quitarAcentos((string)$prod->categoria));
            return (str_contains($nomNorm, $bNorm)) ||
                   (str_contains($descNorm, $bNorm)) ||
                   (str_contains($catProdNorm, $bNorm));
        }

        return true;
    }
}
