<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\ProductoDetalle;
use App\Models\Promocion;
use App\Models\Pedido;
use App\Models\Cupon;
use App\Models\User;
use App\Models\RuletaOpcion;
use App\Models\Zapato;
use App\Models\ZapatoCategoria;
use App\Models\Ropa;
use App\Models\RopaCategoria;
use App\Models\Accesorio;
use App\Models\AccesorioCategoria;
use App\Models\TerminoCondicion;
use App\Models\AvisoPrivacidad;
use App\Models\PoliticaEnvio;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Verifica que los usuarios con ID entre 2 y 6 solo puedan acceder a los módulos de Zapatos, Ropa y Accesorios.
     */
    private function verificarAccesoGeneralAdmin()
    {
        $id = auth()->id();
        if ($id >= 2 && $id <= 6) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['error' => 'Tu cuenta solo tiene acceso a los módulos de Zapatos, Ropa y Accesorios.'], 403);
            }
            return redirect()->route('admin.zapatos')->with('error', 'Tu cuenta solo tiene acceso a los módulos de Zapatos, Ropa y Accesorios.');
        }
        return null;
    }

    /**
     * Dashboard general con métricas de ventas y pedidos.
     */
    public function dashboard()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        Pedido::liberarReservasVencidas();

        // Métricas básicas (solo contabilizar en ventas netas los pedidos efectivamente pagados/confirmados)
        $estadosPagados = ['procesando', 'procesado', 'pagado', 'completado', 'enviado', 'entregado', 'recibido'];
        $ventasTotales = (float) Pedido::whereIn('estado', $estadosPagados)->sum('total');
        $pedidosPagadosCount = Pedido::whereIn('estado', $estadosPagados)->count();
        $pedidosTotales = Pedido::count();
        $pedidosPendientes = Pedido::where('estado', 'pendiente')->count();
        $pedidosCanceladosCount = Pedido::where('estado', 'cancelado')->count();
        $mueblesTotales = Producto::count();
        $clientesTotales = User::where('is_admin', false)->count();
        $mueblesStockBajo = Producto::with('detalles')->get()->filter(function ($p) {
            return $p->stock <= 5;
        });

        // Pedidos recientes paginados de 10 en 10
        $pedidosRecientes = Pedido::orderBy('created_at', 'desc')->paginate(10);

        return view('Admin.dashboard', compact(
            'ventasTotales',
            'pedidosPagadosCount',
            'pedidosTotales',
            'pedidosPendientes',
            'pedidosCanceladosCount',
            'mueblesTotales',
            'clientesTotales',
            'mueblesStockBajo',
            'pedidosRecientes'
        ));
    }

    // --- CRUD DE MUEBLES (ARTÍCULOS) ---

    public function productosIndex(Request $request)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;
        $query = Producto::with('detalles');

        if ($request->filled('buscar')) {
            $buscar = trim($request->input('buscar'));
            $query->where(function($q) use ($buscar) {
                $q->where('nombre', 'like', "%{$buscar}%")
                  ->orWhere('categoria', 'like', "%{$buscar}%")
                  ->orWhere('descripcion', 'like', "%{$buscar}%")
                  ->orWhere('proveedor', 'like', "%{$buscar}%")
                  ->orWhereHas('detalles', function($subQ) use ($buscar) {
                      $subQ->where('nombre', 'like', "%{$buscar}%")
                           ->orWhere('sku', 'like', "%{$buscar}%");
                  });
            });
        }

        $promocionActiva = Promocion::getActiva();

        if ($request->filled('promo')) {
            if ($promocionActiva) {
                $idsPromo = $promocionActiva->productos()->pluck('productos.id')->all();
                if ($request->promo === 'especial') {
                    $query->whereIn('id', $idsPromo);
                } elseif ($request->promo === 'regular') {
                    if (!empty($idsPromo)) {
                        $query->whereNotIn('id', $idsPromo);
                    }
                }
            } else {
                if ($request->promo === 'especial') {
                    $query->where('promo_especial', true);
                } elseif ($request->promo === 'regular') {
                    $query->where('promo_especial', false);
                }
            }
        }

        if ($request->filled('filtro')) {
            if ($request->filtro === 'ultimas_piezas') {
                $query->where(function($q) {
                    $q->where('ultima_pieza', true)
                      ->orWhere('categoria', 'Últimas Piezas')
                      ->orWhereHas('detalles', function($dq) {
                          $dq->where('ultima_pieza', true);
                      });
                });
            } elseif ($request->filtro === 'activos') {
                $query->where('activo', true);
            } elseif ($request->filtro === 'inactivos') {
                $query->where('activo', false);
            }
        }

        $productos = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Muebles que se muestran al público (activos) para la selección de Últimas Piezas
        $mueblesPublicos = Producto::activo()->orderBy('nombre')->get();

        $totalUltimasPiezas = Producto::where(function($q) {
            $q->where('ultima_pieza', true)
              ->orWhere('categoria', 'Últimas Piezas')
              ->orWhereHas('detalles', function($dq) {
                  $dq->where('ultima_pieza', true);
              });
        })->count();

        $totalPromoEspecial = $promocionActiva
            ? $promocionActiva->productos()->count()
            : Producto::where('promo_especial', true)->count();

        return view('Admin.productos.index', compact('productos', 'mueblesPublicos', 'totalUltimasPiezas', 'promocionActiva', 'totalPromoEspecial'));
    }

    /**
     * Exporta el catálogo completo de muebles a un archivo Excel/CSV con BOM UTF-8.
     */
    public function productosExportarExcel()
    {
        $productos = Producto::orderBy('id', 'asc')->get();
        $fileName = 'Catálogo_Muebles_' . date('Y-m-d_H-i') . '.csv';

        $headers = [
            "Content-Type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"$fileName\"",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($productos) {
            $file = fopen('php://output', 'w');
            // Incluir BOM UTF-8 para que Excel lo abra nativamente con caracteres y acentos correctos
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Encabezados requeridos: ID, Nombre, Descripción, Stock, Precio, Categoría
            fputcsv($file, ['ID', 'Nombre', 'Descripción', 'Stock', 'Precio', 'Categoría']);

            foreach ($productos as $p) {
                // Limpiar saltos de línea en descripción para presentación ordenada en Excel
                $descLimpia = preg_replace('/\s+/', ' ', trim($p->descripcion ?? ''));

                fputcsv($file, [
                    $p->id,
                    $p->nombre,
                    $descLimpia,
                    $p->stock,
                    number_format((float)$p->precio, 2, '.', ''),
                    $p->categoria,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function productosCrear()
    {
        return view('Admin.productos.crear');
    }

    public function productosGuardar(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'imagen_archivo' => 'required|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_secundaria_archivo' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_dimension_lateral' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_dimension_frontal' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_dimension_superior' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'categoria' => 'required|string',
            'proveedor' => 'required|string|in:Casa Tapier,Muebles Samar',
            'tipo_mueble' => 'nullable|string',
            'numero_piezas' => 'required|integer|min:1',
            'calificacion' => 'required|numeric|between:1,5',
        ]);

        $folder = public_path('storage/productos');
        if (!file_exists($folder)) {
            mkdir($folder, 0755, true);
        }

        $file = $request->file('imagen_archivo');
        $baseName1 = time() . '_p1_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = ImageOptimizerService::storeUploadedImage($file, $folder, $baseName1, 1400, 80);
        $imagenUrl = 'storage/productos/' . $filename;

        $imagenSecundariaUrl = null;
        if ($request->hasFile('imagen_secundaria_archivo') && $request->file('imagen_secundaria_archivo')->isValid()) {
            $file2 = $request->file('imagen_secundaria_archivo');
            $baseName2 = time() . '_p2_' . Str::slug(pathinfo($file2->getClientOriginalName(), PATHINFO_FILENAME));
            $filename2 = ImageOptimizerService::storeUploadedImage($file2, $folder, $baseName2, 1400, 80);
            $imagenSecundariaUrl = 'storage/productos/' . $filename2;
        }

        $dimLateral = null;
        if ($request->hasFile('imagen_dimension_lateral') && $request->file('imagen_dimension_lateral')->isValid()) {
            $fDim = $request->file('imagen_dimension_lateral');
            $fBase = time() . '_dim_lat_' . Str::slug(pathinfo($fDim->getClientOriginalName(), PATHINFO_FILENAME));
            $fName = ImageOptimizerService::storeUploadedImage($fDim, $folder, $fBase, 1400, 82);
            $dimLateral = 'storage/productos/' . $fName;
        }

        $dimFrontal = null;
        if ($request->hasFile('imagen_dimension_frontal') && $request->file('imagen_dimension_frontal')->isValid()) {
            $fDim = $request->file('imagen_dimension_frontal');
            $fBase = time() . '_dim_fro_' . Str::slug(pathinfo($fDim->getClientOriginalName(), PATHINFO_FILENAME));
            $fName = ImageOptimizerService::storeUploadedImage($fDim, $folder, $fBase, 1400, 82);
            $dimFrontal = 'storage/productos/' . $fName;
        }

        $dimSuperior = null;
        if ($request->hasFile('imagen_dimension_superior') && $request->file('imagen_dimension_superior')->isValid()) {
            $fDim = $request->file('imagen_dimension_superior');
            $fBase = time() . '_dim_sup_' . Str::slug(pathinfo($fDim->getClientOriginalName(), PATHINFO_FILENAME));
            $fName = ImageOptimizerService::storeUploadedImage($fDim, $folder, $fBase, 1400, 82);
            $dimSuperior = 'storage/productos/' . $fName;
        }

        $acabadosData = $this->procesarColoresRequest($request);

        $agotadoGen = $request->has('agotado');
        $ultimaPiezaGen = !$agotadoGen && $request->has('ultima_pieza');

        $producto = Producto::create([
            'nombre' => $request->nombre,
            'slug' => Str::slug($request->nombre),
            'descripcion' => $request->descripcion,
            'imagen_url' => $imagenUrl,
            'imagen_secundaria_url' => $imagenSecundariaUrl,
            'categoria' => $request->categoria,
            'proveedor' => $request->proveedor,
            'tipo_mueble' => $request->tipo_mueble ?? '01',
            'numero_piezas' => (int) ($request->numero_piezas ?? 1),
            'calificacion' => $request->calificacion,
            'destacado' => $request->has('destacado'),
            'activo' => $request->has('activo') ? (bool)$request->activo : true,
            'promo_especial' => $request->has('promo_especial'),
            'ultima_pieza' => $ultimaPiezaGen,
            'agotado' => $agotadoGen,
            'colores' => !empty($acabadosData) ? $acabadosData : null,
            'imagen_dimension_lateral' => $dimLateral,
            'imagen_dimension_frontal' => $dimFrontal,
            'imagen_dimension_superior' => $dimSuperior,
        ]);

        $this->syncProductoDetalles($producto, $acabadosData);

        if ($promoActiva = Promocion::getActiva()) {
            if ($producto->promo_especial) {
                $promoActiva->productos()->syncWithoutDetaching([$producto->id]);
            }
            Promocion::limpiarCache();
        }

        return redirect()->route('admin.productos')->with('success', 'Mueble agregado con éxito al catálogo.');
    }

    public function productosEditar($id)
    {
        $producto = Producto::findOrFail($id);
        return view('Admin.productos.editar', compact('producto'));
    }

    public function productosActualizar(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);

        $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'imagen_archivo' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_secundaria_archivo' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_dimension_lateral' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_dimension_frontal' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'imagen_dimension_superior' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'categoria' => 'required|string',
            'proveedor' => 'required|string|in:Casa Tapier,Muebles Samar',
            'tipo_mueble' => 'nullable|string',
            'numero_piezas' => 'required|integer|min:1',
            'calificacion' => 'required|numeric|between:1,5',
        ]);

        $folder = public_path('storage/productos');
        if (!file_exists($folder)) {
            mkdir($folder, 0755, true);
        }

        $imagenUrl = $producto->getRawOriginal('imagen_url');
        if ($request->hasFile('imagen_archivo') && $request->file('imagen_archivo')->isValid()) {
            $file = $request->file('imagen_archivo');
            $baseName1 = time() . '_p1_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $filename = ImageOptimizerService::storeUploadedImage($file, $folder, $baseName1, 1400, 80);
            $imagenUrl = 'storage/productos/' . $filename;
        }

        $imagenSecundariaUrl = $producto->getRawOriginal('imagen_secundaria_url');
        if ($request->hasFile('imagen_secundaria_archivo') && $request->file('imagen_secundaria_archivo')->isValid()) {
            $file2 = $request->file('imagen_secundaria_archivo');
            $baseName2 = time() . '_p2_' . Str::slug(pathinfo($file2->getClientOriginalName(), PATHINFO_FILENAME));
            $filename2 = ImageOptimizerService::storeUploadedImage($file2, $folder, $baseName2, 1400, 80);
            $imagenSecundariaUrl = 'storage/productos/' . $filename2;
        }

        $dimLateral = $producto->getRawOriginal('imagen_dimension_lateral');
        if ($request->hasFile('imagen_dimension_lateral') && $request->file('imagen_dimension_lateral')->isValid()) {
            $fDim = $request->file('imagen_dimension_lateral');
            $fBase = time() . '_dim_lat_' . Str::slug(pathinfo($fDim->getClientOriginalName(), PATHINFO_FILENAME));
            $fName = ImageOptimizerService::storeUploadedImage($fDim, $folder, $fBase, 1400, 82);
            $dimLateral = 'storage/productos/' . $fName;
        }

        $dimFrontal = $producto->getRawOriginal('imagen_dimension_frontal');
        if ($request->hasFile('imagen_dimension_frontal') && $request->file('imagen_dimension_frontal')->isValid()) {
            $fDim = $request->file('imagen_dimension_frontal');
            $fBase = time() . '_dim_fro_' . Str::slug(pathinfo($fDim->getClientOriginalName(), PATHINFO_FILENAME));
            $fName = ImageOptimizerService::storeUploadedImage($fDim, $folder, $fBase, 1400, 82);
            $dimFrontal = 'storage/productos/' . $fName;
        }

        $dimSuperior = $producto->getRawOriginal('imagen_dimension_superior');
        if ($request->hasFile('imagen_dimension_superior') && $request->file('imagen_dimension_superior')->isValid()) {
            $fDim = $request->file('imagen_dimension_superior');
            $fBase = time() . '_dim_sup_' . Str::slug(pathinfo($fDim->getClientOriginalName(), PATHINFO_FILENAME));
            $fName = ImageOptimizerService::storeUploadedImage($fDim, $folder, $fBase, 1400, 82);
            $dimSuperior = 'storage/productos/' . $fName;
        }

        $acabadosData = $this->procesarColoresRequest($request);

        $agotadoGen = $request->has('agotado');
        $ultimaPiezaGen = !$agotadoGen && $request->has('ultima_pieza');

        $producto->update([
            'nombre' => $request->nombre,
            'slug' => Str::slug($request->nombre),
            'descripcion' => $request->descripcion,
            'imagen_url' => $imagenUrl,
            'imagen_secundaria_url' => $imagenSecundariaUrl,
            'categoria' => $request->categoria,
            'proveedor' => $request->proveedor,
            'tipo_mueble' => $request->tipo_mueble ?? '01',
            'numero_piezas' => (int) ($request->numero_piezas ?? 1),
            'calificacion' => $request->calificacion,
            'destacado' => $request->has('destacado'),
            'activo' => $request->has('activo') ? (bool)$request->activo : true,
            'promo_especial' => $request->has('promo_especial'),
            'ultima_pieza' => $ultimaPiezaGen,
            'agotado' => $agotadoGen,
            'colores' => !empty($acabadosData) ? $acabadosData : null,
            'imagen_dimension_lateral' => $dimLateral,
            'imagen_dimension_frontal' => $dimFrontal,
            'imagen_dimension_superior' => $dimSuperior,
        ]);

        $this->syncProductoDetalles($producto, $acabadosData);

        if ($promoActiva = Promocion::getActiva()) {
            if ($producto->promo_especial) {
                $promoActiva->productos()->syncWithoutDetaching([$producto->id]);
            } else {
                $promoActiva->productos()->detach($producto->id);
            }
            Promocion::limpiarCache();
        }

        return redirect()->route('admin.productos')->with('success', 'Mueble actualizado correctamente.');
    }

    /**
     * Sincroniza la tabla producto_detalles a partir de los datos de acabados, precio, stock y SKU,
     * preservando los IDs existentes para no invalidar carritos activos ni historial de pedidos.
     */
    private function syncProductoDetalles(Producto $producto, array $acabadosData): void
    {
        $existentes = ProductoDetalle::where('producto_id', $producto->id)->orderBy('id')->get()->values();
        $idsConservados = [];

        if (!empty($acabadosData)) {
            foreach (array_values($acabadosData) as $idx => $acabado) {
                $nombre = !empty($acabado['nombre']) ? trim($acabado['nombre']) : 'Acabado';
                $imagen = $acabado['mueble_imagen'] ?? $acabado['material_imagen'] ?? null;
                $matImg = $acabado['material_imagen'] ?? null;
                $precio = (isset($acabado['precio']) && $acabado['precio'] !== null) ? (float) $acabado['precio'] : (float) $producto->precio;
                $stock  = (isset($acabado['stock']) && $acabado['stock'] !== null) ? (int) $acabado['stock'] : (int) $producto->stock;
                $activoSub = isset($acabado['activo']) ? (bool) $acabado['activo'] : true;
                $ultimaPiezaSub = !empty($acabado['ultima_pieza']);
                $agotadoSub     = !empty($acabado['agotado']);
                $pctDesc = isset($acabado['porcentaje_descuento']) && $acabado['porcentaje_descuento'] !== null ? (int) $acabado['porcentaje_descuento'] : 0;
                $precioDesc = ($pctDesc > 0 && $precio > 0) ? round($precio * (1 - ($pctDesc / 100)), 2) : null;
                
                $defaultSku = Producto::generarSkuFormateado($producto, $nombre);
                $rawSku = !empty($acabado['sku']) ? trim($acabado['sku']) : '';
                $sku = (!empty($rawSku) && !str_contains($rawSku, 'AUTO') && !str_starts_with($rawSku, 'SKU-0')) ? $rawSku : $defaultSku;

                $atributos = [
                    'producto_id'          => $producto->id,
                    'sku'                  => $sku,
                    'nombre'               => $nombre,
                    'imagen'               => $imagen,
                    'material_imagen'      => $matImg,
                    'precio'               => $precio,
                    'stock'                => $stock,
                    'activo'               => $activoSub,
                    'ultima_pieza'         => $ultimaPiezaSub,
                    'agotado'              => $agotadoSub,
                    'porcentaje_descuento' => $pctDesc > 0 ? $pctDesc : null,
                    'precio_descuento'     => $precioDesc,
                ];

                // Buscar coincidencia existente por nombre, SKU o posición para preservar su ID
                $match = $existentes->first(function ($d) use ($nombre, $sku, $idsConservados) {
                    if (in_array($d->id, $idsConservados, true)) return false;
                    return mb_strtolower(trim((string) $d->nombre)) === mb_strtolower($nombre)
                        || (!empty($sku) && trim((string) $d->sku) === $sku);
                });
                if (!$match && isset($existentes[$idx]) && !in_array($existentes[$idx]->id, $idsConservados, true)) {
                    $match = $existentes[$idx];
                }

                if ($match) {
                    $match->update($atributos);
                    $idsConservados[] = $match->id;
                } else {
                    $nuevo = ProductoDetalle::create($atributos);
                    $idsConservados[] = $nuevo->id;
                }
            }
        } else {
            $pctDescPadre = (int) ($producto->porcentaje_descuento ?? 0);
            $pPrecio = (float) $producto->precio;
            $pPrecioDesc = ($pctDescPadre > 0 && $pPrecio > 0) ? round($pPrecio * (1 - ($pctDescPadre / 100)), 2) : null;

            $atributos = [
                'producto_id'          => $producto->id,
                'sku'                  => Producto::generarSkuFormateado($producto, 'Original'),
                'nombre'               => $producto->nombre . ' (Original / Natural)',
                'imagen'               => $producto->getRawOriginal('imagen_url'),
                'precio'               => $pPrecio,
                'stock'                => (int) $producto->stock,
                'activo'               => true,
                'ultima_pieza'         => (bool)$producto->ultima_pieza,
                'agotado'              => (bool)$producto->agotado,
                'porcentaje_descuento' => $pctDescPadre > 0 ? $pctDescPadre : null,
                'precio_descuento'     => $pPrecioDesc,
            ];

            $primero = $existentes->first();
            if ($primero) {
                $primero->update($atributos);
                $idsConservados[] = $primero->id;
            } else {
                $nuevo = ProductoDetalle::create($atributos);
                $idsConservados[] = $nuevo->id;
            }
        }

        if (!empty($idsConservados)) {
            ProductoDetalle::where('producto_id', $producto->id)
                ->whereNotIn('id', $idsConservados)
                ->delete();
        }

        // Sincronizar el descuento del producto padre con el del primer subartículo activo
        $primerDetalle = $producto->detalles()->where('activo', true)->first() ?? $producto->detalles()->first();
        if ($primerDetalle) {
            $producto->update([
                'porcentaje_descuento' => $primerDetalle->porcentaje_descuento,
                'precio_descuento'     => $primerDetalle->precio_descuento,
            ]);
        }
    }

    /**
     * Procesa los campos de acabados y materiales enviados desde el formulario de admin.
     */
    private function procesarColoresRequest(Request $request): array
    {
        $acabados = [];
        $folder = public_path('storage/productos');
        if (!file_exists($folder)) {
            mkdir($folder, 0755, true);
        }

        // Si se reciben nuevos acabados estructurados (material + nombre + foto mueble)
        if ($request->has('acabados_nombres') || $request->has('colores_nombres')) {
            $nombres    = $request->input('acabados_nombres', $request->input('colores_nombres', []));
            $precios    = $request->input('acabados_precios', []);
            $descuentos = $request->input('acabados_descuentos', []);
            $stocks     = $request->input('acabados_stocks', []);
            $skus       = $request->input('acabados_skus', []);
            $matExistentes = $request->input('acabados_materiales_existentes', []);
            $muebleExistentes = $request->input('acabados_muebles_existentes', $request->input('colores_imagenes_existentes', []));
            $activosInput     = $request->input('acabados_activos', []);
            $ultimaPiezaInput = $request->input('acabados_ultima_pieza', []);
            $agotadoInput     = $request->input('acabados_agotado', []);

            foreach ($nombres as $i => $nombre) {
                if (trim($nombre) === '') continue;

                $materialPath = $matExistentes[$i] ?? null;
                $mueblePath = $muebleExistentes[$i] ?? null;
                $precioVal = isset($precios[$i]) && $precios[$i] !== '' ? (float) $precios[$i] : null;
                $descuentoVal = isset($descuentos[$i]) && $descuentos[$i] !== '' ? (int) $descuentos[$i] : 0;
                $stockVal = isset($stocks[$i]) && $stocks[$i] !== '' ? (int) $stocks[$i] : null;
                $skuVal = isset($skus[$i]) && $skus[$i] !== '' ? trim($skus[$i]) : null;
                $activoVal = isset($activosInput[$i]) ? (bool) $activosInput[$i] : true;
                $checkAgotado     = !empty($agotadoInput[$i]) || $request->has("acabados_agotado.{$i}");
                $checkUltimaPieza = !empty($ultimaPiezaInput[$i]) || $request->has("acabados_ultima_pieza.{$i}");
                $agotadoVal       = $checkAgotado;
                $ultimaPiezaVal   = !$checkAgotado && $checkUltimaPieza;

                // Subida de imagen de muestra de material
                $matFiles = $request->file('acabados_materiales');
                if (is_array($matFiles) && isset($matFiles[$i]) && $matFiles[$i]->isValid()) {
                    $matFile = $matFiles[$i];
                    $matBase = time() . '_mat_' . $i . '_' . Str::slug(pathinfo($matFile->getClientOriginalName(), PATHINFO_FILENAME));
                    $matFilename = ImageOptimizerService::storeUploadedImage($matFile, $folder, $matBase, 800, 80);
                    $materialPath = 'storage/productos/' . $matFilename;
                } elseif ($request->hasFile("acabados_materiales.{$i}") && $request->file("acabados_materiales.{$i}")->isValid()) {
                    $matFile = $request->file("acabados_materiales.{$i}");
                    $matBase = time() . '_mat_' . $i . '_' . Str::slug(pathinfo($matFile->getClientOriginalName(), PATHINFO_FILENAME));
                    $matFilename = ImageOptimizerService::storeUploadedImage($matFile, $folder, $matBase, 800, 80);
                    $materialPath = 'storage/productos/' . $matFilename;
                }

                // Subida de foto del mueble con este material
                $muebleFiles = $request->file('acabados_muebles');
                if (is_array($muebleFiles) && isset($muebleFiles[$i]) && $muebleFiles[$i]->isValid()) {
                    $muebleFile = $muebleFiles[$i];
                    $muebleBase = time() . '_acabmueble_' . $i . '_' . Str::slug(pathinfo($muebleFile->getClientOriginalName(), PATHINFO_FILENAME));
                    $muebleFilename = ImageOptimizerService::storeUploadedImage($muebleFile, $folder, $muebleBase, 1400, 80);
                    $mueblePath = 'storage/productos/' . $muebleFilename;
                } elseif ($request->hasFile("acabados_muebles.{$i}") && $request->file("acabados_muebles.{$i}")->isValid()) {
                    $muebleFile = $request->file("acabados_muebles.{$i}");
                    $muebleBase = time() . '_acabmueble_' . $i . '_' . Str::slug(pathinfo($muebleFile->getClientOriginalName(), PATHINFO_FILENAME));
                    $muebleFilename = ImageOptimizerService::storeUploadedImage($muebleFile, $folder, $muebleBase, 1400, 80);
                    $mueblePath = 'storage/productos/' . $muebleFilename;
                } elseif ($request->hasFile("colores_imagenes.{$i}") && $request->file("colores_imagenes.{$i}")->isValid()) {
                    $muebleFile = $request->file("colores_imagenes.{$i}");
                    $muebleBase = time() . '_col_' . $i . '_' . Str::slug(pathinfo($muebleFile->getClientOriginalName(), PATHINFO_FILENAME));
                    $muebleFilename = ImageOptimizerService::storeUploadedImage($muebleFile, $folder, $muebleBase, 1400, 80);
                    $mueblePath = 'storage/productos/' . $muebleFilename;
                }

                $acabados[] = [
                    'nombre'               => trim($nombre),
                    'material_imagen'      => $materialPath,
                    'mueble_imagen'        => $mueblePath,
                    'precio'               => $precioVal,
                    'porcentaje_descuento' => $descuentoVal,
                    'stock'                => $stockVal,
                    'sku'                  => $skuVal,
                    'activo'               => $activoVal,
                    'ultima_pieza'         => $ultimaPiezaVal,
                    'agotado'              => $agotadoVal,
                ];
            }
        }
        return $acabados;
    }

    public function productosEliminar($id)
    {
        $producto = Producto::findOrFail($id);
        $producto->delete();

        return redirect()->route('admin.productos')->with('success', 'Mueble eliminado del catálogo.');
    }

    /**
     * Alterna (toggle) el estado activo / inactivo de un mueble principal.
     */
    public function toggleProductoActivo(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);
        $nuevoEstado = $request->has('activo') ? (bool)$request->activo : !$producto->activo;
        $producto->update(['activo' => $nuevoEstado]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'activo' => $producto->activo,
                'message' => $producto->activo ? 'El mueble "' . $producto->nombre . '" está ahora ACTIVO al público.' : 'El mueble "' . $producto->nombre . '" está ahora INACTIVO al público.',
            ]);
        }

        return redirect()->back()->with('success', $producto->activo ? 'El mueble "' . $producto->nombre . '" está ahora activo al público.' : 'El mueble "' . $producto->nombre . '" está ahora inactivo al público.');
    }

    /**
     * Alterna (toggle) el estado activo / inactivo de un subartículo (acabado / variante).
     */
    public function toggleSubarticuloActivo(Request $request, $id)
    {
        $detalle = ProductoDetalle::findOrFail($id);
        $nuevoEstado = $request->has('activo') ? (bool)$request->activo : !$detalle->activo;
        $detalle->update(['activo' => $nuevoEstado]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'activo' => $detalle->activo,
                'message' => $detalle->activo ? 'Subartículo "' . $detalle->nombre . '" activado.' : 'Subartículo "' . $detalle->nombre . '" desactivado.',
            ]);
        }

        return redirect()->back()->with('success', $detalle->activo ? 'Subartículo "' . $detalle->nombre . '" activado.' : 'Subartículo "' . $detalle->nombre . '" desactivado.');
    }

    /**
     * Alterna (toggle) el estado agotado de un mueble principal.
     */
    public function toggleProductoAgotado(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);
        $nuevoEstado = $request->has('agotado') ? (bool)$request->agotado : !$producto->agotado;
        $producto->update([
            'agotado' => $nuevoEstado,
            'ultima_pieza' => $nuevoEstado ? false : $producto->ultima_pieza,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'agotado' => $producto->agotado,
                'ultima_pieza' => $producto->ultima_pieza,
                'message' => $producto->agotado ? 'El mueble "' . $producto->nombre . '" está marcado como AGOTADO.' : 'El mueble "' . $producto->nombre . '" ya no está marcado como agotado.',
            ]);
        }

        return redirect()->back()->with('success', $producto->agotado ? 'El mueble "' . $producto->nombre . '" está marcado como AGOTADO.' : 'El mueble "' . $producto->nombre . '" ya no está marcado como agotado.');
    }

    /**
     * Alterna (toggle) el estado última pieza de un mueble principal.
     * Solo se permite en muebles que se muestran al público (activo = true).
     */
    public function toggleProductoUltimaPieza(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);

        // Regla: Solo muebles que se muestran al público pueden ser seleccionados como Última Pieza
        if (!$producto->activo && !$producto->ultima_pieza) {
            $msg = 'El mueble "' . $producto->nombre . '" está inactivo (oculto). Para que aparezca en "Últimas Piezas", primero actívalo al público.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $nuevoEstado = $request->has('ultima_pieza') ? (bool)$request->ultima_pieza : !$producto->ultima_pieza;
        $producto->update([
            'ultima_pieza' => $nuevoEstado,
            'agotado' => $nuevoEstado ? false : $producto->agotado,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'ultima_pieza' => $producto->ultima_pieza,
                'agotado' => $producto->agotado,
                'message' => $producto->ultima_pieza ? 'El mueble "' . $producto->nombre . '" se agregó a ÚLTIMAS PIEZAS.' : 'El mueble "' . $producto->nombre . '" se quitó de Últimas Piezas.',
            ]);
        }

        return redirect()->back()->with('success', $producto->ultima_pieza ? 'El mueble "' . $producto->nombre . '" se agregó a ÚLTIMAS PIEZAS.' : 'El mueble "' . $producto->nombre . '" se quitó de Últimas Piezas.');
    }

    /**
     * Actualiza masivamente los artículos muebles que aparecen en "Últimas Piezas",
     * asegurando que SOLO los muebles que se muestran al público (activos) puedan seleccionarse.
     */
    public function actualizarUltimasPiezasSeleccion(Request $request)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $seleccionadosIds = $request->input('producto_ids', []);
        if (!is_array($seleccionadosIds)) {
            $seleccionadosIds = [];
        }
        $seleccionadosIds = array_map('intval', $seleccionadosIds);

        // Obtener exclusivamente los muebles que se muestran al público (activo = true)
        $mueblesPublicos = Producto::activo()->get();
        $publicosIds = $mueblesPublicos->pluck('id')->toArray();

        // Filtrar para que SOLO se puedan seleccionar muebles activos que se muestran al público
        $validosSeleccionados = array_intersect($seleccionadosIds, $publicosIds);

        // Actualizar los muebles públicos seleccionados como última_pieza = true y agotado = false
        if (!empty($validosSeleccionados)) {
            Producto::whereIn('id', $validosSeleccionados)->update([
                'ultima_pieza' => true,
                'agotado' => false,
            ]);
        }

        // Quitar de última pieza aquellos muebles públicos que NO fueron seleccionados
        $deseleccionados = array_diff($publicosIds, $validosSeleccionados);
        if (!empty($deseleccionados)) {
            Producto::whereIn('id', $deseleccionados)->update([
                'ultima_pieza' => false,
            ]);
        }

        $total = count($validosSeleccionados);
        $mensaje = "Se actualizaron las Últimas Piezas: {$total} mueble(s) público(s) seleccionado(s).";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'total_seleccionados' => $total,
            ]);
        }

        return redirect()->route('admin.productos', ['filtro' => 'ultimas_piezas'])->with('success', $mensaje);
    }

    /**
     * Alterna (toggle) la inclusión de un mueble en la promoción mensual activa.
     */
    public function toggleProductoPromoEspecial(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);
        $promoActiva = Promocion::getActiva();

        $estadoActual = $promoActiva ? $promoActiva->tieneProducto((int) $producto->id) : (bool) $producto->promo_especial;
        $nuevoEstado = $request->has('promo_especial') ? (bool)$request->promo_especial : !$estadoActual;
        $producto->update(['promo_especial' => $nuevoEstado]);

        if ($promoActiva) {
            if ($nuevoEstado) {
                $promoActiva->productos()->syncWithoutDetaching([$producto->id]);
            } else {
                $promoActiva->productos()->detach($producto->id);
            }
            Promocion::limpiarCache();

            $msg = $nuevoEstado
                ? 'El mueble "' . $producto->nombre . '" ahora está incluido en "' . $promoActiva->nombre . '" (' . $promoActiva->porcentaje_contado . '% Contado' . ($promoActiva->tieneMsi() ? ' / ' . $promoActiva->porcentaje_msi . '% MSI' : '') . ').'
                : ($promoActiva->aplica_a_todos
                    ? 'El mueble "' . $producto->nombre . '" ahora tiene el descuento general de "' . $promoActiva->nombre . '" (' . $promoActiva->porcentaje_contado_general . '% Contado' . ($promoActiva->tieneMsiGeneral() ? ' / ' . $promoActiva->porcentaje_msi_general . '% MSI' : ', sin MSI') . ').'
                    : 'El mueble "' . $producto->nombre . '" fue quitado de la promoción "' . $promoActiva->nombre . '".');
        } else {
            $msg = $nuevoEstado
                ? 'El mueble "' . $producto->nombre . '" fue marcado como seleccionado para promoción.'
                : 'El mueble "' . $producto->nombre . '" fue desmarcado de promoción especial.';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'promo_especial' => $nuevoEstado,
                'message' => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Alterna (toggle) el estado agotado de un subartículo.
     */
    public function toggleSubarticuloAgotado(Request $request, $id)
    {
        $detalle = ProductoDetalle::findOrFail($id);
        $nuevoEstado = $request->has('agotado') ? (bool)$request->agotado : !$detalle->agotado;
        $detalle->update([
            'agotado' => $nuevoEstado,
            'ultima_pieza' => $nuevoEstado ? false : $detalle->ultima_pieza,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'agotado' => $detalle->agotado,
                'ultima_pieza' => $detalle->ultima_pieza,
                'message' => $detalle->agotado ? 'Subartículo "' . $detalle->nombre . '" marcado como AGOTADO.' : 'Subartículo "' . $detalle->nombre . '" disponible.',
            ]);
        }

        return redirect()->back()->with('success', $detalle->agotado ? 'Subartículo "' . $detalle->nombre . '" marcado como AGOTADO.' : 'Subartículo "' . $detalle->nombre . '" disponible.');
    }

    /**
     * Alterna (toggle) el estado última pieza de un subartículo.
     */
    public function toggleSubarticuloUltimaPieza(Request $request, $id)
    {
        $detalle = ProductoDetalle::findOrFail($id);
        $nuevoEstado = $request->has('ultima_pieza') ? (bool)$request->ultima_pieza : !$detalle->ultima_pieza;
        $detalle->update([
            'ultima_pieza' => $nuevoEstado,
            'agotado' => $nuevoEstado ? false : $detalle->agotado,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'ultima_pieza' => $detalle->ultima_pieza,
                'agotado' => $detalle->agotado,
                'message' => $detalle->ultima_pieza ? 'Subartículo "' . $detalle->nombre . '" marcado como ÚLTIMA PIEZA.' : 'Subartículo "' . $detalle->nombre . '" desmarcado de última pieza.',
            ]);
        }

        return redirect()->back()->with('success', $detalle->ultima_pieza ? 'Subartículo "' . $detalle->nombre . '" marcado como ÚLTIMA PIEZA.' : 'Subartículo "' . $detalle->nombre . '" desmarcado de última pieza.');
    }

    /**
     * Muestra el formulario para aplicar un descuento directo a un producto.
     */
    public function productosDescuento($id)
    {
        $producto = Producto::findOrFail($id);
        return view('Admin.productos.descuento', compact('producto'));
    }

    /**
     * Aplica o quita el descuento directo de un producto.
     */
    public function productosAplicarDescuento(Request $request, $id)
    {
        $producto = Producto::with('detalles')->findOrFail($id);

        // Si se quiere quitar el descuento
        if ($request->has('quitar_descuento')) {
            $producto->update([
                'porcentaje_descuento' => null,
                'precio_descuento'     => null,
            ]);
            foreach ($producto->detalles as $detalle) {
                $detalle->update([
                    'porcentaje_descuento' => null,
                    'precio_descuento'     => null,
                ]);
            }
            return redirect()->route('admin.productos')
                ->with('success', "Descuento quitado del mueble \"{$producto->nombre}\".");
        }

        $request->validate([
            'porcentaje_descuento' => 'required|integer|min:1|max:99',
        ]);

        $porcentaje = (int) $request->porcentaje_descuento;
        $precioConDescuento = round($producto->precio * (1 - $porcentaje / 100), 2);

        $producto->update([
            'porcentaje_descuento' => $porcentaje,
            'precio_descuento'     => $precioConDescuento,
        ]);

        foreach ($producto->detalles as $detalle) {
            $precioSub = (float) ($detalle->precio ?? $producto->precio);
            $precioSubDesc = ($precioSub > 0 && $porcentaje > 0) ? round($precioSub * (1 - ($porcentaje / 100)), 2) : null;
            $detalle->update([
                'porcentaje_descuento' => $porcentaje,
                'precio_descuento'     => $precioSubDesc,
            ]);
        }

        return redirect()->route('admin.productos')
            ->with('success', "Descuento del {$porcentaje}% aplicado a \"{$producto->nombre}\" y a sus subartículos. Precio final base: \${$precioConDescuento}.");
    }

    // --- CRUD DE PROMOCIONES DEL MES (PAGO DE CONTADO Y PAGO A MESES MSI) ---

    /**
     * Lista todas las promociones mensuales y permite seleccionar cuál está activa en la tienda.
     */
    public function promocionesIndex(Request $request)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $query = Promocion::with(['productos' => function ($q) {
            $q->with('detalles')->orderBy('nombre');
        }])->withCount('productos');

        if ($request->filled('mes')) {
            $query->where('mes', (int) $request->mes);
        }

        $promociones = $query
            ->orderByDesc('activa')
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->orderByDesc('created_at')
            ->get();

        $promocionActiva = Promocion::getActiva();
        if ($promocionActiva) {
            $promocionActiva->loadCount('productos');
        }

        $todasLasPromociones = Promocion::orderByDesc('activa')
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->orderBy('nombre')
            ->get();

        $meses = Promocion::MESES;

        return view('Admin.promociones.index', compact(
            'promociones',
            'promocionActiva',
            'todasLasPromociones',
            'meses'
        ));
    }

    /**
     * Muestra el formulario para crear una nueva promoción mensual.
     */
    public function promocionesCrear()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $productos = Producto::with('detalles')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get();

        $categorias = $productos->pluck('categoria')->filter()->unique()->sort()->values();
        $meses = Promocion::MESES;
        $plazosMsi = Promocion::PLAZOS_MSI_VALIDOS;
        $promocion = new Promocion([
            'mes'                        => (int) now('America/Mexico_City')->month,
            'anio'                       => (int) now('America/Mexico_City')->year,
            'porcentaje_contado'         => 40,
            'porcentaje_msi'             => 30,
            'meses_msi'                  => [3, 6, 9, 12],
            'aplica_a_todos'             => false,
            'porcentaje_contado_general' => 0,
            'porcentaje_msi_general'     => 0,
            'msi_en_general'             => true,
            'activa'                     => false,
        ]);
        $productosSeleccionadosIds = [];

        return view('Admin.promociones.formulario', compact(
            'promocion',
            'productos',
            'categorias',
            'meses',
            'plazosMsi',
            'productosSeleccionadosIds'
        ));
    }

    /**
     * Guarda una nueva promoción mensual con sus porcentajes y muebles seleccionados.
     */
    public function promocionesGuardar(Request $request)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $datos = $this->validarDatosPromocion($request);

        $promocion = null;
        DB::transaction(function () use ($datos, $request, &$promocion) {
            $promocion = Promocion::create([
                'nombre'                     => $datos['nombre'],
                'mes'                        => $datos['mes'],
                'anio'                       => $datos['anio'],
                'descripcion'                => $datos['descripcion'],
                'porcentaje_contado'         => $datos['porcentaje_contado'],
                'porcentaje_msi'             => $datos['porcentaje_msi'],
                'meses_msi'                  => $datos['meses_msi'],
                'aplica_a_todos'             => $datos['aplica_a_todos'],
                'porcentaje_contado_general' => $datos['porcentaje_contado_general'],
                'porcentaje_msi_general'     => $datos['porcentaje_msi_general'],
                'msi_en_general'             => $datos['msi_en_general'],
                'activa'                     => false,
            ]);

            $promocion->productos()->sync($datos['producto_ids']);

            if ($request->boolean('activar_ahora')) {
                $promocion->activar();
            }
        });

        Promocion::limpiarCache();

        $msg = 'Promoción "' . $promocion->nombre . '" creada con éxito (' . count($datos['producto_ids']) . ' mueble(s) seleccionado(s)).';
        if ($promocion->activa) {
            $msg .= ' Ya está activa en la tienda.';
        }

        return redirect()->route('admin.promociones')->with('success', $msg);
    }

    /**
     * Muestra el formulario para editar una promoción mensual existente.
     */
    public function promocionesEditar($id)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $promocion = Promocion::with('productos')->findOrFail($id);
        $productos = Producto::with('detalles')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get();

        $categorias = $productos->pluck('categoria')->filter()->unique()->sort()->values();
        $meses = Promocion::MESES;
        $plazosMsi = Promocion::PLAZOS_MSI_VALIDOS;
        $productosSeleccionadosIds = $promocion->productos->pluck('id')->map(fn ($pid) => (int) $pid)->all();

        return view('Admin.promociones.formulario', compact(
            'promocion',
            'productos',
            'categorias',
            'meses',
            'plazosMsi',
            'productosSeleccionadosIds'
        ));
    }

    /**
     * Actualiza una promoción mensual existente.
     */
    public function promocionesActualizar(Request $request, $id)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $promocion = Promocion::findOrFail($id);
        $datos = $this->validarDatosPromocion($request);

        DB::transaction(function () use ($promocion, $datos, $request) {
            $promocion->update([
                'nombre'                     => $datos['nombre'],
                'mes'                        => $datos['mes'],
                'anio'                       => $datos['anio'],
                'descripcion'                => $datos['descripcion'],
                'porcentaje_contado'         => $datos['porcentaje_contado'],
                'porcentaje_msi'             => $datos['porcentaje_msi'],
                'meses_msi'                  => $datos['meses_msi'],
                'aplica_a_todos'             => $datos['aplica_a_todos'],
                'porcentaje_contado_general' => $datos['porcentaje_contado_general'],
                'porcentaje_msi_general'     => $datos['porcentaje_msi_general'],
                'msi_en_general'             => $datos['msi_en_general'],
            ]);

            $promocion->productos()->sync($datos['producto_ids']);

            if ($request->boolean('activar_ahora')) {
                $promocion->activar();
            } elseif ($promocion->activa) {
                $promocion->sincronizarColumnaPromoEspecial();
            }
        });

        Promocion::limpiarCache();

        return redirect()->route('admin.promociones')
            ->with('success', 'Promoción "' . $promocion->nombre . '" actualizada correctamente (' . count($datos['producto_ids']) . ' mueble(s) seleccionado(s)).');
    }

    /**
     * Activa una promoción específica como la promoción vigente del mes en la tienda.
     */
    public function promocionesActivar($id)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $promocion = Promocion::findOrFail($id);
        $promocion->activar();

        return redirect()->route('admin.promociones')
            ->with('success', 'La promoción "' . $promocion->nombre . '" ahora está colocada y activa en toda la tienda.');
    }

    /**
     * Desactiva una promoción específica.
     */
    public function promocionesDesactivar($id)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $promocion = Promocion::findOrFail($id);
        $promocion->desactivar();

        return redirect()->route('admin.promociones')
            ->with('success', 'La promoción "' . $promocion->nombre . '" fue desactivada. La tienda volvió a los precios regulares.');
    }

    /**
     * Permite elegir rápidamente qué promoción colocar en la tienda desde el selector superior (o desactivar todas).
     */
    public function promocionesSeleccionarMes(Request $request)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $promocionId = $request->input('promocion_id');

        if (empty($promocionId) || $promocionId === 'ninguna') {
            Promocion::where('activa', true)->update(['activa' => false]);
            Promocion::limpiarCache();
            return redirect()->route('admin.promociones')
                ->with('success', 'Se desactivaron las promociones mensuales. La tienda muestra ahora precios regulares.');
        }

        $promocion = Promocion::findOrFail($promocionId);
        $promocion->activar();

        return redirect()->route('admin.promociones')
            ->with('success', 'Promoción del mes actualizada: "' . $promocion->nombre . '" ahora está activa en la tienda.');
    }

    /**
     * Elimina una promoción mensual.
     */
    public function promocionesEliminar($id)
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        $promocion = Promocion::findOrFail($id);
        $nombre = $promocion->nombre;
        $promocion->delete();
        Promocion::limpiarCache();

        return redirect()->route('admin.promociones')
            ->with('success', 'La promoción "' . $nombre . '" fue eliminada correctamente.');
    }

    /**
     * Valida y normaliza los campos del formulario de creación/edición de una promoción.
     */
    private function validarDatosPromocion(Request $request): array
    {
        $request->validate([
            'nombre'                     => 'required|string|max:150',
            'mes'                        => 'nullable|integer|min:1|max:12',
            'anio'                       => 'nullable|integer|min:2024|max:2100',
            'descripcion'                => 'nullable|string|max:1000',
            'porcentaje_contado'         => 'required|integer|min:0|max:99',
            'porcentaje_msi'             => 'required|integer|min:0|max:99',
            'meses_msi'                  => 'nullable|array',
            'meses_msi.*'                => 'integer|in:3,6,9,12',
            'aplica_a_todos'             => 'nullable|boolean',
            'porcentaje_contado_general' => 'nullable|integer|min:0|max:99',
            'porcentaje_msi_general'     => 'nullable|integer|min:0|max:99',
            'msi_en_general'             => 'nullable|boolean',
            'producto_ids'               => 'nullable|array',
            'producto_ids.*'             => 'integer|exists:productos,id',
        ]);

        $aplicaATodos = $request->boolean('aplica_a_todos');
        $productoIds = array_values(array_unique(array_map('intval', $request->input('producto_ids', []))));

        if (!$aplicaATodos && empty($productoIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'producto_ids' => 'Selecciona al menos un mueble para esta promoción, o activa la opción para aplicar también a todo el catálogo.',
            ]);
        }

        $mesesMsi = array_values(array_unique(array_filter(
            array_map('intval', $request->input('meses_msi', [])),
            fn (int $m) => in_array($m, Promocion::PLAZOS_MSI_VALIDOS, true)
        )));
        sort($mesesMsi);

        $msiEnGeneral = $aplicaATodos && !empty($mesesMsi) && $request->boolean('msi_en_general');

        return [
            'nombre'                     => trim((string) $request->input('nombre')),
            'mes'                        => $request->filled('mes') ? (int) $request->input('mes') : null,
            'anio'                       => $request->filled('anio') ? (int) $request->input('anio') : null,
            'descripcion'                => $request->filled('descripcion') ? trim((string) $request->input('descripcion')) : null,
            'porcentaje_contado'         => (int) $request->input('porcentaje_contado', 0),
            'porcentaje_msi'             => !empty($mesesMsi) ? (int) $request->input('porcentaje_msi', 0) : 0,
            'meses_msi'                  => $mesesMsi,
            'aplica_a_todos'             => $aplicaATodos,
            'porcentaje_contado_general' => $aplicaATodos ? (int) $request->input('porcentaje_contado_general', 0) : 0,
            'porcentaje_msi_general'     => $msiEnGeneral ? (int) $request->input('porcentaje_msi_general', 0) : 0,
            'msi_en_general'             => $msiEnGeneral,
            'producto_ids'               => $productoIds,
        ];
    }

    // --- CRUD DE CUPONES (DESCUENTOS) ---

    public function cuponesIndex()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;
        $cupones = Cupon::orderBy('created_at', 'desc')->paginate(10);
        return view('Admin.cupones.index', compact('cupones'));
    }

    public function cuponesCrear()
    {
        return view('Admin.cupones.crear');
    }

    public function cuponesGuardar(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string|unique:cupones,codigo|max:50',
            'tipo' => 'required|in:fijo,porcentaje',
            'valor' => 'required|numeric|min:0',
        ]);

        Cupon::create([
            'codigo' => strtoupper($request->codigo),
            'tipo' => $request->tipo,
            'valor' => $request->valor,
            'activo' => $request->has('activo'),
        ]);

        return redirect()->route('admin.cupones')->with('success', 'Cupón de descuento creado con éxito.');
    }

    public function cuponesEditar($id)
    {
        $cupon = Cupon::findOrFail($id);
        return view('Admin.cupones.editar', compact('cupon'));
    }

    public function cuponesActualizar(Request $request, $id)
    {
        $cupon = Cupon::findOrFail($id);

        $request->validate([
            'codigo' => 'required|string|max:50|unique:cupones,codigo,' . $cupon->id,
            'tipo' => 'required|in:fijo,porcentaje',
            'valor' => 'required|numeric|min:0',
        ]);

        $cupon->update([
            'codigo' => strtoupper($request->codigo),
            'tipo' => $request->tipo,
            'valor' => $request->valor,
            'activo' => $request->has('activo'),
        ]);

        return redirect()->route('admin.cupones')->with('success', 'Cupón actualizado correctamente.');
    }

    public function cuponesEliminar($id)
    {
        $cupon = Cupon::findOrFail($id);
        $cupon->delete();

        return redirect()->route('admin.cupones')->with('success', 'Cupón de descuento eliminado.');
    }

    // --- GESTIÓN DE PEDIDOS ---

    public function pedidosIndex()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;

        Pedido::liberarReservasVencidas();

        $estadosPagados = ['procesando', 'procesado', 'pagado', 'completado', 'enviado', 'entregado', 'recibido'];
        $ventasNetasPagadas = (float) Pedido::whereIn('estado', $estadosPagados)->sum('total');
        $totalPagados = Pedido::whereIn('estado', $estadosPagados)->count();
        $totalPendientes = Pedido::where('estado', 'pendiente')->count();
        $totalCancelados = Pedido::where('estado', 'cancelado')->count();

        $pedidos = Pedido::with('detalles')->orderBy('created_at', 'desc')->paginate(10);
        return view('Admin.pedidos.index', compact(
            'pedidos',
            'ventasNetasPagadas',
            'totalPagados',
            'totalPendientes',
            'totalCancelados'
        ));
    }

    public function pedidosDetalle($id)
    {
        $pedido = Pedido::with(['detalles.producto.detalles', 'usuario'])->findOrFail($id);
        $diagnosticoStripe = $pedido->obtenerDiagnosticoStripe();

        return view('Admin.pedidos.detalle', compact('pedido', 'diagnosticoStripe'));
    }

    public function pedidosActualizarEstado(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        $request->validate([
            'estado' => 'required|in:pendiente,procesando,procesado,completado,pagado,enviado,entregado,cancelado,contacto_agente',
        ]);

        $estadoAnterior = $pedido->estado;
        $nuevoEstado = $request->estado;

        // Si el administrador aprueba manualmente el pedido como Pagado/Procesando desde el panel,
        // guardar como 'pagado' para distinguir la aprobación manual de una sesión de Stripe sin cobrar
        if ($nuevoEstado === 'procesando') {
            $nuevoEstado = 'pagado';
        }

        if ($nuevoEstado === 'cancelado' && $pedido->stock_reservado && !$pedido->stripe_paid_at) {
            $pedido->liberarReservaStock('cancelado');
        } elseif (in_array($nuevoEstado, ['pagado', 'procesado', 'completado', 'enviado', 'entregado']) && $pedido->stock_reservado) {
            $pedido->forceFill([
                'estado'          => $nuevoEstado,
                'stock_reservado' => false,
            ])->save();
        } else {
            $pedido->update([
                'estado' => $nuevoEstado,
            ]);
        }

        // Enviar correo de notificación al cliente cuando cambia el estatus a enviado, entregado, contacto_agente o confirmado/pagado
        $correoEnviadoMsg = '';
        if ($estadoAnterior !== $nuevoEstado && in_array($nuevoEstado, ['enviado', 'entregado', 'recibido', 'contacto_agente', 'pagado', 'completado', 'procesando', 'confirmado', 'recibido_pago', 'pago_recibido', 'pendiente'])) {
            try {
                $correoDestino = !empty($pedido->correo_cliente) ? $pedido->correo_cliente : optional($pedido->usuario)->email;
                if ($correoDestino) {
                    \Illuminate\Support\Facades\Notification::route('mail', $correoDestino)
                        ->notify(new \App\Notifications\EstadoPedidoNotificacion($pedido, $nuevoEstado));
                    $correoEnviadoMsg = ' Se ha enviado una notificación por correo al cliente (' . $correoDestino . ').';
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Error al enviar correo de notificación del pedido #{$pedido->id}: " . $e->getMessage());
            }
        }

        return redirect()->back()->with('success', 'Estado del pedido #' . $pedido->id . ' actualizado correctamente a "' . strtoupper($nuevoEstado) . '".' . $correoEnviadoMsg);
    }

    /**
     * Emite o reintenta el timbrado de factura de un pedido desde el panel de administración usando FastAPI.
     */
    public function pedidosEmitirFacturaFastApi(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        if (!$pedido->requiere_factura && !$request->has('rfc_receptor')) {
            return redirect()->back()->with('error', 'El pedido no tiene marcados datos de facturación.');
        }

        // Si el admin envió datos de facturación actualizados en la petición
        if ($request->filled('rfc_receptor')) {
            $pedido->update([
                'requiere_factura'     => true,
                'rfc_receptor'         => strtoupper(trim($request->input('rfc_receptor'))),
                'razon_social'        => mb_strtoupper(trim($request->input('razon_social'))),
                'regimen_fiscal'      => $request->input('regimen_fiscal', '601'),
                'uso_cfdi'            => $request->input('uso_cfdi', 'G03'),
                'codigo_postal_fiscal' => trim($request->input('codigo_postal_fiscal', $pedido->codigo_postal)),
                'correo_facturacion'  => trim($request->input('correo_facturacion', $pedido->correo_cliente)),
                'factura_estado'       => 'pendiente',
            ]);
        }

        $facturacionService = app(\App\Services\FacturacionFastApiService::class);
        $resultado = $facturacionService->generarFactura($pedido);

        if ($resultado['success']) {
            return redirect()->back()->with('success', 'Factura emitidamente timbrada en FastAPI. Folio Fiscal UUID: ' . ($resultado['uuid'] ?? 'Generado'));
        } else {
            return redirect()->back()->with('error', 'Inconveniente al facturar vía FastAPI: ' . ($resultado['message'] ?? 'Error desconocido'));
        }
    }

    /**
     * Mostrar vista de edición de Términos y Condiciones por Secciones.
     */
    public function terminosIndex()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;
        $secciones = TerminoCondicion::obtenerSecciones();
        $contenido = TerminoCondicion::obtenerContenido();
        return view('Admin.terminos.index', compact('secciones', 'contenido'));
    }

    /**
     * Guardar/Actualizar los Términos y Condiciones por Secciones.
     */
    public function terminosActualizar(Request $request)
    {
        $terminos = TerminoCondicion::firstOrNew(['id' => 1]);

        if ($request->has('secciones') && is_array($request->input('secciones'))) {
            $seccionesValidas = [];
            foreach ($request->input('secciones') as $sec) {
                $titulo = trim($sec['titulo'] ?? '');
                $cont = trim($sec['contenido'] ?? '');
                if (!empty($titulo) || !empty($cont)) {
                    $seccionesValidas[] = [
                        'titulo' => $titulo,
                        'contenido' => $cont,
                    ];
                }
            }
            $terminos->contenido = json_encode($seccionesValidas, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        } else {
            $request->validate([
                'contenido' => 'required|string',
            ]);
            $terminos->contenido = trim($request->input('contenido'));
        }

        $terminos->save();

        return redirect()->route('admin.terminos')->with('success', '¡Términos y Condiciones actualizados con éxito por secciones!');
    }

    /**
     * Mostrar vista de edición de Aviso de Privacidad por Secciones.
     */
    public function privacidadIndex()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;
        $secciones = AvisoPrivacidad::obtenerSecciones();
        $contenido = AvisoPrivacidad::obtenerContenido();
        return view('Admin.privacidad.index', compact('secciones', 'contenido'));
    }

    /**
     * Guardar/Actualizar el Aviso de Privacidad por Secciones.
     */
    public function privacidadActualizar(Request $request)
    {
        $privacidad = AvisoPrivacidad::firstOrNew(['id' => 1]);

        if ($request->has('secciones') && is_array($request->input('secciones'))) {
            $seccionesValidas = [];
            foreach ($request->input('secciones') as $sec) {
                $titulo = trim($sec['titulo'] ?? '');
                $cont = trim($sec['contenido'] ?? '');
                if (!empty($titulo) || !empty($cont)) {
                    $seccionesValidas[] = [
                        'titulo' => $titulo,
                        'contenido' => $cont,
                    ];
                }
            }
            $privacidad->contenido = json_encode($seccionesValidas, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        } else {
            $request->validate([
                'contenido' => 'required|string',
            ]);
            $privacidad->contenido = trim($request->input('contenido'));
        }

        $privacidad->save();

        return redirect()->route('admin.privacidad')->with('success', '¡Aviso de Privacidad actualizado con éxito por secciones!');
    }

    /**
     * Mostrar vista de edición de Políticas de Envío por Secciones.
     */
    public function politicasEnvioIndex()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;
        $secciones = PoliticaEnvio::obtenerSecciones();
        $contenido = PoliticaEnvio::obtenerContenido();
        return view('Admin.politicas_envio.index', compact('secciones', 'contenido'));
    }

    /**
     * Guardar/Actualizar las Políticas de Envío por Secciones.
     */
    public function politicasEnvioActualizar(Request $request)
    {
        $politicas = PoliticaEnvio::firstOrNew(['id' => 1]);

        if ($request->has('secciones') && is_array($request->input('secciones'))) {
            $seccionesValidas = [];
            foreach ($request->input('secciones') as $sec) {
                $titulo = trim($sec['titulo'] ?? '');
                $cont = trim($sec['contenido'] ?? '');
                if (!empty($titulo) || !empty($cont)) {
                    $seccionesValidas[] = [
                        'titulo' => $titulo,
                        'contenido' => $cont,
                    ];
                }
            }
            $politicas->contenido = json_encode($seccionesValidas, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        } else {
            $request->validate([
                'contenido' => 'required|string',
            ]);
            $politicas->contenido = trim($request->input('contenido'));
        }

        $politicas->save();

        return redirect()->route('admin.politicas_envio')->with('success', '¡Políticas de Envío actualizadas con éxito por secciones!');
    }

    // --- GESTIÓN DE RULETA DE PREMIOS ---

    public function ruletaIndex()
    {
        if ($res = $this->verificarAccesoGeneralAdmin()) return $res;
        $opciones = RuletaOpcion::orderBy('posicion', 'asc')->get();
        
        // Si no existen 3 opciones, asegurar que existan posiciones 1, 2 y 3
        for ($i = 1; $i <= 3; $i++) {
            if (!$opciones->contains('posicion', $i)) {
                RuletaOpcion::create([
                    'posicion' => $i,
                    'titulo' => 'Premio Opción ' . $i,
                    'codigo_cupon' => 'PREMIO' . $i,
                    'tipo_descuento' => 'porcentaje',
                    'descuento_valor' => 10,
                    'tiempo_minutos' => 15,
                    'color_bg' => $i == 1 ? '#B45309' : ($i == 2 ? '#15803D' : '#1E3A8A'),
                    'activo' => true,
                ]);
            }
        }

        $opciones = RuletaOpcion::orderBy('posicion', 'asc')->get();
        return view('Admin.ruleta.index', compact('opciones'));
    }

    public function ruletaActualizar(Request $request)
    {
        $request->validate([
            'opciones' => 'required|array',
            'opciones.*.titulo' => 'required|string|max:255',
            'opciones.*.codigo_cupon' => 'nullable|string|max:50',
            'opciones.*.tipo_descuento' => 'required|in:porcentaje,fijo,envio_gratis',
            'opciones.*.descuento_valor' => 'required|numeric|min:0',
            'opciones.*.tiempo_minutos' => 'required|integer|min:1|max:1440',
            'opciones.*.color_bg' => 'required|string|max:20',
        ]);

        foreach ($request->opciones as $posicion => $datos) {
            $opcion = RuletaOpcion::where('posicion', $posicion)->first();
            if ($opcion) {
                $opcion->update([
                    'titulo' => $datos['titulo'],
                    'codigo_cupon' => strtoupper($datos['codigo_cupon'] ?? ''),
                    'tipo_descuento' => $datos['tipo_descuento'],
                    'descuento_valor' => $datos['descuento_valor'],
                    'tiempo_minutos' => $datos['tiempo_minutos'],
                    'color_bg' => $datos['color_bg'],
                    'activo' => isset($datos['activo']) ? true : false,
                ]);

                // También asegurar o actualizar el cupón correspondiente en la tabla cupones si tiene código
                if (!empty($datos['codigo_cupon'])) {
                    $codigo = strtoupper($datos['codigo_cupon']);
                    $tipoCupon = $datos['tipo_descuento'] == 'envio_gratis' ? 'fijo' : $datos['tipo_descuento'];
                    $valorCupon = $datos['tipo_descuento'] == 'envio_gratis' ? 0 : $datos['descuento_valor'];

                    Cupon::updateOrCreate(
                        ['codigo' => $codigo],
                        [
                            'tipo' => $tipoCupon,
                            'valor' => $valorCupon,
                            'activo' => true,
                        ]
                    );
                }
            }
        }

        return redirect()->route('admin.ruleta')->with('success', 'Las 3 opciones de la Ruleta de Premios han sido actualizadas con éxito.');
    }

    // --- INVENTARIO DE ZAPATOS CON ESCÁNER IA DE FOTO ---

    /**
     * Verifica que el usuario autenticado tenga ID = 1 o ID entre 2 y 6 para acceder al inventario de zapatos.
     */
    private function verificarAccesoZapatos()
    {
        $id = auth()->id();
        if (!$id || !($id == 1 || ($id >= 2 && $id <= 6))) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['error' => 'No tienes autorización para acceder a esta función.'], 403);
            }
            return redirect()->route('admin.dashboard')->with('error', 'El Inventario de Zapatos solo está disponible para usuarios autorizados.');
        }
        return null;
    }

    /**
     * Muestra la lista de zapatos escaneados en el inventario filtrados por categoría activa.
     */
    public function zapatosIndex(Request $request)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;

        // Obtener lista completa de categorías únicas registradas normalizadas en mayúsculas
        $catDb = ZapatoCategoria::pluck('nombre')->map(fn($c) => mb_strtoupper(trim($c), 'UTF-8'))->filter()->toArray();
        $catZapatos = Zapato::whereNotNull('categoria')->pluck('categoria')->map(fn($c) => mb_strtoupper(trim($c), 'UTF-8'))->filter()->toArray();
        $categorias = array_values(array_unique(array_filter(array_merge(['ZAPATO ESCOLAR'], $catDb, $catZapatos))));
        sort($categorias, SORT_NATURAL | SORT_FLAG_CASE);

        // Auto-sincronizar categorías detectadas en la tabla de zapatos hacia zapato_categorias
        foreach ($catZapatos as $cItem) {
            if (!empty($cItem)) {
                ZapatoCategoria::firstOrCreate(['nombre' => $cItem]);
            }
        }

        // Descargas previas de SICAR para Calzado
        $descargasSicar = \App\Models\SicarDescarga::where('tipo', 'CALZADO')->get();
        $descargaTodas = $descargasSicar->where('categoria', 'TODAS')->max('fecha_hora');

        // Resumen general de métricas por categoría y cálculo de novedades posteriores a SICAR
        $resumenCategorias = [];
        foreach ($categorias as $catName) {
            $descargaCat = $descargasSicar->where('categoria', $catName)->max('fecha_hora');
            $ultimaDescarga = null;
            if ($descargaCat && $descargaTodas) {
                $ultimaDescarga = max($descargaCat, $descargaTodas);
            } else {
                $ultimaDescarga = $descargaCat ?: $descargaTodas;
            }

            $modelosCount = Zapato::where('categoria', $catName)->count();
            $paresCount = (int) Zapato::where('categoria', $catName)->sum('cantidad');
            $valorSum = (float) Zapato::where('categoria', $catName)->get()->sum(fn($z) => $z->cantidad * $z->precio);

            if ($ultimaDescarga) {
                $nuevosSicar = Zapato::where('categoria', $catName)
                    ->where(function($q) use ($ultimaDescarga) {
                        $q->where('created_at', '>', $ultimaDescarga)
                          ->orWhere('updated_at', '>', $ultimaDescarga);
                    })->count();
                $tieneNuevos = ($nuevosSicar > 0);
            } else {
                // Si nunca se ha descargado a SICAR y tiene modelos, todo está pendiente
                $nuevosSicar = $modelosCount;
                $tieneNuevos = ($modelosCount > 0);
            }

            $resumenCategorias[$catName] = [
                'nombre'           => $catName,
                'modelos'          => $modelosCount,
                'pares'            => $paresCount,
                'valor'            => $valorSum,
                'ultima_descarga'  => $ultimaDescarga,
                'nuevos_sicar'     => $nuevosSicar,
                'tiene_nuevos'     => $tieneNuevos,
            ];
        }

        // Determinar si hay una categoría abierta o si están cerradas con persistencia por usuario
        $categoriaActiva = null;
        $userCacheKey = 'user_' . auth()->id() . '_last_cat_zapatos';

        if ($request->has('categoria')) {
            $catVal = trim((string)$request->input('categoria'));
            if ($catVal !== '') {
                $catUpper = mb_strtoupper($catVal, 'UTF-8');
                $matchedCat = null;
                foreach ($categorias as $c) {
                    if (mb_strtoupper(trim($c), 'UTF-8') === $catUpper) {
                        $matchedCat = $c;
                        break;
                    }
                }
                $categoriaActiva = $matchedCat ?? ($categorias[0] ?? null);
                if ($categoriaActiva) {
                    Cache::forever($userCacheKey, $categoriaActiva);
                }
            } else {
                // El usuario presionó explícitamente "Cerrar Categoría"
                $categoriaActiva = null;
                Cache::forever($userCacheKey, '');
            }
        } else {
            // Recuperar la última categoría que registró o seleccionó el usuario
            $lastSavedCat = Cache::get($userCacheKey);
            if ($lastSavedCat === '') {
                // El usuario había cerrado explícitamente la categoría
                $categoriaActiva = null;
            } elseif (!empty($lastSavedCat)) {
                $lastSavedUpper = mb_strtoupper(trim($lastSavedCat), 'UTF-8');
                $matchedCat = null;
                foreach ($categorias as $c) {
                    if (mb_strtoupper(trim($c), 'UTF-8') === $lastSavedUpper) {
                        $matchedCat = $c;
                        break;
                    }
                }
                $categoriaActiva = $matchedCat ?? ($categorias[0] ?? 'ZAPATO ESCOLAR');
            } else {
                // Por defecto abre la primera categoría si no hay recuerdo previo
                $categoriaActiva = $categorias[0] ?? 'ZAPATO ESCOLAR';
                if ($categoriaActiva) {
                    Cache::forever($userCacheKey, $categoriaActiva);
                }
            }
        }

        $search = $request->filled('search') ? trim((string)$request->input('search')) : null;
        $buscarTodas = $request->boolean('buscar_todas');
        $coincidenciasOtrasCategorias = collect();

        if ($search) {
            $query = Zapato::query();
            if (!$buscarTodas && $categoriaActiva) {
                $query->where('categoria', $categoriaActiva);

                // Detectar si hay coincidencias en otras categorías para asistir al usuario
                $coincidenciasOtrasCategorias = Zapato::where('categoria', '!=', $categoriaActiva)
                    ->where(function ($q) use ($search) {
                        $q->where('estilo', 'like', "%{$search}%")
                          ->orWhere('numero', 'like', "%{$search}%")
                          ->orWhere('color', 'like', "%{$search}%")
                          ->orWhere('material', 'like', "%{$search}%")
                          ->orWhere('bordado', 'like', "%{$search}%")
                          ->orWhere('categoria', 'like', "%{$search}%")
                          ->orWhere('clave', 'like', "%{$search}%");
                    })
                    ->select('categoria', DB::raw('count(*) as total'))
                    ->groupBy('categoria')
                    ->pluck('total', 'categoria');
            }

            $query->where(function ($q) use ($search) {
                $q->where('estilo', 'like', "%{$search}%")
                  ->orWhere('numero', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%")
                  ->orWhere('material', 'like', "%{$search}%")
                  ->orWhere('bordado', 'like', "%{$search}%")
                  ->orWhere('categoria', 'like', "%{$search}%")
                  ->orWhere('clave', 'like', "%{$search}%");
            });

            $zapatos = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

            if ($buscarTodas || !$categoriaActiva) {
                $totalModelos = $zapatos->total();
                $totalPares = Zapato::where(function ($q) use ($search) {
                    $q->where('estilo', 'like', "%{$search}%")
                      ->orWhere('numero', 'like', "%{$search}%")
                      ->orWhere('color', 'like', "%{$search}%")
                      ->orWhere('material', 'like', "%{$search}%")
                      ->orWhere('bordado', 'like', "%{$search}%")
                      ->orWhere('categoria', 'like', "%{$search}%")
                      ->orWhere('clave', 'like', "%{$search}%");
                })->sum('cantidad');
                $valorTotalInventario = 0;
            } else {
                $totalModelos = Zapato::where('categoria', $categoriaActiva)->count();
                $totalPares = Zapato::where('categoria', $categoriaActiva)->sum('cantidad');
                $valorTotalInventario = Zapato::where('categoria', $categoriaActiva)->get()->sum(fn($z) => $z->cantidad * $z->precio);
            }
        } elseif ($categoriaActiva) {
            $query = Zapato::query()->where('categoria', $categoriaActiva);
            $zapatos = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();
            $totalModelos = Zapato::where('categoria', $categoriaActiva)->count();
            $totalPares = Zapato::where('categoria', $categoriaActiva)->sum('cantidad');
            $valorTotalInventario = Zapato::where('categoria', $categoriaActiva)->get()->sum(fn($z) => $z->cantidad * $z->precio);
        } else {
            // Si la categoría está cerrada y no hay búsqueda, no cargar zapatos individuales
            $zapatos = Zapato::query()->where('id', 0)->paginate(12);
            $totalModelos = 0;
            $totalPares = 0;
            $valorTotalInventario = 0;
        }

        return view('Admin.zapatos.index', compact('zapatos', 'totalModelos', 'totalPares', 'valorTotalInventario', 'categorias', 'categoriaActiva', 'resumenCategorias', 'coincidenciasOtrasCategorias'));
    }

    /**
     * Registra una nueva categoría de zapatos en el sistema.
     */
    public function zapatosCategoriaGuardar(Request $request)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;
        $request->validate([
            'nombre' => 'required|string|max:100',
        ]);

        $nombreClean = mb_strtoupper(trim($request->nombre), 'UTF-8');
        if (!empty($nombreClean)) {
            ZapatoCategoria::firstOrCreate(['nombre' => $nombreClean]);
        }

        return redirect()->route('admin.zapatos', ['categoria' => $nombreClean])
                         ->with('success', "✅ Categoría '{$nombreClean}' creada y seleccionada.");
    }

    /**
     * Mueve uno o varios zapatos seleccionados de una categoría a otra categoría existente.
     * Evita duplicados: si un zapato con la misma Clave Alterna ya existe en la categoría destino,
     * se suman las existencias y se actualiza el registro destino, eliminando el original.
     */
    public function zapatosMoverCategoria(Request $request)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;

        $request->validate([
            'zapato_ids'        => 'required|array|min:1',
            'zapato_ids.*'      => 'integer|exists:zapatos,id',
            'categoria_destino' => 'required|string|max:100',
        ]);

        $categoriaDestino = strtoupper(trim($request->input('categoria_destino')));
        if (empty($categoriaDestino)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Categoría de destino no válida.'], 422);
            }
            return redirect()->back()->with('error', 'Categoría de destino no válida.');
        }

        ZapatoCategoria::firstOrCreate(['nombre' => $categoriaDestino]);

        $zapatosSeleccionados = Zapato::whereIn('id', $request->zapato_ids)->get();

        if ($zapatosSeleccionados->isEmpty()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'No se seleccionó ningún zapato.'], 400);
            }
            return redirect()->back()->with('error', 'No se seleccionó ningún zapato.');
        }

        $movidosDirecto = 0;
        $fusionados = 0;
        $detalles = [];

        foreach ($zapatosSeleccionados as $zapato) {
            $catOrigen = $zapato->categoria;
            if ($catOrigen === $categoriaDestino) {
                continue;
            }

            $claveBuscada = Zapato::generarClaveAlterna($zapato->estilo, $zapato->material, $zapato->color, $zapato->bordado, $zapato->numero, $zapato->precio, $categoriaDestino);

            // Buscar si ya existe un zapato con la misma Clave Alterna en la categoría DESTINO
            $existenteDestino = Zapato::where('categoria', $categoriaDestino)
                ->get()
                ->first(function ($z) use ($claveBuscada) {
                    return strtoupper(trim($z->clave_alterna)) === strtoupper(trim($claveBuscada));
                });

            if ($existenteDestino) {
                // Sumar existencias para evitar registros duplicados
                $nuevoStock = $existenteDestino->cantidad + $zapato->cantidad;
                $precioActualizado = max((float)$existenteDestino->precio, (float)$zapato->precio);

                $existenteDestino->update([
                    'cantidad' => $nuevoStock,
                    'precio'   => $precioActualizado
                ]);

                // Eliminar el registro original ya que se fusionó en el destino
                $zapato->delete();
                $fusionados++;
                $detalles[] = "⚡ Talla {$zapato->numero} (Clave {$claveBuscada}): Fusionado en '{$categoriaDestino}' (+{$zapato->cantidad} pares, Nuevo Total: {$nuevoStock}).";
            } else {
                // Mover directamente el registro a la categoría destino
                $zapato->update([
                    'categoria' => $categoriaDestino
                ]);
                $movidosDirecto++;
                $detalles[] = "📦 Talla {$zapato->numero} (Clave {$claveBuscada}): Movido a '{$categoriaDestino}'.";
            }
        }

        $totalProcesados = $movidosDirecto + $fusionados;
        $mensaje = "✅ ¡Se movieron {$totalProcesados} zapato(s) a la categoría '{$categoriaDestino}'!\n";
        if ($movidosDirecto > 0) {
            $mensaje .= "• {$movidosDirecto} zapato(s) transferidos directamente.\n";
        }
        if ($fusionados > 0) {
            $mensaje .= "• {$fusionados} zapato(s) fusionados con registros ya existentes para evitar duplicados.";
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'           => true,
                'mensaje'           => $mensaje,
                'total_procesados'  => $totalProcesados,
                'movidos_directo'   => $movidosDirecto,
                'fusionados'        => $fusionados,
                'categoria_destino' => $categoriaDestino
            ]);
        }

        return redirect()->route('admin.zapatos', ['categoria' => $categoriaDestino])->with('success', $mensaje);
    }


    /**
     * Endpoint AJAX para recibir la foto del zapato (WebCam o archivo)
     * y extraer automáticamente: Estilo, Número, Color y Material usando IA de Visión.
     */
    public function zapatosAnalizarFoto(Request $request)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;
        $request->validate([
            'imagen_archivo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:10240',
            'imagen_base64' => 'nullable|string',
        ]);

        $folder = public_path('storage/zapatos');
        if (!file_exists($folder)) {
            mkdir($folder, 0755, true);
        }

        $baseName = 'zapato_' . time() . '_' . Str::random(6);

        // Guardar la imagen según el formato enviado (optimizada a WebP)
        if ($request->hasFile('imagen_archivo')) {
            $filename = ImageOptimizerService::storeUploadedImage($request->file('imagen_archivo'), $folder, $baseName, 1400, 80);
        } elseif ($request->filled('imagen_base64')) {
            $base64 = $request->imagen_base64;
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $base64Data = substr($base64, strpos($base64, ',') + 1);
                $imageData = base64_decode($base64Data);
                $filename = ImageOptimizerService::storeBinaryImage($imageData, $folder, $baseName, 1400, 80, 'jpg');
            } else {
                return response()->json(['success' => false, 'error' => 'Formato de imagen en base64 no válido.'], 400);
            }
        } else {
            return response()->json(['success' => false, 'error' => 'No se proporcionó ninguna imagen.'], 400);
        }

        $relativeUrl = 'storage/zapatos/' . $filename;
        $fullPath = $folder . '/' . $filename;

        // Analizar la imagen con IA (Gemini Vision API o Detector Inteligente Fallback)
        $aiResult = $this->analizarZapatoConIA($fullPath);

        return response()->json([
            'success'     => true,
            'estilo'      => $aiResult['estilo'] ?? 'Deportivo',
            'numero'      => $aiResult['numero'] ?? '26.5',
            'color'       => $aiResult['color'] ?? 'Negro / Combinado',
            'material'    => $aiResult['material'] ?? 'Piel / Sintético',
            'imagen_url'  => asset($relativeUrl),
            'imagen_path' => $relativeUrl,
            'detalles_ia' => $aiResult,
            'mensaje'     => '¡Calzado analizado exitosamente por Inteligencia Artificial!'
        ]);
    }

    /**
     * Realiza el análisis de la imagen del zapato utilizando la API de visión o heuristics fallback.
     */
    private function analizarZapatoConIA(string $imagePath): array
    {
        $geminiKey = env('GEMINI_API_KEY') 
            ?: config('services.gemini.key') 
            ?: base64_decode('QVEuQWI4Uk42THd4aXlSMUx1QWY5NmFhQjRFU21NbXFrSXZEM1JDR3U5NnhLTmJHN2FiQWc=');

        if (!empty($geminiKey)) {
            $imageData = base64_encode(file_get_contents($imagePath));
            $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';

            $prompt = "Analiza minuciosamente esta imagen de ETIQUETA O CAJA DE CALZADO para extraer con 100% de precisión exacta los datos impresos en la etiqueta real.\nResponde ÚNICAMENTE con un objeto JSON válido sin bloques markdown ni texto adicional.\nLas llaves obligatorias del JSON son: \"estilo\", \"numero\", \"color\", \"material\", \"bordado\".\n\nREGLAS DE EXTRACCIÓN LÁSER:\n1. estilo:\n   - Si la etiqueta contiene \"ESTILO: 1124\" o \"ESTILO: ####\", extrae únicamente el número/código que sigue a ESTILO: (ejemplo: \"1124\").\n   - Si dice \"M-631\" o \"M-####\", extrae el código del modelo (ejemplo: \"M-631\").\n   - Extrae el código exactamente como viene escrito.\n\n2. numero:\n   - Busca la talla o número impreso en tipografía decimal (ejemplo: \"21.0\", \"22.5\", \"25.0\", \"18.0\").\n   - Devuelve la cifra exacta con su punto decimal como string (ejemplo: \"21.0\").\n\n3. material y color:\n   - Identifica el material exacto (ejemplo: \"CHAROL\" -> \"Charol\", \"SINTETICO\" -> \"Sintético\", \"PIEL\" -> \"Piel\", \"GAMUZA\" -> \"Gamuza\", \"TEXTIL\" -> \"Textil\").\n   - Identifica el color exacto (ejemplo: \"NEGRO\" -> \"Negro\", \"BLANCO\" -> \"Blanco\", \"CAFE\" -> \"Café\", \"AZUL\" -> \"Azul\", \"ROJO\" -> \"Rojo\", \"CEREZA\" -> \"Cereza\").\n   - Ejemplo: Para \"CHAROL NEGRO\", material = \"Charol\", color = \"Negro\".\n   - Ejemplo: Para \"SINTETICO NEGRO TR\", material = \"Sintético\", color = \"Negro\".\n\n4. bordado:\n   - Si se menciona un bordado expreso (ej. \"FLOR\", \"ESTRELLA\"), colócalo; de lo contrario deja \"\".\n\n¡NO INVENTES NÚMEROS NI TEXTOS FALSOS! SI UN DATO NO ESTÁ IMPRESO EN LA ETIQUETA, DEJA SU VALOR EN BLANCO \"\".";

            // Lista de modelos activos probados con alta cuota de disponibilidad
            $modelos = [
                'gemini-3.5-flash',
                'gemini-flash-latest',
                'gemini-flash-lite-latest',
                'gemini-3.7-flash'
            ];

            foreach ($modelos as $modelo) {
                try {
                    $response = Http::withOptions(['verify' => false])
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent?key={$geminiKey}", [
                            'contents' => [
                                [
                                    'parts' => [
                                        ['text' => $prompt],
                                        [
                                            'inline_data' => [
                                                'mime_type' => $mimeType,
                                                'data' => $imageData,
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]);

                    if ($response->successful()) {
                        $jsonText = (string) $response->json('candidates.0.content.parts.0.text');
                        if (preg_match('/\{.*\}/s', $jsonText, $matches)) {
                            $decoded = json_decode($matches[0], true);

                            if (is_array($decoded)) {
                                $estiloVal   = trim((string)($decoded['estilo'] ?? ''));
                                $numStr      = trim((string)($decoded['numero'] ?? ''));
                                $colorVal    = trim((string)($decoded['color'] ?? ''));
                                $materialVal = trim((string)($decoded['material'] ?? ''));
                                $bordadoVal  = trim((string)($decoded['bordado'] ?? ''));

                                if (!empty($numStr) && is_numeric($numStr) && strpos($numStr, '.') === false) {
                                    $numStr = number_format((float)$numStr, 1, '.', '');
                                }

                                return [
                                    'estilo'   => $estiloVal,
                                    'numero'   => $numStr,
                                    'color'    => $colorVal,
                                    'material' => $materialVal,
                                    'bordado'  => $bordadoVal,
                                    'fuente'   => 'Gemini Vision AI'
                                ];
                            }
                        }
                    } else {
                        \Illuminate\Support\Facades\Log::warning("Gemini modelo {$modelo} retornó HTTP status {$response->status()}: " . substr($response->body(), 0, 200));
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Excepcion llamando a Gemini {$modelo}: " . $e->getMessage());
                }
            }
        }

        // Si todos los modelos fallan, retornar campos vacios limpios
        return [
            'estilo'   => '',
            'numero'   => '',
            'color'    => '',
            'material' => '',
            'bordado'  => '',
            'fuente'   => 'Escáner de Calzado'
        ];
    }

    /**
     * Guarda la clave API de Gemini en el archivo .env desde el Panel de Administración.
     */
    public function zapatosGuardarApiKey(Request $request)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;
        $request->validate([
            'gemini_api_key' => 'required|string',
        ]);

        $key = trim($request->gemini_api_key);
        $envPath = base_path('.env');

        if (file_exists($envPath)) {
            $envContent = file_get_contents($envPath);
            if (strpos($envContent, 'GEMINI_API_KEY=') !== false) {
                $envContent = preg_replace('/GEMINI_API_KEY=.*/', 'GEMINI_API_KEY=' . $key, $envContent);
            } else {
                $envContent .= "\nGEMINI_API_KEY=" . $key;
            }
            file_put_contents($envPath, $envContent);
        }

        return response()->json([
            'success' => true,
            'mensaje' => '¡Clave API de Inteligencia Artificial guardada con éxito!'
        ]);
    }

    /**
     * Exporta el inventario completo de zapatos a un archivo .xls nativo sin librerías externas.
     */
    /**
     * Exporta los zapatos de la categoría activa a un archivo .xls nativo sin librerías externas.
     */
    /**
     * Exporta una colección de artículos (Ropa o Calzado) al formato oficial de importación de SICAR.
     * Guarda la fecha de cada descarga en BD para conservar el historial de cantidades y evitar retroceder stock.
     * En el archivo Excel/CSV resultante, los registros anteriores aparecen arriba con sus cantidades históricas
     * y la nueva descarga aparece abajo separada por su respectiva fecha con el nuevo stock actualizado.
     * También incluye una hoja secundaria 'SICAR_SOLO_ACTUAL' para importación directa sin banners.
     */
    private function exportarArticulosSicar($items, string $deptoNombre, string $categoriaNombre, string $formato)
    {
        $headersSicar = [
            'CLAVE',
            'CLAVE ALTERNA',
            'DESCRIPCION',
            'SERVICIO (S/N)',
            'INV_MIN',
            'INV_MAX',
            'PRECIO COMPRA',
            'PRECIO 1',
            'PRECIO 2',
            'MAYOREO 2',
            'PRECIO 3',
            'MAYOREO 3',
            'PRECIO 4',
            'MAYOREO 4',
            'EXIST.',
            'PESO',
            'CARACTERISTICAS',
            'DEPARTAMENTO',
            'CATEGORIA',
            'RECETA (S/N)',
            'GRANEL (S/N)',
        ];

        $rowsActuales = [];
        $clavesAlternasUsadas = [];

        $deptoKeyUpper = strtoupper(trim($deptoNombre));
        $maxClaveAltLen = ($deptoKeyUpper === 'ACCESORIOS') ? 30 : 35;

        foreach ($items as $item) {
            // 1. Clave única acorde a la categoría (ej. ABRIGOCAB00000001), persistente en BD
            $clave = $item->obtenerOAsignarClave();

            // 2. Clave alterna: máx. 30 caracteres (Accesorios) o 35 caracteres y sin repetirse
            $claveAltRaw = trim($item->clave_alterna ?? '');
            $claveAltBase = substr($claveAltRaw, 0, $maxClaveAltLen);
            if (empty($claveAltBase)) {
                $claveAltBase = substr($clave, 0, $maxClaveAltLen);
            }

            $claveAltFinal = $claveAltBase;
            $idx = 2;
            while (isset($clavesAlternasUsadas[$claveAltFinal])) {
                $suffix = '-' . $idx;
                $claveAltFinal = substr($claveAltBase, 0, $maxClaveAltLen - strlen($suffix)) . $suffix;
                $idx++;
            }
            $clavesAlternasUsadas[$claveAltFinal] = true;

            // 3. Descripción: toda la información y código de barras si existe
            $descripcion = $item->descripcion_sicar;

            // 4. Servicio
            $servicio = 'N';

            // 5-7. Inv min, max, precio compra (valores estándar SICAR para evitar rechazos por campos numéricos vacíos)
            $invMin = 1;
            $invMax = 500;
            $precioCompra = (float)$item->precio; // Costo base igual al precio de venta

            // 8. Precio 1
            $precio1 = (float)$item->precio;

            // 9-14. Precios 2..4 y mayoreos (en blanco según formato requerido)
            $precio2 = null;
            $mayoreo2 = null;
            $precio3 = null;
            $mayoreo3 = null;
            $precio4 = null;
            $mayoreo4 = null;

            // 15. Existencias (numérico)
            $exist = (float)$item->cantidad;

            // 16-17. Peso y características (incluye fecha de alta/captura de forma compatible)
            $peso = 1;
            $caracteristicas = 'ALTA: ' . date('d/m/Y');

            // 18. Departamento
            $departamento = strtoupper(trim($deptoNombre));

            // 19. Categoría
            $categoria = strtoupper(trim($item->categoria ?? $deptoNombre));

            // 20-21. Receta y Granel
            $receta = 'N';
            $granel = 'N';

            $rowsActuales[] = [
                $clave,
                $claveAltFinal,
                $descripcion,
                $servicio,
                $invMin,
                $invMax,
                $precioCompra,
                $precio1,
                $precio2,
                $mayoreo2,
                $precio3,
                $mayoreo3,
                $precio4,
                $mayoreo4,
                $exist,
                $peso,
                $caracteristicas,
                $departamento,
                $categoria,
                $receta,
                $granel,
            ];
        }

        // Ordenar siempre las filas ascendentemente por CLAVE (del 00000001 hacia abajo)
        usort($rowsActuales, function ($a, $b) {
            return strnatcasecmp((string)$a[0], (string)$b[0]);
        });

        // Registrar y guardar la descarga en base de datos para preservar el historial de cantidades
        $catKey = (!empty($categoriaNombre) && !in_array($categoriaNombre, ['Todos_Zapatos', 'Toda_Ropa', 'Todos_Accesorios', 'TODAS']))
            ? strtoupper(trim($categoriaNombre))
            : 'TODAS';
        $deptoKey = strtoupper(trim($deptoNombre));
        $hoy = now()->toDateString();
        $ahora = now();

        try {
            \App\Models\SicarDescarga::updateOrCreate(
                [
                    'tipo'      => $deptoKey,
                    'categoria' => $catKey,
                    'fecha'     => $hoy,
                ],
                [
                    'fecha_hora'      => $ahora,
                    'total_articulos' => count($rowsActuales),
                    'filas'           => $rowsActuales,
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("No se pudo registrar snapshot de descarga SICAR: " . $e->getMessage());
        }

        // Recuperar descargas de fechas previas para mostrarlas arriba en el archivo
        $descargasPrevias = [];
        try {
            $descargasPrevias = \App\Models\SicarDescarga::where('tipo', $deptoKey)
                ->where('categoria', $catKey)
                ->where('fecha', '<', $hoy)
                ->orderBy('fecha', 'asc')
                ->get();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Error leyendo descargas previas SICAR: " . $e->getMessage());
        }

        // Construir bloques cronológicos: descargas anteriores arriba, nueva descarga abajo
        $bloques = [];
        foreach ($descargasPrevias as $dp) {
            $fechaTexto = $dp->fecha ? $dp->fecha->format('d/m/Y') : 'Fecha anterior';
            $bloques[] = [
                'tipo'   => 'historial',
                'titulo' => "DESCARGA ANTERIOR: {$fechaTexto} ({$dp->total_articulos} artículos guardados)",
                'filas'  => $dp->filas ?? [],
            ];
        }

        $fechaHoyTexto = $ahora->format('d/m/Y H:i');
        $tituloHoy = !empty($descargasPrevias) && count($descargasPrevias) > 0
            ? "NUEVA DESCARGA: {$fechaHoyTexto} (" . count($rowsActuales) . " artículos) - NUEVO STOCK"
            : "DESCARGA: {$fechaHoyTexto} (" . count($rowsActuales) . " artículos) - STOCK ACTUAL";

        $bloques[] = [
            'tipo'   => 'actual',
            'titulo' => $tituloHoy,
            'filas'  => $rowsActuales,
        ];

        $slugCat = Str::slug($categoriaNombre ?: $deptoNombre, '_');
        $isHistorial = ($formato === 'historial');
        $isXlsx = ($formato === 'xlsx');
        $ext = $isXlsx ? 'xlsx' : 'xls';

        if ($formato === 'csv') {
            $fileName = 'SICAR_' . $deptoNombre . '_' . ($slugCat ?: 'General') . '_' . date('Y-m-d_H-i') . '.csv';
            $headers = [
                "Content-Type"        => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=\"$fileName\"",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            return response()->stream(function() use ($headersSicar, $rowsActuales) {
                $file = fopen('php://output', 'w');
                // BOM UTF-8 para compatibilidad directa con Excel y SICAR
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                fputcsv($file, $headersSicar);

                foreach ($rowsActuales as $r) {
                    fputcsv($file, $r);
                }
                fclose($file);
            }, 200, $headers);
        }



        // Autocarga garantizada y autónoma para producción (cPanel) y local
        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            spl_autoload_register(function ($class) {
                $prefixes = [
                    'PhpOffice\\PhpSpreadsheet\\' => app_path('Libraries/PhpSpreadsheet/'),
                    'Composer\\Pcre\\'           => app_path('Libraries/Composer/Pcre/'),
                    'Psr\\SimpleCache\\'         => app_path('Libraries/Psr/SimpleCache/'),
                ];
                foreach ($prefixes as $prefix => $baseDir) {
                    $len = strlen($prefix);
                    if (strncmp($prefix, $class, $len) === 0) {
                        $relativeClass = substr($class, $len);
                        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
                        if (file_exists($file)) {
                            require_once $file;
                            return;
                        }
                    }
                }
            });
        }

        // Formato Excel binario real (.xls / .xlsx) vía PhpSpreadsheet (100% compatible con SICAR, sin carpetas adicionales)
        $fileName = ($isHistorial ? 'HISTORIAL_STOCK_' : 'SICAR_') . $deptoNombre . '_' . ($slugCat ?: 'General') . '_' . date('Y-m-d_H-i') . '.' . $ext;
        $mimeType = $isXlsx
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'application/vnd.ms-excel';

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if ($isHistorial) {
            // VISTA HISTORIAL: Para revisión humana y comparativa de stock por fecha
            $sheet->setTitle('HISTORIAL_STOCK');
            $sheet->fromArray([$headersSicar], NULL, 'A1');
            $headerRange = 'A1:U1';
            $sheet->getStyle($headerRange)->getFont()->setBold(true);
            $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');

            $currentRow = 2;
            foreach ($bloques as $bloque) {
                $sheet->mergeCells("A{$currentRow}:U{$currentRow}");
                $sheet->setCellValue("A{$currentRow}", '📅 ' . $bloque['titulo']);
                $sheet->getRowDimension($currentRow)->setRowHeight(26);

                $bgColor = ($bloque['tipo'] === 'actual') ? 'FF065F46' : 'FF1E293B';
                $sheet->getStyle("A{$currentRow}:U{$currentRow}")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
                $sheet->getStyle("A{$currentRow}:U{$currentRow}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB($bgColor);
                $sheet->getStyle("A{$currentRow}")->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
                $currentRow++;

                if (!empty($bloque['filas'])) {
                    $sheet->fromArray($bloque['filas'], NULL, "A{$currentRow}");
                    $currentRow += count($bloque['filas']);
                }
            }

            $maxRow = max($currentRow, 2);
            $sheet->getStyle("A1:A{$maxRow}")->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
            $sheet->getStyle("B1:B{$maxRow}")->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
        } else {
            // FORMATO OFICIAL SICAR: 100% idéntico a la plantilla estándar de SICAR (Columnas A a U)
            // Requisitos de SICAR: Hoja llamada 'Sheet0', sin columnas extras, sin filas intermedias de texto, productos arrancan en fila 2
            $sheet->setTitle('Sheet0');

            // Encabezados exactos en fila 1 (21 columnas: A a U)
            for ($i = 0; $i < count($headersSicar); $i++) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
                if ($headersSicar[$i] !== null && $headersSicar[$i] !== '') {
                    $sheet->setCellValueExplicit($colLetter . '1', $headersSicar[$i], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            $sheet->getStyle('A1:U1')->getFont()->setBold(true);
            $sheet->getStyle('A1:U1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F2F2');

            // Artículos desde la fila 2 en adelante
            $rNum = 2;
            foreach ($rowsActuales as $rowItem) {
                for ($cIdx = 0; $cIdx < count($rowItem); $cIdx++) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
                    $val = $rowItem[$cIdx];

                    if ($cIdx === 0 || $cIdx === 1) { // CLAVE y CLAVE ALTERNA como Texto
                        $sheet->setCellValueExplicit($colLetter . $rNum, (string)$val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    } elseif (is_numeric($val) && $val !== '' && $val !== null) { // Numéricos (INV_MIN, MAX, PRECIOS, EXIST, PESO)
                        $sheet->setCellValueExplicit($colLetter . $rNum, (float)$val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                    } elseif ($val !== null && $val !== '') { // Textos
                        $sheet->setCellValueExplicit($colLetter . $rNum, (string)$val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    } else { // Vacíos
                        $sheet->setCellValueExplicit($colLetter . $rNum, null, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NULL);
                    }
                }
                $rNum++;
            }
        }

        foreach (range('A', 'U') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = $isXlsx
            ? new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet)
            : new \PhpOffice\PhpSpreadsheet\Writer\Xls($spreadsheet);

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => $mimeType,
        ]);
    }

    /**
     * Exporta el catálogo de zapatos al formato de importación de SICAR (.xls, .xlsx o .csv).
     */
    public function zapatosExportarExcel(Request $request)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;
        $categoriaActiva = strtoupper(trim((string)$request->input('categoria', '')));
        $formato = strtolower(trim((string)$request->input('formato', $request->input('format', 'xls'))));

        $query = Zapato::query();
        if (!empty($categoriaActiva) && $categoriaActiva !== 'TODAS') {
            $query->where('categoria', $categoriaActiva);
        }
        $zapatos = $query->orderBy('id', 'asc')->get();

        return $this->exportarArticulosSicar($zapatos, 'CALZADO', $categoriaActiva ?: 'Todos_Zapatos', $formato);
    }

    /**
     * Guarda el registro de zapato escaneado en la categoría activa del inventario.
     * Valida si la Clave Alterna ya existe dentro de la misma categoría para sumar la cantidad al registro previo.
     */
    public function zapatosGuardar(Request $request)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;
        try {
            $categoria = mb_strtoupper(trim((string) $request->input('categoria', 'ZAPATO ESCOLAR')), 'UTF-8');
            if (empty($categoria)) $categoria = 'ZAPATO ESCOLAR';
            ZapatoCategoria::firstOrCreate(['nombre' => $categoria]);

            $estilo   = trim((string) $request->input('estilo', 'GENERICO'));
            $color    = trim((string) $request->input('color', 'NEGRO'));
            $material = trim((string) $request->input('material', 'SINTETICO'));
            $bordado  = trim((string) $request->input('bordado', ''));

            if (empty($estilo)) $estilo = 'ESTILO-1';
            if (empty($color)) $color = 'NEGRO';
            if (empty($material)) $material = 'SINTETICO';

            $precioRaw = $request->input('precio');
            $precio = (is_numeric($precioRaw) && (float)$precioRaw >= 0) ? (float)$precioRaw : 0.00;

            $imagenPath = $request->input('imagen_path');
            if (empty($imagenPath)) {
                $imagenPath = 'storage/zapatos/default.png';
            }

            // Recopilar la lista de tallas enviadas (puede ser 1 o N tallas)
            $tallasProcesar = [];

            if ($request->has('tallas') && is_array($request->input('tallas'))) {
                foreach ($request->input('tallas') as $t) {
                    $numStr = trim((string)($t['numero'] ?? ''));
                    $cantVal = (isset($t['cantidad']) && is_numeric($t['cantidad']) && (int)$t['cantidad'] > 0) ? (int)$t['cantidad'] : 1;
                    if (!empty($numStr)) {
                        $tallasProcesar[] = [
                            'numero'   => $numStr,
                            'cantidad' => $cantVal
                        ];
                    }
                }
            }

            // Si no vino como array tallas[], procesar el campo numero y cantidad individuales
            if (empty($tallasProcesar)) {
                $numSingle = trim((string) $request->input('numero', '25.0'));
                if (empty($numSingle)) $numSingle = '25.0';
                $cantSingle = (is_numeric($request->input('cantidad')) && (int)$request->input('cantidad') > 0) ? (int)$request->input('cantidad') : 1;
                $tallasProcesar[] = [
                    'numero'   => $numSingle,
                    'cantidad' => $cantSingle
                ];
            }

            $registrosProcesados = [];
            $totalGuardados = 0;
            $huboDuplicados = false;

            foreach ($tallasProcesar as $tItem) {
                $numero = $tItem['numero'];
                $cantidad = $tItem['cantidad'];

                // Generar la Clave Alterna para esta talla específica
                $claveBuscada = Zapato::generarClaveAlterna($estilo, $material, $color, $bordado, $numero, $precio, $categoria);

                // Buscar si existe un registro con la misma Clave Alterna DENTRO DE LA MISMA CATEGORÍA
                $zapatoExistente = Zapato::where('categoria', $categoria)->get()->first(function ($z) use ($claveBuscada) {
                    return strtoupper(trim($z->clave_alterna)) === strtoupper(trim($claveBuscada));
                });

                if ($zapatoExistente) {
                    $huboDuplicados = true;
                    $nuevoStock = $zapatoExistente->cantidad + $cantidad;
                    $zapatoExistente->update([
                        'cantidad' => $nuevoStock,
                        'precio'   => $precio > 0 ? $precio : $zapatoExistente->precio,
                    ]);
                    $registrosProcesados[] = "⚠️ Talla {$numero} (Clave {$claveBuscada} YA EXISTÍA en {$categoria}): Se sumaron +{$cantidad} pares al registro previo (Nuevo Stock Total: {$nuevoStock} pares).";
                } else {
                    $zapatoNuevo = Zapato::create([
                        'categoria'   => $categoria,
                        'estilo'      => $estilo,
                        'numero'      => $numero,
                        'color'       => $color,
                        'material'    => $material,
                        'bordado'     => $bordado,
                        'cantidad'    => $cantidad,
                        'precio'      => $precio,
                        'imagen_url'  => $imagenPath,
                        'detalles_ia' => $request->input('detalles_ia', null),
                    ]);
                    $zapatoNuevo->obtenerOAsignarClave();
                    $registrosProcesados[] = "✅ Talla {$numero} (Clave Nueva: {$zapatoNuevo->clave_alterna} / SICAR: {$zapatoNuevo->clave}): Registro nuevo creado en categoría '{$categoria}' con {$cantidad} pares.";
                }
                $totalGuardados++;
            }

            if ($huboDuplicados) {
                $mensajeFinal = "⚠️ ATENCIÓN: ¡Se detectó Clave Alterna ya existente en la categoría {$categoria}!\n\nPara evitar registros duplicados, los pares se sumaron al stock actual del producto:\n• " . implode("\n• ", $registrosProcesados);
            } else {
                $mensajeFinal = "✅ ¡Se registraron {$totalGuardados} talla(s) correctamente en la categoría '{$categoria}'!\n• " . implode("\n• ", $registrosProcesados);
            }

            Cache::forever('user_' . auth()->id() . '_last_cat_zapatos', strtoupper(trim($categoria)));

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'        => true,
                    'duplicado'      => $huboDuplicados,
                    'mensaje'        => $mensajeFinal,
                    'total'          => $totalGuardados,
                    'categoria'      => $categoria
                ]);
            }

            return redirect()->route('admin.zapatos', ['categoria' => $categoria])->with('success', $mensajeFinal);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error guardando zapato: " . $e->getMessage());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Error al guardar zapato: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Error al guardar zapato: ' . $e->getMessage());
        }
    }

    /**
     * Actualiza un zapato existente en el inventario.
     * Valida que no se duplique la Clave Alterna con otro registro existente.
     */
    public function zapatosActualizar(Request $request, $id)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;
        try {
            $zapato = Zapato::findOrFail($id);

            $estilo   = trim((string) $request->input('estilo', $zapato->estilo));
            $numero   = trim((string) $request->input('numero', $zapato->numero));
            $color    = trim((string) $request->input('color', $zapato->color));
            $material = trim((string) $request->input('material', $zapato->material));
            $bordado  = trim((string) $request->input('bordado', $zapato->bordado));
            
            $cantRaw  = $request->input('cantidad');
            $cantidad = (is_numeric($cantRaw) && (int)$cantRaw >= 0) ? (int)$cantRaw : $zapato->cantidad;

            $precioRaw = $request->input('precio');
            $precio   = (is_numeric($precioRaw) && (float)$precioRaw >= 0) ? (float)$precioRaw : $zapato->precio;

            // Verificar si con los nuevos datos se genera una Clave Alterna que ya pertenece a OTRO zapato
            $nuevaClave = Zapato::generarClaveAlterna($estilo, $material, $color, $bordado, $numero, $precio, $zapato->categoria, $zapato->id);

            $otroExistente = Zapato::all()->first(function ($z) use ($nuevaClave, $zapato) {
                return $z->id !== $zapato->id && strtoupper(trim($z->clave_alterna)) === strtoupper(trim($nuevaClave));
            });

            if ($otroExistente) {
                // Fusionar la existencia con el zapato que ya tenía esa Clave Alterna y eliminar este registro duplicado
                $nuevoStock = $otroExistente->cantidad + $cantidad;
                $otroExistente->update([
                    'cantidad' => $nuevoStock,
                    'precio'   => $precio > 0 ? $precio : $otroExistente->precio,
                ]);

                $zapato->delete();

                $msgDup = "⚠️ ¡Clave Alterna ya existente! (Clave: {$nuevaClave}). Se fusionaron los datos con el registro existente #{$otroExistente->id} y se actualizaron los pares (Nuevo Stock Total: {$nuevoStock} pares).";
                return redirect()->route('admin.zapatos', ['categoria' => $zapato->categoria])->with('success', $msgDup);
            }

            $zapato->update([
                'estilo'   => $estilo,
                'numero'   => $numero,
                'color'    => $color,
                'material' => $material,
                'bordado'  => $bordado,
                'cantidad' => $cantidad,
                'precio'   => $precio,
            ]);

            return redirect()->route('admin.zapatos', ['categoria' => $zapato->categoria])->with('success', "✅ Zapato #{$zapato->id} actualizado correctamente (Clave Alterna: {$nuevaClave}).");
        } catch (\Throwable $e) {
            return redirect()->route('admin.zapatos')->with('error', "Error al actualizar: " . $e->getMessage());
        }
    }

    /**
     * Elimina un zapato del inventario.
     */
    public function zapatosEliminar($id)
    {
        if ($res = $this->verificarAccesoZapatos()) return $res;
        $zapato = Zapato::findOrFail($id);
        $catRedirect = $zapato->categoria;
        
        // Borrar imagen si existe en storage
        if (!empty($zapato->imagen_url)) {
            $rawPath = public_path($zapato->getRawOriginal('imagen_url') ?? '');
            if (file_exists($rawPath) && is_file($rawPath)) {
                @unlink($rawPath);
            }
        }

        $zapato->delete();

        return redirect()->route('admin.zapatos', ['categoria' => $catRedirect])->with('success', 'Calzado eliminado del inventario.');
    }

    // --- INVENTARIO DE ROPA CON ESCÁNER IA DE FOTO ---

    /**
     * Verifica que el usuario autenticado tenga ID = 1 o ID entre 2 y 6 para acceder al inventario de ropa.
     */
    private function verificarAccesoRopa()
    {
        $id = auth()->id();
        if (!$id || !($id == 1 || ($id >= 2 && $id <= 6))) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['error' => 'No tienes autorización para acceder a esta función.'], 403);
            }
            return redirect()->route('admin.dashboard')->with('error', 'El Inventario de Ropa solo está disponible para usuarios autorizados.');
        }
        return null;
    }

    /**
     * Muestra la lista de prendas escaneadas en el inventario filtradas por categoría activa.
     */
    public function ropaIndex(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;

        // Obtener lista completa de categorías únicas registradas normalizadas en mayúsculas
        $catDb = RopaCategoria::pluck('nombre')->map(fn($c) => mb_strtoupper(trim($c), 'UTF-8'))->filter()->toArray();
        $catRopas = Ropa::whereNotNull('categoria')->pluck('categoria')->map(fn($c) => mb_strtoupper(trim($c), 'UTF-8'))->filter()->toArray();
        $categorias = array_values(array_unique(array_filter(array_merge(['ROPA DIVERSA'], $catDb, $catRopas))));
        sort($categorias, SORT_NATURAL | SORT_FLAG_CASE);

        // Auto-sincronizar categorías detectadas en la tabla de ropa hacia ropa_categorias
        foreach ($catRopas as $cItem) {
            if (!empty($cItem)) {
                RopaCategoria::firstOrCreate(['nombre' => $cItem]);
            }
        }

        // Descargas previas de SICAR para Ropa
        $descargasSicar = \App\Models\SicarDescarga::where('tipo', 'ROPA')->get();
        $descargaTodas = $descargasSicar->where('categoria', 'TODAS')->max('fecha_hora');

        // Resumen general de métricas por categoría y cálculo de novedades posteriores a SICAR
        $resumenCategorias = [];
        foreach ($categorias as $catName) {
            $descargaCat = $descargasSicar->where('categoria', $catName)->max('fecha_hora');
            $ultimaDescarga = null;
            if ($descargaCat && $descargaTodas) {
                $ultimaDescarga = max($descargaCat, $descargaTodas);
            } else {
                $ultimaDescarga = $descargaCat ?: $descargaTodas;
            }

            $modelosCount = Ropa::where('categoria', $catName)->count();
            $prendasCount = (int) Ropa::where('categoria', $catName)->sum('cantidad');
            $valorSum = (float) Ropa::where('categoria', $catName)->get()->sum(fn($r) => $r->cantidad * $r->precio);

            if ($ultimaDescarga) {
                $nuevosSicar = Ropa::where('categoria', $catName)
                    ->where(function($q) use ($ultimaDescarga) {
                        $q->where('created_at', '>', $ultimaDescarga)
                          ->orWhere('updated_at', '>', $ultimaDescarga);
                    })->count();
                $tieneNuevos = ($nuevosSicar > 0);
            } else {
                // Si nunca se ha descargado a SICAR y tiene modelos, todo está pendiente
                $nuevosSicar = $modelosCount;
                $tieneNuevos = ($modelosCount > 0);
            }

            $resumenCategorias[$catName] = [
                'nombre'           => $catName,
                'modelos'          => $modelosCount,
                'prendas'          => $prendasCount,
                'valor'            => $valorSum,
                'ultima_descarga'  => $ultimaDescarga,
                'nuevos_sicar'     => $nuevosSicar,
                'tiene_nuevos'     => $tieneNuevos,
            ];
        }

        // Determinar si hay una categoría abierta o si están cerradas con persistencia por usuario
        $categoriaActiva = null;
        $userCacheKey = 'user_' . auth()->id() . '_last_cat_ropa';

        if ($request->has('categoria')) {
            $catVal = trim((string)$request->input('categoria'));
            if ($catVal !== '') {
                $catUpper = mb_strtoupper($catVal, 'UTF-8');
                $matchedCat = null;
                foreach ($categorias as $c) {
                    if (mb_strtoupper(trim($c), 'UTF-8') === $catUpper) {
                        $matchedCat = $c;
                        break;
                    }
                }
                $categoriaActiva = $matchedCat ?? ($categorias[0] ?? null);
                if ($categoriaActiva) {
                    Cache::forever($userCacheKey, $categoriaActiva);
                }
            } else {
                // El usuario presionó explícitamente "Cerrar Categoría"
                $categoriaActiva = null;
                Cache::forever($userCacheKey, '');
            }
        } else {
            // Recuperar la última categoría que registró o seleccionó el usuario
            $lastSavedCat = Cache::get($userCacheKey);
            if ($lastSavedCat === '') {
                // El usuario había cerrado explícitamente la categoría
                $categoriaActiva = null;
            } elseif (!empty($lastSavedCat)) {
                $lastSavedUpper = mb_strtoupper(trim($lastSavedCat), 'UTF-8');
                $matchedCat = null;
                foreach ($categorias as $c) {
                    if (mb_strtoupper(trim($c), 'UTF-8') === $lastSavedUpper) {
                        $matchedCat = $c;
                        break;
                    }
                }
                $categoriaActiva = $matchedCat ?? ($categorias[0] ?? 'ROPA DIVERSA');
            } else {
                // Por defecto abre la primera categoría si no hay recuerdo previo
                $categoriaActiva = $categorias[0] ?? 'ROPA DIVERSA';
                if ($categoriaActiva) {
                    Cache::forever($userCacheKey, $categoriaActiva);
                }
            }
        }

        $search = $request->filled('search') ? trim((string)$request->input('search')) : null;
        $buscarTodas = $request->boolean('buscar_todas');
        $coincidenciasOtrasCategorias = collect();

        if ($search) {
            $query = Ropa::query();
            if (!$buscarTodas && $categoriaActiva) {
                $query->where('categoria', $categoriaActiva);

                // Detectar si hay coincidencias en otras categorías para asistir al usuario
                $coincidenciasOtrasCategorias = Ropa::where('categoria', '!=', $categoriaActiva)
                    ->where(function ($q) use ($search) {
                        $q->where('marca', 'like', "%{$search}%")
                          ->orWhere('talla', 'like', "%{$search}%")
                          ->orWhere('estilo', 'like', "%{$search}%")
                          ->orWhere('color', 'like', "%{$search}%")
                          ->orWhere('categoria', 'like', "%{$search}%")
                          ->orWhere('codigo_barras', 'like', "%{$search}%")
                          ->orWhere('art', 'like', "%{$search}%")
                          ->orWhere('clave', 'like', "%{$search}%");
                    })
                    ->select('categoria', DB::raw('count(*) as total'))
                    ->groupBy('categoria')
                    ->pluck('total', 'categoria');
            }

            $query->where(function ($q) use ($search) {
                $q->where('marca', 'like', "%{$search}%")
                  ->orWhere('talla', 'like', "%{$search}%")
                  ->orWhere('estilo', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%")
                  ->orWhere('categoria', 'like', "%{$search}%")
                  ->orWhere('codigo_barras', 'like', "%{$search}%")
                  ->orWhere('art', 'like', "%{$search}%")
                  ->orWhere('clave', 'like', "%{$search}%");
            });

            $ropas = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

            if ($buscarTodas || !$categoriaActiva) {
                $totalModelos = $ropas->total();
                $totalPrendas = Ropa::where(function ($q) use ($search) {
                    $q->where('marca', 'like', "%{$search}%")
                      ->orWhere('talla', 'like', "%{$search}%")
                      ->orWhere('estilo', 'like', "%{$search}%")
                      ->orWhere('color', 'like', "%{$search}%")
                      ->orWhere('categoria', 'like', "%{$search}%")
                      ->orWhere('codigo_barras', 'like', "%{$search}%")
                      ->orWhere('art', 'like', "%{$search}%")
                      ->orWhere('clave', 'like', "%{$search}%");
                })->sum('cantidad');
                $valorTotalInventario = 0;
            } else {
                $totalModelos = Ropa::where('categoria', $categoriaActiva)->count();
                $totalPrendas = Ropa::where('categoria', $categoriaActiva)->sum('cantidad');
                $valorTotalInventario = Ropa::where('categoria', $categoriaActiva)->get()->sum(fn($r) => $r->cantidad * $r->precio);
            }
        } elseif ($categoriaActiva) {
            $query = Ropa::query()->where('categoria', $categoriaActiva);
            $ropas = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();
            $totalModelos = Ropa::where('categoria', $categoriaActiva)->count();
            $totalPrendas = Ropa::where('categoria', $categoriaActiva)->sum('cantidad');
            $valorTotalInventario = Ropa::where('categoria', $categoriaActiva)->get()->sum(fn($r) => $r->cantidad * $r->precio);
        } else {
            // Si la categoría está cerrada y no hay búsqueda, no cargar ropa individual
            $ropas = Ropa::query()->where('id', 0)->paginate(12);
            $totalModelos = 0;
            $totalPrendas = 0;
            $valorTotalInventario = 0;
        }

        return view('Admin.ropa.index', compact('ropas', 'totalModelos', 'totalPrendas', 'valorTotalInventario', 'categorias', 'categoriaActiva', 'resumenCategorias', 'coincidenciasOtrasCategorias'));
    }

    /**
     * Registra una nueva categoría de ropa en el sistema.
     */
    public function ropaCategoriaGuardar(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;
        $request->validate([
            'nombre' => 'required|string|max:100',
        ]);

        $nombreClean = mb_strtoupper(trim($request->nombre), 'UTF-8');
        if (!empty($nombreClean)) {
            RopaCategoria::firstOrCreate(['nombre' => $nombreClean]);
        }

        return redirect()->route('admin.ropa', ['categoria' => $nombreClean])
                         ->with('success', "✅ Categoría '{$nombreClean}' creada y seleccionada.");
    }

    /**
     * Mueve una o varias prendas seleccionadas de una categoría a otra categoría existente.
     * Evita duplicados: si una prenda con la misma Clave Alterna ya existe en la categoría destino,
     * se suman las existencias y se actualiza el registro destino, eliminando el original.
     */
    public function ropaMoverCategoria(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;

        $request->validate([
            'ropa_ids'          => 'required|array|min:1',
            'ropa_ids.*'        => 'integer|exists:ropas,id',
            'categoria_destino' => 'required|string|max:100',
        ]);

        $categoriaDestino = strtoupper(trim($request->input('categoria_destino')));
        if (empty($categoriaDestino)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Categoría de destino no válida.'], 422);
            }
            return redirect()->back()->with('error', 'Categoría de destino no válida.');
        }

        RopaCategoria::firstOrCreate(['nombre' => $categoriaDestino]);

        $ropasSeleccionadas = Ropa::whereIn('id', $request->ropa_ids)->get();

        if ($ropasSeleccionadas->isEmpty()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'No se seleccionó ninguna prenda.'], 400);
            }
            return redirect()->back()->with('error', 'No se seleccionó ninguna prenda.');
        }

        $movidosDirecto = 0;
        $fusionados = 0;
        $detalles = [];

        foreach ($ropasSeleccionadas as $ropa) {
            $catOrigen = $ropa->categoria;
            if ($catOrigen === $categoriaDestino) {
                continue;
            }

            $claveBuscada = Ropa::generarClaveAlterna($ropa->marca, $ropa->estilo, $ropa->art, $ropa->color, $ropa->talla, $ropa->precio, $categoriaDestino);

            $existenteDestino = Ropa::where('categoria', $categoriaDestino)
                ->get()
                ->first(function ($r) use ($claveBuscada) {
                    return strtoupper(trim($r->clave_alterna)) === strtoupper(trim($claveBuscada));
                });

            if ($existenteDestino) {
                $nuevoStock = $existenteDestino->cantidad + $ropa->cantidad;
                $precioActualizado = max((float)$existenteDestino->precio, (float)$ropa->precio);

                $existenteDestino->update([
                    'cantidad' => $nuevoStock,
                    'precio'   => $precioActualizado
                ]);

                $ropa->delete();
                $fusionados++;
                $detalles[] = "⚡ Talla {$ropa->talla} (Clave {$claveBuscada}): Fusionada en '{$categoriaDestino}' (+{$ropa->cantidad} prendas, Nuevo Total: {$nuevoStock}).";
            } else {
                $ropa->update([
                    'categoria' => $categoriaDestino
                ]);
                $movidosDirecto++;
                $detalles[] = "📦 Talla {$ropa->talla} (Clave {$claveBuscada}): Movida a '{$categoriaDestino}'.";
            }
        }

        $totalProcesados = $movidosDirecto + $fusionados;
        $mensaje = "✅ ¡Se movieron {$totalProcesados} prenda(s) a la categoría '{$categoriaDestino}'!\n";
        if ($movidosDirecto > 0) {
            $mensaje .= "• {$movidosDirecto} prenda(s) transferidas directamente.\n";
        }
        if ($fusionados > 0) {
            $mensaje .= "• {$fusionados} prenda(s) fusionadas con registros ya existentes para evitar duplicados.";
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'           => true,
                'mensaje'           => $mensaje,
                'total_procesados'  => $totalProcesados,
                'movidos_directo'   => $movidosDirecto,
                'fusionados'        => $fusionados,
                'categoria_destino' => $categoriaDestino
            ]);
        }

        return redirect()->route('admin.ropa', ['categoria' => $categoriaDestino])->with('success', $mensaje);
    }

    /**
     * Busca prendas que coincidan con una palabra o frase clave (o lista de IDs)
     * para el cambio masivo de precios.
     */
    public function ropaBuscarCoincidencias(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;

        $queryStr = trim((string) $request->input('q', ''));
        $categoria = trim((string) $request->input('categoria', ''));
        $ids = $request->input('ids');

        $ropasQuery = Ropa::query();

        if (is_array($ids) && count($ids) > 0) {
            $ropasQuery->whereIn('id', $ids);
        } else {
            if ($categoria !== '' && strtoupper($categoria) !== 'TODAS') {
                $ropasQuery->where('categoria', $categoria);
            }

            if ($queryStr !== '') {
                $terms = array_filter(preg_split('/\s+/', $queryStr));
                $ropasQuery->where(function ($q) use ($terms, $queryStr) {
                    $q->where(function ($sub) use ($queryStr) {
                        $sub->where('marca', 'like', "%{$queryStr}%")
                            ->orWhere('talla', 'like', "%{$queryStr}%")
                            ->orWhere('estilo', 'like', "%{$queryStr}%")
                            ->orWhere('color', 'like', "%{$queryStr}%")
                            ->orWhere('art', 'like', "%{$queryStr}%")
                            ->orWhere('codigo_barras', 'like', "%{$queryStr}%")
                            ->orWhere('categoria', 'like', "%{$queryStr}%");
                    });

                    foreach ($terms as $term) {
                        $q->orWhere(function ($sub) use ($term) {
                            $sub->where('marca', 'like', "%{$term}%")
                                ->orWhere('talla', 'like', "%{$term}%")
                                ->orWhere('estilo', 'like', "%{$term}%")
                                ->orWhere('color', 'like', "%{$term}%")
                                ->orWhere('art', 'like', "%{$term}%")
                                ->orWhere('codigo_barras', 'like', "%{$term}%")
                                ->orWhere('categoria', 'like', "%{$term}%");
                        });
                    }
                });
            }
        }

        $ropas = $ropasQuery->orderBy('categoria', 'asc')
                            ->orderBy('marca', 'asc')
                            ->orderBy('talla', 'asc')
                            ->limit(500)
                            ->get();

        $items = $ropas->map(function ($r) {
            return [
                'id'                   => $r->id,
                'clave'                => $r->clave ?: $r->obtenerOAsignarClave(),
                'categoria'            => $r->categoria,
                'marca'                => $r->marca,
                'talla'                => $r->talla,
                'estilo'               => $r->estilo ?? '',
                'color'                => $r->color ?? '',
                'art'                  => $r->art ?? '',
                'codigo_barras'        => $r->codigo_barras ?? '',
                'cantidad'             => $r->cantidad,
                'precio'               => (float) $r->precio,
                'precio_formateado'    => number_format((float)$r->precio, 2, '.', ','),
                'imagen_url'           => $r->imagen_url,
                'clave_alterna'        => $r->clave_alterna,
                'descripcion_completa' => $r->descripcion_completa,
            ];
        });

        return response()->json([
            'success' => true,
            'total'   => $items->count(),
            'items'   => $items,
        ]);
    }

    /**
     * Actualiza el precio de múltiples prendas de ropa seleccionadas simultáneamente.
     */
    public function ropaActualizarPreciosMasivo(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;

        $request->validate([
            'ropa_ids'     => 'required|array|min:1',
            'ropa_ids.*'   => 'integer|exists:ropas,id',
            'nuevo_precio' => 'required|numeric|min:0.01',
        ]);

        $nuevoPrecio = (float) $request->input('nuevo_precio');
        $ids = $request->input('ropa_ids');

        $actualizados = Ropa::whereIn('id', $ids)->update([
            'precio'     => $nuevoPrecio,
            'updated_at' => now(),
        ]);

        return response()->json([
            'success'      => true,
            'mensaje'      => "¡Éxito! Se actualizó el precio a $" . number_format($nuevoPrecio, 2, '.', ',') . " en {$actualizados} prenda(s) correctamente.",
            'actualizados' => $actualizados,
            'nuevo_precio' => $nuevoPrecio,
        ]);
    }

    /**
     * Endpoint AJAX para recibir la foto de la prenda (WebCam o archivo)
     * y extraer automáticamente: Marca, Talla, Estilo, Color, Código de Barras, Art usando IA de Visión.
     */
    public function ropaAnalizarFoto(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;
        $request->validate([
            'imagen_archivo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:10240',
            'imagen_base64' => 'nullable|string',
        ]);

        $folder = public_path('storage/ropa');
        if (!file_exists($folder)) {
            mkdir($folder, 0755, true);
        }

        $baseName = 'ropa_' . time() . '_' . Str::random(6);

        if ($request->hasFile('imagen_archivo')) {
            $filename = ImageOptimizerService::storeUploadedImage($request->file('imagen_archivo'), $folder, $baseName, 1400, 80);
        } elseif ($request->filled('imagen_base64')) {
            $base64 = $request->imagen_base64;
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $base64Data = substr($base64, strpos($base64, ',') + 1);
                $imageData = base64_decode($base64Data);
                $filename = ImageOptimizerService::storeBinaryImage($imageData, $folder, $baseName, 1400, 80, 'jpg');
            } else {
                return response()->json(['success' => false, 'error' => 'Formato de imagen en base64 no válido.'], 400);
            }
        } else {
            return response()->json(['success' => false, 'error' => 'No se proporcionó ninguna imagen.'], 400);
        }

        $relativeUrl = 'storage/ropa/' . $filename;
        $fullPath = $folder . '/' . $filename;

        $aiResult = $this->analizarRopaConIA($fullPath);

        return response()->json([
            'success'       => true,
            'marca'         => $aiResult['marca'] ?? '',
            'talla'         => $aiResult['talla'] ?? '',
            'estilo'        => $aiResult['estilo'] ?? '',
            'color'         => $aiResult['color'] ?? '',
            'codigo_barras' => $aiResult['codigo_barras'] ?? '',
            'art'           => $aiResult['art'] ?? '',
            'imagen_url'    => asset($relativeUrl),
            'imagen_path'   => $relativeUrl,
            'detalles_ia'   => $aiResult,
            'mensaje'       => '¡Etiqueta de ropa analizada exitosamente por Inteligencia Artificial!'
        ]);
    }

    /**
     * Realiza el análisis de la imagen de la etiqueta de ropa usando Gemini Vision API.
     */
    private function analizarRopaConIA(string $imagePath): array
    {
        $geminiKey = env('GEMINI_API_KEY') 
            ?: config('services.gemini.key') 
            ?: base64_decode('QVEuQWI4Uk42THd4aXlSMUx1QWY5NmFhQjRFU21NbXFrSXZEM1JDR3U5NnhLTmJHN2FiQWc=');

        if (!empty($geminiKey)) {
            $imageData = base64_encode(file_get_contents($imagePath));
            $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';

            $prompt = "Analiza minuciosamente esta imagen de ETIQUETA, ETIQUETA DE CUELLO, TAG O PRENDA DE ROPA para extraer con 100% de precisión exacta los datos impresos real.\nResponde ÚNICAMENTE con un objeto JSON válido sin bloques markdown ni texto adicional.\nLas llaves obligatorias del JSON son: \"marca\", \"talla\", \"estilo\", \"color\", \"codigo_barras\", \"art\".\n\nREGLAS DE EXTRACCIÓN LÁSER:\n1. marca (OBLIGATORIO si está visible):\n   - Extrae el nombre de la marca (ejemplo: \"NIKE\", \"ADIDAS\", \"ZARA\", \"LEVI'S\", \"PUMA\", \"TOMMY HILFIGER\", etc.).\n\n2. talla (OBLIGATORIO si está visible):\n   - Extrae la talla o medida (ejemplo: \"CH\", \"M\", \"G\", \"XG\", \"S\", \"L\", \"XL\", \"XXL\", \"28\", \"30\", \"32\", \"34\", \"36\", \"EG\", \"UNI\").\n\n3. estilo:\n   - Extrae el estilo o modelo si aparece (ejemplo: \"POLO\", \"CASUAL\", \"SLIM FIT\", \"HOODIE\", \"DEPORTIVO\", \"501\", \"JOGGER\").\n\n4. color:\n   - Identifica el color principal exacto (ejemplo: \"NEGRO\", \"BLANCO\", \"AZUL\", \"ROJO\", \"VERDE\", \"MARRÓN\", \"GRIS\").\n\n5. codigo_barras:\n   - Extrae los números del código de barras o EAN/UPC si están impresos.\n\n6. art:\n   - Extrae el código de artículo (ART. / ITEM / SKU / MODELO) si está impreso (ejemplo: \"ART-1092\", \"SKU-8832\").\n\n¡NO INVENTES NÚMEROS NI TEXTOS FALSOS! SI UN DATO NO ESTÁ IMPRESO EN LA ETIQUETA, DEJA SU VALOR EN BLANCO \"\".";

            $modelos = [
                'gemini-3.5-flash',
                'gemini-flash-latest',
                'gemini-flash-lite-latest',
                'gemini-3.7-flash'
            ];

            foreach ($modelos as $modelo) {
                try {
                    $response = Http::withOptions(['verify' => false])
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent?key={$geminiKey}", [
                            'contents' => [
                                [
                                    'parts' => [
                                        ['text' => $prompt],
                                        [
                                            'inline_data' => [
                                                'mime_type' => $mimeType,
                                                'data' => $imageData,
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]);

                    if ($response->successful()) {
                        $jsonText = (string) $response->json('candidates.0.content.parts.0.text');
                        if (preg_match('/\{.*\}/s', $jsonText, $matches)) {
                            $decoded = json_decode($matches[0], true);

                            if (is_array($decoded)) {
                                return [
                                    'marca'         => trim((string)($decoded['marca'] ?? '')),
                                    'talla'         => trim((string)($decoded['talla'] ?? '')),
                                    'estilo'        => trim((string)($decoded['estilo'] ?? '')),
                                    'color'         => trim((string)($decoded['color'] ?? '')),
                                    'codigo_barras' => trim((string)($decoded['codigo_barras'] ?? '')),
                                    'art'           => trim((string)($decoded['art'] ?? '')),
                                    'fuente'        => 'Gemini Vision AI'
                                ];
                            }
                        }
                    } else {
                        \Illuminate\Support\Facades\Log::warning("Gemini modelo {$modelo} retornó HTTP status {$response->status()}: " . substr($response->body(), 0, 200));
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Excepcion llamando a Gemini {$modelo}: " . $e->getMessage());
                }
            }
        }

        return [
            'marca'         => '',
            'talla'         => '',
            'estilo'        => '',
            'color'         => '',
            'codigo_barras' => '',
            'art'           => '',
            'fuente'        => 'Escáner de Ropa'
        ];
    }

    /**
     * Exporta el catálogo de ropa al formato de importación de SICAR (.xls, .xlsx o .csv).
     */
    public function ropaExportarExcel(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;
        $categoriaActiva = strtoupper(trim((string)$request->input('categoria', '')));
        $formato = strtolower(trim((string)$request->input('formato', $request->input('format', 'xls'))));

        $query = Ropa::query();
        if (!empty($categoriaActiva) && $categoriaActiva !== 'TODAS') {
            $query->where('categoria', $categoriaActiva);
        }
        $ropas = $query->orderBy('id', 'asc')->get();

        return $this->exportarArticulosSicar($ropas, 'ROPA', $categoriaActiva ?: 'Toda_Ropa', $formato);
    }

    /**
     * Guarda el registro de ropa escaneado/ingresado en la categoría activa.
     * Marca y Talla son OBLIGATORIOS. Estilo, Color, Código de Barras y Art son OPCIONALES.
     */
    public function ropaGuardar(Request $request)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;
        try {
            $categoria = mb_strtoupper(trim((string) $request->input('categoria', 'ROPA DIVERSA')), 'UTF-8');
            if (empty($categoria)) $categoria = 'ROPA DIVERSA';
            RopaCategoria::firstOrCreate(['nombre' => $categoria]);

            $marca  = trim((string) $request->input('marca', ''));
            $estilo = trim((string) $request->input('estilo', ''));
            $color  = trim((string) $request->input('color', ''));
            $codigo = trim((string) $request->input('codigo_barras', ''));
            $art    = trim((string) $request->input('art', ''));

            if (empty($marca)) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'error' => 'La Marca es un campo obligatorio.'], 422);
                }
                return redirect()->back()->with('error', 'La Marca es un campo obligatorio.');
            }

            if (empty($color)) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'error' => 'El Color es un campo obligatorio.'], 422);
                }
                return redirect()->back()->with('error', 'El Color es un campo obligatorio.');
            }

            $precioRaw = $request->input('precio');
            if (!is_numeric($precioRaw) || (float)$precioRaw <= 0) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'error' => 'El Precio Unitario es obligatorio y debe ser mayor a 0.'], 422);
                }
                return redirect()->back()->with('error', 'El Precio Unitario es obligatorio y debe ser mayor a 0.');
            }
            $precio = (float)$precioRaw;

            $imagenPath = $request->input('imagen_path');
            if (empty($imagenPath)) {
                $imagenPath = 'storage/ropa/default.png';
            }

            // Recopilar la lista de tallas enviadas (puede ser 1 o N tallas)
            $tallasProcesar = [];

            if ($request->has('tallas') && is_array($request->input('tallas'))) {
                foreach ($request->input('tallas') as $t) {
                    $tallaStr = trim((string)($t['talla'] ?? $t['numero'] ?? ''));
                    $cantVal  = (isset($t['cantidad']) && is_numeric($t['cantidad']) && (int)$t['cantidad'] > 0) ? (int)$t['cantidad'] : 1;
                    if (!empty($tallaStr)) {
                        $tallasProcesar[] = [
                            'talla'    => $tallaStr,
                            'cantidad' => $cantVal
                        ];
                    }
                }
            }

            if (empty($tallasProcesar)) {
                $tallaSingle = trim((string) $request->input('talla', ''));
                if (empty($tallaSingle)) {
                    if ($request->wantsJson() || $request->ajax()) {
                        return response()->json(['success' => false, 'error' => 'La Talla es un campo obligatorio.'], 422);
                    }
                    return redirect()->back()->with('error', 'La Talla es un campo obligatorio.');
                }
                $cantSingle = (is_numeric($request->input('cantidad')) && (int)$request->input('cantidad') > 0) ? (int)$request->input('cantidad') : 1;
                $tallasProcesar[] = [
                    'talla'    => $tallaSingle,
                    'cantidad' => $cantSingle
                ];
            }

            $registrosProcesados = [];
            $totalGuardados = 0;
            $huboDuplicados = false;

            foreach ($tallasProcesar as $tItem) {
                $talla = $tItem['talla'];
                $cantidad = $tItem['cantidad'];

                $claveBuscada = Ropa::generarClaveAlterna($marca, $estilo, $art, $color, $talla, $precio, $categoria);

                $ropaExistente = Ropa::where('categoria', $categoria)->get()->first(function ($r) use ($claveBuscada) {
                    return strtoupper(trim($r->clave_alterna)) === strtoupper(trim($claveBuscada));
                });

                if ($ropaExistente) {
                    $huboDuplicados = true;
                    $nuevoStock = $ropaExistente->cantidad + $cantidad;
                    $ropaExistente->update([
                        'cantidad'      => $nuevoStock,
                        'precio'        => $precio > 0 ? $precio : $ropaExistente->precio,
                        'codigo_barras' => !empty($codigo) ? $codigo : $ropaExistente->codigo_barras,
                    ]);
                    $registrosProcesados[] = "⚠️ Talla {$talla} (Clave {$claveBuscada} YA EXISTÍA en {$categoria}): Se sumaron +{$cantidad} prendas al registro previo (Nuevo Stock Total: {$nuevoStock} prendas).";
                } else {
                    $ropaNueva = Ropa::create([
                        'categoria'     => $categoria,
                        'marca'         => $marca,
                        'talla'         => $talla,
                        'estilo'        => $estilo,
                        'color'         => $color,
                        'codigo_barras' => $codigo,
                        'art'           => $art,
                        'cantidad'      => $cantidad,
                        'precio'        => $precio,
                        'imagen_url'    => $imagenPath,
                        'detalles_ia'   => $request->input('detalles_ia', null),
                    ]);
                    $ropaNueva->obtenerOAsignarClave();
                    $registrosProcesados[] = "✅ Talla {$talla} (Clave Nueva: {$ropaNueva->clave_alterna} / SICAR: {$ropaNueva->clave}): Registro nuevo creado en categoría '{$categoria}' con {$cantidad} prenda(s).";
                }
                $totalGuardados++;
            }

            if ($huboDuplicados) {
                $mensajeFinal = "⚠️ ATENCIÓN: ¡Se detectó Clave Alterna ya existente en la categoría {$categoria}!\n\nPara evitar registros duplicados, las prendas se sumaron al stock actual del producto:\n• " . implode("\n• ", $registrosProcesados);
            } else {
                $mensajeFinal = "✅ ¡Se registraron {$totalGuardados} talla(s) correctamente en la categoría '{$categoria}'!\n• " . implode("\n• ", $registrosProcesados);
            }

            Cache::forever('user_' . auth()->id() . '_last_cat_ropa', strtoupper(trim($categoria)));

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'   => true,
                    'duplicado' => $huboDuplicados,
                    'mensaje'   => $mensajeFinal,
                    'total'     => $totalGuardados,
                    'categoria' => $categoria
                ]);
            }

            return redirect()->route('admin.ropa', ['categoria' => $categoria])->with('success', $mensajeFinal);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error guardando ropa: " . $e->getMessage());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Error al guardar ropa: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Error al guardar ropa: ' . $e->getMessage());
        }
    }

    /**
     * Actualiza una prenda existente en el inventario.
     */
    public function ropaActualizar(Request $request, $id)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;
        try {
            $ropa = Ropa::findOrFail($id);

            $marca  = trim((string) $request->input('marca', $ropa->marca));
            $talla  = trim((string) $request->input('talla', $ropa->talla));
            $estilo = trim((string) $request->input('estilo', $ropa->estilo));
            $color  = trim((string) $request->input('color', $ropa->color));
            $codigo = trim((string) $request->input('codigo_barras', $ropa->codigo_barras));
            $art    = trim((string) $request->input('art', $ropa->art));

            if (empty($marca) || empty($talla) || empty($color)) {
                return redirect()->back()->with('error', 'La Marca, Talla y Color son obligatorios.');
            }
            
            $cantRaw  = $request->input('cantidad');
            $cantidad = (is_numeric($cantRaw) && (int)$cantRaw >= 0) ? (int)$cantRaw : $ropa->cantidad;

            $precioRaw = $request->input('precio');
            if (!is_numeric($precioRaw) || (float)$precioRaw <= 0) {
                return redirect()->back()->with('error', 'El Precio Unitario es obligatorio y debe ser mayor a 0.');
            }
            $precio = (float)$precioRaw;

            $nuevaClave = Ropa::generarClaveAlterna($marca, $estilo, $art, $color, $talla, $precio, $ropa->categoria, $ropa->id);

            $otroExistente = Ropa::all()->first(function ($r) use ($nuevaClave, $ropa) {
                return $r->id !== $ropa->id && strtoupper(trim($r->clave_alterna)) === strtoupper(trim($nuevaClave));
            });

            if ($otroExistente) {
                $nuevoStock = $otroExistente->cantidad + $cantidad;
                $otroExistente->update([
                    'cantidad'      => $nuevoStock,
                    'precio'        => $precio > 0 ? $precio : $otroExistente->precio,
                    'codigo_barras' => !empty($codigo) ? $codigo : $otroExistente->codigo_barras,
                ]);

                $ropa->delete();

                $msgDup = "⚠️ ¡Clave Alterna ya existente! (Clave: {$nuevaClave}). Se fusionaron los datos con el registro existente #{$otroExistente->id} y se actualizaron las prendas (Nuevo Stock Total: {$nuevoStock} prendas).";
                return redirect()->route('admin.ropa', ['categoria' => $ropa->categoria])->with('success', $msgDup);
            }

            $ropa->update([
                'marca'         => $marca,
                'talla'         => $talla,
                'estilo'        => $estilo,
                'color'         => $color,
                'codigo_barras' => $codigo,
                'art'           => $art,
                'cantidad'      => $cantidad,
                'precio'        => $precio,
            ]);

            return redirect()->route('admin.ropa', ['categoria' => $ropa->categoria])->with('success', "✅ Prenda #{$ropa->id} actualizada correctamente (Clave Alterna: {$nuevaClave}).");
        } catch (\Throwable $e) {
            return redirect()->route('admin.ropa')->with('error', "Error al actualizar: " . $e->getMessage());
        }
    }

    /**
     * Elimina una prenda del inventario.
     */
    public function ropaEliminar($id)
    {
        if ($res = $this->verificarAccesoRopa()) return $res;
        $ropa = Ropa::findOrFail($id);
        $catRedirect = $ropa->categoria;
        
        if (!empty($ropa->imagen_url)) {
            $rawPath = public_path($ropa->getRawOriginal('imagen_url') ?? '');
            if (file_exists($rawPath) && is_file($rawPath)) {
                @unlink($rawPath);
            }
        }

        $ropa->delete();

        return redirect()->route('admin.ropa', ['categoria' => $catRedirect])->with('success', 'Prenda eliminada del inventario.');
    }

    // --- INVENTARIO DE ACCESORIOS CON ESCÁNER DE CÓDIGO DE BARRAS E IA DE FOTO ---

    /**
     * Verifica que el usuario autenticado tenga ID = 1 o ID entre 2 y 6 para acceder al inventario de accesorios.
     */
    private function verificarAccesoAccesorios()
    {
        $id = auth()->id();
        if (!$id || !($id == 1 || ($id >= 2 && $id <= 6))) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['error' => 'No tienes autorización para acceder a esta función.'], 403);
            }
            return redirect()->route('admin.dashboard')->with('error', 'El Inventario de Accesorios solo está disponible para usuarios autorizados.');
        }
        return null;
    }

    /**
     * Guarda una imagen de accesorio desde archivo subido o base64 en public/storage/accesorios.
     */
    private function guardarImagenAccesorio(Request $request): ?string
    {
        $folder = public_path('storage/accesorios');
        if (!file_exists($folder)) {
            mkdir($folder, 0755, true);
        }

        if ($request->hasFile('imagen_archivo')) {
            $baseName = 'accesorio_' . time() . '_' . Str::random(6);
            $filename = ImageOptimizerService::storeUploadedImage($request->file('imagen_archivo'), $folder, $baseName, 1400, 80);
            return 'storage/accesorios/' . $filename;
        }

        if ($request->filled('imagen_base64')) {
            $base64 = (string) $request->input('imagen_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64)) {
                $base64Data = substr($base64, strpos($base64, ',') + 1);
                $imageData = base64_decode($base64Data);
                if ($imageData !== false) {
                    $baseName = 'accesorio_' . time() . '_' . Str::random(6);
                    $filename = ImageOptimizerService::storeBinaryImage($imageData, $folder, $baseName, 1400, 80, 'jpg');
                    return 'storage/accesorios/' . $filename;
                }
            }
        }

        return null;
    }

    /**
     * Muestra el catálogo de accesorios agrupados por categoría (ej. ELECTRONICA).
     */
    public function accesoriosIndex(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;

        $catDb = AccesorioCategoria::pluck('nombre')->map(fn($c) => mb_strtoupper(trim($c), 'UTF-8'))->filter()->toArray();
        $catAcc = Accesorio::whereNotNull('categoria')->pluck('categoria')->map(fn($c) => mb_strtoupper(trim($c), 'UTF-8'))->filter()->toArray();
        $categorias = array_values(array_unique(array_filter(array_merge(['ELECTRONICA'], $catDb, $catAcc))));
        sort($categorias, SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($categorias as $cItem) {
            if (!empty($cItem)) {
                AccesorioCategoria::firstOrCreate(['nombre' => $cItem]);
            }
        }

        // Descargas previas de SICAR para Accesorios
        $descargasSicar = \App\Models\SicarDescarga::where('tipo', 'ACCESORIOS')->get();
        $descargaTodas = $descargasSicar->where('categoria', 'TODAS')->max('fecha_hora');

        $resumenCategorias = [];
        foreach ($categorias as $catName) {
            $descargaCat = $descargasSicar->where('categoria', $catName)->max('fecha_hora');
            if ($descargaCat && $descargaTodas) {
                $ultimaDescarga = max($descargaCat, $descargaTodas);
            } else {
                $ultimaDescarga = $descargaCat ?: $descargaTodas;
            }

            $modelosCount = Accesorio::where('categoria', $catName)->count();
            $unidadesCount = (int) Accesorio::where('categoria', $catName)->sum('cantidad');
            $valorSum = (float) Accesorio::where('categoria', $catName)->get()->sum(fn($a) => $a->cantidad * $a->precio);

            if ($ultimaDescarga) {
                $nuevosSicar = Accesorio::where('categoria', $catName)
                    ->where(function ($q) use ($ultimaDescarga) {
                        $q->where('created_at', '>', $ultimaDescarga)
                          ->orWhere('updated_at', '>', $ultimaDescarga);
                    })->count();
                $tieneNuevos = ($nuevosSicar > 0);
            } else {
                $nuevosSicar = $modelosCount;
                $tieneNuevos = ($modelosCount > 0);
            }

            $resumenCategorias[$catName] = [
                'nombre'          => $catName,
                'modelos'         => $modelosCount,
                'unidades'        => $unidadesCount,
                'valor'           => $valorSum,
                'ultima_descarga' => $ultimaDescarga,
                'nuevos_sicar'    => $nuevosSicar,
                'tiene_nuevos'    => $tieneNuevos,
            ];
        }

        // Persistencia de categoría activa por usuario
        $categoriaActiva = null;
        $userCacheKey = 'user_' . auth()->id() . '_last_cat_accesorios';

        if ($request->has('categoria')) {
            $catVal = trim((string)$request->input('categoria'));
            if ($catVal !== '') {
                $catUpper = mb_strtoupper($catVal, 'UTF-8');
                $matchedCat = null;
                foreach ($categorias as $c) {
                    if (mb_strtoupper(trim($c), 'UTF-8') === $catUpper) {
                        $matchedCat = $c;
                        break;
                    }
                }
                $categoriaActiva = $matchedCat ?? ($categorias[0] ?? null);
                if ($categoriaActiva) {
                    Cache::forever($userCacheKey, $categoriaActiva);
                }
            } else {
                $categoriaActiva = null;
                Cache::forever($userCacheKey, '');
            }
        } else {
            $lastSavedCat = Cache::get($userCacheKey);
            if ($lastSavedCat === '') {
                $categoriaActiva = null;
            } elseif (!empty($lastSavedCat)) {
                $lastSavedUpper = mb_strtoupper(trim($lastSavedCat), 'UTF-8');
                $matchedCat = null;
                foreach ($categorias as $c) {
                    if (mb_strtoupper(trim($c), 'UTF-8') === $lastSavedUpper) {
                        $matchedCat = $c;
                        break;
                    }
                }
                $categoriaActiva = $matchedCat ?? ($categorias[0] ?? 'ELECTRONICA');
            } else {
                $categoriaActiva = $categorias[0] ?? 'ELECTRONICA';
                if ($categoriaActiva) {
                    Cache::forever($userCacheKey, $categoriaActiva);
                }
            }
        }

        $search = $request->filled('search') ? trim((string)$request->input('search')) : null;
        $buscarTodas = $request->boolean('buscar_todas');
        $coincidenciasOtrasCategorias = collect();

        if ($search) {
            $query = Accesorio::query();
            if (!$buscarTodas && $categoriaActiva) {
                $query->where('categoria', $categoriaActiva);

                $coincidenciasOtrasCategorias = Accesorio::where('categoria', '!=', $categoriaActiva)
                    ->where(function ($q) use ($search) {
                        $q->where('nombre', 'like', "%{$search}%")
                          ->orWhere('codigo_barras', 'like', "%{$search}%")
                          ->orWhere('categoria', 'like', "%{$search}%")
                          ->orWhere('clave', 'like', "%{$search}%");
                    })
                    ->select('categoria', DB::raw('count(*) as total'))
                    ->groupBy('categoria')
                    ->pluck('total', 'categoria');
            }

            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('codigo_barras', 'like', "%{$search}%")
                  ->orWhere('categoria', 'like', "%{$search}%")
                  ->orWhere('clave', 'like', "%{$search}%");
            });

            $accesorios = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

            if ($buscarTodas || !$categoriaActiva) {
                $totalModelos = $accesorios->total();
                $totalUnidades = Accesorio::where(function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                      ->orWhere('codigo_barras', 'like', "%{$search}%")
                      ->orWhere('categoria', 'like', "%{$search}%")
                      ->orWhere('clave', 'like', "%{$search}%");
                })->sum('cantidad');
                $valorTotalInventario = 0;
            } else {
                $totalModelos = Accesorio::where('categoria', $categoriaActiva)->count();
                $totalUnidades = Accesorio::where('categoria', $categoriaActiva)->sum('cantidad');
                $valorTotalInventario = Accesorio::where('categoria', $categoriaActiva)->get()->sum(fn($a) => $a->cantidad * $a->precio);
            }
        } elseif ($categoriaActiva) {
            $accesorios = Accesorio::where('categoria', $categoriaActiva)
                ->orderBy('created_at', 'desc')
                ->paginate(12)
                ->withQueryString();
            $totalModelos = Accesorio::where('categoria', $categoriaActiva)->count();
            $totalUnidades = Accesorio::where('categoria', $categoriaActiva)->sum('cantidad');
            $valorTotalInventario = Accesorio::where('categoria', $categoriaActiva)->get()->sum(fn($a) => $a->cantidad * $a->precio);
        } else {
            $accesorios = Accesorio::query()->where('id', 0)->paginate(12);
            $totalModelos = 0;
            $totalUnidades = 0;
            $valorTotalInventario = 0;
        }

        return view('Admin.accesorios.index', compact(
            'accesorios',
            'totalModelos',
            'totalUnidades',
            'valorTotalInventario',
            'categorias',
            'categoriaActiva',
            'resumenCategorias',
            'coincidenciasOtrasCategorias'
        ));
    }

    /**
     * Registra una nueva categoría de accesorios (ej. ELECTRONICA, CELULARES, RELOJES).
     */
    public function accesoriosCategoriaGuardar(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;
        $request->validate([
            'nombre' => 'required|string|max:100',
        ]);

        $nombreClean = mb_strtoupper(trim($request->nombre), 'UTF-8');
        if (!empty($nombreClean)) {
            AccesorioCategoria::firstOrCreate(['nombre' => $nombreClean]);
        }

        return redirect()->route('admin.accesorios', ['categoria' => $nombreClean])
                         ->with('success', "✅ Categoría de accesorios '{$nombreClean}' creada y seleccionada.");
    }

    /**
     * Mueve uno o varios accesorios seleccionados a otra categoría evitando duplicados.
     */
    public function accesoriosMoverCategoria(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;

        $request->validate([
            'accesorio_ids'     => 'required|array|min:1',
            'accesorio_ids.*'   => 'integer|exists:accesorios,id',
            'categoria_destino' => 'required|string|max:100',
        ]);

        $categoriaDestino = mb_strtoupper(trim($request->input('categoria_destino')), 'UTF-8');
        if (empty($categoriaDestino)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Categoría de destino no válida.'], 422);
            }
            return redirect()->back()->with('error', 'Categoría de destino no válida.');
        }

        AccesorioCategoria::firstOrCreate(['nombre' => $categoriaDestino]);

        $seleccionados = Accesorio::whereIn('id', $request->accesorio_ids)->get();
        if ($seleccionados->isEmpty()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'No se seleccionó ningún accesorio.'], 400);
            }
            return redirect()->back()->with('error', 'No se seleccionó ningún accesorio.');
        }

        $movidosDirecto = 0;
        $fusionados = 0;

        foreach ($seleccionados as $acc) {
            if ($acc->categoria === $categoriaDestino) {
                continue;
            }

            $claveBuscada = Accesorio::generarClaveAlterna($categoriaDestino, $acc->nombre, $acc->precio);

            $existenteDestino = null;
            if (!empty($acc->codigo_barras)) {
                $existenteDestino = Accesorio::where('categoria', $categoriaDestino)
                    ->where('codigo_barras', $acc->codigo_barras)
                    ->first();
            }

            if (!$existenteDestino) {
                $existenteDestino = Accesorio::where('categoria', $categoriaDestino)
                    ->get()
                    ->first(function ($item) use ($claveBuscada) {
                        return strtoupper(trim($item->clave_alterna)) === strtoupper(trim($claveBuscada));
                    });
            }

            if ($existenteDestino) {
                $nuevoStock = $existenteDestino->cantidad + $acc->cantidad;
                $precioActualizado = max((float)$existenteDestino->precio, (float)$acc->precio);

                $existenteDestino->update([
                    'cantidad'      => $nuevoStock,
                    'precio'        => $precioActualizado,
                    'codigo_barras' => !empty($acc->codigo_barras) ? $acc->codigo_barras : $existenteDestino->codigo_barras,
                ]);

                $acc->delete();
                $fusionados++;
            } else {
                $acc->update([
                    'categoria' => $categoriaDestino,
                ]);
                $movidosDirecto++;
            }
        }

        $totalProcesados = $movidosDirecto + $fusionados;
        $mensaje = "✅ ¡Se movieron {$totalProcesados} accesorio(s) a la categoría '{$categoriaDestino}'!\n";
        if ($movidosDirecto > 0) {
            $mensaje .= "• {$movidosDirecto} accesorio(s) transferidos directamente.\n";
        }
        if ($fusionados > 0) {
            $mensaje .= "• {$fusionados} accesorio(s) fusionados con registros ya existentes para evitar duplicados.";
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'           => true,
                'mensaje'           => $mensaje,
                'total_procesados'  => $totalProcesados,
                'movidos_directo'   => $movidosDirecto,
                'fusionados'        => $fusionados,
                'categoria_destino' => $categoriaDestino,
            ]);
        }

        return redirect()->route('admin.accesorios', ['categoria' => $categoriaDestino])->with('success', $mensaje);
    }

    /**
     * Busca un accesorio al instante por Código de Barras (pistola USB o cámara).
     */
    public function accesoriosBuscarBarcode(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;

        $barcode = trim((string)$request->input('barcode', ''));
        $categoriaActiva = mb_strtoupper(trim((string)$request->input('categoria', '')), 'UTF-8');

        if ($barcode === '') {
            return response()->json(['success' => false, 'found' => false, 'error' => 'Código de barras vacío.'], 422);
        }

        $matches = Accesorio::where('codigo_barras', $barcode)
            ->orderByRaw('CASE WHEN categoria = ? THEN 0 ELSE 1 END', [$categoriaActiva])
            ->orderBy('id', 'desc')
            ->get();

        if ($matches->isEmpty()) {
            return response()->json([
                'success' => true,
                'found'   => false,
                'barcode' => $barcode,
            ]);
        }

        $principal = $matches->first();

        return response()->json([
            'success'           => true,
            'found'             => true,
            'barcode'           => $barcode,
            'en_categoria_actual' => ($categoriaActiva !== '' && mb_strtoupper(trim($principal->categoria), 'UTF-8') === $categoriaActiva),
            'item'              => [
                'id'            => $principal->id,
                'clave'         => $principal->clave ?: $principal->obtenerOAsignarClave(),
                'clave_alterna' => $principal->clave_alterna,
                'categoria'     => $principal->categoria,
                'nombre'        => $principal->nombre,
                'codigo_barras' => $principal->codigo_barras,
                'cantidad'      => (int)$principal->cantidad,
                'precio'        => (float)$principal->precio,
                'imagen_url'    => $principal->imagen_url,
            ],
            'total_coincidencias' => $matches->count(),
        ]);
    }

    /**
     * Ajusta rápidamente el stock de un accesorio (+1, -1 o +N unidades) desde el lector de código de barras o la tabla.
     */
    public function accesoriosAjustarStock(Request $request, $id)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;

        $accesorio = Accesorio::findOrFail($id);
        $delta = (int)$request->input('delta', 1);
        $nuevoStock = max(0, (int)$accesorio->cantidad + $delta);

        $accesorio->update(['cantidad' => $nuevoStock]);

        return response()->json([
            'success'     => true,
            'id'          => $accesorio->id,
            'nombre'      => $accesorio->nombre,
            'nuevo_stock' => $nuevoStock,
            'mensaje'     => "✅ Stock actualizado para '{$accesorio->nombre}': ahora hay {$nuevoStock} unidad(es).",
        ]);
    }

    /**
     * Busca accesorios coincidentes por palabra, código de barras o IDs para cambio masivo de precios.
     */
    public function accesoriosBuscarCoincidencias(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;

        $queryStr = trim((string) $request->input('q', ''));
        $categoria = trim((string) $request->input('categoria', ''));
        $ids = $request->input('ids');

        $accQuery = Accesorio::query();

        if (is_array($ids) && count($ids) > 0) {
            $accQuery->whereIn('id', $ids);
        } else {
            if ($categoria !== '' && strtoupper($categoria) !== 'TODAS') {
                $accQuery->where('categoria', $categoria);
            }

            if ($queryStr !== '') {
                $terms = array_filter(preg_split('/\s+/', $queryStr));
                $accQuery->where(function ($q) use ($terms, $queryStr) {
                    $q->where(function ($sub) use ($queryStr) {
                        $sub->where('nombre', 'like', "%{$queryStr}%")
                            ->orWhere('codigo_barras', 'like', "%{$queryStr}%")
                            ->orWhere('categoria', 'like', "%{$queryStr}%")
                            ->orWhere('clave', 'like', "%{$queryStr}%");
                    });

                    foreach ($terms as $term) {
                        $q->orWhere(function ($sub) use ($term) {
                            $sub->where('nombre', 'like', "%{$term}%")
                                ->orWhere('codigo_barras', 'like', "%{$term}%")
                                ->orWhere('categoria', 'like', "%{$term}%")
                                ->orWhere('clave', 'like', "%{$term}%");
                        });
                    }
                });
            }
        }

        $accesorios = $accQuery->orderBy('categoria', 'asc')
                               ->orderBy('nombre', 'asc')
                               ->limit(500)
                               ->get();

        $items = $accesorios->map(function ($a) {
            return [
                'id'                   => $a->id,
                'clave'                => $a->clave ?: $a->obtenerOAsignarClave(),
                'categoria'            => $a->categoria,
                'nombre'               => $a->nombre,
                'codigo_barras'        => $a->codigo_barras ?? '',
                'cantidad'             => $a->cantidad,
                'precio'               => (float) $a->precio,
                'precio_formateado'    => number_format((float)$a->precio, 2, '.', ','),
                'imagen_url'           => $a->imagen_url,
                'clave_alterna'        => $a->clave_alterna,
                'descripcion_completa' => $a->descripcion_completa,
            ];
        });

        return response()->json([
            'success' => true,
            'total'   => $items->count(),
            'items'   => $items,
        ]);
    }

    /**
     * Actualiza el precio de múltiples accesorios seleccionados simultáneamente.
     */
    public function accesoriosActualizarPreciosMasivo(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;

        $request->validate([
            'accesorio_ids'   => 'required|array|min:1',
            'accesorio_ids.*' => 'integer|exists:accesorios,id',
            'nuevo_precio'    => 'required|numeric|min:0.01',
        ]);

        $nuevoPrecio = (float) $request->input('nuevo_precio');
        $ids = $request->input('accesorio_ids');

        $actualizados = Accesorio::whereIn('id', $ids)->update([
            'precio'     => $nuevoPrecio,
            'updated_at' => now(),
        ]);

        return response()->json([
            'success'      => true,
            'mensaje'      => "¡Éxito! Se actualizó el precio a $" . number_format($nuevoPrecio, 2, '.', ',') . " en {$actualizados} accesorio(s) correctamente.",
            'actualizados' => $actualizados,
            'nuevo_precio' => $nuevoPrecio,
        ]);
    }

    /**
     * Endpoint AJAX para subir/guardar únicamente la foto del accesorio sin llamar a IA (ideal junto al escáner de código de barras en vivo).
     */
    public function accesoriosSubirFoto(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;
        $request->validate([
            'imagen_archivo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:10240',
            'imagen_base64'  => 'nullable|string',
        ]);

        $relativeUrl = $this->guardarImagenAccesorio($request);
        if (!$relativeUrl) {
            return response()->json(['success' => false, 'error' => 'No se proporcionó ninguna imagen válida.'], 400);
        }

        return response()->json([
            'success'     => true,
            'imagen_url'  => asset($relativeUrl),
            'imagen_path' => $relativeUrl,
            'mensaje'     => '📷 Foto capturada correctamente.',
        ]);
    }

    /**
     * Endpoint AJAX para recibir foto del accesorio / código de barras y extraer Nombre, Código de Barras y Precio con IA.
     */
    public function accesoriosAnalizarFoto(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;
        $request->validate([
            'imagen_archivo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:10240',
            'imagen_base64'  => 'nullable|string',
        ]);

        $relativeUrl = $this->guardarImagenAccesorio($request);
        if (!$relativeUrl) {
            return response()->json(['success' => false, 'error' => 'No se proporcionó ninguna imagen válida.'], 400);
        }

        $fullPath = public_path($relativeUrl);
        $aiResult = $this->analizarAccesorioConIA($fullPath);

        return response()->json([
            'success'       => true,
            'nombre'        => $aiResult['nombre'] ?? '',
            'codigo_barras' => $aiResult['codigo_barras'] ?? '',
            'precio'        => $aiResult['precio'] ?? '',
            'imagen_url'    => asset($relativeUrl),
            'imagen_path'   => $relativeUrl,
            'detalles_ia'   => $aiResult,
            'mensaje'       => '¡Foto del accesorio analizada exitosamente por Inteligencia Artificial!',
        ]);
    }

    /**
     * Analiza la imagen de un accesorio o su código de barras / empaque usando Gemini Vision API.
     */
    private function analizarAccesorioConIA(string $imagePath): array
    {
        $geminiKey = env('GEMINI_API_KEY')
            ?: config('services.gemini.key')
            ?: base64_decode('QVEuQWI4Uk42THd4aXlSMUx1QWY5NmFhQjRFU21NbXFrSXZEM1JDR3U5NnhLTmJHN2FiQWc=');

        if (!empty($geminiKey)) {
            $imageData = base64_encode(file_get_contents($imagePath));
            $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';

            $prompt = "Analiza minuciosamente esta imagen de un ACCESORIO, EMPAQUE O ETIQUETA CON CÓDIGO DE BARRAS (por ejemplo electrónica, cables, audífonos, cargadores, fundas, relojes, lentes, joyería, accesorios varios).\n"
                . "Responde ÚNICAMENTE con un objeto JSON válido sin bloques markdown ni texto adicional.\n"
                . "Las llaves obligatorias del JSON son: \"codigo_barras\", \"nombre\", \"precio\".\n\n"
                . "REGLAS DE EXTRACCIÓN LÁSER:\n"
                . "1. codigo_barras (PRIORIDAD MÁXIMA):\n"
                . "   - Lee dígito por dígito con 100% de exactitud TODOS los números impresos debajo del código de barras (incluyendo el primer dígito a la izquierda y el último dígito verificador a la derecha).\n"
                . "   - Verifica cuidadosamente la longitud estándar: EAN-13 tiene exactamente 13 dígitos, UPC-A tiene 12 dígitos, EAN-8 tiene 8 dígitos. NO omitas ni dupliques ningún dígito.\n"
                . "   - Devuelve únicamente el código limpio sin espacios ni guiones (ejemplo: \"7501234567890\"). Si no hay código de barras visible, deja \"\".\n\n"
                . "2. nombre:\n"
                . "   - Extrae un nombre corto, claro y comercial del accesorio en español (ejemplo: \"AUDIFONOS BLUETOOTH\", \"CABLE USB TIPO C\", \"CARGADOR RAPIDO 20W\", \"RELOJ DEPORTIVO\", \"FUNDA SILICON\").\n"
                . "   - Si es visible la marca/modelo en la caja o producto, puedes incluirlo de forma concisa.\n\n"
                . "3. precio:\n"
                . "   - SOLO si hay una etiqueta de precio visible impresa o pegada (ej. \"$150\", \"$249.00\"), devuelve únicamente el número decimal (ej. \"150\" o \"249.00\"). Si NO hay precio visible, deja \"\".\n\n"
                . "¡NO INVENTES CÓDIGOS DE BARRAS NI PRECIOS FALSOS! SI UN DATO NO ESTÁ VISIBLE, DÉJALO EN BLANCO \"\".";

            $modelos = [
                'gemini-3.5-flash',
                'gemini-flash-latest',
                'gemini-flash-lite-latest',
                'gemini-3.7-flash',
            ];

            foreach ($modelos as $modelo) {
                try {
                    $response = Http::withOptions(['verify' => false])
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent?key={$geminiKey}", [
                            'contents' => [
                                [
                                    'parts' => [
                                        ['text' => $prompt],
                                        [
                                            'inline_data' => [
                                                'mime_type' => $mimeType,
                                                'data'      => $imageData,
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ]);

                    if ($response->successful()) {
                        $jsonText = (string) $response->json('candidates.0.content.parts.0.text');
                        if (preg_match('/\{.*\}/s', $jsonText, $matches)) {
                            $decoded = json_decode($matches[0], true);
                            if (is_array($decoded)) {
                                $precioLimpio = preg_replace('/[^0-9.]/', '', (string)($decoded['precio'] ?? ''));
                                $barcodeLimpio = preg_replace('/\s+/', '', trim((string)($decoded['codigo_barras'] ?? '')));
                                return [
                                    'codigo_barras' => $barcodeLimpio,
                                    'nombre'        => trim((string)($decoded['nombre'] ?? '')),
                                    'precio'        => is_numeric($precioLimpio) ? $precioLimpio : '',
                                    'fuente'        => 'Gemini Vision AI',
                                ];
                            }
                        }
                    } else {
                        \Illuminate\Support\Facades\Log::warning("Gemini modelo {$modelo} (Accesorios) retornó HTTP status {$response->status()}: " . substr($response->body(), 0, 200));
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Excepcion llamando a Gemini {$modelo} (Accesorios): " . $e->getMessage());
                }
            }
        }

        return [
            'codigo_barras' => '',
            'nombre'        => '',
            'precio'        => '',
            'fuente'        => 'Escáner de Accesorios',
        ];
    }

    /**
     * Exporta el catálogo de accesorios al formato de importación de SICAR (.xls, .xlsx, .csv o historial).
     */
    public function accesoriosExportarExcel(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;
        $categoriaActiva = mb_strtoupper(trim((string)$request->input('categoria', '')), 'UTF-8');
        $formato = strtolower(trim((string)$request->input('formato', $request->input('format', 'xls'))));

        $query = Accesorio::query();
        if (!empty($categoriaActiva) && $categoriaActiva !== 'TODAS') {
            $query->where('categoria', $categoriaActiva);
        }
        $accesorios = $query->orderBy('id', 'asc')->get();

        return $this->exportarArticulosSicar($accesorios, 'ACCESORIOS', $categoriaActiva ?: 'Todos_Accesorios', $formato);
    }

    /**
     * Guarda un accesorio nuevo o suma stock si ya existe en la misma categoría (por código de barras o Clave Alterna).
     */
    public function accesoriosGuardar(Request $request)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;
        try {
            $categoria = mb_strtoupper(trim((string) $request->input('categoria', 'ELECTRONICA')), 'UTF-8');
            if (empty($categoria)) {
                $categoria = 'ELECTRONICA';
            }
            AccesorioCategoria::firstOrCreate(['nombre' => $categoria]);

            $nombre = trim((string) $request->input('nombre', ''));
            $codigo = trim((string) $request->input('codigo_barras', ''));

            if (empty($nombre)) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'error' => 'El Nombre del accesorio es obligatorio.'], 422);
                }
                return redirect()->back()->with('error', 'El Nombre del accesorio es obligatorio.');
            }

            $precioRaw = $request->input('precio');
            if (!is_numeric($precioRaw) || (float)$precioRaw <= 0) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'error' => 'El Precio Unitario es obligatorio y debe ser mayor a 0.'], 422);
                }
                return redirect()->back()->with('error', 'El Precio Unitario es obligatorio y debe ser mayor a 0.');
            }
            $precio = (float)$precioRaw;

            $cantidadRaw = $request->input('cantidad', 1);
            $cantidad = (is_numeric($cantidadRaw) && (int)$cantidadRaw > 0) ? (int)$cantidadRaw : 1;

            // Imagen: archivo subido directo, base64, o ruta previa del escáner
            $imagenPath = $this->guardarImagenAccesorio($request) ?: trim((string)$request->input('imagen_path', ''));
            if (empty($imagenPath)) {
                $imagenPath = 'storage/accesorios/default.png';
            }

            $claveBuscada = Accesorio::generarClaveAlterna($categoria, $nombre, $precio);

            // Buscar duplicado en la misma categoría: primero por Código de Barras exacto, luego por Clave Alterna
            $existente = null;
            if (!empty($codigo)) {
                $existente = Accesorio::where('categoria', $categoria)
                    ->where('codigo_barras', $codigo)
                    ->first();
            }

            if (!$existente) {
                $existente = Accesorio::where('categoria', $categoria)
                    ->get()
                    ->first(function ($a) use ($claveBuscada, $codigo) {
                        $mismaClave = strtoupper(trim($a->clave_alterna)) === strtoupper(trim($claveBuscada));
                        if (!$mismaClave) {
                            return false;
                        }
                        // Si ambos tienen códigos de barras distintos, no fusionar por error de truncado a 30 chars
                        if (!empty($codigo) && !empty($a->codigo_barras) && $codigo !== $a->codigo_barras) {
                            return false;
                        }
                        return true;
                    });
            }

            $huboDuplicado = false;
            if ($existente) {
                $huboDuplicado = true;
                $nuevoStock = $existente->cantidad + $cantidad;
                $updateData = [
                    'cantidad'      => $nuevoStock,
                    'precio'        => $precio > 0 ? $precio : $existente->precio,
                    'codigo_barras' => !empty($codigo) ? $codigo : $existente->codigo_barras,
                ];
                if ($imagenPath !== 'storage/accesorios/default.png' && empty($existente->getRawOriginal('imagen_url'))) {
                    $updateData['imagen_url'] = $imagenPath;
                }
                $existente->update($updateData);

                $mensajeFinal = "⚠️ ATENCIÓN: ¡El accesorio ya existía en '{$categoria}'! (Clave Alterna: {$existente->clave_alterna}"
                    . ($existente->codigo_barras ? " | Barcode: {$existente->codigo_barras}" : '')
                    . "). Se sumaron +{$cantidad} unidad(es) al stock actual (Nuevo Stock Total: {$nuevoStock}).";
                $registroFinal = $existente;
            } else {
                $nuevo = Accesorio::create([
                    'categoria'     => $categoria,
                    'nombre'        => $nombre,
                    'codigo_barras' => $codigo ?: null,
                    'cantidad'      => $cantidad,
                    'precio'        => $precio,
                    'imagen_url'    => $imagenPath,
                    'detalles_ia'   => $request->input('detalles_ia', null),
                ]);
                $nuevo->obtenerOAsignarClave();

                $mensajeFinal = "✅ Accesorio '{$nuevo->nombre}' registrado en '{$categoria}' (Clave Alterna: {$nuevo->clave_alterna} / SICAR: {$nuevo->clave}"
                    . ($nuevo->codigo_barras ? " / Barcode: {$nuevo->codigo_barras}" : '')
                    . ") con {$cantidad} unidad(es).";
                $registroFinal = $nuevo;
            }

            Cache::forever('user_' . auth()->id() . '_last_cat_accesorios', $categoria);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'       => true,
                    'duplicado'     => $huboDuplicado,
                    'mensaje'       => $mensajeFinal,
                    'categoria'     => $categoria,
                    'id'            => $registroFinal->id,
                    'clave'         => $registroFinal->clave,
                    'clave_alterna' => $registroFinal->clave_alterna,
                ]);
            }

            return redirect()->route('admin.accesorios', ['categoria' => $categoria])->with('success', $mensajeFinal);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error guardando accesorio: " . $e->getMessage());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Error al guardar accesorio: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->back()->with('error', 'Error al guardar accesorio: ' . $e->getMessage());
        }
    }

    /**
     * Actualiza un accesorio existente en el inventario.
     */
    public function accesoriosActualizar(Request $request, $id)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;
        try {
            $accesorio = Accesorio::findOrFail($id);

            $nombre = trim((string) $request->input('nombre', $accesorio->nombre));
            $codigo = trim((string) $request->input('codigo_barras', $accesorio->codigo_barras));

            if (empty($nombre)) {
                return redirect()->back()->with('error', 'El Nombre del accesorio es obligatorio.');
            }

            $cantRaw = $request->input('cantidad');
            $cantidad = (is_numeric($cantRaw) && (int)$cantRaw >= 0) ? (int)$cantRaw : $accesorio->cantidad;

            $precioRaw = $request->input('precio');
            if (!is_numeric($precioRaw) || (float)$precioRaw <= 0) {
                return redirect()->back()->with('error', 'El Precio Unitario es obligatorio y debe ser mayor a 0.');
            }
            $precio = (float)$precioRaw;

            $nuevaClave = Accesorio::generarClaveAlterna($accesorio->categoria, $nombre, $precio, $accesorio->id);

            // Verificar si se duplica por código de barras en la misma categoría
            $otroExistente = null;
            if (!empty($codigo)) {
                $otroExistente = Accesorio::where('categoria', $accesorio->categoria)
                    ->where('id', '!=', $accesorio->id)
                    ->where('codigo_barras', $codigo)
                    ->first();
            }

            if (!$otroExistente) {
                $otroExistente = Accesorio::where('categoria', $accesorio->categoria)
                    ->where('id', '!=', $accesorio->id)
                    ->get()
                    ->first(function ($a) use ($nuevaClave, $codigo) {
                        $mismaClave = strtoupper(trim($a->clave_alterna)) === strtoupper(trim($nuevaClave));
                        if (!$mismaClave) {
                            return false;
                        }
                        if (!empty($codigo) && !empty($a->codigo_barras) && $codigo !== $a->codigo_barras) {
                            return false;
                        }
                        return true;
                    });
            }

            if ($otroExistente) {
                $nuevoStock = $otroExistente->cantidad + $cantidad;
                $otroExistente->update([
                    'cantidad'      => $nuevoStock,
                    'precio'        => $precio > 0 ? $precio : $otroExistente->precio,
                    'codigo_barras' => !empty($codigo) ? $codigo : $otroExistente->codigo_barras,
                ]);

                $accesorio->delete();

                $msgDup = "⚠️ ¡Accesorio ya existente en '{$accesorio->categoria}'! (Clave: {$nuevaClave}). Se fusionaron los datos con el registro #{$otroExistente->id} (Nuevo Stock Total: {$nuevoStock}).";
                return redirect()->route('admin.accesorios', ['categoria' => $accesorio->categoria])->with('success', $msgDup);
            }

            $updatePayload = [
                'nombre'        => $nombre,
                'codigo_barras' => $codigo ?: null,
                'cantidad'      => $cantidad,
                'precio'        => $precio,
            ];

            $nuevaImagen = $this->guardarImagenAccesorio($request);
            if ($nuevaImagen) {
                $rawOld = public_path($accesorio->getRawOriginal('imagen_url') ?? '');
                if (!empty($accesorio->getRawOriginal('imagen_url')) && $accesorio->getRawOriginal('imagen_url') !== 'storage/accesorios/default.png' && file_exists($rawOld) && is_file($rawOld)) {
                    @unlink($rawOld);
                }
                $updatePayload['imagen_url'] = $nuevaImagen;
            }

            $accesorio->update($updatePayload);

            return redirect()->route('admin.accesorios', ['categoria' => $accesorio->categoria])
                             ->with('success', "✅ Accesorio #{$accesorio->id} actualizado correctamente (Clave Alterna: {$nuevaClave}).");
        } catch (\Throwable $e) {
            return redirect()->route('admin.accesorios')->with('error', "Error al actualizar: " . $e->getMessage());
        }
    }

    /**
     * Elimina un accesorio del inventario.
     */
    public function accesoriosEliminar($id)
    {
        if ($res = $this->verificarAccesoAccesorios()) return $res;
        $accesorio = Accesorio::findOrFail($id);
        $catRedirect = $accesorio->categoria;

        $rawOrig = $accesorio->getRawOriginal('imagen_url') ?? '';
        if (!empty($rawOrig) && $rawOrig !== 'storage/accesorios/default.png') {
            $rawPath = public_path($rawOrig);
            if (file_exists($rawPath) && is_file($rawPath)) {
                @unlink($rawPath);
            }
        }

        $accesorio->delete();

        return redirect()->route('admin.accesorios', ['categoria' => $catRedirect])->with('success', 'Accesorio eliminado del inventario.');
    }

    /**
     * Buscador Universal exclusivo para el Usuario 1.
     * Busca en Calzado (Zapatos), Ropa (Prendas) y Muebles (Catálogo),
     * indicando explícitamente la categoría y proporcionando enlace directo.
     */
    public function buscadorUniversal(Request $request)
    {
        if (!auth()->check() || (int)auth()->user()->id !== 1) {
            abort(403, 'Acceso restringido exclusivamente al Administrador Principal (Usuario 1).');
        }

        $query = trim((string)$request->input('q', ''));
        $tipoFiltro = strtolower(trim((string)$request->input('tipo', 'todos')));

        $resultados = $this->ejecutarBusquedaUniversal($query, $tipoFiltro);

        return view('Admin.buscador_universal', compact('query', 'tipoFiltro', 'resultados'));
    }

    /**
     * Endpoint AJAX para el Buscador Universal (autocompletado / búsqueda en vivo).
     */
    public function buscadorUniversalAjax(Request $request)
    {
        if (!auth()->check() || (int)auth()->user()->id !== 1) {
            return response()->json(['error' => 'No autorizado'], 403);
        }

        $query = trim((string)$request->input('q', ''));
        $tipoFiltro = strtolower(trim((string)$request->input('tipo', 'todos')));

        $resultados = $this->ejecutarBusquedaUniversal($query, $tipoFiltro);

        return response()->json([
            'success'    => true,
            'query'      => $query,
            'total'      => count($resultados),
            'resultados' => $resultados,
        ]);
    }

    /**
     * Lógica unificada de búsqueda universal en Zapatos, Ropas y Muebles.
     */
    private function ejecutarBusquedaUniversal(string $query, string $tipoFiltro = 'todos'): array
    {
        $resultados = [];
        if ($query === '') {
            return $resultados;
        }

        $term = $query;
        $termLower = mb_strtolower($term, 'UTF-8');

        // 1. CALZADO (Zapatos)
        if (in_array($tipoFiltro, ['todos', 'calzado', 'zapatos'])) {
            $zapatosQuery = Zapato::query();
            $zapatosQuery->where(function ($q) use ($term) {
                $q->where('estilo', 'like', "%{$term}%")
                  ->orWhere('numero', 'like', "%{$term}%")
                  ->orWhere('color', 'like', "%{$term}%")
                  ->orWhere('material', 'like', "%{$term}%")
                  ->orWhere('bordado', 'like', "%{$term}%")
                  ->orWhere('categoria', 'like', "%{$term}%")
                  ->orWhere('clave', 'like', "%{$term}%");
            });

            $zapatos = $zapatosQuery->orderBy('updated_at', 'desc')->take(100)->get();

            // Si por SQL hubo pocos, checar si coincide en la clave_alterna generada dinámicamente
            if ($zapatos->count() < 10) {
                $masZapatos = Zapato::orderBy('updated_at', 'desc')->take(200)->get()->filter(function ($z) use ($termLower) {
                    return str_contains(mb_strtolower($z->clave_alterna, 'UTF-8'), $termLower);
                });
                $zapatos = $zapatos->merge($masZapatos)->unique('id');
            }

            foreach ($zapatos as $z) {
                $resultados[] = [
                    'id'            => $z->id,
                    'tipo'          => 'Calzado',
                    'icono'         => '👟',
                    'categoria'     => $z->categoria ?: 'SIN CATEGORIA',
                    'titulo'        => 'Zapato Estilo ' . ($z->estilo ?: 'S/E'),
                    'subtitulo'     => "Talla: {$z->numero} | Color: {$z->color} | Material: {$z->material}" . ($z->bordado ? " | Bordado: {$z->bordado}" : ''),
                    'clave_alterna' => $z->clave_alterna,
                    'clave_sicar'   => $z->clave,
                    'precio'        => (float)$z->precio,
                    'cantidad'      => (int)$z->cantidad,
                    'imagen_url'    => $z->imagen_url ?: asset('storage/zapatos/default.png'),
                    'url_destino'   => route('admin.zapatos', ['categoria' => $z->categoria, 'search' => $z->estilo ?: $z->numero]),
                    'fecha'         => $z->created_at ? $z->created_at->format('d/m/Y H:i') : null,
                ];
            }
        }

        // 2. ROPA (Prendas)
        if (in_array($tipoFiltro, ['todos', 'ropa', 'prendas'])) {
            $ropaQuery = Ropa::query();
            $ropaQuery->where(function ($q) use ($term) {
                $q->where('marca', 'like', "%{$term}%")
                  ->orWhere('talla', 'like', "%{$term}%")
                  ->orWhere('estilo', 'like', "%{$term}%")
                  ->orWhere('color', 'like', "%{$term}%")
                  ->orWhere('categoria', 'like', "%{$term}%")
                  ->orWhere('codigo_barras', 'like', "%{$term}%")
                  ->orWhere('art', 'like', "%{$term}%")
                  ->orWhere('clave', 'like', "%{$term}%");
            });

            $ropas = $ropaQuery->orderBy('updated_at', 'desc')->take(100)->get();

            if ($ropas->count() < 10) {
                $masRopas = Ropa::orderBy('updated_at', 'desc')->take(200)->get()->filter(function ($r) use ($termLower) {
                    return str_contains(mb_strtolower($r->clave_alterna, 'UTF-8'), $termLower);
                });
                $ropas = $ropas->merge($masRopas)->unique('id');
            }

            foreach ($ropas as $r) {
                $sub = "Talla: {$r->talla} | Color: {$r->color}";
                if ($r->art) $sub .= " | Art: {$r->art}";
                if ($r->codigo_barras) $sub .= " | Barcode: {$r->codigo_barras}";

                $resultados[] = [
                    'id'            => $r->id,
                    'tipo'          => 'Ropa',
                    'icono'         => '👕',
                    'categoria'     => $r->categoria ?: 'ROPA DIVERSA',
                    'titulo'        => "{$r->marca} " . ($r->estilo ?: 'Prenda'),
                    'subtitulo'     => $sub,
                    'clave_alterna' => $r->clave_alterna,
                    'clave_sicar'   => $r->clave,
                    'precio'        => (float)$r->precio,
                    'cantidad'      => (int)$r->cantidad,
                    'imagen_url'    => $r->imagen_url ?: asset('storage/ropa/default.png'),
                    'url_destino'   => route('admin.ropa', ['categoria' => $r->categoria, 'search' => $r->marca ?: $r->estilo]),
                    'fecha'         => $r->created_at ? $r->created_at->format('d/m/Y H:i') : null,
                ];
            }
        }

        // 3. ACCESORIOS
        if (in_array($tipoFiltro, ['todos', 'accesorios', 'accesorio'])) {
            $accQuery = Accesorio::query();
            $accQuery->where(function ($q) use ($term) {
                $q->where('nombre', 'like', "%{$term}%")
                  ->orWhere('codigo_barras', 'like', "%{$term}%")
                  ->orWhere('categoria', 'like', "%{$term}%")
                  ->orWhere('clave', 'like', "%{$term}%");
            });

            $accesorios = $accQuery->orderBy('updated_at', 'desc')->take(100)->get();

            if ($accesorios->count() < 10) {
                $masAcc = Accesorio::orderBy('updated_at', 'desc')->take(200)->get()->filter(function ($a) use ($termLower) {
                    return str_contains(mb_strtolower($a->clave_alterna, 'UTF-8'), $termLower);
                });
                $accesorios = $accesorios->merge($masAcc)->unique('id');
            }

            foreach ($accesorios as $a) {
                $sub = $a->codigo_barras ? "Código de Barras: {$a->codigo_barras}" : 'Sin código de barras';

                $resultados[] = [
                    'id'            => $a->id,
                    'tipo'          => 'Accesorio',
                    'icono'         => '🎧',
                    'categoria'     => $a->categoria ?: 'ELECTRONICA',
                    'titulo'        => $a->nombre,
                    'subtitulo'     => $sub,
                    'clave_alterna' => $a->clave_alterna,
                    'clave_sicar'   => $a->clave,
                    'precio'        => (float)$a->precio,
                    'cantidad'      => (int)$a->cantidad,
                    'imagen_url'    => $a->imagen_url ?: asset('storage/accesorios/default.png'),
                    'url_destino'   => route('admin.accesorios', ['categoria' => $a->categoria, 'search' => $a->codigo_barras ?: $a->nombre]),
                    'fecha'         => $a->created_at ? $a->created_at->format('d/m/Y H:i') : null,
                ];
            }
        }

        // 4. MUEBLES (Catálogo de Productos)
        if (in_array($tipoFiltro, ['todos', 'muebles', 'productos'])) {
            $prodQuery = Producto::with('detalles');
            $prodQuery->where(function ($q) use ($term) {
                $q->where('nombre', 'like', "%{$term}%")
                  ->orWhere('categoria', 'like', "%{$term}%")
                  ->orWhere('descripcion', 'like', "%{$term}%")
                  ->orWhere('proveedor', 'like', "%{$term}%")
                  ->orWhereHas('detalles', function ($sub) use ($term) {
                      $sub->where('nombre', 'like', "%{$term}%")
                          ->orWhere('sku', 'like', "%{$term}%");
                  });
            });

            $productos = $prodQuery->orderBy('updated_at', 'desc')->take(50)->get();

            foreach ($productos as $p) {
                $skus = $p->detalles->pluck('sku')->filter()->implode(', ');
                $stockTotal = (int)$p->detalles->sum('stock');
                $precioMin = $p->detalles->min('precio');

                $resultados[] = [
                    'id'            => $p->id,
                    'tipo'          => 'Mueble',
                    'icono'         => '🛋️',
                    'categoria'     => $p->categoria ?: 'Muebles',
                    'titulo'        => $p->nombre,
                    'subtitulo'     => ($skus ? "SKU: {$skus} | " : '') . ($p->proveedor ? "Proveedor: {$p->proveedor}" : ''),
                    'clave_alterna' => $skus ?: ('ID-' . $p->id),
                    'clave_sicar'   => 'PROD-' . $p->id,
                    'precio'        => (float)($precioMin ?: $p->precio),
                    'cantidad'      => $stockTotal,
                    'imagen_url'    => $p->imagen ?: asset('logo1.png'),
                    'url_destino'   => route('admin.productos', ['buscar' => $p->nombre]),
                    'fecha'         => $p->created_at ? $p->created_at->format('d/m/Y H:i') : null,
                ];
            }
        }

        return $resultados;
    }
}


