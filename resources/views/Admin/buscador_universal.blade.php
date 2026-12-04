@extends('layouts.admin')

@section('contenido')
    <!-- Meta CSRF para AJAX -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <div class="space-y-6 max-w-7xl mx-auto">
        
        <!-- Header del Buscador Universal -->
        <div class="bg-gradient-to-r from-purple-950 via-indigo-950 to-slate-950 p-6 md:p-8 rounded-3xl border border-purple-800 shadow-xl text-white flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-purple-500/20 text-purple-300 rounded-2xl flex items-center justify-center shadow-inner border border-purple-400/40 shrink-0">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <span class="text-[10px] font-black uppercase tracking-widest bg-purple-500/30 text-purple-200 px-2.5 py-0.5 rounded-full border border-purple-400/30">
                            🔒 Exclusivo Administrador Principal (Usuario 1)
                        </span>
                    </div>
                    <h1 class="serif-title text-2xl md:text-3xl font-extrabold tracking-tight mt-1 text-white">
                        Buscador Universal de Artículos
                    </h1>
                    <p class="text-purple-200/80 text-xs md:text-sm mt-0.5">
                        Encuentra cualquier calzado, prenda o mueble en todo el sistema y localiza al instante la categoría exacta en la que se encuentra.
                    </p>
                </div>
            </div>

            <!-- Accesos rápidos a los módulos -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.ropa') }}" class="px-3.5 py-2 bg-purple-900/60 hover:bg-purple-800 text-purple-200 text-xs font-bold rounded-xl border border-purple-700/60 transition-all flex items-center space-x-1.5">
                    <span>👕 Ver Ropa</span>
                </a>
                <a href="{{ route('admin.zapatos') }}" class="px-3.5 py-2 bg-purple-900/60 hover:bg-purple-800 text-purple-200 text-xs font-bold rounded-xl border border-purple-700/60 transition-all flex items-center space-x-1.5">
                    <span>👟 Ver Calzado</span>
                </a>
                <a href="{{ route('admin.accesorios') }}" class="px-3.5 py-2 bg-purple-900/60 hover:bg-purple-800 text-purple-200 text-xs font-bold rounded-xl border border-purple-700/60 transition-all flex items-center space-x-1.5">
                    <span>🎧 Ver Accesorios</span>
                </a>
                <a href="{{ route('admin.productos') }}" class="px-3.5 py-2 bg-purple-900/60 hover:bg-purple-800 text-purple-200 text-xs font-bold rounded-xl border border-purple-700/60 transition-all flex items-center space-x-1.5">
                    <span>🛋️ Ver Muebles</span>
                </a>
            </div>
        </div>

        <!-- Barra del Buscador Universal -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <form action="{{ route('admin.buscador_universal') }}" method="GET" class="space-y-4">
                <div class="relative">
                    <input type="text" 
                           id="inputBusquedaUniversal"
                           name="q" 
                           value="{{ $query }}" 
                           placeholder="Escribe estilo, marca, barcode, talla, color, material, clave SICAR, clave alterna, SKU o nombre..." 
                           autofocus
                           autocomplete="off"
                           class="w-full pl-12 pr-28 py-4 bg-slate-50 border-2 border-slate-200 rounded-2xl text-sm md:text-base font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:border-purple-600 focus:bg-white focus:ring-4 focus:ring-purple-100 transition-all">
                    <svg class="w-6 h-6 text-purple-600 absolute left-4 top-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>

                    <button type="submit" class="absolute right-2.5 top-2.5 px-5 py-2.5 bg-purple-900 hover:bg-purple-800 text-white font-extrabold text-xs md:text-sm rounded-xl shadow-md transition-all flex items-center space-x-1.5 cursor-pointer">
                        <span>Buscar</span>
                    </button>
                </div>

                <!-- Filtros por tipo de producto -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-extrabold text-slate-400 uppercase tracking-wider mr-1">Filtrar Tipo:</span>
                        
                        <a href="{{ route('admin.buscador_universal', ['q' => $query, 'tipo' => 'todos']) }}" 
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $tipoFiltro === 'todos' ? 'bg-purple-950 text-purple-200 ring-2 ring-purple-700' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                            🌐 Todos los Artículos
                        </a>

                        <a href="{{ route('admin.buscador_universal', ['q' => $query, 'tipo' => 'calzado']) }}" 
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $tipoFiltro === 'calzado' ? 'bg-purple-950 text-purple-200 ring-2 ring-purple-700' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                            👟 Solo Calzado
                        </a>

                        <a href="{{ route('admin.buscador_universal', ['q' => $query, 'tipo' => 'ropa']) }}" 
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $tipoFiltro === 'ropa' ? 'bg-purple-950 text-purple-200 ring-2 ring-purple-700' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                            👕 Solo Ropa
                        </a>

                        <a href="{{ route('admin.buscador_universal', ['q' => $query, 'tipo' => 'accesorios']) }}" 
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $tipoFiltro === 'accesorios' ? 'bg-purple-950 text-purple-200 ring-2 ring-purple-700' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                            🎧 Solo Accesorios
                        </a>

                        <a href="{{ route('admin.buscador_universal', ['q' => $query, 'tipo' => 'muebles']) }}" 
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ $tipoFiltro === 'muebles' ? 'bg-purple-950 text-purple-200 ring-2 ring-purple-700' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}">
                            🛋️ Solo Muebles
                        </a>
                    </div>

                    @if(!empty($query))
                        <div class="text-xs font-semibold text-slate-500">
                            Se encontraron <strong class="text-purple-900 font-extrabold">{{ count($resultados) }}</strong> coincidencia(s)
                            @if(!empty($query))
                                para "<span class="text-slate-900 font-bold">{{ $query }}</span>"
                            @endif
                        </div>
                    @endif
                </div>
            </form>
        </div>

        <!-- Resultados de la Búsqueda -->
        @if(empty($query))
            <!-- Estado vacío: instrucciones -->
            <div class="bg-purple-50/50 border-2 border-dashed border-purple-200 rounded-3xl p-12 text-center">
                <div class="w-16 h-16 bg-purple-100 text-purple-800 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-purple-200">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16l2.879-2.879m0 0a3 3 0 104.243-4.242 3 3 0 00-4.243 4.242zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="serif-title text-lg font-bold text-slate-900">Escribe cualquier dato para buscar</h3>
                <p class="text-slate-500 text-xs md:text-sm max-w-md mx-auto mt-1">
                    Puedes buscar por estilo, número de talla, código de barras, marca, color o cualquier texto de la clave alterna. El buscador te mostrará exactamente en qué categoría está registrado.
                </p>
            </div>
        @elseif(count($resultados) === 0)
            <!-- Sin coincidencias -->
            <div class="bg-rose-50 border-2 border-dashed border-rose-200 rounded-3xl p-12 text-center">
                <div class="w-16 h-16 bg-rose-100 text-rose-800 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-rose-200">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="serif-title text-lg font-bold text-slate-900">No se encontraron artículos con "{{ $query }}"</h3>
                <p class="text-slate-500 text-xs md:text-sm max-w-md mx-auto mt-1">
                    Verifica que no haya errores de escritura o intenta buscar con una palabra más corta (por ejemplo solo los dígitos del estilo o la marca).
                </p>
            </div>
        @else
            <!-- Lista de Resultados con Categoría Destacada -->
            <div class="space-y-4">
                @foreach($resultados as $item)
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-all flex flex-col md:flex-row items-start md:items-center justify-between gap-5 group">
                        
                        <!-- Miniatura y datos principales -->
                        <div class="flex items-center space-x-4 flex-1 min-w-0">
                            <div class="w-16 h-16 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                @if(!empty($item['imagen_url']))
                                    <img src="{{ $item['imagen_url'] }}" alt="{{ $item['titulo'] }}" class="w-full h-full object-cover">
                                @else
                                    <span class="text-2xl">{{ $item['icono'] }}</span>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-lg text-xs font-black bg-purple-100 text-purple-900 border border-purple-300">
                                        <span>{{ $item['icono'] }}</span>
                                        <span>{{ $item['tipo'] }}</span>
                                    </span>

                                    <!-- CATEGORÍA DESTACADA CON BADGE VIBRANTE -->
                                    <span class="inline-flex items-center space-x-1 px-3 py-1 rounded-xl text-xs font-black bg-amber-400 text-slate-950 shadow-xs border border-amber-500">
                                        <svg class="w-3.5 h-3.5 text-slate-900" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                        </svg>
                                        <span>CATEGORÍA: <span class="underline">{{ $item['categoria'] }}</span></span>
                                    </span>

                                    @if(!empty($item['fecha']))
                                        <span class="text-[10px] text-slate-400 font-semibold">
                                            Captura: {{ $item['fecha'] }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-base font-extrabold text-slate-900 truncate">
                                    {{ $item['titulo'] }}
                                </h3>

                                <p class="text-xs text-slate-600 mt-0.5 truncate">
                                    {{ $item['subtitulo'] }}
                                </p>

                                <div class="flex flex-wrap items-center gap-3 mt-2 text-xs font-mono">
                                    <span class="text-slate-500">
                                        Clave Alterna: <strong class="text-slate-900 font-extrabold">{{ $item['clave_alterna'] ?: 'N/A' }}</strong>
                                    </span>
                                    @if(!empty($item['clave_sicar']))
                                        <span class="text-slate-400">|</span>
                                        <span class="text-slate-500">
                                            Clave SICAR: <strong class="text-indigo-800 font-bold">{{ $item['clave_sicar'] }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Precio, Stock y Botón Directo para Ir a la Categoría -->
                        <div class="flex flex-row md:flex-col items-center md:items-end justify-between w-full md:w-auto shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100 gap-3">
                            <div class="text-left md:text-right">
                                <span class="text-xs font-semibold text-slate-400 block">Precio: <strong class="text-emerald-700 font-extrabold text-base font-mono">${{ number_format($item['precio'], 2) }}</strong></span>
                                <span class="text-xs font-semibold text-slate-500 block">Stock: <strong class="text-slate-900 font-bold">{{ number_format($item['cantidad']) }} un.</strong></span>
                            </div>

                            <a href="{{ $item['url_destino'] }}" 
                               class="inline-flex items-center space-x-1.5 px-4 py-2.5 bg-slate-950 hover:bg-black text-amber-300 hover:text-amber-200 font-extrabold text-xs rounded-xl shadow transition-all whitespace-nowrap cursor-pointer active:scale-95 group-hover:bg-purple-950">
                                <span>📂 Ir a Categoría {{ $item['categoria'] }}</span>
                                <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
@endsection
