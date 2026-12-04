<?php

use App\Http\Controllers\PrincipalController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\FacturacionController;
use App\Http\Controllers\FeedController;
use Illuminate\Support\Facades\Route;

// Ruta de Inicio
Route::get('/', [PrincipalController::class, 'inicio'])->name('inicio');
Route::redirect('/inicio', '/');

// Catálogo y filtros
Route::get('/catalogo', [PrincipalController::class, 'catalogo'])->name('catalogo');

// Feed XML de Productos para Marketing (Meta / Facebook Catalog, Google Shopping, TikTok)
Route::get('/feed/productos.xml', [FeedController::class, 'xml'])->name('feed.productos');
Route::get('/feed/google-shopping.xml', [FeedController::class, 'xml']);
Route::get('/feed/facebook-catalog.xml', [FeedController::class, 'xml']);

// Términos, Privacidad y Políticas de Envío
Route::get('/terminos-y-condiciones', [PrincipalController::class, 'terminosCondiciones'])->name('terminos');
Route::get('/aviso-de-privacidad', [PrincipalController::class, 'avisoPrivacidad'])->name('privacidad');
Route::get('/politicas-de-envio', [PrincipalController::class, 'politicasEnvio'])->name('politicas-envio');

// Ficha de detalle de producto
Route::get('/productos/{id}', [PrincipalController::class, 'detalle'])->name('productos.detalle');

// Rutas de Carrito
Route::get('/carrito', [PrincipalController::class, 'carrito'])->name('carrito');
Route::post('/carrito/agregar/{id}', [PrincipalController::class, 'agregarAlCarrito'])->name('carrito.agregar');
Route::post('/carrito/actualizar/{id}', [PrincipalController::class, 'actualizarCarrito'])->name('carrito.actualizar');
Route::get('/carrito/eliminar/{id}', [PrincipalController::class, 'eliminarDelCarrito'])->name('carrito.eliminar');
Route::post('/carrito/guardar-despues/{id}', [PrincipalController::class, 'guardarParaDespues'])->name('carrito.guardar_despues');
Route::post('/carrito/mover-al-carrito/{id}', [PrincipalController::class, 'moverAlCarrito'])->name('carrito.mover_al_carrito');
Route::match(['get', 'post'], '/carrito/eliminar-guardado/{id}', [PrincipalController::class, 'eliminarGuardado'])->name('carrito.eliminar_guardado');
Route::post('/carrito/solicitud-especial/{id}', [PrincipalController::class, 'guardarSolicitudEspecial'])->name('carrito.solicitud_especial');
Route::post('/carrito/seleccionar-tipo-pago', [PrincipalController::class, 'seleccionarTipoPago'])->name('carrito.seleccionar_tipo_pago');

// Aplicación de cupones por el cliente
Route::post('/carrito/aplicar-cupon', [PrincipalController::class, 'aplicarCupon'])->name('carrito.cupon.aplicar');
Route::post('/carrito/quitar-cupon', [PrincipalController::class, 'quitarCupon'])->name('carrito.cupon.quitar');

// Rutas de Checkout y Procesamiento de Pedido (Permite compra como invitado o usuario autenticado)
Route::get('/finalizar-compra', [PrincipalController::class, 'finalizarCompra'])->name('checkout');
Route::post('/finalizar-compra', [PrincipalController::class, 'procesarCompra'])->name('checkout.procesar');

// Rutas de Pago Seguro Stripe (Sandbox / Producción)
Route::post('/checkout/crear-sesion-pago', [PrincipalController::class, 'crearSesionPagoStripe'])->name('checkout.stripe.session');
Route::get('/checkout/pago-exito', [PrincipalController::class, 'confirmarPagoStripe'])->name('checkout.stripe.exito');
Route::get('/checkout/pago-cancelado', [PrincipalController::class, 'cancelarPagoStripe'])->name('checkout.stripe.cancelado');
Route::post('/stripe/webhook', [PrincipalController::class, 'webhookStripe'])->name('checkout.stripe.webhook');

