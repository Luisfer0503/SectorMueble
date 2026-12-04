@extends('layouts.admin')

@section('contenido')
    <!-- Meta CSRF para peticiones AJAX -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Librería ligera para lectura de Códigos de Barras en vivo con la cámara -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <!-- Contenedor Principal -->
    <div class="space-y-8">
        
        <!-- Header de Control de Inventario de Accesorios -->
        <div class="bg-white p-6 md:p-8 rounded-2xl border border-slate-200 shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-slate-900 text-amber-400 rounded-2xl flex items-center justify-center shadow-md flex-shrink-0">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                </div>
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400">Módulo de Gestión de Accesorios y Electrónica</span>
                    <h1 class="serif-title text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">Inventario de Accesorios (Código de Barras + IA)</h1>
                    <p class="text-slate-500 text-xs md:text-sm mt-1">Captura Nombre, Código de Barras y Precio. Escaneo de barras en vivo, foto con IA y Clave Alterna (Categoría + Nombre, máx. 30 caracteres).</p>
                </div>
            </div>

            <!-- Botones Principales -->
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full xl:w-auto">
                <!-- Botón Principal Héroe: Escanear Código de Barras / Tomar Foto -->
                <button onclick="abrirModalEscanerAcc()" class="col-span-2 sm:flex-initial inline-flex items-center justify-center px-5 py-3.5 bg-amber-950 hover:bg-amber-900 text-amber-100 font-extrabold text-xs md:text-sm rounded-xl shadow-md hover:shadow-lg border border-amber-800 transition-all space-x-2 group cursor-pointer active:scale-95">
                    <svg class="w-5 h-5 text-amber-400 group-hover:scale-110 transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v6m3-3H9"/>
                    </svg>
                    <span>📷 Escanear Barras / Foto</span>
                </button>

                @if(auth()->check() && (int)auth()->user()->id === 1)
                    <!-- Botón Buscador Universal (Exclusivo Usuario 1) -->
                    <button type="button" onclick="abrirModalBuscadorUniversal()" class="inline-flex items-center justify-center px-4 py-3 bg-purple-950 hover:bg-purple-900 text-purple-200 font-extrabold text-xs md:text-sm rounded-xl border border-purple-700 shadow-md transition-all space-x-1.5 active:scale-95 cursor-pointer" title="Buscar en todo el catálogo de calzado, ropa, accesorios y muebles (Usuario 1)">
                        <svg class="w-4 h-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>🔍 Buscador Universal</span>
                    </button>
                @endif

                <!-- Botón Descargar Excel Oficial para SICAR -->
                <a href="{{ route('admin.accesorios.excel', ['categoria' => $categoriaActiva, 'formato' => 'xls']) }}" class="inline-flex items-center justify-center px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs md:text-sm rounded-xl shadow-sm hover:shadow transition-all space-x-1.5 active:scale-95" title="Descargar plantilla Excel (.xls) 100% compatible para importar directamente a SICAR (hoja Sheet0)">
                    <svg class="w-4 h-4 text-emerald-100 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>📥 Subir a SICAR (.xls)</span>
                </a>

                <!-- Botón Historial de Stock por Fecha -->
                <a href="{{ route('admin.accesorios.excel', ['categoria' => $categoriaActiva, 'formato' => 'historial']) }}" class="inline-flex items-center justify-center px-3.5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs md:text-sm rounded-xl shadow-sm hover:shadow transition-all space-x-1.5 active:scale-95" title="Descargar reporte con banners por fecha para comparar cantidades anteriores y nuevas">
                    <svg class="w-4 h-4 text-indigo-100 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>📊 Historial Fechas</span>
                </a>

                <!-- Botón Descargar CSV (SICAR .csv) -->
                <a href="{{ route('admin.accesorios.excel', ['categoria' => $categoriaActiva, 'formato' => 'csv']) }}" class="inline-flex items-center justify-center px-3.5 py-3 bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs md:text-sm rounded-xl shadow-sm hover:shadow transition-all space-x-1.5 active:scale-95" title="Descargar archivo separado por comas (.csv) para SICAR">
                    <svg class="w-4 h-4 text-teal-100 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>📄 CSV SICAR</span>
                </a>

                <!-- Botón Captura Manual -->
                <button onclick="abrirCapturaManualAcc()" class="inline-flex items-center justify-center px-4 py-3 bg-white hover:bg-slate-100 text-slate-800 font-bold text-xs md:text-sm rounded-xl border border-slate-300 shadow-sm transition-all space-x-1.5 active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>✍️ Captura Manual</span>
                </button>

                <!-- Botón Cambiar Precios Masivo -->
                <button onclick="abrirModalCambioPrecioAcc('{{ request('search') }}')" class="inline-flex items-center justify-center px-4 py-3 bg-amber-100 hover:bg-amber-200 text-amber-950 font-black text-xs md:text-sm rounded-xl border border-amber-300 shadow-sm transition-all space-x-1.5 active:scale-95 cursor-pointer" title="Buscar accesorios por palabra o código de barras y cambiar precios masivamente">
                    <svg class="w-4 h-4 text-amber-800 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    <span>🏷️ Cambiar Precios</span>
                </button>

                <!-- Botón Clave API IA -->
                <button onclick="abrirModalApiKeyAcc()" class="col-span-2 sm:col-span-1 inline-flex items-center justify-center px-3.5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs md:text-sm rounded-xl border border-slate-300 transition-all space-x-1.5 active:scale-95 cursor-pointer" title="Configurar Clave API de Gemini Vision">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Categorías de Accesorios -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2 overflow-x-auto pb-2 xl:pb-0 scrollbar-thin flex-1" id="contenedorBotonesCategoriasAcc">
                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap flex items-center space-x-1 mr-1 shrink-0">
                    <svg class="w-4 h-4 text-amber-600 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 11h.01M7 15h.01M13 7h7M13 11h7M13 15h7M3 7h2v10H3z"/>
                    </svg>
                    <span>Categorías:</span>
                </span>

                <!-- Buscador Rápido de Categorías -->
                <div class="relative w-44 shrink-0 mr-1">
                    <input type="text" id="filtroRapidoCategoriasAcc" oninput="filtrarBotonesCategoriasAcc(this.value)" placeholder="🔍 Filtrar categoría..." class="w-full pl-7 pr-2 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2 top-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                
                @foreach($categorias as $cat)
                    @php
                        $esActiva = ($categoriaActiva && mb_strtoupper(trim($cat), 'UTF-8') === mb_strtoupper(trim($categoriaActiva), 'UTF-8'));
                        $metaCat = $resumenCategorias[$cat] ?? null;
                        $tieneNuevos = $metaCat['tiene_nuevos'] ?? false;
                        $cantNuevos = $metaCat['nuevos_sicar'] ?? 0;
                        
                        if ($esActiva) {
                            $btnColor = $tieneNuevos 
                                ? 'bg-amber-950 text-amber-300 shadow-md ring-2 ring-emerald-400 border border-emerald-400' 
                                : 'bg-amber-950 text-amber-300 shadow-md ring-2 ring-amber-800';
                        } else {
                            $btnColor = $tieneNuevos 
                                ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-900 border-2 border-emerald-500 shadow-xs font-extrabold ring-1 ring-emerald-300' 
                                : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200';
                        }
                    @endphp
                    <a href="{{ route('admin.accesorios', ['categoria' => $cat]) }}" 
                       data-cat-nombre="{{ mb_strtolower($cat, 'UTF-8') }}"
                       class="btn-categoria-acc px-3.5 py-2 rounded-xl text-xs md:text-sm font-bold transition-all whitespace-nowrap flex items-center space-x-1.5 {{ $btnColor }}"
                       title="{{ $cat }} — {{ $tieneNuevos ? ($cantNuevos.' artículo(s) agregado(s) tras descargar SICAR') : 'Al día con SICAR' }}">
                        <span>{{ $cat }}</span>
                        @if($tieneNuevos)
                            <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $esActiva ? 'bg-emerald-400 text-slate-950' : 'bg-emerald-600 text-white' }} shadow-xs animate-pulse" title="{{ $cantNuevos }} artículos agregados/actualizados después de la última descarga de Excel para SICAR">
                                ✨ +{{ $cantNuevos }}
                            </span>
                        @endif
                        @if($esActiva)
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse ml-0.5" title="Categoría abierta"></span>
                        @endif
                    </a>
                @endforeach
            </div>

            <!-- Botones de Acción de Categoría -->
            <div class="flex items-center space-x-2 shrink-0">
                @if($categoriaActiva)
                    <a href="{{ route('admin.accesorios', ['categoria' => '']) }}" 
                       class="inline-flex items-center justify-center px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-800 font-extrabold text-xs rounded-xl border border-rose-300 shadow-sm transition-all space-x-1.5 whitespace-nowrap cursor-pointer"
                       title="Cerrar la categoría abierta actual">
                        <svg class="w-4 h-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        <span>✖ Cerrar Categoría</span>
                    </a>
                @else
                    <div class="flex items-center space-x-1.5">
                        <select onchange="if(this.value) window.location.href=this.value;" class="bg-amber-100 text-amber-950 border border-amber-300 text-xs font-black rounded-xl px-3 py-2 focus:ring-2 focus:ring-amber-500">
                            <option value="">📂 Reabrir Categoría...</option>
                            @foreach($categorias as $catOpt)
                                <option value="{{ route('admin.accesorios', ['categoria' => $catOpt]) }}">Reabrir: {{ $catOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <button onclick="abrirModalNuevaCategoriaAcc()" class="inline-flex items-center justify-center px-4 py-2.5 bg-slate-900 hover:bg-black text-white font-extrabold text-xs rounded-xl shadow transition-all space-x-2 whitespace-nowrap cursor-pointer">
                    <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Nueva Categoría</span>
                </button>
            </div>
        </div>

        @if(!$categoriaActiva)
            <div class="bg-amber-50/80 border-2 border-dashed border-amber-300 rounded-3xl p-6 sm:p-8 text-center my-6 shadow-sm">
                <div class="w-16 h-16 bg-amber-100 text-amber-950 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-inner border border-amber-300">
                    <svg class="w-8 h-8 text-amber-800" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="serif-title text-xl font-black text-slate-900">Categoría Cerrada</h3>
                <p class="text-slate-600 text-xs md:text-sm max-w-lg mx-auto mt-1">
                    Las categorías de accesorios están cerradas. Haz clic en <strong>"📂 Reabrir Categoría"</strong> o selecciona una categoría a continuación para abrirla y gestionar su inventario.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-6 text-left">
                    @foreach($resumenCategorias as $catKey => $resCat)
                        @php
                            $tieneNuevos = $resCat['tiene_nuevos'] ?? false;
                            $cantNuevos = $resCat['nuevos_sicar'] ?? 0;
                            $ultimaFmt = $resCat['ultima_descarga'] ? $resCat['ultima_descarga']->format('d/m/Y H:i') : null;
                        @endphp
                        <div class="bg-white p-5 rounded-2xl {{ $tieneNuevos ? 'border-2 border-emerald-400 bg-emerald-50/20 shadow-md ring-1 ring-emerald-300' : 'border border-slate-200 shadow-sm' }} flex flex-col justify-between hover:shadow-md transition-all">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-mono font-black text-amber-950 bg-amber-100 px-3 py-1 rounded-lg border border-amber-300 text-xs">
                                        {{ $resCat['nombre'] }}
                                    </span>
                                    @if($tieneNuevos)
                                        <span class="inline-flex items-center space-x-1 text-[10px] uppercase font-black bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full border border-emerald-300 shadow-2xs animate-pulse">
                                            <span>✨</span><span>+{{ $cantNuevos }} Nuevos SICAR</span>
                                        </span>
                                    @else
                                        <span class="text-[10px] uppercase font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200">Al día SICAR</span>
                                    @endif
                                </div>
                                <div class="space-y-1 text-xs text-slate-600 mt-3">
                                    <p class="flex justify-between"><span>Artículos / Modelos:</span> <strong class="text-slate-900">{{ $resCat['modelos'] }}</strong></p>
                                    <p class="flex justify-between"><span>Total Unidades (Exist.):</span> <strong class="text-emerald-700">{{ number_format($resCat['unidades']) }}</strong></p>
                                    @if($tieneNuevos)
                                        <p class="flex justify-between text-emerald-800 font-extrabold bg-emerald-100/70 px-2 py-1 rounded-lg mt-1">
                                            <span>Novedades tras descarga:</span> <span>{{ $cantNuevos }}</span>
                                        </p>
                                    @endif
                                    <p class="flex justify-between text-[11px] text-slate-400 mt-1">
                                        <span>Última descarga SICAR:</span> <strong>{{ $ultimaFmt ?? 'Nunca descargado' }}</strong>
                                    </p>
                                    @if(auth()->check() && in_array(auth()->user()->id, [1, 2]))
                                        <p class="flex justify-between"><span>Valor Total:</span> <strong class="text-slate-900">$ {{ number_format($resCat['valor'], 2, '.', ',') }}</strong></p>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('admin.accesorios', ['categoria' => $resCat['nombre']]) }}" class="mt-4 w-full py-2.5 bg-slate-900 hover:bg-black text-amber-300 text-xs font-bold rounded-xl text-center shadow transition-all block">
                                📂 Reabrir / Abrir esta Categoría
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <!-- LECTOR RÁPIDO DE CÓDIGO DE BARRAS (PISTOLA USB / BLUETOOTH O CÁMARA) -->
            <div class="bg-gradient-to-r from-slate-900 via-zinc-900 to-amber-950 p-5 sm:p-6 rounded-2xl border border-amber-800/60 shadow-lg text-white space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-11 h-11 bg-amber-400/20 text-amber-300 rounded-xl flex items-center justify-center border border-amber-400/40 shrink-0 text-xl">
                            ⚡
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-extrabold text-amber-300 tracking-tight">Lector Rápido de Código de Barras</h2>
                            <p class="text-[11px] sm:text-xs text-slate-300">Dispara con pistola de código de barras, escribe el código y presiona Enter, o escanea con la cámara para sumar stock o registrar al instante.</p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 max-w-2xl">
                        <div class="relative flex-1">
                            <input type="text"
                                   id="inputLectorRapidoBarcode"
                                   onkeydown="if(event.key === 'Enter'){ event.preventDefault(); consultarCodigoBarrasRapido(); }"
                                   placeholder="Escanea o escribe el código de barras (Ej. 7501234567890)..."
                                   autocomplete="off"
                                   class="w-full pl-10 pr-4 py-3 bg-white text-slate-950 font-mono font-black text-xs sm:text-sm rounded-xl border-2 border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-300 placeholder-slate-400 shadow-inner">
                            <svg class="w-5 h-5 text-amber-700 absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h2v14H3V5zm4 0h1v14H7V5zm3 0h2v14h-2V5zm4 0h1v14h-1V5zm3 0h2v14h-2V5zm3 0h1v14h-1V5z"/>
                            </svg>
                        </div>

                        <button type="button" onclick="consultarCodigoBarrasRapido()" class="px-4 py-3 bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs sm:text-sm rounded-xl shadow transition-all cursor-pointer whitespace-nowrap active:scale-95">
                            🔎 Verificar
                        </button>

                        <button type="button" onclick="abrirModalEscanerAcc(true)" class="px-4 py-3 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs sm:text-sm rounded-xl shadow transition-all cursor-pointer whitespace-nowrap active:scale-95 flex items-center justify-center space-x-1.5">
                            <span>📸</span>
                            <span>Cámara Barras</span>
                        </button>
                    </div>
                </div>

                <!-- Panel Dinámico de Resultado del Código de Barras -->
                <div id="panelResultadoBarcodeRapido" class="hidden bg-white text-slate-900 rounded-2xl p-4 border-2 border-amber-400 shadow-xl"></div>
            </div>

            <!-- Métricas de Inventario de la Categoría Abierta -->
            <div class="grid grid-cols-1 {{ (auth()->check() && in_array(auth()->user()->id, [1, 2])) ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-6">
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Artículos en {{ $categoriaActiva }}</span>
                        <span class="text-3xl font-extrabold text-slate-900 block mt-1 font-sans">{{ $totalModelos }}</span>
                    </div>
                    <div class="w-12 h-12 bg-slate-100 text-slate-800 rounded-xl flex items-center justify-center border border-slate-200">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Total Unidades (EXIST. {{ $categoriaActiva }})</span>
                        <span class="text-3xl font-extrabold text-emerald-700 block mt-1 font-sans">{{ number_format($totalUnidades) }}</span>
                    </div>
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-700 rounded-xl flex items-center justify-center border border-emerald-200">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                </div>

                @if(auth()->check() && in_array(auth()->user()->id, [1, 2]))
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Valor Inventario {{ $categoriaActiva }}</span>
                        <span class="text-3xl font-extrabold text-slate-900 block mt-1 font-sans">$ {{ number_format($valorTotalInventario, 2, '.', ',') }}</span>
                    </div>
                    <div class="w-12 h-12 bg-amber-50 text-amber-800 rounded-xl flex items-center justify-center border border-amber-200">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                @endif
            </div>

            <!-- Barra Flotante de Acciones Masivas -->
            <div id="barraAccionesMasivasAcc" class="hidden bg-slate-900 text-white p-4 sm:p-5 rounded-2xl shadow-xl border border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4 mb-6 transition-all animate-fade-in">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-amber-400 text-amber-950 rounded-xl flex items-center justify-center font-black text-base shadow-inner shrink-0">
                        <span id="cantSeleccionadosCountAcc">0</span>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-xs md:text-sm text-white">Accesorio(s) seleccionado(s)</h4>
                        <p class="text-[11px] text-slate-400">Traspasa los accesorios seleccionados a otra categoría o cambia sus precios masivamente.</p>
                    </div>
                </div>

                <div class="flex items-center space-x-2.5 w-full md:w-auto">
                    <div class="relative flex-1 md:w-56">
                        <select id="selectCategoriaDestinoMasivoAcc" class="w-full bg-slate-800 border border-slate-700 text-amber-200 text-xs font-bold rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="">-- Mover a Categoría... --</option>
                            @foreach($categorias as $catOption)
                                @if(strtoupper(trim($catOption)) !== strtoupper(trim($categoriaActiva)))
                                    <option value="{{ $catOption }}">{{ $catOption }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <button type="button" onclick="ejecutarMoverAccMasivo()" class="px-4 py-2.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs rounded-xl shadow-md transition-all flex items-center space-x-1.5 cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                        <span>📦 Mover</span>
                    </button>

                    <button type="button" onclick="abrirModalCambioPrecioDesdeSeleccionadosAcc()" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs rounded-xl shadow-md transition-all flex items-center space-x-1.5 cursor-pointer whitespace-nowrap">
                        <span>🏷️ Cambiar Precio</span>
                    </button>

                    <button type="button" onclick="deseleccionarTodosAcc()" class="px-3 py-2.5 text-slate-400 hover:text-white text-xs font-bold transition-colors cursor-pointer">
                        Cancelar
                    </button>
                </div>
            </div>

            <!-- Tabla de Inventario de Accesorios -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        <h2 class="serif-title text-xl font-bold text-slate-900">
                            @if(request('buscar_todas'))
                                Catálogo de Accesorios <span class="text-indigo-900 underline">(Todas las Categorías)</span>
                            @else
                                Catálogo de Accesorios en <span class="text-amber-900 underline">{{ $categoriaActiva }}</span>
                            @endif
                        </h2>
                        <p class="text-slate-500 text-xs mt-0.5">Haz clic en cualquier foto para verla en grande o descargarla. Clave Alterna = Categoría + Nombre (máx. 30 caracteres).</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                        <form action="{{ route('admin.accesorios') }}" method="GET" class="w-full sm:w-80 flex items-center space-x-2">
                            @if(!request('buscar_todas') && $categoriaActiva)
                                <input type="hidden" name="categoria" value="{{ $categoriaActiva }}">
                            @endif
                            <div class="relative w-full">
                                <input type="text" id="inputSearchAccTable" name="search" value="{{ request('search') }}" placeholder="Buscar por Código de Barras, Nombre, Clave SICAR..." class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            @if(request('search'))
                                <a href="{{ route('admin.accesorios', ['categoria' => $categoriaActiva]) }}" class="text-xs text-slate-500 hover:text-slate-800 font-bold underline shrink-0">Limpiar</a>
                            @endif
                        </form>

                        <button type="button" onclick="abrirModalCambioPrecioAcc(document.getElementById('inputSearchAccTable')?.value || '{{ request('search') }}')" class="w-full sm:w-auto inline-flex items-center justify-center px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs rounded-xl shadow-sm transition-all space-x-1.5 whitespace-nowrap cursor-pointer active:scale-95 shrink-0">
                            <span>🏷️ Cambiar Precios</span>
                        </button>
                    </div>
                </div>

                {{-- Banner de Coincidencias en Otras Categorías --}}
                @if(isset($coincidenciasOtrasCategorias) && $coincidenciasOtrasCategorias->isNotEmpty())
                    <div class="mx-6 mt-4 p-4 bg-indigo-50 border-2 border-indigo-200 rounded-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-3 text-xs text-indigo-950 shadow-xs">
                        <div class="flex items-center space-x-2.5">
                            <span class="text-xl shrink-0">💡</span>
                            <div>
                                <p class="font-bold text-indigo-900">Se encontraron coincidencias para "{{ request('search') }}" en otras categorías de accesorios:</p>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                    @foreach($coincidenciasOtrasCategorias as $catMatch => $countMatch)
                                        <a href="{{ route('admin.accesorios', ['categoria' => $catMatch, 'search' => request('search')]) }}" class="inline-flex items-center space-x-1 px-2.5 py-1 bg-white hover:bg-indigo-100 border border-indigo-300 rounded-lg text-indigo-800 font-extrabold shadow-2xs transition-all">
                                            <span>📂 {{ $catMatch }}</span>
                                            <span class="bg-indigo-200 text-indigo-900 px-1.5 py-0.2 rounded-full text-[10px] font-black">{{ $countMatch }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('admin.accesorios', ['search' => request('search'), 'buscar_todas' => 1]) }}" class="inline-flex items-center space-x-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs rounded-xl shadow transition-all shrink-0">
                            <span>🌐 Ver en todas las categorías</span>
                        </a>
                    </div>
                @endif

                @if($accesorios->isEmpty())
                    <div class="p-12 text-center">
                        <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                            </svg>
                        </div>
                        <h3 class="serif-title text-lg font-bold text-slate-900">No hay accesorios registrados en '{{ $categoriaActiva }}'</h3>
                        <p class="text-slate-500 text-xs mt-1 max-w-sm mx-auto">Escanea un código de barras con la cámara o pistola USB, o registra el primer accesorio manualmente.</p>
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                            <button onclick="abrirModalEscanerAcc(true)" class="inline-flex items-center px-4 py-2.5 bg-amber-950 hover:bg-amber-900 text-amber-200 font-bold text-xs rounded-xl space-x-2 transition-all cursor-pointer">
                                <span>📷 Escanear Primer Accesorio</span>
                            </button>
                            <button onclick="abrirCapturaManualAcc()" class="inline-flex items-center px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-800 font-bold text-xs rounded-xl border border-slate-300 transition-all cursor-pointer">
                                <span>✍️ Captura Manual</span>
                            </button>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                                <tr>
                                    <th class="py-3.5 px-4 w-10 text-center">
                                        <input type="checkbox" id="selectAllAcc" onchange="toggleSelectAllAcc(this)" class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500 cursor-pointer" title="Seleccionar todos los accesorios visibles">
                                    </th>
                                    <th class="py-3.5 px-3 w-12 text-center">#</th>
                                    <th class="py-3.5 px-4">Foto / Clave Alterna (≤30)</th>
                                    <th class="py-3.5 px-4">Código de Barras</th>
                                    <th class="py-3.5 px-4">Nombre / Descripción</th>
                                    <th class="py-3.5 px-4 text-right">Precio Unit.</th>
                                    <th class="py-3.5 px-4 text-center">Stock (Exist.)</th>
                                    <th class="py-3.5 px-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                @foreach($accesorios as $acc)
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-4 px-4 text-center">
                                            <input type="checkbox" class="acc-checkbox w-4 h-4 rounded text-amber-600 focus:ring-amber-500 cursor-pointer" value="{{ $acc->id }}" onchange="actualizarBarraAccionMasivaAcc()">
                                        </td>
                                        <td class="py-4 px-3 text-center text-slate-400 font-mono text-[11px]">
                                            {{ $loop->iteration + ($accesorios->currentPage() - 1) * $accesorios->perPage() }}
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="flex items-center space-x-3">
                                                <button type="button" onclick="verFotoAcc('{{ $acc->imagen_url }}', {{ json_encode($acc->nombre) }}, {{ json_encode($acc->codigo_barras ?? '') }})" class="relative group shrink-0 cursor-pointer" title="Ver o descargar foto">
                                                    <img src="{{ $acc->imagen_url }}" alt="{{ $acc->nombre }}" onerror="this.src='{{ asset('logo1.png') }}'" class="w-12 h-12 object-cover rounded-xl border border-slate-200 shadow-sm bg-slate-100 group-hover:ring-2 group-hover:ring-amber-500 transition-all">
                                                    <span class="absolute -bottom-1 -right-1 w-5 h-5 bg-slate-900 text-amber-300 rounded-full text-[9px] flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity shadow">🔍</span>
                                                </button>
                                                <div>
                                                    <span class="font-mono font-black text-amber-950 bg-amber-100 px-2 py-0.5 rounded border border-amber-300 text-[11px] block w-max" title="Clave Alterna ({{ strlen($acc->clave_alterna) }}/30 caracteres)">
                                                        {{ $acc->clave_alterna }}
                                                    </span>
                                                    <span class="text-[10px] text-slate-500 font-mono block mt-0.5">SICAR: <strong class="text-slate-800">{{ $acc->clave ?: $acc->obtenerOAsignarClave() }}</strong></span>
                                                    <span class="text-[10px] text-slate-400 block mt-0.5">ID: #{{ $acc->id }} · {{ strlen($acc->clave_alterna) }}/30 chars</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4">
                                            @if($acc->codigo_barras)
                                                <div class="inline-flex items-center space-x-1.5 bg-slate-900 text-amber-300 px-3 py-1.5 rounded-xl font-mono font-black text-xs shadow-xs border border-slate-700">
                                                    <span>║▌║</span>
                                                    <span>{{ $acc->codigo_barras }}</span>
                                                    <button type="button" onclick="copiarTexto('{{ $acc->codigo_barras }}', this)" class="ml-1 text-slate-400 hover:text-white transition-colors cursor-pointer" title="Copiar código de barras">📋</button>
                                                </div>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-400 text-[11px] border border-slate-200 italic">Sin código</span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="font-extrabold text-slate-900 uppercase block text-xs tracking-tight">{{ $acc->nombre }}</span>
                                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500 mt-1">
                                                <span class="bg-slate-100 px-2 py-0.5 rounded border border-slate-200 font-bold">{{ $acc->categoria }}</span>
                                                <span class="text-slate-400 truncate max-w-xs" title="Descripción SICAR: {{ $acc->descripcion_sicar }}">SICAR: {{ $acc->descripcion_completa }}</span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 text-right font-extrabold text-slate-900 text-sm font-mono">
                                            $ {{ number_format($acc->precio, 2, '.', ',') }}
                                        </td>
                                        <td class="py-4 px-4 text-center">
                                            <div class="inline-flex items-center space-x-1">
                                                <button type="button" onclick="ajustarStockRapido({{ $acc->id }}, -1)" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-rose-100 text-slate-700 hover:text-rose-700 font-black text-xs border border-slate-200 transition-colors cursor-pointer" title="Restar 1 unidad">−</button>
                                                <span id="badge-stock-acc-{{ $acc->id }}" class="inline-flex items-center justify-center min-w-[2.5rem] px-2.5 py-1 rounded-full text-xs font-extrabold {{ $acc->cantidad > 5 ? 'bg-emerald-100 text-emerald-900 border border-emerald-300' : ($acc->cantidad > 0 ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-rose-100 text-rose-900 border border-rose-300') }}">
                                                    {{ $acc->cantidad > 0 ? $acc->cantidad : '0' }}
                                                </span>
                                                <button type="button" onclick="ajustarStockRapido({{ $acc->id }}, 1)" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-emerald-100 text-slate-700 hover:text-emerald-700 font-black text-xs border border-slate-200 transition-colors cursor-pointer" title="Sumar 1 unidad">+</button>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 text-right">
                                            <div class="flex flex-wrap items-center justify-end gap-1.5 min-w-[200px]">
                                                <!-- Duplicar accesorio -->
                                                <button onclick="abrirModalDuplicarAcc({{ json_encode($acc) }})" class="px-2.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs rounded-xl shadow-sm border border-indigo-500 flex items-center space-x-1 whitespace-nowrap cursor-pointer transition-all active:scale-95" title="Duplicar accesorio">
                                                    <span>📋 Duplicar</span>
                                                </button>

                                                <!-- Editar accesorio -->
                                                <button onclick="abrirModalEditarAcc({{ json_encode($acc) }})" class="px-2.5 py-2 bg-slate-800 hover:bg-black text-slate-100 font-extrabold text-xs rounded-xl shadow-sm border border-slate-700 flex items-center space-x-1 whitespace-nowrap cursor-pointer transition-all active:scale-95" title="Editar Accesorio">
                                                    <span>✏️ Editar</span>
                                                </button>

                                                <!-- Eliminar accesorio -->
                                                <a href="{{ route('admin.accesorios.eliminar', $acc->id) }}" onclick="return confirm('¿Seguro que deseas eliminar este accesorio del inventario?');" class="px-2.5 py-2 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white font-extrabold text-xs rounded-xl border border-rose-300 flex items-center space-x-1 whitespace-nowrap cursor-pointer transition-all active:scale-95" title="Eliminar Accesorio">
                                                    <span>🗑️ Borrar</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-4 border-t border-slate-100">
                        {{ $accesorios->appends(['categoria' => $categoriaActiva, 'search' => request('search'), 'buscar_todas' => request('buscar_todas')])->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- ==================== MODALES ==================== -->

    <!-- MODAL 1: ESCÁNER DE CÓDIGO DE BARRAS EN VIVO + FOTO CON IA -->
    <div id="modalEscanerAcc" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
            <div class="p-5 sm:p-6 bg-slate-900 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-amber-400 text-amber-950 rounded-xl flex items-center justify-center font-bold text-lg">
                        📸
                    </div>
                    <div>
                        <h3 class="serif-title text-lg font-extrabold text-amber-300">Escáner de Código de Barras & Foto (IA)</h3>
                        <p class="text-xs text-slate-400">Lee el código de barras en vivo o toma una foto del producto para extraer sus datos.</p>
                    </div>
                </div>
                <button onclick="cerrarModalEscanerAcc()" class="text-slate-400 hover:text-white text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <div class="p-5 sm:p-6 space-y-5 overflow-y-auto">
                <!-- Área de Cámara / Escáner Barcode / Preview -->
                <div class="bg-slate-100 p-4 rounded-2xl text-center border-2 border-dashed border-slate-300 space-y-3">
                    <!-- Lector de Código de Barras en Vivo (Html5Qrcode + BarcodeDetector Nativo) -->
                    <div id="barcodeReaderWrapperAcc" class="hidden relative w-full rounded-xl overflow-hidden bg-black border-2 border-emerald-400 shadow-inner">
                        <div id="barcodeReaderAcc" class="w-full"></div>
                        <div class="bg-emerald-950/95 text-emerald-200 text-[11px] font-bold py-2 px-3 flex flex-wrap items-center justify-between gap-2">
                            <span id="estadoLectorBarrasAcc">🟢 Apunta firme al código de barras (verificación 3/3)...</span>
                            <div class="flex items-center space-x-2">
                                <button type="button" id="btnLinternaBarrasAcc" onclick="toggleLinternaBarrasAcc()" class="hidden px-2.5 py-1 bg-amber-400/20 hover:bg-amber-400/30 text-amber-300 border border-amber-400/40 rounded-lg font-black cursor-pointer">🔦 Linterna</button>
                                <button type="button" onclick="detenerLectorBarrasAcc()" class="text-rose-300 hover:text-white underline font-black cursor-pointer">Detener</button>
                            </div>
                        </div>
                    </div>

                    <!-- Vista previa de Cámara Foto / Imagen subida -->
                    <div id="camaraContainerAcc" class="relative w-full aspect-video bg-black rounded-xl overflow-hidden shadow-inner flex items-center justify-center">
                        <video id="videoElementAcc" autoplay playsinline class="w-full h-full object-cover hidden"></video>
                        <canvas id="canvasElementAcc" class="hidden"></canvas>
                        <img id="imagePreviewAcc" class="w-full h-full object-contain hidden" alt="Vista previa accesorio">
                        
                        <div id="placeholderCamaraAcc" class="text-slate-400 text-center p-4">
                            <svg class="w-12 h-12 mx-auto mb-2 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            </svg>
                            <span class="text-xs font-bold block">Escanea un código de barras en vivo, toma una foto con cámara o sube una imagen</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-2.5">
                        <button type="button" onclick="iniciarLectorBarrasAcc()" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow transition-all cursor-pointer">
                            ║▌║ Leer Código de Barras (En Vivo)
                        </button>
                        <button type="button" onclick="iniciarCamaraFotoAcc()" class="px-4 py-2.5 bg-slate-900 hover:bg-black text-amber-300 text-xs font-bold rounded-xl shadow transition-all cursor-pointer">
                            📷 Cámara para Foto
                        </button>
                        <button type="button" id="btnCapturarIAcc" onclick="capturarFotoAcc(true)" class="px-4 py-2.5 bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black rounded-xl shadow transition-all hidden cursor-pointer">
                            ✨ Tomar Foto + Extraer IA
                        </button>
                        <button type="button" id="btnCapturarSoloFotoAcc" onclick="capturarFotoAcc(false)" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow transition-all hidden cursor-pointer">
                            📸 Solo Guardar Foto
                        </button>
                        <label class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold rounded-xl border border-slate-300 shadow-sm cursor-pointer transition-all">
                            📁 Subir Foto (IA)
                            <input type="file" id="fileInputAcc" accept="image/*" class="hidden" onchange="cargarArchivoAcc(event)">
                        </label>
                    </div>

                    <div class="flex items-center justify-center pt-1">
                        <label class="inline-flex items-center space-x-2 text-[11px] text-slate-500 font-semibold cursor-pointer select-none" title="Por defecto solo se leen formatos comerciales con dígito verificador (EAN-13, UPC-A, EAN-8, Code 128) para evitar lecturas erróneas. Activa esto solo para códigos industriales Code 39 / ITF.">
                            <input type="checkbox" id="chkModoAmpliadoBarrasAcc" class="w-3.5 h-3.5 rounded text-amber-600 focus:ring-amber-500">
                            <span>Incluir formatos industriales (Code 39 / ITF / Codabar)</span>
                        </label>
                    </div>
                </div>

                <!-- Alerta si el código de barras escaneado ya existe -->
                <div id="alertaBarcodeExistenteModal" class="hidden bg-amber-50 border-2 border-amber-400 p-3.5 rounded-2xl text-xs text-amber-950"></div>

                <!-- Indicador de Carga / Análisis IA -->
                <div id="loadingIaAcc" class="hidden bg-amber-50 border border-amber-200 p-4 rounded-2xl text-center space-y-2">
                    <div class="inline-block animate-spin w-8 h-8 border-4 border-amber-600 border-t-transparent rounded-full"></div>
                    <p class="text-xs font-extrabold text-amber-950">Analizando foto del accesorio...</p>
                    <p class="text-[11px] text-amber-800">Extrayendo Código de Barras, Nombre y Precio si está visible.</p>
                </div>

                <!-- Formulario de Guardado -->
                <form id="formGuardarAccEscaneado" action="{{ route('admin.accesorios.guardar') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="categoria" value="{{ $categoriaActiva }}">
                    <input type="hidden" id="escanerImagenPathAcc" name="imagen_path" value="">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-extrabold text-slate-900 mb-1">
                                Código de Barras <span class="text-amber-700 font-bold">(Enfoque Principal · Pistola o Cámara)</span>
                            </label>
                            <div class="flex items-center space-x-2">
                                <input type="text" id="escanerCodigoBarrasAcc" name="codigo_barras" onkeydown="if(event.key==='Enter'){ event.preventDefault(); verificarBarcodeEnModal(this.value); document.getElementById('escanerNombreAcc')?.focus(); }" onblur="verificarBarcodeEnModal(this.value)" placeholder="Ej. 7501234567890" class="w-full px-3.5 py-2.5 bg-amber-50/70 border-2 border-amber-400 rounded-xl text-sm font-mono font-black text-slate-900 focus:ring-2 focus:ring-amber-500">
                                <button type="button" onclick="iniciarLectorBarrasAcc()" class="px-3 py-2.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-900 font-black text-xs rounded-xl border border-emerald-300 shrink-0 cursor-pointer" title="Volver a escanear código de barras">🔄</button>
                            </div>
                            <div id="badgeConfirmacionBarcodeAcc" class="hidden mt-1.5 text-[11px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-1 flex items-center justify-between"></div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-extrabold text-slate-900 mb-1">
                                Nombre del Accesorio <span class="text-rose-600">* (Obligatorio)</span>
                            </label>
                            <input type="text" id="escanerNombreAcc" name="nombre" required oninput="actualizarPreviewClaveAlterna('escanerNombreAcc', 'previewClaveAltEscanerAcc')" placeholder="Ej. AUDIFONOS BLUETOOTH, CABLE USB TIPO C, CARGADOR 20W" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 uppercase focus:ring-2 focus:ring-amber-500">
                            <!-- Vista previa en vivo de la Clave Alterna (máx 30 caracteres) -->
                            <div class="mt-1.5 flex items-center justify-between bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                                <span class="text-slate-500 font-bold">Clave Alterna (Cat+Nombre, máx. 30):</span>
                                <span id="previewClaveAltEscanerAcc" class="font-mono font-black text-amber-950">—</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-slate-900 mb-1">
                                Precio Unitario ($) <span class="text-rose-600">* (Obligatorio)</span>
                            </label>
                            <input type="number" step="0.01" min="0.01" id="escanerPrecioAcc" name="precio" required placeholder="0.00" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 font-mono focus:ring-2 focus:ring-amber-500">
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-slate-900 mb-1">
                                Cantidad (Existencias) <span class="text-rose-600">*</span>
                            </label>
                            <input type="number" id="escanerCantidadAcc" name="cantidad" min="1" value="1" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 focus:ring-2 focus:ring-amber-500">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button type="button" onclick="cerrarModalEscanerAcc()" class="px-4 py-2.5 text-slate-600 text-xs font-bold hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Cancelar</button>
                        <button type="submit" class="px-6 py-2.5 bg-amber-950 hover:bg-amber-900 text-amber-300 text-xs font-black rounded-xl shadow-md transition-all cursor-pointer">
                            💾 Guardar Accesorio en {{ $categoriaActiva }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- MODAL 2: CAPTURA MANUAL -->
    <div id="modalCapturaManualAcc" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
            <div class="p-5 sm:p-6 bg-slate-900 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-amber-400 text-amber-950 rounded-xl flex items-center justify-center font-bold">
                        ✍️
                    </div>
                    <div>
                        <h3 class="serif-title text-lg font-extrabold text-amber-300">Captura Manual de Accesorio</h3>
                        <p class="text-xs text-slate-400">Captura Código de Barras, Nombre, Precio, Cantidad y Foto opcional.</p>
                    </div>
                </div>
                <button onclick="cerrarCapturaManualAcc()" class="text-slate-400 hover:text-white text-2xl font-bold cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('admin.accesorios.guardar') }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="categoria" value="{{ $categoriaActiva }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">
                            Código de Barras <span class="text-amber-700 font-bold">(Pistola USB o Manual)</span>
                        </label>
                        <input type="text" id="manualCodigoBarrasAcc" name="codigo_barras" onkeydown="if(event.key==='Enter'){ event.preventDefault(); document.getElementById('manualNombreAcc')?.focus(); }" placeholder="Ej. 7501234567890" class="w-full px-3.5 py-2.5 bg-amber-50/70 border-2 border-amber-400 rounded-xl text-sm font-mono font-black text-slate-900 focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">
                            Nombre del Accesorio <span class="text-rose-600">* (Obligatorio)</span>
                        </label>
                        <input type="text" id="manualNombreAcc" name="nombre" required oninput="actualizarPreviewClaveAlterna('manualNombreAcc', 'previewClaveAltManualAcc')" placeholder="Ej. CABLE USB TIPO C, AUDIFONOS INALAMBRICOS" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 uppercase focus:ring-2 focus:ring-amber-500">
                        <div class="mt-1.5 flex items-center justify-between bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                            <span class="text-slate-500 font-bold">Clave Alterna (Cat+Nombre, máx. 30):</span>
                            <span id="previewClaveAltManualAcc" class="font-mono font-black text-amber-950">—</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">
                            Precio Unitario ($) <span class="text-rose-600">* (Obligatorio)</span>
                        </label>
                        <input type="number" step="0.01" min="0.01" name="precio" required placeholder="0.00" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 font-mono focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">
                            Cantidad (Stock) <span class="text-rose-600">*</span>
                        </label>
                        <input type="number" name="cantidad" min="1" value="1" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">📷 Foto del Accesorio (Opcional)</label>
                        <input type="file" name="imagen_archivo" accept="image/*" capture="environment" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-700">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <button type="button" onclick="cerrarCapturaManualAcc()" class="px-4 py-2.5 text-slate-600 text-xs font-bold hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-6 py-2.5 bg-slate-900 hover:bg-black text-amber-300 text-xs font-black rounded-xl shadow-md transition-all cursor-pointer">
                        💾 Registrar Accesorio en {{ $categoriaActiva }}
                    </button>
                </div>
            </form>
        </div>
    </div>


    <!-- MODAL 3: EDITAR ACCESORIO -->
    <div id="modalEditarAcc" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 bg-amber-400 text-amber-950 rounded-xl flex items-center justify-center font-bold">
                        ✏️
                    </div>
                    <div>
                        <h3 class="serif-title text-base font-extrabold text-amber-300">Editar Accesorio</h3>
                        <p class="text-[11px] text-slate-400">Modifica nombre, código de barras, precio, stock o foto.</p>
                    </div>
                </div>
                <button onclick="cerrarModalEditarAcc()" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form id="formEditarAcc" action="" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">Código de Barras</label>
                        <input type="text" id="editAccCodigo" name="codigo_barras" onkeydown="if(event.key==='Enter'){ event.preventDefault(); document.getElementById('editAccNombre')?.focus(); }" class="w-full px-3 py-2.5 bg-amber-50/70 border-2 border-amber-400 rounded-xl text-xs font-mono font-black text-slate-900">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">
                            Nombre del Accesorio <span class="text-rose-600">* (Obligatorio)</span>
                        </label>
                        <input type="text" id="editAccNombre" name="nombre" required oninput="actualizarPreviewClaveAlterna('editAccNombre', 'previewClaveAltEditAcc')" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 uppercase">
                        <div class="mt-1.5 flex items-center justify-between bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                            <span class="text-slate-500 font-bold">Clave Alterna (máx. 30):</span>
                            <span id="previewClaveAltEditAcc" class="font-mono font-black text-amber-950">—</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Cantidad (Stock)</label>
                        <input type="number" id="editAccCantidad" name="cantidad" min="0" required class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">
                            Precio Unitario ($) <span class="text-rose-600">* (Obligatorio)</span>
                        </label>
                        <input type="number" step="0.01" min="0.01" id="editAccPrecio" name="precio" required class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 font-mono">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">📷 Reemplazar Foto (Opcional)</label>
                        <input type="file" name="imagen_archivo" accept="image/*" capture="environment" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-700">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <button type="button" onclick="cerrarModalEditarAcc()" class="px-4 py-2 text-slate-600 text-xs font-bold hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-amber-300 text-xs font-black rounded-xl shadow transition-all cursor-pointer">
                        💾 Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>


    <!-- MODAL 4: DUPLICAR ACCESORIO -->
    <div id="modalDuplicarAcc" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 bg-indigo-500 text-white rounded-xl flex items-center justify-center font-bold">
                        📋
                    </div>
                    <div>
                        <h3 class="serif-title text-base font-extrabold text-amber-300">Duplicar Accesorio</h3>
                        <p class="text-[11px] text-slate-400">Crea un registro similar cambiando nombre, código de barras o precio.</p>
                    </div>
                </div>
                <button onclick="cerrarModalDuplicarAcc()" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('admin.accesorios.guardar') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <input type="hidden" name="categoria" value="{{ $categoriaActiva }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">Código de Barras (Nuevo)</label>
                        <input type="text" id="dupAccCodigo" name="codigo_barras" onkeydown="if(event.key==='Enter'){ event.preventDefault(); document.getElementById('dupAccNombre')?.focus(); }" placeholder="Escanea o escribe el nuevo código de barras" class="w-full px-3 py-2.5 bg-amber-50/70 border-2 border-amber-400 rounded-xl text-xs font-mono font-black text-slate-900">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">
                            Nombre del Accesorio <span class="text-rose-600">* (Obligatorio)</span>
                        </label>
                        <input type="text" id="dupAccNombre" name="nombre" required oninput="actualizarPreviewClaveAlterna('dupAccNombre', 'previewClaveAltDupAcc')" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 uppercase">
                        <div class="mt-1.5 flex items-center justify-between bg-slate-100 px-3 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                            <span class="text-slate-500 font-bold">Clave Alterna (máx. 30):</span>
                            <span id="previewClaveAltDupAcc" class="font-mono font-black text-amber-950">—</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-900 mb-1">Precio Unitario ($) <span class="text-rose-600">*</span></label>
                        <input type="number" step="0.01" min="0.01" id="dupAccPrecio" name="precio" required class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Cantidad (Stock)</label>
                        <input type="number" id="dupAccCantidad" name="cantidad" min="1" value="1" required class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <button type="button" onclick="cerrarModalDuplicarAcc()" class="px-4 py-2 text-slate-600 text-xs font-bold hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow transition-all cursor-pointer">
                        📋 Registrar Duplicado en {{ $categoriaActiva }}
                    </button>
                </div>
            </form>
        </div>
    </div>


    <!-- MODAL 5: NUEVA CATEGORÍA -->
    <div id="modalNuevaCategoriaAcc" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 bg-amber-400 text-amber-950 rounded-xl flex items-center justify-center font-bold">
                        📂
                    </div>
                    <div>
                        <h3 class="serif-title text-base font-extrabold text-amber-300">Nueva Categoría de Accesorios</h3>
                        <p class="text-[11px] text-slate-400">Ejemplo: ELECTRONICA, CELULARES, RELOJES, BOLSAS.</p>
                    </div>
                </div>
                <button onclick="cerrarModalNuevaCategoriaAcc()" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form action="{{ route('admin.accesorios.categorias.guardar') }}" method="POST" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-extrabold text-slate-900 mb-1">Nombre de la Categoría <span class="text-rose-600">*</span></label>
                    <input type="text" name="nombre" required placeholder="Ej. ELECTRONICA, AUDIO, CARGADORES, RELOJES" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 uppercase focus:ring-2 focus:ring-amber-500">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <button type="button" onclick="cerrarModalNuevaCategoriaAcc()" class="px-4 py-2 text-slate-600 text-xs font-bold hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-amber-300 text-xs font-black rounded-xl shadow transition-all cursor-pointer">
                        💾 Crear Categoría
                    </button>
                </div>
            </form>
        </div>
    </div>


    <!-- MODAL 6: CONFIGURACIÓN CLAVE API GEMINI -->
    <div id="modalApiKeyAcc" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 bg-amber-400 text-amber-950 rounded-xl flex items-center justify-center font-bold">
                        🔑
                    </div>
                    <div>
                        <h3 class="serif-title text-base font-extrabold text-amber-300">Clave API Gemini Vision</h3>
                        <p class="text-[11px] text-slate-400">Permite reconocer código de barras y nombre desde fotos.</p>
                    </div>
                </div>
                <button onclick="cerrarModalApiKeyAcc()" class="text-slate-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <form id="formApiKeyAcc" onsubmit="guardarApiKeyAcc(event)" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-extrabold text-slate-900 mb-1">GEMINI_API_KEY</label>
                    <input type="password" id="inputGeminiApiKeyAcc" required placeholder="AIzaSy..." class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono text-slate-800">
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <button type="button" onclick="cerrarModalApiKeyAcc()" class="px-4 py-2 text-slate-600 text-xs font-bold hover:bg-slate-100 rounded-xl transition-all cursor-pointer">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-black rounded-xl shadow transition-all cursor-pointer">
                        💾 Guardar Clave API
                    </button>
                </div>
            </form>
        </div>
    </div>


    <!-- MODAL 7: CAMBIO MASIVO DE PRECIOS -->
    <div id="modalCambioPreciosMasivoAcc" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden z-50 flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white w-full max-w-4xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
            <div class="p-5 sm:p-6 bg-slate-900 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-amber-400 text-amber-950 rounded-2xl flex items-center justify-center font-black text-xl shadow-inner shrink-0">
                        🏷️
                    </div>
                    <div>
                        <h3 class="serif-title text-lg sm:text-xl font-extrabold text-amber-300">Cambio Masivo de Precios de Accesorios</h3>
                        <p class="text-xs text-slate-400">Busca por nombre o código de barras, selecciona los artículos y define el nuevo precio.</p>
                    </div>
                </div>
                <button type="button" onclick="cerrarModalCambioPreciosMasivoAcc()" class="text-slate-400 hover:text-white text-2xl font-bold cursor-pointer p-1">&times;</button>
            </div>

            <div class="p-4 sm:p-5 bg-slate-50 border-b border-slate-200 shrink-0 space-y-3">
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div class="relative flex-1 w-full">
                        <input type="text" id="inputPalabraBusquedaMasivaAcc" onkeydown="if(event.key === 'Enter') { event.preventDefault(); buscarCoincidenciasAcc(); }" placeholder="Escribe nombre, código de barras o categoría (Ej. Cable, Audifonos, 750...)..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm font-medium text-slate-900 focus:ring-2 focus:ring-amber-500 focus:outline-none shadow-sm">
                        <svg class="w-5 h-5 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>

                    <div class="w-full sm:w-64">
                        <select id="selectCategoriaFiltroMasivoAcc" onchange="buscarCoincidenciasAcc()" class="w-full bg-white border border-slate-300 text-slate-800 text-xs font-bold rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-amber-500 focus:outline-none shadow-sm">
                            <option value="TODAS">📂 En Todas las Categorías</option>
                            @if($categoriaActiva)
                                <option value="{{ $categoriaActiva }}" selected>⭐ Solo Categoría: {{ $categoriaActiva }}</option>
                            @endif
                            @foreach($categorias as $catFiltro)
                                @if(strtoupper(trim($catFiltro)) !== strtoupper(trim($categoriaActiva)))
                                    <option value="{{ $catFiltro }}">Categoría: {{ $catFiltro }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <button type="button" onclick="buscarCoincidenciasAcc()" class="w-full sm:w-auto px-5 py-2.5 bg-slate-900 hover:bg-black text-amber-300 font-extrabold text-xs sm:text-sm rounded-xl shadow transition-all cursor-pointer shrink-0">
                        Buscar
                    </button>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-amber-50/90 border-b border-amber-200 flex flex-col md:flex-row items-center justify-between gap-3 shrink-0">
                <div class="flex items-center space-x-3 w-full md:w-auto">
                    <label class="flex items-center space-x-2 text-xs font-bold text-slate-800 cursor-pointer select-none">
                        <input type="checkbox" id="chkSeleccionarTodosCoincidenciasAcc" onchange="toggleSelectAllCoincidenciasAcc(this)" checked class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500 cursor-pointer">
                        <span>Seleccionar Todo</span>
                    </label>
                    <span class="text-slate-300">|</span>
                    <span id="lblResumenSeleccionadosAcc" class="text-xs font-black text-amber-950 bg-amber-200/80 px-2.5 py-1 rounded-lg">
                        0 seleccionados de 0 encontrados
                    </span>
                </div>

                <div class="flex items-center space-x-2.5 w-full md:w-auto justify-end">
                    <div class="relative w-44">
                        <span class="absolute left-3 top-2 text-xs font-black text-slate-400">$</span>
                        <input type="number" id="inputNuevoPrecioMasivoAcc" step="0.01" min="0.01" placeholder="Nuevo Precio" class="w-full pl-7 pr-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-mono font-black text-slate-900 focus:ring-2 focus:ring-amber-500 focus:outline-none shadow-sm">
                    </div>

                    <button type="button" id="btnAplicarPrecioMasivoAcc" onclick="ejecutarCambioPrecioMasivoAcc()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs rounded-xl shadow-md transition-all cursor-pointer whitespace-nowrap active:scale-95 disabled:opacity-50">
                        ✓ Cambiar Precio
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4 sm:p-5 relative min-h-[220px]">
                <div id="loadingCoincidenciasAcc" class="hidden absolute inset-0 bg-white/80 backdrop-blur-xs flex flex-col items-center justify-center space-y-2 z-10">
                    <div class="inline-block animate-spin w-8 h-8 border-4 border-amber-600 border-t-transparent rounded-full"></div>
                    <span class="text-xs font-extrabold text-slate-700">Buscando accesorios...</span>
                </div>

                <div id="emptyStateCoincidenciasAcc" class="text-center py-12">
                    <h4 class="font-bold text-slate-800 text-sm">Ingresa una palabra o código de barras para buscar</h4>
                    <p class="text-slate-500 text-xs mt-1 max-w-sm mx-auto">Selecciona los accesorios y actualiza el precio masivamente.</p>
                </div>

                <div id="contenedorTablaCoincidenciasAcc" class="hidden overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600 border-separate border-spacing-y-1.5">
                        <thead class="text-slate-400 font-extrabold uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="py-2 px-3 w-8 text-center">Sel.</th>
                                <th class="py-2 px-3">Accesorio / Claves</th>
                                <th class="py-2 px-3">Categoría</th>
                                <th class="py-2 px-3">Nombre / Barcode</th>
                                <th class="py-2 px-3 text-center">Stock</th>
                                <th class="py-2 px-3 text-right">Precio Actual</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyCoincidenciasAcc" class="font-medium"></tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between shrink-0">
                <span class="text-[11px] text-slate-400 font-medium">💡 Las Claves Alternas respetan siempre el límite máximo de 30 caracteres.</span>
                <button type="button" onclick="cerrarModalCambioPreciosMasivoAcc()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-extrabold rounded-xl transition-all cursor-pointer">
                    Cerrar
                </button>
            </div>
        </div>
    </div>


    <!-- MODAL 8: VISOR Y DESCARGA DE FOTO DEL ACCESORIO -->
    <div id="modalVerFotoAcc" class="fixed inset-0 bg-slate-950/85 backdrop-blur-md hidden z-50 flex items-center justify-center p-4" onclick="if(event.target === this) cerrarModalVerFotoAcc()">
        <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-4 bg-slate-900 text-white flex items-center justify-between">
                <div class="min-w-0 pr-2">
                    <h3 id="tituloVerFotoAcc" class="text-sm font-extrabold text-amber-300 truncate">Foto del Accesorio</h3>
                    <p id="barcodeVerFotoAcc" class="text-[11px] text-slate-400 font-mono"></p>
                </div>
                <button type="button" onclick="cerrarModalVerFotoAcc()" class="text-slate-400 hover:text-white text-2xl font-bold cursor-pointer">&times;</button>
            </div>
            <div class="p-4 bg-slate-100 flex items-center justify-center">
                <img id="imgVerFotoAcc" src="" alt="Foto" class="max-h-[65vh] rounded-xl shadow-md object-contain bg-white">
            </div>
            <div class="p-4 bg-white border-t border-slate-200 flex items-center justify-between">
                <button type="button" onclick="cerrarModalVerFotoAcc()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-extrabold rounded-xl cursor-pointer">Cerrar</button>
                <a id="btnDescargarFotoAcc" href="#" download="accesorio.jpg" class="px-5 py-2 bg-amber-950 hover:bg-amber-900 text-amber-300 text-xs font-black rounded-xl shadow transition-all inline-flex items-center space-x-1.5">
                    <span>⬇️ Descargar / Sacar Foto</span>
                </a>
            </div>
        </div>
    </div>


    <!-- JAVASCRIPT DE LÓGICA DE CÓDIGO DE BARRAS, CÁMARA, IA E INTERACCIÓN -->
    <script>
        const CATEGORIA_ACTIVA_ACC = @json($categoriaActiva ?? 'ELECTRONICA');
        let streamAcc = null;
        let html5QrCodeAcc = null;
        let lectorBarrasActivo = false;

        // ==================== UTILIDADES CLAVE ALTERNA (MAX 30 CHARS) ====================
        function limpiarTextoClaveJS(texto) {
            return (texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/ñ/gi, 'N')
                .toUpperCase()
                .replace(/[^A-Z0-9]/g, '');
        }

        function actualizarPreviewClaveAlterna(inputNombreId, targetSpanId) {
            const nombreVal = document.getElementById(inputNombreId)?.value || '';
            const target = document.getElementById(targetSpanId);
            if (!target) return;

            const catClean = limpiarTextoClaveJS(CATEGORIA_ACTIVA_ACC);
            const nomClean = limpiarTextoClaveJS(nombreVal);
            const raw = catClean + nomClean;
            const finalClave = raw.slice(0, 30);
            const truncado = raw.length > 30;

            if (!nomClean) {
                target.innerText = `${catClean.slice(0, 30)}... (${Math.min(catClean.length, 30)}/30)`;
                target.className = 'font-mono font-bold text-slate-400';
            } else {
                target.innerText = `${finalClave} (${finalClave.length}/30${truncado ? ' · recortado' : ''})`;
                target.className = truncado
                    ? 'font-mono font-black text-amber-700'
                    : 'font-mono font-black text-emerald-700';
            }
        }

        function reproducirBeepBarcode() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(1200, ctx.currentTime);
                gain.gain.setValueAtTime(0.15, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.12);
            } catch (e) {}
        }

        function copiarTexto(texto, btn) {
            navigator.clipboard?.writeText(texto).then(() => {
                const prev = btn.innerText;
                btn.innerText = '✅';
                setTimeout(() => btn.innerText = prev, 1000);
            });
        }

        // ==================== VISOR / DESCARGA DE FOTO ====================
        function verFotoAcc(url, nombre, barcode) {
            document.getElementById('imgVerFotoAcc').src = url;
            document.getElementById('tituloVerFotoAcc').innerText = nombre || 'Foto del Accesorio';
            document.getElementById('barcodeVerFotoAcc').innerText = barcode ? `Código de Barras: ${barcode}` : '';
            const btnDesc = document.getElementById('btnDescargarFotoAcc');
            btnDesc.href = url;
            const slug = (nombre || 'accesorio').toLowerCase().replace(/[^a-z0-9]+/g, '_');
            btnDesc.setAttribute('download', `${slug}.jpg`);
            document.getElementById('modalVerFotoAcc').classList.remove('hidden');
        }

        function cerrarModalVerFotoAcc() {
            document.getElementById('modalVerFotoAcc').classList.add('hidden');
        }

        // ==================== LECTOR RÁPIDO DE BARRAS (PISTOLA USB) ====================
        function consultarCodigoBarrasRapido(barcodeParam = null) {
            const input = document.getElementById('inputLectorRapidoBarcode');
            const barcode = (barcodeParam !== null ? barcodeParam : (input?.value || '')).trim();
            const panel = document.getElementById('panelResultadoBarcodeRapido');

            if (!barcode) return;

            panel.classList.remove('hidden');
            panel.innerHTML = `<div class="text-xs font-bold text-slate-600 py-2">🔎 Buscando código de barras <span class="font-mono text-slate-900">${barcode}</span>...</div>`;

            const url = `{{ route('admin.accesorios.buscar_barcode') }}?barcode=${encodeURIComponent(barcode)}&categoria=${encodeURIComponent(CATEGORIA_ACTIVA_ACC)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.found && data.item) {
                        const it = data.item;
                        const catBadge = data.en_categoria_actual
                            ? `<span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-md font-black text-[10px]">✓ En categoría actual (${it.categoria})</span>`
                            : `<span class="px-2 py-0.5 bg-amber-100 text-amber-900 rounded-md font-black text-[10px]">📂 Está en categoría: ${it.categoria}</span>`;

                        panel.innerHTML = `
                            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                                <div class="flex items-center space-x-3">
                                    <img src="${it.imagen_url}" onerror="this.src='{{ asset('logo1.png') }}'" class="w-14 h-14 object-cover rounded-xl border border-slate-200 bg-slate-100 shrink-0">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                            ${catBadge}
                                            <span class="font-mono font-black bg-slate-900 text-amber-300 px-2 py-0.5 rounded text-[11px]">║▌║ ${it.codigo_barras}</span>
                                        </div>
                                        <h4 class="font-extrabold text-sm text-slate-900 uppercase">${it.nombre}</h4>
                                        <p class="text-[11px] text-slate-500 font-mono">Clave Alterna: <strong class="text-slate-800">${it.clave_alterna}</strong> | SICAR: <strong>${it.clave}</strong> | Precio: <strong class="text-emerald-700">$${parseFloat(it.precio).toFixed(2)}</strong></p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <span class="text-xs font-extrabold text-slate-700 bg-slate-100 px-3 py-1.5 rounded-xl border border-slate-200">
                                        Stock actual: <strong id="stockRapidoVal-${it.id}" class="text-emerald-700 text-sm">${it.cantidad}</strong>
                                    </span>
                                    <button type="button" onclick="sumarStockDesdePanel(${it.id}, 1)" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs rounded-xl shadow cursor-pointer active:scale-95">+1 Stock</button>
                                    <button type="button" onclick="sumarStockDesdePanel(${it.id}, 5)" class="px-3 py-2 bg-emerald-100 hover:bg-emerald-200 text-emerald-900 font-black text-xs rounded-xl border border-emerald-300 cursor-pointer active:scale-95">+5</button>
                                    <button type="button" onclick="cerrarPanelBarcodeRapido()" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs rounded-xl cursor-pointer">Cerrar</button>
                                </div>
                            </div>
                        `;
                    } else {
                        panel.innerHTML = `
                            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                <div>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 text-indigo-800 mb-1">NUEVO CÓDIGO DE BARRAS</span>
                                    <p class="text-xs font-bold text-slate-800">El código <span class="font-mono font-black bg-slate-900 text-amber-300 px-2 py-0.5 rounded">${barcode}</span> aún no está registrado.</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" onclick="abrirCapturaManualAcc('${barcode.replace(/'/g, "\\'")}')" class="px-4 py-2 bg-amber-950 hover:bg-amber-900 text-amber-300 font-black text-xs rounded-xl shadow cursor-pointer">✍️ Registrar Manual</button>
                                    <button type="button" onclick="abrirModalEscanerAcc(false, '${barcode.replace(/'/g, "\\'")}')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs rounded-xl shadow cursor-pointer">📷 Registrar con Foto</button>
                                    <button type="button" onclick="cerrarPanelBarcodeRapido()" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs rounded-xl cursor-pointer">Cerrar</button>
                                </div>
                            </div>
                        `;
                    }
                    if (input) input.select();
                })
                .catch(err => {
                    console.error(err);
                    panel.innerHTML = `<div class="text-xs font-bold text-rose-600">Error al consultar el código de barras.</div>`;
                });
        }

        function cerrarPanelBarcodeRapido() {
            const panel = document.getElementById('panelResultadoBarcodeRapido');
            if (panel) panel.classList.add('hidden');
            const input = document.getElementById('inputLectorRapidoBarcode');
            if (input) {
                input.value = '';
                input.focus();
            }
        }

        function sumarStockDesdePanel(id, delta) {
            ajustarStockRapido(id, delta, (nuevoStock) => {
                const el = document.getElementById(`stockRapidoVal-${id}`);
                if (el) el.innerText = nuevoStock;
            });
        }

        function ajustarStockRapido(id, delta, onSuccess = null) {
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch(`/admin/accesorios/ajustar-stock/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ delta: delta })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById(`badge-stock-acc-${id}`);
                    if (badge) {
                        badge.innerText = data.nuevo_stock;
                        badge.className = 'inline-flex items-center justify-center min-w-[2.5rem] px-2.5 py-1 rounded-full text-xs font-extrabold ' +
                            (data.nuevo_stock > 5 ? 'bg-emerald-100 text-emerald-900 border border-emerald-300'
                            : (data.nuevo_stock > 0 ? 'bg-amber-100 text-amber-900 border border-amber-300'
                            : 'bg-rose-100 text-rose-900 border border-rose-300'));
                    }
                    if (onSuccess) onSuccess(data.nuevo_stock);
                }
            })
            .catch(err => console.error(err));
        }

        // ==================== MODALES PRINCIPALES ====================
        function abrirModalEscanerAcc(autoIniciarBarras = false, barcodeInicial = '') {
            document.getElementById('modalEscanerAcc').classList.remove('hidden');
            document.getElementById('alertaBarcodeExistenteModal').classList.add('hidden');
            if (barcodeInicial) {
                document.getElementById('escanerCodigoBarrasAcc').value = barcodeInicial;
                setTimeout(() => document.getElementById('escanerNombreAcc')?.focus(), 80);
            } else if (!autoIniciarBarras) {
                setTimeout(() => document.getElementById('escanerCodigoBarrasAcc')?.focus(), 80);
            }
            actualizarPreviewClaveAlterna('escanerNombreAcc', 'previewClaveAltEscanerAcc');
            if (autoIniciarBarras) {
                setTimeout(() => iniciarLectorBarrasAcc(), 150);
            }
        }

        function cerrarModalEscanerAcc() {
            detenerCamaraFotoAcc();
            detenerLectorBarrasAcc();
            document.getElementById('modalEscanerAcc').classList.add('hidden');
        }

        function abrirCapturaManualAcc(barcodeInicial = '') {
            document.getElementById('modalCapturaManualAcc').classList.remove('hidden');
            const inputCode = document.getElementById('manualCodigoBarrasAcc');
            const inputNombre = document.getElementById('manualNombreAcc');
            if (barcodeInicial && inputCode) {
                inputCode.value = barcodeInicial;
                setTimeout(() => inputNombre?.focus(), 80);
            } else {
                setTimeout(() => inputCode?.focus(), 80);
            }
            actualizarPreviewClaveAlterna('manualNombreAcc', 'previewClaveAltManualAcc');
        }

        function cerrarCapturaManualAcc() {
            document.getElementById('modalCapturaManualAcc').classList.add('hidden');
        }

        function abrirModalNuevaCategoriaAcc() {
            document.getElementById('modalNuevaCategoriaAcc').classList.remove('hidden');
        }

        function cerrarModalNuevaCategoriaAcc() {
            document.getElementById('modalNuevaCategoriaAcc').classList.add('hidden');
        }

        function abrirModalApiKeyAcc() {
            document.getElementById('modalApiKeyAcc').classList.remove('hidden');
        }

        function cerrarModalApiKeyAcc() {
            document.getElementById('modalApiKeyAcc').classList.add('hidden');
        }

        // ==================== LECTOR DE CÓDIGO DE BARRAS EN VIVO (ALTA PRECISIÓN) ====================
        let lecturasRecientesBarcode = [];
        let bloqueoLecturaBarras = false;
        let linternaActivaBarras = false;

        /**
         * Valida el dígito verificador GS1 Modulo-10 (EAN-13, UPC-A, EAN-8, GTIN-14).
         */
        function validarDigitoVerificadorGS1(digitos) {
            if (!/^\d+$/.test(digitos)) return false;
            if (![8, 12, 13, 14].includes(digitos.length)) return false;

            const checkDigit = parseInt(digitos[digitos.length - 1], 10);
            let suma = 0;
            let peso = 3;
            for (let i = digitos.length - 2; i >= 0; i--) {
                suma += parseInt(digitos[i], 10) * peso;
                peso = (peso === 3) ? 1 : 3;
            }
            const esperado = (10 - (suma % 10)) % 10;
            return checkDigit === esperado;
        }

        /**
         * Valida formato y dígito verificador para descartar falsas lecturas de cuadros borrosos.
         */
        function validarLecturaBarcode(code, formatName = '') {
            if (!code || code.length < 4 || code.length > 64) return false;
            if (/[\x00-\x1F\x7F]/.test(code)) return false;

            const fmt = (formatName || '').toUpperCase().replace(/-/g, '_');

            if (fmt === 'EAN_13') {
                return /^\d{13}$/.test(code) && validarDigitoVerificadorGS1(code);
            }
            if (fmt === 'UPC_A') {
                return /^\d{12}$/.test(code) && validarDigitoVerificadorGS1(code);
            }
            if (fmt === 'EAN_8') {
                return /^\d{8}$/.test(code) && validarDigitoVerificadorGS1(code);
            }
            if (fmt === 'UPC_E') {
                return /^\d{6,8}$/.test(code);
            }
            if (fmt === 'ITF') {
                return /^\d{6,}$/.test(code) && (code.length % 2 === 0);
            }
            return true;
        }

        function mostrarConfirmacionBarcode(code, detalleTexto) {
            const badge = document.getElementById('badgeConfirmacionBarcodeAcc');
            if (!badge) return;
            badge.innerHTML = `<span>✅ <strong>${code}</strong> — ${detalleTexto}</span>`;
            badge.classList.remove('hidden');
        }

        async function iniciarLectorBarrasAcc() {
            detenerCamaraFotoAcc();
            await detenerLectorBarrasAcc();

            if (typeof Html5Qrcode === 'undefined') {
                alert('La librería de escaneo en vivo no cargó. Puedes usar "📷 Cámara para Foto" o tu pistola de código de barras.');
                return;
            }

            const wrapper = document.getElementById('barcodeReaderWrapperAcc');
            const camContainer = document.getElementById('camaraContainerAcc');
            const estadoEl = document.getElementById('estadoLectorBarrasAcc');
            const btnLinterna = document.getElementById('btnLinternaBarrasAcc');
            const badgeConf = document.getElementById('badgeConfirmacionBarcodeAcc');

            wrapper.classList.remove('hidden');
            camContainer.classList.add('hidden');
            if (btnLinterna) btnLinterna.classList.add('hidden');
            if (badgeConf) badgeConf.classList.add('hidden');
            if (estadoEl) estadoEl.innerText = '🟢 Iniciando cámara HD... apunta firme al código de barras.';

            lecturasRecientesBarcode = [];
            bloqueoLecturaBarras = false;
            linternaActivaBarras = false;

            const modoAmpliado = document.getElementById('chkModoAmpliadoBarrasAcc')?.checked || false;
            const formatos = [
                Html5QrcodeSupportedFormats.EAN_13,
                Html5QrcodeSupportedFormats.EAN_8,
                Html5QrcodeSupportedFormats.UPC_A,
                Html5QrcodeSupportedFormats.UPC_E,
                Html5QrcodeSupportedFormats.CODE_128,
                Html5QrcodeSupportedFormats.QR_CODE
            ];
            if (modoAmpliado) {
                formatos.push(
                    Html5QrcodeSupportedFormats.CODE_39,
                    Html5QrcodeSupportedFormats.CODE_93,
                    Html5QrcodeSupportedFormats.ITF,
                    Html5QrcodeSupportedFormats.CODABAR
                );
            }

            const safeQrbox = (viewfinderWidth, viewfinderHeight) => {
                const maxW = Math.max(50, viewfinderWidth - 16);
                const maxH = Math.max(50, viewfinderHeight - 16);
                const width = Math.min(Math.floor(viewfinderWidth * 0.86), 420, maxW);
                const height = Math.min(Math.floor(viewfinderHeight * 0.52), 190, maxH);
                return {
                    width: Math.max(50, width),
                    height: Math.max(50, height)
                };
            };

            const scanConfig = {
                fps: 15,
                qrbox: safeQrbox,
                disableFlip: true
            };

            const onScanSuccess = (decodedText, decodedResult) => {
                if (bloqueoLecturaBarras) return;

                const codeClean = (decodedText || '').trim().replace(/\s+/g, '');
                const formatName = decodedResult?.result?.format?.formatName || '';

                if (!validarLecturaBarcode(codeClean, formatName)) {
                    return;
                }

                const ahora = Date.now();
                // Mantener solo lecturas de los últimos 1.8 segundos
                lecturasRecientesBarcode = lecturasRecientesBarcode.filter(r => (ahora - r.ts) <= 1800);
                lecturasRecientesBarcode.push({ code: codeClean, format: formatName, ts: ahora });

                const iguales = lecturasRecientesBarcode.filter(r => r.code === codeClean).length;
                const fmtUpper = (formatName || '').toUpperCase();
                const requeridas = (fmtUpper === 'QR_CODE')
                    ? 2
                    : (['CODE_39', 'CODE_93', 'ITF', 'CODABAR'].includes(fmtUpper) ? 4 : 3);

                if (iguales < requeridas) {
                    if (estadoEl) {
                        estadoEl.innerText = `🔎 Verificando ${codeClean} (${iguales}/${requeridas})... mantén firme`;
                    }
                    return;
                }

                // Consenso alcanzado: lectura confirmada con alta precisión
                bloqueoLecturaBarras = true;
                reproducirBeepBarcode();
                document.getElementById('escanerCodigoBarrasAcc').value = codeClean;
                mostrarConfirmacionBarcode(
                    codeClean,
                    `Verificado (${formatName || 'BARCODE'} · ${iguales}/${requeridas} lecturas idénticas)`
                );
                detenerLectorBarrasAcc();
                verificarBarcodeEnModal(codeClean);
                document.getElementById('escanerNombreAcc')?.focus();
            };

            // Función auxiliar para iniciar con instancia limpia (evita estado corrupto si falla un intento)
            const intentarArranque = async (cameraIdOrConfig, usarBarcodeDetectorNativo) => {
                const containerEl = document.getElementById('barcodeReaderAcc');
                if (containerEl) containerEl.innerHTML = '';

                const ctorConfig = {
                    formatsToSupport: formatos,
                    verbose: false
                };
                if (usarBarcodeDetectorNativo) {
                    ctorConfig.experimentalFeatures = { useBarCodeDetectorIfSupported: true };
                }

                const instancia = new Html5Qrcode('barcodeReaderAcc', ctorConfig);
                await instancia.start(cameraIdOrConfig, scanConfig, onScanSuccess, () => {});
                return instancia;
            };

            try {
                let iniciado = false;
                let ultimoError = null;

                // Intento 1: Cámara trasera con motor nativo BarcodeDetector (máxima precisión)
                // IMPORTANTE: html5-qrcode solo admite 1 llave en el primer argumento ({ facingMode })
                try {
                    html5QrCodeAcc = await intentarArranque({ facingMode: 'environment' }, true);
                    iniciado = true;
                } catch (e1) {
                    ultimoError = e1;
                    console.warn('Intento 1 lector barras:', e1);
                }

                // Intento 2: Seleccionar cámara explícita vía getCameras() sin experimentalFeatures
                if (!iniciado) {
                    try {
                        const camaras = await Html5Qrcode.getCameras();
                        if (camaras && camaras.length > 0) {
                            const trasera = camaras.find(c => /back|rear|traser|environment/i.test(c.label || ''));
                            const camId = trasera ? trasera.id : camaras[0].id;
                            html5QrCodeAcc = await intentarArranque(camId, false);
                            iniciado = true;
                        }
                    } catch (e2) {
                        ultimoError = e2;
                        console.warn('Intento 2 lector barras:', e2);
                    }
                }

                // Intento 3: Respaldo con cámara frontal/predeterminada (laptops o dispositivos sin cámara trasera)
                if (!iniciado) {
                    try {
                        html5QrCodeAcc = await intentarArranque({ facingMode: 'user' }, false);
                        iniciado = true;
                    } catch (e3) {
                        ultimoError = e3;
                        console.warn('Intento 3 lector barras:', e3);
                    }
                }

                if (!iniciado) {
                    throw ultimoError || new Error('No se encontró una cámara disponible.');
                }

                lectorBarrasActivo = true;
                if (estadoEl) {
                    estadoEl.innerText = '🟢 Apunta firme al código de barras (verificación 3/3)...';
                }

                // Mejorar resolución, activar enfoque continuo y linterna DESPUÉS de iniciar la cámara
                try {
                    const videoEl = document.querySelector('#barcodeReaderAcc video');
                    const track = videoEl?.srcObject?.getVideoTracks?.()?.[0];
                    if (track && typeof track.getCapabilities === 'function') {
                        const caps = track.getCapabilities();
                        const mejoras = {};
                        if (caps.width && caps.width.max >= 1280) {
                            mejoras.width = { ideal: Math.min(1920, caps.width.max) };
                        }
                        if (caps.height && caps.height.max >= 720) {
                            mejoras.height = { ideal: Math.min(1080, caps.height.max) };
                        }
                        if (caps.focusMode && caps.focusMode.includes('continuous')) {
                            mejoras.advanced = [{ focusMode: 'continuous' }];
                        }
                        if (Object.keys(mejoras).length > 0) {
                            await track.applyConstraints(mejoras).catch(() => {});
                        }
                        if (caps.torch && btnLinterna) {
                            btnLinterna.classList.remove('hidden');
                        }
                    }
                } catch (capErr) {}
            } catch (err) {
                console.error('Error abriendo lector de barras:', err);
                lectorBarrasActivo = false;
                html5QrCodeAcc = null;
                wrapper.classList.add('hidden');
                camContainer.classList.remove('hidden');
                const detalle = (err && (err.message || err.toString())) ? `\n\nDetalle: ${err.message || err}` : '';
                alert('No se pudo abrir la cámara para leer códigos de barras. Verifica los permisos del navegador (y que el sitio esté en HTTPS) o usa "📷 Cámara para Foto".' + detalle);
            }
        }

        async function toggleLinternaBarrasAcc() {
            try {
                const videoEl = document.querySelector('#barcodeReaderAcc video');
                const track = videoEl?.srcObject?.getVideoTracks?.()?.[0];
                if (!track) return;
                linternaActivaBarras = !linternaActivaBarras;
                await track.applyConstraints({ advanced: [{ torch: linternaActivaBarras }] });
                const btn = document.getElementById('btnLinternaBarrasAcc');
                if (btn) {
                    btn.innerText = linternaActivaBarras ? '🔦 Apagar' : '🔦 Linterna';
                }
            } catch (e) {
                console.warn('No se pudo activar la linterna:', e);
            }
        }

        async function detenerLectorBarrasAcc() {
            const wrapper = document.getElementById('barcodeReaderWrapperAcc');
            const camContainer = document.getElementById('camaraContainerAcc');
            const btnLinterna = document.getElementById('btnLinternaBarrasAcc');

            if (html5QrCodeAcc && lectorBarrasActivo) {
                try {
                    await html5QrCodeAcc.stop();
                } catch (e) {}
                try {
                    await html5QrCodeAcc.clear();
                } catch (e) {}
                lectorBarrasActivo = false;
            }
            html5QrCodeAcc = null;
            lecturasRecientesBarcode = [];
            linternaActivaBarras = false;
            if (btnLinterna) {
                btnLinterna.classList.add('hidden');
                btnLinterna.innerText = '🔦 Linterna';
            }
            if (wrapper) wrapper.classList.add('hidden');
            if (camContainer) camContainer.classList.remove('hidden');
        }

        /**
         * Intenta decodificar el código de barras directamente desde los píxeles de la foto
         * usando el motor nativo BarcodeDetector del navegador (exactitud matemática de barras).
         */
        async function decodificarBarcodeLocalDesdeImagen(file, base64) {
            if (typeof window.BarcodeDetector === 'undefined') {
                return null;
            }
            try {
                const detector = new window.BarcodeDetector({
                    formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'qr_code']
                });

                let bitmap = null;
                if (file) {
                    bitmap = await createImageBitmap(file);
                } else if (base64) {
                    const blob = await (await fetch(base64)).blob();
                    bitmap = await createImageBitmap(blob);
                }
                if (!bitmap) return null;

                const detected = await detector.detect(bitmap);
                bitmap.close?.();

                for (const d of (detected || [])) {
                    const codeClean = (d.rawValue || '').trim().replace(/\s+/g, '');
                    const fmt = (d.format || '').toUpperCase();
                    if (validarLecturaBarcode(codeClean, fmt)) {
                        return { code: codeClean, format: fmt };
                    }
                }
            } catch (e) {
                console.warn('BarcodeDetector local omitido:', e);
            }
            return null;
        }

        function verificarBarcodeEnModal(barcode) {
            const code = (barcode || '').trim();
            const alerta = document.getElementById('alertaBarcodeExistenteModal');
            if (!code || !alerta) {
                if (alerta) alerta.classList.add('hidden');
                return;
            }

            fetch(`{{ route('admin.accesorios.buscar_barcode') }}?barcode=${encodeURIComponent(code)}&categoria=${encodeURIComponent(CATEGORIA_ACTIVA_ACC)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.found && data.item) {
                    const it = data.item;
                    alerta.classList.remove('hidden');
                    alerta.innerHTML = `
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <strong class="text-amber-900">⚠️ Código ${it.codigo_barras} ya existe en ${it.categoria}:</strong>
                                <span class="font-bold uppercase">${it.nombre}</span> (Stock actual: <strong>${it.cantidad}</strong>, Precio: <strong>$${parseFloat(it.precio).toFixed(2)}</strong>).
                                <span class="block text-[11px] text-amber-800">Si guardas en la misma categoría, se sumará al stock existente.</span>
                            </div>
                            <button type="button" onclick="ajustarStockRapido(${it.id}, 1, () => { alert('✅ +1 unidad sumada a ' + ${JSON.stringify(it.nombre)}); window.location.reload(); })" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs rounded-lg shrink-0 cursor-pointer">+1 Rápido</button>
                        </div>
                    `;
                    // Pre-llenar nombre y precio si están vacíos
                    const inpNom = document.getElementById('escanerNombreAcc');
                    const inpPre = document.getElementById('escanerPrecioAcc');
                    if (inpNom && !inpNom.value) {
                        inpNom.value = it.nombre;
                        actualizarPreviewClaveAlterna('escanerNombreAcc', 'previewClaveAltEscanerAcc');
                    }
                    if (inpPre && !inpPre.value) {
                        inpPre.value = parseFloat(it.precio).toFixed(2);
                    }
                } else {
                    alerta.classList.add('hidden');
                }
            })
            .catch(() => {});
        }

        // ==================== CÁMARA PARA FOTO Y ANÁLISIS IA ====================
        async function iniciarCamaraFotoAcc() {
            await detenerLectorBarrasAcc();

            const video = document.getElementById('videoElementAcc');
            const placeholder = document.getElementById('placeholderCamaraAcc');
            const imgPreview = document.getElementById('imagePreviewAcc');
            const btnIA = document.getElementById('btnCapturarIAcc');
            const btnSolo = document.getElementById('btnCapturarSoloFotoAcc');

            try {
                try {
                    streamAcc = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }
                    });
                } catch (hdErr) {
                    streamAcc = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'environment' }
                    });
                }
                video.srcObject = streamAcc;
                video.classList.remove('hidden');
                placeholder.classList.add('hidden');
                imgPreview.classList.add('hidden');
                btnIA.classList.remove('hidden');
                btnSolo.classList.remove('hidden');
            } catch (err) {
                alert('No se pudo acceder a la cámara. Asegúrate de dar permisos en el navegador o sube una imagen.');
            }
        }

        function detenerCamaraFotoAcc() {
            if (streamAcc) {
                streamAcc.getTracks().forEach(track => track.stop());
                streamAcc = null;
            }
            const video = document.getElementById('videoElementAcc');
            if (video) video.classList.add('hidden');
            document.getElementById('btnCapturarIAcc')?.classList.add('hidden');
            document.getElementById('btnCapturarSoloFotoAcc')?.classList.add('hidden');
        }

        function capturarFotoAcc(conIA = true) {
            const video = document.getElementById('videoElementAcc');
            const canvas = document.getElementById('canvasElementAcc');
            const imgPreview = document.getElementById('imagePreviewAcc');

            canvas.width = video.videoWidth || 1920;
            canvas.height = video.videoHeight || 1080;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const base64Image = canvas.toDataURL('image/jpeg', 0.92);
            imgPreview.src = base64Image;
            imgPreview.classList.remove('hidden');
            video.classList.add('hidden');

            detenerCamaraFotoAcc();
            enviarImagenAcc(null, base64Image, conIA);
        }

        function cargarArchivoAcc(event) {
            const file = event.target.files[0];
            if (!file) return;

            detenerCamaraFotoAcc();
            detenerLectorBarrasAcc();

            const reader = new FileReader();
            reader.onload = function(e) {
                const imgPreview = document.getElementById('imagePreviewAcc');
                document.getElementById('placeholderCamaraAcc').classList.add('hidden');
                imgPreview.src = e.target.result;
                imgPreview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);

            enviarImagenAcc(file, null, true);
        }

        async function enviarImagenAcc(file, base64, conIA = true) {
            const loading = document.getElementById('loadingIaAcc');
            loading.classList.remove('hidden');

            // 1. Intentar decodificación exacta local de las barras en la foto (sin alucinación OCR)
            const barcodeLocal = await decodificarBarcodeLocalDesdeImagen(file, base64);
            if (barcodeLocal && barcodeLocal.code) {
                reproducirBeepBarcode();
                document.getElementById('escanerCodigoBarrasAcc').value = barcodeLocal.code;
                mostrarConfirmacionBarcode(barcodeLocal.code, `Leído de las barras de la foto (${barcodeLocal.format} · Verificado)`);
                verificarBarcodeEnModal(barcodeLocal.code);
            }

            const formData = new FormData();
            if (file) {
                formData.append('imagen_archivo', file);
            } else if (base64) {
                formData.append('imagen_base64', base64);
            }

            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const endpoint = conIA ? "{{ route('admin.accesorios.analizar') }}" : "{{ route('admin.accesorios.subir_foto') }}";

            fetch(endpoint, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                loading.classList.add('hidden');
                if (data.success) {
                    document.getElementById('escanerImagenPathAcc').value = data.imagen_path || '';
                    if (conIA) {
                        // Solo usar el código de la IA si el decodificador matemático local no detectó uno verificado
                        if (!barcodeLocal && data.codigo_barras) {
                            const codeIA = (data.codigo_barras || '').trim().replace(/\s+/g, '');
                            document.getElementById('escanerCodigoBarrasAcc').value = codeIA;
                            const esValidoGS1 = validarDigitoVerificadorGS1(codeIA);
                            mostrarConfirmacionBarcode(
                                codeIA,
                                esValidoGS1
                                    ? 'Extraído por IA · Dígito verificador válido ✓'
                                    : 'Extraído por IA · Revisa los dígitos impresos'
                            );
                            verificarBarcodeEnModal(codeIA);
                        }
                        if (data.nombre) {
                            document.getElementById('escanerNombreAcc').value = data.nombre;
                            actualizarPreviewClaveAlterna('escanerNombreAcc', 'previewClaveAltEscanerAcc');
                        }
                        if (data.precio && !document.getElementById('escanerPrecioAcc').value) {
                            document.getElementById('escanerPrecioAcc').value = data.precio;
                        }
                    }
                } else {
                    alert(data.error || 'Ocurrió un error al procesar la imagen.');
                }
            })
            .catch(err => {
                loading.classList.add('hidden');
                console.error(err);
                alert('Error al comunicarse con el servidor.');
            });
        }

        // ==================== EDITAR / DUPLICAR ====================
        function abrirModalEditarAcc(accObj) {
            document.getElementById('editAccCodigo').value = accObj.codigo_barras || '';
            document.getElementById('editAccNombre').value = accObj.nombre || '';
            document.getElementById('editAccCantidad').value = accObj.cantidad ?? 0;
            document.getElementById('editAccPrecio').value = accObj.precio || '0.00';

            document.getElementById('formEditarAcc').action = `/admin/accesorios/actualizar/${accObj.id}`;
            actualizarPreviewClaveAlterna('editAccNombre', 'previewClaveAltEditAcc');
            document.getElementById('modalEditarAcc').classList.remove('hidden');
        }

        function cerrarModalEditarAcc() {
            document.getElementById('modalEditarAcc').classList.add('hidden');
        }

        function abrirModalDuplicarAcc(accObj) {
            document.getElementById('dupAccCodigo').value = '';
            document.getElementById('dupAccNombre').value = accObj.nombre || '';
            document.getElementById('dupAccPrecio').value = accObj.precio || '0.00';
            document.getElementById('dupAccCantidad').value = 1;
            actualizarPreviewClaveAlterna('dupAccNombre', 'previewClaveAltDupAcc');
            document.getElementById('modalDuplicarAcc').classList.remove('hidden');
            setTimeout(() => document.getElementById('dupAccCodigo')?.focus(), 80);
        }

        function cerrarModalDuplicarAcc() {
            document.getElementById('modalDuplicarAcc').classList.add('hidden');
        }

        // ==================== API KEY ====================
        function guardarApiKeyAcc(e) {
            e.preventDefault();
            const key = document.getElementById('inputGeminiApiKeyAcc').value.trim();
            if (!key) return;
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            fetch("{{ route('admin.accesorios.apikey') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({ api_key: key })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.mensaje || 'Clave API guardada correctamente.');
                    cerrarModalApiKeyAcc();
                } else {
                    alert(data.error || 'Error al guardar la Clave API.');
                }
            })
            .catch(() => alert('Error al guardar la Clave API.'));
        }

        // ==================== ACCIONES MASIVAS (MOVER / SELECCIONAR) ====================
        function toggleSelectAllAcc(master) {
            document.querySelectorAll('.acc-checkbox').forEach(cb => cb.checked = master.checked);
            actualizarBarraAccionMasivaAcc();
        }

        function actualizarBarraAccionMasivaAcc() {
            const checkboxes = document.querySelectorAll('.acc-checkbox:checked');
            const barra = document.getElementById('barraAccionesMasivasAcc');
            const count = document.getElementById('cantSeleccionadosCountAcc');

            if (checkboxes.length > 0) {
                count.innerText = checkboxes.length;
                barra.classList.remove('hidden');
            } else {
                barra.classList.add('hidden');
                const selectAll = document.getElementById('selectAllAcc');
                if (selectAll) selectAll.checked = false;
            }
        }

        function deseleccionarTodosAcc() {
            document.querySelectorAll('.acc-checkbox').forEach(cb => cb.checked = false);
            const selectAll = document.getElementById('selectAllAcc');
            if (selectAll) selectAll.checked = false;
            actualizarBarraAccionMasivaAcc();
        }

        function ejecutarMoverAccMasivo() {
            const checkboxes = document.querySelectorAll('.acc-checkbox:checked');
            const destino = document.getElementById('selectCategoriaDestinoMasivoAcc').value;

            if (checkboxes.length === 0) {
                alert('Por favor selecciona al menos un accesorio para mover.');
                return;
            }
            if (!destino) {
                alert('Por favor selecciona una categoría de destino.');
                return;
            }

            const ids = Array.from(checkboxes).map(cb => cb.value);
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            if (!confirm(`¿Seguro que deseas mover ${ids.length} accesorio(s) a la categoría '${destino}'?`)) {
                return;
            }

            fetch("{{ route('admin.accesorios.mover_categoria') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({
                    accesorio_ids: ids,
                    categoria_destino: destino
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.mensaje);
                    window.location.href = "{{ route('admin.accesorios') }}?categoria=" + encodeURIComponent(data.categoria_destino);
                } else {
                    alert(data.error || 'Error al mover los accesorios.');
                }
            })
            .catch(() => alert('Ocurrió un error al procesar la solicitud.'));
        }

        // ==================== CAMBIO MASIVO DE PRECIOS ====================
        function abrirModalCambioPrecioAcc(palabraInicial = '') {
            const input = document.getElementById('inputPalabraBusquedaMasivaAcc');
            const modal = document.getElementById('modalCambioPreciosMasivoAcc');
            if (input) input.value = palabraInicial ? palabraInicial.trim() : '';
            modal.classList.remove('hidden');
            buscarCoincidenciasAcc(input ? input.value : '');
        }

        function abrirModalCambioPrecioDesdeSeleccionadosAcc() {
            const checkboxes = document.querySelectorAll('.acc-checkbox:checked');
            if (checkboxes.length === 0) {
                alert('Por favor selecciona al menos un accesorio en la tabla.');
                return;
            }
            const ids = Array.from(checkboxes).map(cb => cb.value);
            const input = document.getElementById('inputPalabraBusquedaMasivaAcc');
            if (input) input.value = '';
            document.getElementById('modalCambioPreciosMasivoAcc').classList.remove('hidden');
            buscarCoincidenciasAcc('', ids);
        }

        function cerrarModalCambioPreciosMasivoAcc() {
            document.getElementById('modalCambioPreciosMasivoAcc').classList.add('hidden');
        }

        function buscarCoincidenciasAcc(palabraManual = null, idsManual = null) {
            const query = (palabraManual !== null) ? palabraManual : (document.getElementById('inputPalabraBusquedaMasivaAcc')?.value || '');
            const categoria = document.getElementById('selectCategoriaFiltroMasivoAcc')?.value || '';
            const loading = document.getElementById('loadingCoincidenciasAcc');
            const emptyState = document.getElementById('emptyStateCoincidenciasAcc');
            const contenedorTabla = document.getElementById('contenedorTablaCoincidenciasAcc');
            const tbody = document.getElementById('tbodyCoincidenciasAcc');
            const lblResumen = document.getElementById('lblResumenSeleccionadosAcc');

            loading.classList.remove('hidden');

            const params = new URLSearchParams();
            if (query && query.trim() !== '') params.append('q', query.trim());
            if (categoria && categoria.trim() !== '') params.append('categoria', categoria.trim());
            if (idsManual && idsManual.length > 0) {
                idsManual.forEach(id => params.append('ids[]', id));
            }

            fetch("{{ route('admin.accesorios.buscar_coincidencias') }}?" + params.toString(), {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                loading.classList.add('hidden');
                if (data.success && data.items && data.items.length > 0) {
                    emptyState.classList.add('hidden');
                    contenedorTabla.classList.remove('hidden');

                    tbody.innerHTML = data.items.map(item => `
                        <tr class="bg-white hover:bg-amber-50/50 rounded-xl transition-colors border border-slate-200 shadow-xs">
                            <td class="py-3 px-3 text-center align-middle">
                                <input type="checkbox" class="coincidencia-acc-checkbox w-4 h-4 rounded text-amber-600 focus:ring-amber-500 cursor-pointer" value="${item.id}" checked onchange="actualizarContadorCoincidenciasAcc()">
                            </td>
                            <td class="py-3 px-3 align-middle">
                                <div class="flex items-center space-x-2.5">
                                    <img src="${item.imagen_url}" onerror="this.src='{{ asset('logo1.png') }}'" class="w-10 h-10 object-cover rounded-lg border border-slate-200 bg-slate-50 shrink-0">
                                    <div>
                                        <span class="font-mono font-black text-amber-950 bg-amber-100 px-1.5 py-0.5 rounded border border-amber-300 text-[10px] block w-max">${item.clave_alterna}</span>
                                        <span class="text-[9px] text-slate-500 font-mono block mt-0.5">SICAR: <strong class="text-slate-800">${item.clave || ''}</strong></span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3 align-middle">
                                <span class="inline-flex px-2 py-0.5 bg-slate-100 text-slate-700 font-bold text-[10px] rounded-md border border-slate-200">${item.categoria}</span>
                            </td>
                            <td class="py-3 px-3 align-middle">
                                <span class="font-extrabold text-slate-900 uppercase block text-xs">${item.nombre}</span>
                                ${item.codigo_barras ? `<span class="inline-block mt-0.5 bg-slate-900 text-amber-300 px-1.5 py-0.5 rounded font-mono text-[10px]">║▌║ ${item.codigo_barras}</span>` : ''}
                            </td>
                            <td class="py-3 px-3 text-center align-middle">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-black ${item.cantidad > 0 ? 'bg-emerald-100 text-emerald-900' : 'bg-rose-100 text-rose-900'}">${item.cantidad}</span>
                            </td>
                            <td class="py-3 px-3 text-right align-middle">
                                <span class="font-mono font-black text-slate-900 text-xs block">$ ${item.precio_formateado}</span>
                            </td>
                        </tr>
                    `).join('');

                    document.getElementById('chkSeleccionarTodosCoincidenciasAcc').checked = true;
                    actualizarContadorCoincidenciasAcc();
                } else {
                    tbody.innerHTML = '';
                    contenedorTabla.classList.add('hidden');
                    emptyState.classList.remove('hidden');
                    lblResumen.innerText = '0 seleccionados de 0 encontrados';
                    actualizarContadorCoincidenciasAcc();
                }
            })
            .catch(() => {
                loading.classList.add('hidden');
                alert('Ocurrió un error al buscar las coincidencias.');
            });
        }

        function toggleSelectAllCoincidenciasAcc(master) {
            document.querySelectorAll('.coincidencia-acc-checkbox').forEach(cb => cb.checked = master.checked);
            actualizarContadorCoincidenciasAcc();
        }

        function actualizarContadorCoincidenciasAcc() {
            const total = document.querySelectorAll('.coincidencia-acc-checkbox').length;
            const sel = document.querySelectorAll('.coincidencia-acc-checkbox:checked').length;
            const lbl = document.getElementById('lblResumenSeleccionadosAcc');
            const btn = document.getElementById('btnAplicarPrecioMasivoAcc');
            if (lbl) lbl.innerText = `${sel} seleccionados de ${total} encontrados`;
            if (btn) {
                btn.disabled = sel === 0;
                btn.innerText = sel > 0 ? `✓ Cambiar Precio (${sel})` : '✓ Cambiar Precio';
            }
        }

        function ejecutarCambioPrecioMasivoAcc() {
            const checkboxes = document.querySelectorAll('.coincidencia-acc-checkbox:checked');
            const inputPrecio = document.getElementById('inputNuevoPrecioMasivoAcc');
            const nuevoPrecio = parseFloat(inputPrecio?.value);

            if (checkboxes.length === 0) {
                alert('Selecciona al menos un accesorio.');
                return;
            }
            if (isNaN(nuevoPrecio) || nuevoPrecio <= 0) {
                alert('Ingresa un precio válido mayor a 0.');
                inputPrecio?.focus();
                return;
            }

            const ids = Array.from(checkboxes).map(cb => parseInt(cb.value));
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            if (!confirm(`¿Confirmas cambiar el precio a $${nuevoPrecio.toFixed(2)} para los ${ids.length} accesorios seleccionados?`)) {
                return;
            }

            fetch("{{ route('admin.accesorios.actualizar_precios_masivo') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    accesorio_ids: ids,
                    nuevo_precio: nuevoPrecio
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.mensaje);
                    window.location.reload();
                } else {
                    alert(data.error || 'Error al actualizar precios.');
                }
            })
            .catch(() => alert('Error al procesar la solicitud.'));
        }

        function filtrarBotonesCategoriasAcc(q) {
            const term = (q || '').trim().toLowerCase();
            document.querySelectorAll('.btn-categoria-acc').forEach(el => {
                const cat = el.getAttribute('data-cat-nombre') || '';
                el.style.display = (!term || cat.includes(term)) ? 'inline-flex' : 'none';
            });
        }
    </script>
@endsection
