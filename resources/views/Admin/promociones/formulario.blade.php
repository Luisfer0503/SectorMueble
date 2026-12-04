@extends('layouts.admin')

@section('contenido')
    @php
        $esEdicion = $promocion->exists;
        $rutaAccion = $esEdicion
            ? route('admin.promociones.actualizar', $promocion->id)
            : route('admin.promociones.guardar');
        $mesesMsiActuales = old('meses_msi', $esEdicion ? $promocion->meses_msi_lista : [3, 6, 9, 12]);
        if (!is_array($mesesMsiActuales)) {
            $mesesMsiActuales = [];
        }
        $aplicaATodosActual = (bool) old('aplica_a_todos', $promocion->aplica_a_todos ?? false);
        $msiEnGeneralActual = (bool) old('msi_en_general', $esEdicion ? ($promocion->msi_en_general ?? true) : true);
        $seleccionadosActuales = array_map('intval', old('producto_ids', $productosSeleccionadosIds ?? []));
    @endphp

    <!-- Header -->
    <div class="pb-6 border-b border-zinc-200 mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs font-medium text-zinc-500 space-x-2 mb-2">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-amber-800">Inicio</a>
                <span>/</span>
                <a href="{{ route('admin.promociones') }}" class="hover:text-amber-800">Promociones del Mes</a>
                <span>/</span>
                <span class="text-zinc-800">{{ $esEdicion ? 'Editar Promoción' : 'Nueva Promoción' }}</span>
            </nav>
            <h1 class="serif-title text-3xl font-bold text-zinc-950">
                {{ $esEdicion ? 'Editar Promoción: ' . $promocion->nombre : 'Crear Nueva Promoción del Mes' }}
            </h1>
            <p class="text-zinc-500 text-sm mt-1">Configura los porcentajes de Pago de Contado y Pago a Meses (MSI) y elige exactamente qué muebles llevan esta promoción.</p>
        </div>
        <a href="{{ route('admin.promociones') }}" class="bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold uppercase tracking-wider px-5 py-2.5 rounded-xl transition-colors self-start sm:self-auto">
            ← Volver a Promociones
        </a>
    </div>

    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 rounded-xl text-rose-800 text-xs space-y-1">
            <strong class="font-bold block">Por favor revisa los siguientes campos:</strong>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $rutaAccion }}" method="POST" id="form-promocion" class="space-y-8">
        @csrf

        <!-- SECCIÓN 1: DATOS GENERALES Y MES -->
        <div class="bg-white border border-zinc-200 rounded-2xl p-6 shadow-xs">
            <div class="flex items-center gap-3 mb-5 pb-3 border-b border-zinc-100">
                <span class="w-7 h-7 rounded-full bg-zinc-950 text-white text-xs font-extrabold flex items-center justify-center">1</span>
                <div>
                    <h2 class="text-base font-bold text-zinc-950">Datos de la Promoción</h2>
                    <p class="text-xs text-zinc-500">Asigna un nombre y el mes al que corresponde esta campaña.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                <div class="md:col-span-6">
                    <label for="nombre" class="block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5">
                        Nombre de la Promoción *
                    </label>
                    <input type="text"
                           name="nombre"
                           id="nombre"
                           required
                           value="{{ old('nombre', $promocion->nombre) }}"
                           placeholder="Ej. Promoción Diciembre, Buen Fin, Hot Sale..."
                           class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-amber-700/30 focus:border-amber-700">
                </div>

                <div class="md:col-span-3">
                    <label for="mes" class="block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5">
                        Mes
                    </label>
                    <select name="mes" id="mes" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-amber-700/30 focus:border-amber-700">
                        <option value="">Sin mes específico</option>
                        @foreach($meses as $numMes => $nombreMes)
                            <option value="{{ $numMes }}" {{ (int) old('mes', $promocion->mes) === $numMes ? 'selected' : '' }}>
                                {{ $nombreMes }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label for="anio" class="block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5">
                        Año
                    </label>
                    <input type="number"
                           name="anio"
                           id="anio"
                           min="2024"
                           max="2100"
                           value="{{ old('anio', $promocion->anio ?? now('America/Mexico_City')->year) }}"
                           class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-4 py-2.5 text-sm font-semibold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-amber-700/30 focus:border-amber-700">
                </div>

                <div class="md:col-span-12">
                    <label for="descripcion" class="block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5">
                        Descripción / Notas (Opcional)
                    </label>
                    <textarea name="descripcion"
                              id="descripcion"
                              rows="2"
                              placeholder="Notas internas de la campaña (ej. Promoción navideña en salas y comedores)..."
                              class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-4 py-2.5 text-xs font-medium text-zinc-800 focus:outline-none focus:ring-2 focus:ring-amber-700/30 focus:border-amber-700">{{ old('descripcion', $promocion->descripcion) }}</textarea>
                </div>

                <div class="md:col-span-12">
                    <label class="inline-flex items-center gap-3 bg-emerald-50 border border-emerald-200 px-4 py-3 rounded-xl cursor-pointer">
                        <input type="checkbox"
                               name="activar_ahora"
                               value="1"
                               {{ old('activar_ahora', $promocion->activa ? '1' : '') ? 'checked' : '' }}
                               class="h-4 w-4 text-emerald-700 border-zinc-300 rounded focus:ring-emerald-600">
                        <span class="text-xs font-bold text-emerald-950">
                            Colocar y activar esta promoción en la tienda inmediatamente al guardar
                            <span class="block text-[11px] font-normal text-emerald-700">Si hay otra promoción activa, será reemplazada por esta automáticamente.</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2: PORCENTAJES CONTADO Y PAGO A MESES (MSI) -->
        <div class="bg-white border border-zinc-200 rounded-2xl p-6 shadow-xs">
            <div class="flex items-center gap-3 mb-5 pb-3 border-b border-zinc-100">
                <span class="w-7 h-7 rounded-full bg-zinc-950 text-white text-xs font-extrabold flex items-center justify-center">2</span>
                <div>
                    <h2 class="text-base font-bold text-zinc-950">Porcentajes: Pago de Contado y Pago a Meses (MSI)</h2>
                    <p class="text-xs text-zinc-500">Define el descuento de Contado y el descuento a Meses Sin Intereses que verán los clientes.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Inputs de porcentajes -->
                <div class="lg:col-span-7 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Pago de Contado -->
                        <div class="bg-zinc-50 border border-zinc-200 rounded-2xl p-4">
                            <label for="porcentaje_contado" class="block text-xs font-extrabold uppercase tracking-wider text-zinc-800 mb-1">
                                Pago de Contado (%) *
                            </label>
                            <p class="text-[11px] text-zinc-500 mb-3">Descuento pagando en 1 sola exhibición.</p>
                            <div class="relative">
                                <input type="number"
                                       name="porcentaje_contado"
                                       id="porcentaje_contado"
                                       min="0"
                                       max="99"
                                       required
                                       value="{{ old('porcentaje_contado', $promocion->porcentaje_contado ?? 40) }}"
                                       oninput="actualizarVistasPrevias()"
                                       class="w-full bg-white border-2 border-zinc-300 rounded-xl px-4 py-2.5 pr-10 text-2xl font-black text-zinc-950 focus:outline-none focus:border-zinc-900">
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xl font-black text-zinc-400">%</span>
                            </div>
                        </div>

                        <!-- Pago a Meses (MSI) -->
                        <div class="bg-amber-50/50 border border-amber-200 rounded-2xl p-4">
                            <label for="porcentaje_msi" class="block text-xs font-extrabold uppercase tracking-wider text-amber-950 mb-1">
                                Pago a Meses / MSI (%) *
                            </label>
                            <p class="text-[11px] text-amber-900/70 mb-3">Descuento pagando a Meses Sin Intereses (puede ser 0%).</p>
                            <div class="relative">
                                <input type="number"
                                       name="porcentaje_msi"
                                       id="porcentaje_msi"
                                       min="0"
                                       max="99"
                                       required
                                       value="{{ old('porcentaje_msi', $promocion->porcentaje_msi ?? 30) }}"
                                       oninput="actualizarVistasPrevias()"
                                       class="w-full bg-white border-2 border-amber-300 rounded-xl px-4 py-2.5 pr-10 text-2xl font-black text-amber-950 focus:outline-none focus:border-amber-700">
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xl font-black text-amber-500">%</span>
                            </div>
                        </div>
                    </div>

                    <!-- Plazos MSI habilitados -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-2xl p-4">
                        <span class="block text-xs font-extrabold uppercase tracking-wider text-zinc-700 mb-1">
                            Plazos de Meses Sin Intereses habilitados
                        </span>
                        <p class="text-[11px] text-zinc-500 mb-3">Selecciona los plazos que podrá elegir el cliente. Si desmarcas todos, solo se ofrecerá Pago de Contado.</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            @foreach($plazosMsi as $plazo)
                                <label class="flex items-center justify-center gap-2 bg-white border border-zinc-200 hover:border-amber-600 rounded-xl px-3 py-2.5 cursor-pointer transition-all">
                                    <input type="checkbox"
                                           name="meses_msi[]"
                                           value="{{ $plazo }}"
                                           onchange="actualizarVistasPrevias()"
                                           {{ in_array($plazo, array_map('intval', $mesesMsiActuales), true) ? 'checked' : '' }}
                                           class="chk-meses-msi h-4 w-4 text-amber-800 rounded border-zinc-300 focus:ring-amber-700">
                                    <span class="text-xs font-extrabold text-zinc-900">{{ $plazo }} MSI</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Alcance: Solo seleccionados vs Todo el catálogo (estilo Buen Fin) -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-2xl p-4 space-y-3">
                        <span class="block text-xs font-extrabold uppercase tracking-wider text-zinc-700">
                            ¿A qué muebles aplica esta promoción?
                        </span>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-start gap-2.5 bg-white border-2 rounded-xl p-3 cursor-pointer transition-all {{ !$aplicaATodosActual ? 'border-zinc-900 ring-1 ring-zinc-900/10' : 'border-zinc-200 hover:border-zinc-400' }}" id="card-alcance-seleccionados">
                                <input type="radio"
                                       name="aplica_a_todos"
                                       value="0"
                                       {{ !$aplicaATodosActual ? 'checked' : '' }}
                                       onchange="toggleAlcanceGeneral(false)"
                                       class="mt-0.5 h-4 w-4 accent-zinc-900">
                                <span>
                                    <span class="text-xs font-extrabold text-zinc-950 block">Solo muebles seleccionados</span>
                                    <span class="text-[11px] text-zinc-500 block mt-0.5">Únicamente los muebles que marques abajo tendrán esta promoción.</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-2.5 bg-white border-2 rounded-xl p-3 cursor-pointer transition-all {{ $aplicaATodosActual ? 'border-amber-700 ring-1 ring-amber-700/20' : 'border-zinc-200 hover:border-zinc-400' }}" id="card-alcance-todos">
                                <input type="radio"
                                       name="aplica_a_todos"
                                       value="1"
                                       {{ $aplicaATodosActual ? 'checked' : '' }}
                                       onchange="toggleAlcanceGeneral(true)"
                                       class="mt-0.5 h-4 w-4 accent-amber-800">
                                <span>
                                    <span class="text-xs font-extrabold text-zinc-950 block">Todo el catálogo + Especiales</span>
                                    <span class="text-[11px] text-zinc-500 block mt-0.5">Como Buen Fin: % especial en seleccionados y % general al resto.</span>
                                </span>
                            </label>
                        </div>

                        <!-- Campos de descuento general para el resto del catálogo -->
                        <div id="bloque-descuento-general" class="{{ $aplicaATodosActual ? '' : 'hidden' }} pt-3 mt-2 border-t border-zinc-200 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="porcentaje_contado_general" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-700 mb-1">
                                        % Contado (Resto del catálogo)
                                    </label>
                                    <div class="relative">
                                        <input type="number"
                                               name="porcentaje_contado_general"
                                               id="porcentaje_contado_general"
                                               min="0"
                                               max="99"
                                               value="{{ old('porcentaje_contado_general', $promocion->porcentaje_contado_general ?? 0) }}"
                                               class="w-full bg-white border border-zinc-300 rounded-xl px-3.5 py-2 pr-8 text-sm font-bold text-zinc-900">
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-zinc-400">%</span>
                                    </div>
                                </div>
                                <div id="campo-msi-general-wrapper" class="{{ $msiEnGeneralActual ? '' : 'opacity-50' }}">
                                    <label for="porcentaje_msi_general" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-700 mb-1">
                                        % MSI (Resto del catálogo)
                                    </label>
                                    <div class="relative">
                                        <input type="number"
                                               name="porcentaje_msi_general"
                                               id="porcentaje_msi_general"
                                               min="0"
                                               max="99"
                                               {{ $msiEnGeneralActual ? '' : 'disabled' }}
                                               value="{{ old('porcentaje_msi_general', $promocion->porcentaje_msi_general ?? 0) }}"
                                               class="w-full bg-white border border-zinc-300 rounded-xl px-3.5 py-2 pr-8 text-sm font-bold text-zinc-900 disabled:bg-zinc-100 disabled:cursor-not-allowed">
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-zinc-400">%</span>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white border border-zinc-200 rounded-xl px-3.5 py-2.5">
                                <input type="hidden" name="msi_en_general" value="0">
                                <label class="inline-flex items-start gap-2.5 cursor-pointer">
                                    <input type="checkbox"
                                           name="msi_en_general"
                                           id="msi_en_general"
                                           value="1"
                                           {{ $msiEnGeneralActual ? 'checked' : '' }}
                                           onchange="toggleMsiEnGeneral(this.checked)"
                                           class="mt-0.5 h-4 w-4 text-amber-800 border-zinc-300 rounded focus:ring-amber-700">
                                    <span class="text-xs font-bold text-zinc-800">
                                        Habilitar Meses Sin Intereses (MSI) también en el resto del catálogo
                                        <span class="block text-[11px] font-normal text-zinc-500">Si la desmarcas, el resto del catálogo tendrá únicamente Pago de Contado (sin MSI) y solo los muebles seleccionados tendrán MSI.</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Vista Previa en Vivo (Ejemplo con mueble de $10,000 MXN) -->
                <div class="lg:col-span-5">
                    <div class="bg-zinc-50 border border-zinc-200 rounded-2xl p-5 sticky top-6">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-amber-800 block mb-1">Vista Previa en Tienda</span>
                        <h3 class="text-sm font-bold text-zinc-950">Ejemplo en un mueble de $10,000.00 MXN</h3>
                        <p class="text-[11px] text-zinc-500 mt-0.5 mb-4">Así verán los clientes los precios en la ficha de los muebles seleccionados:</p>

                        <div class="space-y-3">
                            <!-- Card Contado -->
                            <div class="bg-white border-2 border-zinc-950 rounded-2xl p-4 shadow-2xs">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-zinc-950">✓ Pago de Contado</span>
                                    <span id="preview-badge-contado" class="bg-zinc-950 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">-40% OFF</span>
                                </div>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span id="preview-precio-contado" class="text-2xl font-black text-zinc-950 font-sans">$ 6,000.00</span>
                                    <span class="text-xs text-zinc-400 line-through font-sans">$ 10,000.00</span>
                                </div>
                                <p class="text-[11px] text-zinc-500 mt-1">Ahorra <strong id="preview-ahorro-contado" class="text-zinc-900">$ 4,000.00 MXN</strong></p>
                            </div>

                            <!-- Card MSI -->
                            <div id="preview-card-msi" class="bg-white border border-zinc-200 rounded-2xl p-4 shadow-2xs">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-zinc-950">Meses Sin Intereses</span>
                                    <span id="preview-badge-msi" class="bg-amber-100 text-amber-950 border border-amber-300 text-[10px] font-bold px-2 py-0.5 rounded-full">-30% + MSI</span>
                                </div>
                                <div class="flex items-baseline gap-1.5 mt-1">
                                    <span id="preview-cuota-msi" class="text-2xl font-black text-zinc-950 font-sans">$ 583.33</span>
                                    <span id="preview-plazo-msi-label" class="text-xs font-bold text-zinc-600">/ mes (12 MSI)</span>
                                </div>
                                <p class="text-[11px] text-zinc-500 mt-1">Total a MSI: <strong id="preview-total-msi" class="text-zinc-900">$ 7,000.00 MXN</strong></p>
                            </div>

                            <div id="preview-sin-msi" class="hidden bg-zinc-100 border border-zinc-200 rounded-xl p-3 text-xs text-zinc-500 text-center">
                                Pago a Meses Sin Intereses deshabilitado para esta promoción.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 3: SELECCIONAR LOS MUEBLES CON ESTA PROMOCIÓN -->
        <div class="bg-white border border-zinc-200 rounded-2xl overflow-hidden shadow-xs">
            <div class="p-6 border-b border-zinc-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-full bg-zinc-950 text-white text-xs font-extrabold flex items-center justify-center shrink-0">3</span>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-base font-bold text-zinc-950">Seleccionar Muebles con esta Promoción</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-amber-100 text-amber-950 border border-amber-300">
                                <span id="contador-muebles-seleccionados">{{ count($seleccionadosActuales) }}</span> seleccionado(s)
                            </span>
                        </div>
                        <p class="text-xs text-zinc-500 mt-0.5">Marca los muebles a los que se aplicará el porcentaje configurado arriba.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="seleccionarTodosVisibles(true)" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 transition-colors cursor-pointer">
                        Seleccionar visibles
                    </button>
                    <button type="button" onclick="seleccionarTodosVisibles(false)" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-zinc-100 hover:bg-zinc-200 text-zinc-700 transition-colors cursor-pointer">
                        Deseleccionar todos
                    </button>
                    <button type="button" id="btn-toggle-solo-sel" onclick="toggleSoloSeleccionados()" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white hover:bg-zinc-100 text-zinc-700 border border-zinc-300 transition-colors cursor-pointer">
                        Ver solo seleccionados
                    </button>
                </div>
            </div>

            <!-- Barra de Búsqueda y Filtro de Categoría -->
            <div class="p-4 sm:px-6 bg-zinc-50 border-b border-zinc-200 grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-8 relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text"
                           id="buscar-mueble-promo"
                           oninput="filtrarListaMuebles()"
                           placeholder="Buscar mueble por nombre, categoría, proveedor o SKU..."
                           class="w-full pl-10 pr-4 py-2.5 bg-white border border-zinc-200 rounded-xl text-xs font-medium text-zinc-900 placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-amber-700/20 focus:border-amber-700">
                </div>
                <div class="sm:col-span-4">
                    <select id="filtro-categoria-promo" onchange="filtrarListaMuebles()" class="w-full py-2.5 px-3.5 bg-white border border-zinc-200 rounded-xl text-xs font-semibold text-zinc-800 focus:outline-none focus:ring-2 focus:ring-amber-700/20 focus:border-amber-700">
                        <option value="">Todas las categorías ({{ $productos->count() }})</option>
                        @foreach($categorias as $cat)
                            <option value="{{ mb_strtolower($cat) }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Lista Scrolleable de Muebles -->
            <div class="max-h-[540px] overflow-y-auto p-4 sm:p-6 bg-zinc-100/40 space-y-2.5" id="lista-muebles-promocion">
                @forelse($productos as $prod)
                    @php
                        $marcado = in_array((int) $prod->id, $seleccionadosActuales, true);
                        $precioBaseProd = (float) $prod->precio;
                        $searchData = mb_strtolower($prod->nombre . ' ' . $prod->categoria . ' ' . ($prod->proveedor ?? '') . ' ' . $prod->detalles->pluck('sku')->implode(' '));
                    @endphp
                    <label data-search="{{ $searchData }}"
                           data-categoria="{{ mb_strtolower($prod->categoria ?? '') }}"
                           data-precio-base="{{ $precioBaseProd }}"
                           class="mueble-promo-row flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-white border {{ $marcado ? 'border-amber-500 bg-amber-50/30 ring-1 ring-amber-500/20' : 'border-zinc-200 hover:border-zinc-300' }} rounded-2xl cursor-pointer transition-all shadow-2xs">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <input type="checkbox"
                                   name="producto_ids[]"
                                   value="{{ $prod->id }}"
                                   {{ $marcado ? 'checked' : '' }}
                                   onchange="onToggleMuebleRow(this)"
                                   class="chk-mueble-promo h-5 w-5 text-amber-800 rounded border-zinc-300 focus:ring-amber-700 cursor-pointer shrink-0">
                            <div class="w-12 h-12 rounded-xl bg-zinc-100 border border-zinc-200 overflow-hidden shrink-0">
                                <img src="{{ $prod->imagen_url }}" alt="{{ $prod->nombre }}" loading="lazy" class="w-full h-full object-cover">
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center flex-wrap gap-1.5">
                                    <span class="text-xs sm:text-sm font-bold text-zinc-950 truncate">{{ $prod->nombre }}</span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200">
                                        {{ $prod->categoria }}
                                    </span>
                                    @if(!$prod->activo)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">
                                            Oculto
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-zinc-500 mt-0.5 font-sans">
                                    Precio base: <strong class="text-zinc-800">$ {{ number_format($precioBaseProd, 2, '.', ',') }}</strong>
                                    <span class="mx-1.5 text-zinc-300">|</span>
                                    <span>{{ $prod->proveedor ?? 'Casa Tapier' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Cálculo en vivo para este mueble -->
                        <div class="sm:text-right pl-8 sm:pl-0 shrink-0 font-sans">
                            <div class="text-xs font-extrabold text-emerald-800">
                                Contado: <span class="row-precio-contado">$ {{ number_format($precioBaseProd, 2, '.', ',') }}</span>
                            </div>
                            <div class="text-[11px] font-semibold text-amber-900 row-msi-line">
                                <span class="row-plazo-msi">12</span> MSI de <span class="row-cuota-msi">$ {{ number_format($precioBaseProd / 12, 2, '.', ',') }}</span>/m
                            </div>
                        </div>
                    </label>
                @empty
                    <div class="py-12 text-center text-zinc-400 text-sm">
                        No hay muebles registrados en el catálogo.
                    </div>
                @endforelse
            </div>

            <!-- Footer de Guardado -->
            <div class="p-5 sm:px-6 bg-zinc-50 border-t border-zinc-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-xs text-zinc-500">
                    Puedes editar esta promoción o cambiar los muebles incluidos en cualquier momento.
                </p>
                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <a href="{{ route('admin.promociones') }}" class="px-5 py-3 rounded-xl bg-zinc-200 hover:bg-zinc-300 text-zinc-800 text-xs font-bold uppercase tracking-wider transition-colors">
                        Cancelar
                    </a>
                    <button type="submit" class="px-7 py-3 rounded-xl bg-amber-800 hover:bg-amber-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-md transition-colors cursor-pointer">
                        {{ $esEdicion ? 'Guardar Cambios' : 'Crear Promoción' }}
                    </button>
                </div>
            </div>
        </div>
    </form>

    <script>
        let verSoloSeleccionados = false;

        function formatMXN(val) {
            return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function obtenerMaxPlazoMsi() {
            const checked = Array.from(document.querySelectorAll('.chk-meses-msi:checked')).map(c => parseInt(c.value, 10));
            if (checked.length === 0) return 0;
            return Math.max(...checked);
        }

        function actualizarVistasPrevias() {
            const pctContado = Math.max(0, Math.min(99, parseInt(document.getElementById('porcentaje_contado')?.value || '0', 10) || 0));
            const pctMsi = Math.max(0, Math.min(99, parseInt(document.getElementById('porcentaje_msi')?.value || '0', 10) || 0));
            const maxPlazo = obtenerMaxPlazoMsi();

            // Ejemplo de $10,000
            const baseEj = 10000;
            const pContadoEj = Math.round(baseEj * (1 - pctContado / 100) * 100) / 100;
            const ahorroEj = baseEj - pContadoEj;

            const badgeContado = document.getElementById('preview-badge-contado');
            const precioContadoEl = document.getElementById('preview-precio-contado');
            const ahorroContadoEl = document.getElementById('preview-ahorro-contado');
            if (badgeContado) badgeContado.textContent = pctContado > 0 ? `-${pctContado}% OFF` : 'Precio Regular';
            if (precioContadoEl) precioContadoEl.textContent = `$ ${formatMXN(pContadoEj)}`;
            if (ahorroContadoEl) ahorroContadoEl.textContent = `$ ${formatMXN(ahorroEj)} MXN`;

            const cardMsi = document.getElementById('preview-card-msi');
            const sinMsi = document.getElementById('preview-sin-msi');
            if (maxPlazo > 0) {
                if (cardMsi) cardMsi.classList.remove('hidden');
                if (sinMsi) sinMsi.classList.add('hidden');
                const pMsiEj = Math.round(baseEj * (1 - pctMsi / 100) * 100) / 100;
                const cuotaEj = Math.round((pMsiEj / maxPlazo) * 100) / 100;
                const badgeMsi = document.getElementById('preview-badge-msi');
                const cuotaMsiEl = document.getElementById('preview-cuota-msi');
                const plazoLabelEl = document.getElementById('preview-plazo-msi-label');
                const totalMsiEl = document.getElementById('preview-total-msi');
                if (badgeMsi) badgeMsi.textContent = pctMsi > 0 ? `-${pctMsi}% + MSI` : 'Sin Intereses';
                if (cuotaMsiEl) cuotaMsiEl.textContent = `$ ${formatMXN(cuotaEj)}`;
                if (plazoLabelEl) plazoLabelEl.textContent = `/ mes (${maxPlazo} MSI)`;
                if (totalMsiEl) totalMsiEl.textContent = `$ ${formatMXN(pMsiEj)} MXN`;
            } else {
                if (cardMsi) cardMsi.classList.add('hidden');
                if (sinMsi) sinMsi.classList.remove('hidden');
            }

            // Actualizar precios en vivo en cada fila de mueble
            document.querySelectorAll('.mueble-promo-row').forEach(row => {
                const base = parseFloat(row.dataset.precioBase || '0');
                const pContado = Math.round(base * (1 - pctContado / 100) * 100) / 100;
                const contSpan = row.querySelector('.row-precio-contado');
                if (contSpan) contSpan.textContent = `$ ${formatMXN(pContado)}`;

                const msiLine = row.querySelector('.row-msi-line');
                if (msiLine) {
                    if (maxPlazo > 0) {
                        msiLine.classList.remove('hidden');
                        const pMsi = Math.round(base * (1 - pctMsi / 100) * 100) / 100;
                        const cuota = Math.round((pMsi / maxPlazo) * 100) / 100;
                        const plazoSpan = row.querySelector('.row-plazo-msi');
                        const cuotaSpan = row.querySelector('.row-cuota-msi');
                        if (plazoSpan) plazoSpan.textContent = maxPlazo;
                        if (cuotaSpan) cuotaSpan.textContent = `$ ${formatMXN(cuota)}`;
                    } else {
                        msiLine.classList.add('hidden');
                    }
                }
            });
        }

        function toggleMsiEnGeneral(habilitar) {
            const wrapper = document.getElementById('campo-msi-general-wrapper');
            const input = document.getElementById('porcentaje_msi_general');
            if (wrapper) wrapper.classList.toggle('opacity-50', !habilitar);
            if (input) {
                input.disabled = !habilitar;
                if (!habilitar) input.value = '0';
            }
        }

        function toggleAlcanceGeneral(aplicaTodos) {
            const bloque = document.getElementById('bloque-descuento-general');
            const cardSel = document.getElementById('card-alcance-seleccionados');
            const cardTodos = document.getElementById('card-alcance-todos');
            if (bloque) bloque.classList.toggle('hidden', !aplicaTodos);

            if (cardSel && cardTodos) {
                if (aplicaTodos) {
                    cardSel.className = 'flex items-start gap-2.5 bg-white border-2 rounded-xl p-3 cursor-pointer transition-all border-zinc-200 hover:border-zinc-400';
                    cardTodos.className = 'flex items-start gap-2.5 bg-white border-2 rounded-xl p-3 cursor-pointer transition-all border-amber-700 ring-1 ring-amber-700/20';
                } else {
                    cardSel.className = 'flex items-start gap-2.5 bg-white border-2 rounded-xl p-3 cursor-pointer transition-all border-zinc-900 ring-1 ring-zinc-900/10';
                    cardTodos.className = 'flex items-start gap-2.5 bg-white border-2 rounded-xl p-3 cursor-pointer transition-all border-zinc-200 hover:border-zinc-400';
                }
            }
        }

        function actualizarContadorSeleccionados() {
            const total = document.querySelectorAll('.chk-mueble-promo:checked').length;
            const span = document.getElementById('contador-muebles-seleccionados');
            if (span) span.textContent = total;
        }

        function onToggleMuebleRow(checkbox) {
            const row = checkbox.closest('.mueble-promo-row');
            if (row) {
                if (checkbox.checked) {
                    row.classList.remove('border-zinc-200', 'hover:border-zinc-300');
                    row.classList.add('border-amber-500', 'bg-amber-50/30', 'ring-1', 'ring-amber-500/20');
                } else {
                    row.classList.remove('border-amber-500', 'bg-amber-50/30', 'ring-1', 'ring-amber-500/20');
                    row.classList.add('border-zinc-200', 'hover:border-zinc-300');
                }
            }
            actualizarContadorSeleccionados();
            if (verSoloSeleccionados) {
                filtrarListaMuebles();
            }
        }

        function filtrarListaMuebles() {
            const termino = (document.getElementById('buscar-mueble-promo')?.value || '').toLowerCase().trim();
            const cat = (document.getElementById('filtro-categoria-promo')?.value || '').toLowerCase().trim();

            document.querySelectorAll('.mueble-promo-row').forEach(row => {
                const searchTxt = row.dataset.search || '';
                const rowCat = row.dataset.categoria || '';
                const checked = row.querySelector('.chk-mueble-promo')?.checked || false;

                const matchSearch = !termino || searchTxt.includes(termino);
                const matchCat = !cat || rowCat === cat;
                const matchSel = !verSoloSeleccionados || checked;

                row.classList.toggle('hidden', !(matchSearch && matchCat && matchSel));
            });
        }

        function seleccionarTodosVisibles(marcar) {
            document.querySelectorAll('.mueble-promo-row').forEach(row => {
                if (!marcar || !row.classList.contains('hidden')) {
                    const chk = row.querySelector('.chk-mueble-promo');
                    if (chk) {
                        chk.checked = marcar;
                        onToggleMuebleRow(chk);
                    }
                }
            });
        }

        function toggleSoloSeleccionados() {
            verSoloSeleccionados = !verSoloSeleccionados;
            const btn = document.getElementById('btn-toggle-solo-sel');
            if (btn) {
                if (verSoloSeleccionados) {
                    btn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-zinc-900 text-white border border-zinc-900 transition-colors cursor-pointer';
                    btn.textContent = 'Mostrar todos los muebles';
                } else {
                    btn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-white hover:bg-zinc-100 text-zinc-700 border border-zinc-300 transition-colors cursor-pointer';
                    btn.textContent = 'Ver solo seleccionados';
                }
            }
            filtrarListaMuebles();
        }

        document.addEventListener('DOMContentLoaded', function() {
            actualizarVistasPrevias();
            actualizarContadorSeleccionados();
        });
    </script>
@endsection