// Página de éxito del Pedido y Contactar Agente
Route::get('/pedido-confirmado/{id?}', [PrincipalController::class, 'pedidoConfirmado'])->name('pedido.confirmado');
Route::get('/pedido-confirmado', [PrincipalController::class, 'pedidoConfirmado']);
Route::match(['get', 'post'], '/pedido/{id}/contactar-agente', [PrincipalController::class, 'contactarAgentePedido'])->name('pedido.contactar_agente');

// Rutas de Autenticación Social (Google y Facebook)
Route::get('/auth/{provider}/redirect', [PrincipalController::class, 'socialRedirect'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [PrincipalController::class, 'socialCallback'])->name('social.callback');

// Rutas de Autenticación
Route::get('/iniciar-sesion', [PrincipalController::class, 'mostrarLogin'])->name('login');
Route::post('/iniciar-sesion', [PrincipalController::class, 'login'])->name('login.procesar');

Route::get('/registro', [PrincipalController::class, 'mostrarRegistro'])->name('registro');
Route::post('/registro', [PrincipalController::class, 'registro'])->name('registro.procesar');

// Rutas de Verificación de Correo Electrónico
Route::get('/email/verificar', [PrincipalController::class, 'mostrarAvisoVerificacion'])->middleware('auth')->name('verification.notice');
Route::get('/email/verificar/{id}/{hash}', [PrincipalController::class, 'verificarCorreo'])->middleware(['auth', 'signed'])->name('verification.verify');
Route::post('/email/reenviar-verificacion', [PrincipalController::class, 'reenviarVerificacion'])->middleware(['auth', 'throttle:6,1'])->name('verification.resend');

Route::get('/cerrar-sesion', [PrincipalController::class, 'logout'])->name('logout');
Route::post('/cerrar-sesion', [PrincipalController::class, 'logout'])->name('logout.post');

// Rutas de Perfil de Usuario
Route::get('/perfil', [PrincipalController::class, 'mostrarPerfil'])->middleware('auth')->name('perfil');
Route::post('/perfil', [PrincipalController::class, 'actualizarPerfil'])->middleware('auth')->name('perfil.actualizar');


// Ruta para reclamar beneficio de la ruleta
Route::post('/ruleta/reclamar', [PrincipalController::class, 'reclamarPremioRuleta'])->name('ruleta.reclamar');

// Ruta para verificación de Cobertura de Código Postal (CP)
Route::post('/verificar-cobertura-cp', [PrincipalController::class, 'verificarCodigoPostal'])->name('cp.verificar');

// Ruta para enviar solicitud de atención a ventas por API
Route::post('/carrito/contactar-agente', [PrincipalController::class, 'contactarAgenteVentasApi'])->name('carrito.contactar_agente');

// Rutas del Portal de Facturación Electrónica SAT (FastAPI)
Route::get('/facturacion', [FacturacionController::class, 'mostrarFormulario'])->name('facturacion.index');
Route::post('/facturacion/buscar', [FacturacionController::class, 'buscarPedido'])->name('facturacion.buscar');
Route::post('/facturacion/solicitar', [FacturacionController::class, 'solicitarFactura'])->name('facturacion.solicitar');
Route::get('/facturacion/descargar-pdf/{id}', [FacturacionController::class, 'descargarPdf'])->name('facturacion.descargar.pdf');
Route::get('/facturacion/descargar-xml/{id}', [FacturacionController::class, 'descargarXml'])->name('facturacion.descargar.xml');



// --- RUTAS DE ADMINISTRACIÓN (Protegidas por verificación de rol de administrador) ---
Route::prefix('admin')->middleware('es_admin')->group(function () {
    // Dashboard general
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');

    // CRUD de Muebles / Artículos
    Route::get('/muebles', [AdminController::class, 'productosIndex'])->name('admin.productos');
    Route::get('/muebles/crear', [AdminController::class, 'productosCrear'])->name('admin.productos.crear');
    Route::get('/muebles/exportar-excel', [AdminController::class, 'productosExportarExcel'])->name('admin.productos.excel');
    Route::post('/muebles/guardar', [AdminController::class, 'productosGuardar'])->name('admin.productos.guardar');
    Route::get('/muebles/editar/{id}', [AdminController::class, 'productosEditar'])->name('admin.productos.editar');
    Route::post('/muebles/actualizar/{id}', [AdminController::class, 'productosActualizar'])->name('admin.productos.actualizar');
    Route::get('/muebles/eliminar/{id}', [AdminController::class, 'productosEliminar'])->name('admin.productos.eliminar');
    Route::get('/muebles/descuento/{id}', [AdminController::class, 'productosDescuento'])->name('admin.productos.descuento');
    Route::post('/muebles/descuento/{id}', [AdminController::class, 'productosAplicarDescuento'])->name('admin.productos.aplicar_descuento');
    Route::post('/muebles/toggle-activo/{id}', [AdminController::class, 'toggleProductoActivo'])->name('admin.productos.toggle_activo');
    Route::post('/muebles/toggle-agotado/{id}', [AdminController::class, 'toggleProductoAgotado'])->name('admin.productos.toggle_agotado');
    Route::post('/muebles/toggle-ultima-pieza/{id}', [AdminController::class, 'toggleProductoUltimaPieza'])->name('admin.productos.toggle_ultima_pieza');
    Route::post('/muebles/actualizar-ultimas-piezas', [AdminController::class, 'actualizarUltimasPiezasSeleccion'])->name('admin.productos.actualizar_ultimas_piezas');
    Route::post('/muebles/toggle-promo-especial/{id}', [AdminController::class, 'toggleProductoPromoEspecial'])->name('admin.productos.toggle_promo_especial');
    Route::post('/subarticulos/toggle-activo/{id}', [AdminController::class, 'toggleSubarticuloActivo'])->name('admin.productos.subarticulo_toggle_activo');
    Route::post('/subarticulos/toggle-agotado/{id}', [AdminController::class, 'toggleSubarticuloAgotado'])->name('admin.productos.subarticulo_toggle_agotado');
    Route::post('/subarticulos/toggle-ultima-pieza/{id}', [AdminController::class, 'toggleSubarticuloUltimaPieza'])->name('admin.productos.subarticulo_toggle_ultima_pieza');

    // CRUD de Promociones del Mes (Pago de Contado y Pago a Meses MSI)
    Route::get('/promociones', [AdminController::class, 'promocionesIndex'])->name('admin.promociones');
    Route::get('/promociones/crear', [AdminController::class, 'promocionesCrear'])->name('admin.promociones.crear');
    Route::post('/promociones/guardar', [AdminController::class, 'promocionesGuardar'])->name('admin.promociones.guardar');
    Route::get('/promociones/editar/{id}', [AdminController::class, 'promocionesEditar'])->name('admin.promociones.editar');
    Route::post('/promociones/actualizar/{id}', [AdminController::class, 'promocionesActualizar'])->name('admin.promociones.actualizar');
    Route::post('/promociones/activar/{id}', [AdminController::class, 'promocionesActivar'])->name('admin.promociones.activar');
    Route::post('/promociones/desactivar/{id}', [AdminController::class, 'promocionesDesactivar'])->name('admin.promociones.desactivar');
    Route::post('/promociones/seleccionar-mes', [AdminController::class, 'promocionesSeleccionarMes'])->name('admin.promociones.seleccionar_mes');
    Route::post('/promociones/eliminar/{id}', [AdminController::class, 'promocionesEliminar'])->name('admin.promociones.eliminar');

    // CRUD de Cupones / Descuentos
    Route::get('/cupones', [AdminController::class, 'cuponesIndex'])->name('admin.cupones');
    Route::get('/cupones/crear', [AdminController::class, 'cuponesCrear'])->name('admin.cupones.crear');
    Route::post('/cupones/guardar', [AdminController::class, 'cuponesGuardar'])->name('admin.cupones.guardar');
    Route::get('/cupones/editar/{id}', [AdminController::class, 'cuponesEditar'])->name('admin.cupones.editar');
    Route::post('/cupones/actualizar/{id}', [AdminController::class, 'cuponesActualizar'])->name('admin.cupones.actualizar');
    Route::get('/cupones/eliminar/{id}', [AdminController::class, 'cuponesEliminar'])->name('admin.cupones.eliminar');

    // Ruleta de Premios para Nuevos Usuarios
    Route::get('/ruleta', [AdminController::class, 'ruletaIndex'])->name('admin.ruleta');
    Route::post('/ruleta/guardar', [AdminController::class, 'ruletaActualizar'])->name('admin.ruleta.actualizar');

    // Inventario de Zapatos con Escáner IA de Foto
    Route::get('/zapatos', [AdminController::class, 'zapatosIndex'])->name('admin.zapatos');
    Route::get('/zapatos/exportar-excel', [AdminController::class, 'zapatosExportarExcel'])->name('admin.zapatos.excel');
    Route::post('/zapatos/analizar-foto', [AdminController::class, 'zapatosAnalizarFoto'])->name('admin.zapatos.analizar');
    Route::post('/zapatos/guardar', [AdminController::class, 'zapatosGuardar'])->name('admin.zapatos.guardar');
    Route::post('/zapatos/guardar-apikey', [AdminController::class, 'zapatosGuardarApiKey'])->name('admin.zapatos.apikey');
    Route::post('/zapatos/actualizar/{id}', [AdminController::class, 'zapatosActualizar'])->name('admin.zapatos.actualizar');
    Route::get('/zapatos/eliminar/{id}', [AdminController::class, 'zapatosEliminar'])->name('admin.zapatos.eliminar');
    Route::post('/zapatos/categorias/guardar', [AdminController::class, 'zapatosCategoriaGuardar'])->name('admin.zapatos.categorias.guardar');
    Route::post('/zapatos/mover-categoria', [AdminController::class, 'zapatosMoverCategoria'])->name('admin.zapatos.mover_categoria');

    // Inventario de Ropa con Escáner IA de Foto
    Route::get('/ropa', [AdminController::class, 'ropaIndex'])->name('admin.ropa');
    Route::get('/ropa/exportar-excel', [AdminController::class, 'ropaExportarExcel'])->name('admin.ropa.excel');
    Route::post('/ropa/analizar-foto', [AdminController::class, 'ropaAnalizarFoto'])->name('admin.ropa.analizar');
    Route::post('/ropa/guardar', [AdminController::class, 'ropaGuardar'])->name('admin.ropa.guardar');
    Route::post('/ropa/guardar-apikey', [AdminController::class, 'zapatosGuardarApiKey'])->name('admin.ropa.apikey');
    Route::post('/ropa/actualizar/{id}', [AdminController::class, 'ropaActualizar'])->name('admin.ropa.actualizar');
    Route::get('/ropa/eliminar/{id}', [AdminController::class, 'ropaEliminar'])->name('admin.ropa.eliminar');
    Route::post('/ropa/categorias/guardar', [AdminController::class, 'ropaCategoriaGuardar'])->name('admin.ropa.categorias.guardar');
    Route::post('/ropa/mover-categoria', [AdminController::class, 'ropaMoverCategoria'])->name('admin.ropa.mover_categoria');
    Route::get('/ropa/buscar-coincidencias', [AdminController::class, 'ropaBuscarCoincidencias'])->name('admin.ropa.buscar_coincidencias');
    Route::post('/ropa/actualizar-precios-masivo', [AdminController::class, 'ropaActualizarPreciosMasivo'])->name('admin.ropa.actualizar_precios_masivo');

    // Inventario de Accesorios con Escáner de Código de Barras e IA de Foto
    Route::get('/accesorios', [AdminController::class, 'accesoriosIndex'])->name('admin.accesorios');
    Route::get('/accesorios/exportar-excel', [AdminController::class, 'accesoriosExportarExcel'])->name('admin.accesorios.excel');
    Route::post('/accesorios/analizar-foto', [AdminController::class, 'accesoriosAnalizarFoto'])->name('admin.accesorios.analizar');
    Route::post('/accesorios/subir-foto', [AdminController::class, 'accesoriosSubirFoto'])->name('admin.accesorios.subir_foto');
    Route::post('/accesorios/guardar', [AdminController::class, 'accesoriosGuardar'])->name('admin.accesorios.guardar');
    Route::post('/accesorios/guardar-apikey', [AdminController::class, 'zapatosGuardarApiKey'])->name('admin.accesorios.apikey');
    Route::post('/accesorios/actualizar/{id}', [AdminController::class, 'accesoriosActualizar'])->name('admin.accesorios.actualizar');
    Route::post('/accesorios/ajustar-stock/{id}', [AdminController::class, 'accesoriosAjustarStock'])->name('admin.accesorios.ajustar_stock');
    Route::get('/accesorios/eliminar/{id}', [AdminController::class, 'accesoriosEliminar'])->name('admin.accesorios.eliminar');
    Route::post('/accesorios/categorias/guardar', [AdminController::class, 'accesoriosCategoriaGuardar'])->name('admin.accesorios.categorias.guardar');
    Route::post('/accesorios/mover-categoria', [AdminController::class, 'accesoriosMoverCategoria'])->name('admin.accesorios.mover_categoria');
    Route::get('/accesorios/buscar-barcode', [AdminController::class, 'accesoriosBuscarBarcode'])->name('admin.accesorios.buscar_barcode');
    Route::get('/accesorios/buscar-coincidencias', [AdminController::class, 'accesoriosBuscarCoincidencias'])->name('admin.accesorios.buscar_coincidencias');
    Route::post('/accesorios/actualizar-precios-masivo', [AdminController::class, 'accesoriosActualizarPreciosMasivo'])->name('admin.accesorios.actualizar_precios_masivo');


    // Gestión y Seguimiento de Pedidos y Facturación FastAPI
    Route::get('/pedidos', [AdminController::class, 'pedidosIndex'])->name('admin.pedidos');
    Route::get('/pedidos/detalle/{id}', [AdminController::class, 'pedidosDetalle'])->name('admin.pedidos.detalle');
    Route::post('/pedidos/actualizar-estado/{id}', [AdminController::class, 'pedidosActualizarEstado'])->name('admin.pedidos.actualizar_estado');
    Route::post('/pedidos/facturar/{id}', [AdminController::class, 'pedidosEmitirFacturaFastApi'])->name('admin.pedidos.facturar');

    // Edición de Términos, Privacidad y Políticas de Envío
    Route::get('/terminos', [AdminController::class, 'terminosIndex'])->name('admin.terminos');
    Route::post('/terminos/actualizar', [AdminController::class, 'terminosActualizar'])->name('admin.terminos.actualizar');

    Route::get('/privacidad', [AdminController::class, 'privacidadIndex'])->name('admin.privacidad');
    Route::post('/privacidad/actualizar', [AdminController::class, 'privacidadActualizar'])->name('admin.privacidad.actualizar');

    Route::get('/politicas-envio', [AdminController::class, 'politicasEnvioIndex'])->name('admin.politicas_envio');
    Route::post('/politicas-envio/actualizar', [AdminController::class, 'politicasEnvioActualizar'])->name('admin.politicas_envio.actualizar');

    // Buscador Universal Exclusivo para Usuario 1
    Route::get('/buscador-universal', [AdminController::class, 'buscadorUniversal'])->name('admin.buscador_universal');
    Route::get('/buscador-universal/ajax', [AdminController::class, 'buscadorUniversalAjax'])->name('admin.buscador_universal.ajax');
});
