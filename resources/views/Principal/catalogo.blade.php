@extends('layouts.app')

@section('titulo', 'Catálogo de Muebles de Diseño | Sector Mueble')

@section('contenido')
    <!-- Catalog Header -->
    <div class="bg-zinc-100/80 border-b border-zinc-200 py-6 sm:py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <h1 class="serif-title text-2xl sm:text-4xl font-bold text-zinc-950">Catálogo de Muebles</h1>
                <p class="mt-1 text-zinc-500 text-xs sm:text-sm">Explora nuestra colección cuidadosamente seleccionada para cada rincón de tu casa.</p>
            </div>
            
            <div class="flex items-center space-x-3 w-full sm:w-auto justify-between">
                <!-- Botón Toggle de Filtros en Móvil -->
                <button type="button" onclick="toggleMobileFilters()" class="lg:hidden flex items-center justify-center space-x-2 bg-zinc-900 hover:bg-amber-800 text-white font-bold text-xs uppercase tracking-wider px-4 py-3 rounded-xl shadow w-full">
                    <svg class="h-4 w-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                    </svg>
                    <span>Filtrar y Ordenar Muebles</span>
                </button>

                <!-- Contador de resultados en header -->
                <div id="resultado-contador" class="text-xs sm:text-sm text-zinc-500 font-medium shrink-0 hidden sm:block">
                    <span id="num-resultados" class="font-bold text-zinc-900">{{ $productos->total() }}</span> muebles encontrados
                </div>
            </div>
        </div>
    </div>

    <!-- Main Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 sm:gap-8 items-start">

            <!-- ====== SIDEBAR FILTROS ====== -->
            <aside id="sidebar-filtros-container" class="lg:col-span-1 lg:sticky lg:top-24 hidden lg:block transition-all">
                <div class="bg-white rounded-2xl border border-zinc-200/80 shadow-xs overflow-hidden">

                    <!-- Cabecera Minimalista -->
                    <div class="px-4 py-3 border-b border-zinc-100 flex items-center justify-between">
                        <span class="text-xs font-semibold tracking-wider uppercase text-zinc-900">Filtros</span>
                        <div class="flex items-center gap-2">
                            <!-- Indicador de carga -->
                            <div id="filtro-spinner" class="hidden">
                                <svg class="animate-spin h-3.5 w-3.5 text-zinc-600" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                            </div>
                            <!-- Botón limpiar -->
                            <button type="button" id="btn-limpiar" onclick="limpiarFiltros()"
                                class="hidden text-[11px] font-medium text-zinc-400 hover:text-zinc-950 transition-colors">
                                Limpiar todo
                            </button>
                        </div>
                    </div>

                    <!-- Chips de filtros activos (dinámicos) -->
                    <div id="chips-activos" class="hidden px-4 py-2 bg-zinc-50/60 border-b border-zinc-100 flex flex-wrap gap-1.5">
                        <!-- se rellena con JS -->
                    </div>

                    <form id="form-filtros" action="{{ route('catalogo') }}" method="GET" class="divide-y divide-zinc-100" onsubmit="return false;">

                        <!-- Inputs Ocultos de Estado de Categoría y Subcategoría -->
                        <input type="hidden" name="categoria" id="input-filtro-categoria" value="{{ $categoriaSeleccionada ?? 'todas' }}">
                        <input type="hidden" name="subcategoria" id="input-filtro-subcategoria" value="{{ $subcategoriaSeleccionada ?? '' }}">

                        <!-- Buscador -->
                        <div class="px-4 py-2.5">
                            <label for="buscar" class="sr-only">Buscar</label>
                            <div class="relative">
                                <input
                                    type="text"
                                    name="buscar"
                                    id="buscar"
                                    value="{{ request('buscar') }}"
                                    placeholder="Buscar mueble..."
                                    autocomplete="off"
                                    class="filtro-input w-full bg-zinc-50/70 border border-zinc-200 rounded-lg text-xs pl-7 pr-6 py-1.5 text-zinc-800 placeholder-zinc-400 focus:outline-none focus:bg-white focus:border-zinc-900 transition-colors"
                                >
                                <svg class="absolute left-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-zinc-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <button type="button" id="clear-buscar" onclick="clearInput('buscar')"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 text-zinc-300 hover:text-zinc-600 hidden">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Categorías y Subcategorías -->
                        <div class="px-4 py-3">
                            <span class="text-[10px] font-semibold tracking-widest uppercase text-zinc-400 block mb-2">Categorías</span>

                            @php
                                $catActiva = $categoriaSeleccionada ?? 'todas';
                                $subActiva = $subcategoriaSeleccionada ?? '';
                                $isTodas = ($catActiva === 'todas' || empty($catActiva));
                            @endphp

                            <div class="space-y-0.5" id="lista-categorias-container">

                                <!-- Opción: TODAS LAS PIEZAS -->
                                <button type="button" 
                                        onclick="seleccionarCategoria('todas', '')"
                                        id="btn-cat-todas"
                                        class="btn-categoria-item w-full flex items-center justify-between py-1 text-xs transition-colors text-left {{ $isTodas ? 'font-semibold text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}">
                                    <span>Todas las colecciones</span>
                                    <span class="text-[10px] text-zinc-400 tabular-nums">
                                        {{ $totalTodos ?? $productos->total() }}
                                    </span>
                                </button>

                                <!-- Categorías Estructuradas -->
                                @php
                                    $categoriasMenu = $menuEstructura ?? \App\Services\CatalogoMenuService::obtenerMenu();
                                @endphp

                                @foreach(['salas', 'recamaras', 'comedor', 'ultimas_piezas'] as $menuKey)
                                    @php
                                        $catData = $categoriasMenu[$menuKey] ?? null;
                                        if (!$catData || empty($catData['visible'])) continue;
                                        
                                        $esCatActiva = (!$isTodas && mb_strtolower(trim($catActiva)) === mb_strtolower(trim($catData['categoria'])));
                                        $tieneSubcategorias = !empty($catData['subcategorias']) && count($catData['subcategorias']) > 0;
                                        $accordionOpen = $esCatActiva;
                                    @endphp

                                    <div class="cat-group-wrapper">
                                        <div class="flex items-center justify-between py-1 text-xs">
                                            <button type="button" 
                                                    onclick="seleccionarCategoria('{{ $catData['categoria'] }}', '')"
                                                    data-cat-name="{{ $catData['categoria'] }}"
                                                    class="cat-main-btn flex-1 flex items-center justify-between text-left transition-colors {{ $esCatActiva && empty($subActiva) ? 'font-semibold text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}">
                                                <span>{{ $catData['nombre_plural'] }}</span>
                                                <span class="text-[10px] text-zinc-400 tabular-nums mr-1">
                                                    {{ $catData['total'] }}
                                                </span>
                                            </button>

                                            @if($tieneSubcategorias)
                                            <button type="button" 
                                                    onclick="toggleCategoriaAccordion('{{ $menuKey }}')" 
                                                    class="p-0.5 text-zinc-400 hover:text-zinc-900 transition-colors"
                                                    aria-label="Ver subcategorías de {{ $catData['nombre_plural'] }}">
                                                <svg id="chevron-{{ $menuKey }}" class="w-3 h-3 transform transition-transform duration-150 {{ $accordionOpen ? 'rotate-180 text-zinc-900' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>
                                            @endif
                                        </div>

                                        @if($tieneSubcategorias)
                                        <div id="subcat-panel-{{ $menuKey }}" class="{{ $accordionOpen ? '' : 'hidden' }} pl-2.5 pb-1 space-y-0.5 border-l border-zinc-200 ml-1 my-0.5">
                                            <button type="button" 
                                                    onclick="seleccionarCategoria('{{ $catData['categoria'] }}', '')"
                                                    data-parent-cat="{{ $catData['categoria'] }}"
                                                    data-sub-slug=""
                                                    class="subcat-btn w-full flex items-center justify-between py-0.5 text-[11px] transition-colors {{ $esCatActiva && empty($subActiva) ? 'font-semibold text-zinc-950' : 'text-zinc-500 hover:text-zinc-900' }}">
                                                <span>Ver todo</span>
                                                <span class="text-[9px] text-zinc-400">{{ $catData['total'] }}</span>
                                            </button>

                                            @foreach($catData['subcategorias'] as $sub)
                                                @php
                                                    $esSubActiva = ($esCatActiva && $subActiva === mb_strtolower(trim($sub['slug'])));
                                                @endphp
                                                <button type="button" 
                                                        onclick="seleccionarCategoria('{{ $catData['categoria'] }}', '{{ $sub['slug'] }}')"
                                                        data-parent-cat="{{ $catData['categoria'] }}"
                                                        data-sub-slug="{{ $sub['slug'] }}"
                                                        class="subcat-btn w-full flex items-center justify-between py-0.5 text-[11px] transition-colors {{ $esSubActiva ? 'font-semibold text-zinc-950' : 'text-zinc-500 hover:text-zinc-900' }}">
                                                    <span>{{ $sub['nombre'] }}</span>
                                                    <span class="text-[9px] text-zinc-400">{{ $sub['total'] }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                        @endif
                                    </div>
                                @endforeach

                                <!-- Otras categorías dinámicas si existieran -->
                                @if(!empty($categoriasMenu['otras']) && count($categoriasMenu['otras']) > 0)
                                    @foreach($categoriasMenu['otras'] as $otra)
                                        @php
                                            $esOtraActiva = (!$isTodas && mb_strtolower(trim($catActiva)) === mb_strtolower(trim($otra['categoria'])));
                                        @endphp
                                        <button type="button" 
                                                onclick="seleccionarCategoria('{{ $otra['categoria'] }}', '')"
                                                class="w-full flex items-center justify-between py-1 text-xs transition-colors text-left {{ $esOtraActiva ? 'font-semibold text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}">
                                            <span>{{ $otra['nombre'] }}</span>
                                            <span class="text-[10px] text-zinc-400 tabular-nums">
                                                {{ $otra['total'] }}
                                            </span>
                                        </button>
                                    @endforeach
                                @endif

                            </div>
                        </div>

                        <!-- Ordenar -->
                        <div class="px-4 py-3">
                            <span class="text-[10px] font-semibold tracking-widest uppercase text-zinc-400 block mb-1.5">Ordenar por</span>
                            <div class="relative">
                                <select name="ordenar" id="ordenar" class="filtro-input w-full bg-zinc-50/70 border border-zinc-200 rounded-lg text-xs px-2.5 py-1.5 text-zinc-800 focus:outline-none focus:bg-white focus:border-zinc-900 cursor-pointer transition-colors appearance-none pr-7">
                                    <option value="novedad" {{ request('ordenar', 'novedad') === 'novedad' ? 'selected' : '' }}>Novedades primero</option>
                                    <option value="precio_asc" {{ request('ordenar') === 'precio_asc' ? 'selected' : '' }}>Precio: Menor a Mayor</option>
                                    <option value="precio_desc" {{ request('ordenar') === 'precio_desc' ? 'selected' : '' }}>Precio: Mayor a Menor</option>
                                    <option value="calificacion_desc" {{ request('ordenar') === 'calificacion_desc' ? 'selected' : '' }}>Mejor valorados</option>
                                </select>
                                <svg class="absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-zinc-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </div>

                        <!-- Sólo en oferta -->
                        <div class="px-4 py-3">
                            <label class="flex items-center justify-between cursor-pointer group">
                                <span class="text-xs text-zinc-700 group-hover:text-zinc-950 transition-colors">
                                    Solo en descuento
                                </span>
                                <div class="relative inline-flex items-center">
                                    <input type="checkbox" name="oferta" id="oferta" value="1" class="filtro-input sr-only peer"
                                        {{ request('oferta') ? 'checked' : '' }}>
                                    <div class="w-7 h-4 bg-zinc-200 peer-checked:bg-zinc-900 rounded-full transition-colors duration-200"></div>
                                    <div class="absolute left-0.5 top-0.5 w-3 h-3 bg-white rounded-full transition-transform duration-200 peer-checked:translate-x-3 shadow-xs"></div>
                                </div>
                            </label>
                        </div>

                    </form>
                </div>
            </aside>

            <!-- ====== GRID DE PRODUCTOS ====== -->
            <div class="lg:col-span-3">
                <!-- Barra superior de resultados -->
                <div class="flex items-center justify-between mb-6">
                    <p id="texto-resultados" class="text-sm text-zinc-500">
                        Mostrando <span id="span-total" class="font-semibold text-zinc-800">{{ $productos->total() }}</span> resultado(s)
                    </p>
                    <div id="loading-badge" class="hidden items-center space-x-2 text-xs text-amber-800 font-semibold bg-amber-50 border border-amber-200 rounded-full px-3 py-1">
                        <svg class="animate-spin h-3 w-3" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>Actualizando...</span>
                    </div>
                </div>

                <!-- Contenedor de resultados -->
                <div id="productos-wrapper" class="transition-opacity duration-200">
                    @include('Principal.partials.productos-grid', ['productos' => $productos])
                </div>
            </div>

        </div>
    </div>

    {{-- ===== JAVASCRIPT DE FILTRADO EN TIEMPO REAL ===== --}}
    <script>
    (function () {
        const form       = document.getElementById('form-filtros');
        const wrapper    = document.getElementById('productos-wrapper');
        const spinner    = document.getElementById('filtro-spinner');
        const badge      = document.getElementById('loading-badge');
        const spanTotal  = document.getElementById('span-total');
        const numRes     = document.getElementById('num-resultados');
        const chipsBox   = document.getElementById('chips-activos');
        const btnLimpiar = document.getElementById('btn-limpiar');
        const clearBuscar= document.getElementById('clear-buscar');
        const inputBuscar= document.getElementById('buscar');
        const baseUrl    = '{{ route("catalogo") }}';
        let debounceTimer;

        // ─── Mostrar/ocultar X en buscador ───────────────────────────────────
        inputBuscar.addEventListener('input', () => {
            clearBuscar.classList.toggle('hidden', inputBuscar.value === '');
        });
        if (inputBuscar.value) clearBuscar.classList.remove('hidden');

        // ─── Limpiar campo individual ─────────────────────────────────────────
        window.clearInput = function(name) {
            const el = document.querySelector(`[name="${name}"]`);
            if (el) { el.value = ''; }
            clearBuscar.classList.add('hidden');
            triggerFetch();
        };

        // ─── Escuchar cambios en todos los inputs ─────────────────────────────
        document.querySelectorAll('.filtro-input').forEach(el => {
            const eventName = (el.type === 'text' || el.type === 'number') ? 'input' : 'change';
            el.addEventListener(eventName, () => {
                clearTimeout(debounceTimer);
                const delay = (el.type === 'text') ? 450 : 0;
                debounceTimer = setTimeout(triggerFetch, delay);
            });
        });

        // ─── Fetch principal ──────────────────────────────────────────────────
        function triggerFetch() {
            const params = new URLSearchParams(new FormData(form));
            // Limpiar valores vacíos
            for (const [k, v] of [...params.entries()]) {
                if (!v || v === 'todas') params.delete(k);
            }

            // Actualizar URL sin recargar
            const newUrl = params.toString() ? `${baseUrl}?${params}` : baseUrl;
            history.replaceState(null, '', newUrl);

            // UI: loading
            wrapper.style.opacity = '0.35';
            wrapper.style.pointerEvents = 'none';
            spinner.classList.remove('hidden');
            badge.classList.remove('hidden');
            badge.classList.add('flex');

            fetch(`${baseUrl}?${params}&_ajax=1`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text())
            .then(html => {
                const parser  = new DOMParser();
                const doc     = parser.parseFromString(html, 'text/html');
                const newGrid = doc.getElementById('productos-wrapper');
                const newTotal= doc.getElementById('span-total');

                if (newGrid) {
                    wrapper.innerHTML = newGrid.innerHTML;
                    wrapper.style.opacity = '1';
                    wrapper.style.pointerEvents = '';
                }
                if (newTotal) {
                    const t = newTotal.textContent;
                    spanTotal.textContent = t;
                    numRes.textContent    = t;
                }

                spinner.classList.add('hidden');
                badge.classList.add('hidden');
                badge.classList.remove('flex');

                actualizarChips();
                actualizarOrdenLabels();
                actualizarCategoriaLabels();
            })
            .catch(() => {
                wrapper.style.opacity = '1';
                wrapper.style.pointerEvents = '';
                spinner.classList.add('hidden');
                badge.classList.add('hidden');
                badge.classList.remove('flex');
            });
        }

        // ─── Interceptar clics en paginación para mantener los filtros AJAX ────────
        document.addEventListener('click', function(e) {
            const pageLink = e.target.closest('#productos-wrapper nav a, #productos-wrapper .pagination a');
            if (pageLink && pageLink.href) {
                e.preventDefault();
                const url = new URL(pageLink.href);
                const page = url.searchParams.get('page');
                
                const params = new URLSearchParams(new FormData(form));
                for (const [k, v] of [...params.entries()]) {
                    if (!v || v === 'todas') params.delete(k);
                }
                if (page) params.set('page', page);

                // Forzar la URL completa con la página
                triggerFetchFromParams(params);
            }
        });

        function triggerFetchFromParams(params) {
            const newUrl = params.toString() ? `${baseUrl}?${params}` : baseUrl;
            history.replaceState(null, '', newUrl);

            wrapper.style.opacity = '0.35';
            wrapper.style.pointerEvents = 'none';
            spinner.classList.remove('hidden');
            badge.classList.remove('hidden');
            badge.classList.add('flex');

            fetch(`${baseUrl}?${params}&_ajax=1`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text())
            .then(html => {
                const parser  = new DOMParser();
                const doc     = parser.parseFromString(html, 'text/html');
                const newGrid = doc.getElementById('productos-wrapper');
                const newTotal= doc.getElementById('span-total');

                if (newGrid) {
                    wrapper.innerHTML = newGrid.innerHTML;
                    wrapper.style.opacity = '1';
                    wrapper.style.pointerEvents = '';
                }
                if (newTotal) {
                    const t = newTotal.textContent;
                    spanTotal.textContent = t;
                    numRes.textContent    = t;
                }

                spinner.classList.add('hidden');
                badge.classList.add('hidden');
                badge.classList.remove('flex');

                actualizarChips();
                actualizarCategoriaLabels();

                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        // ─── Control de Acordeones de Subcategorías ───────────────────────────
        window.toggleCategoriaAccordion = function(menuKey) {
            const panel = document.getElementById(`subcat-panel-${menuKey}`);
            const chevron = document.getElementById(`chevron-${menuKey}`);
            if (panel) {
                panel.classList.toggle('hidden');
                if (chevron) {
                    chevron.classList.toggle('rotate-180');
                    chevron.classList.toggle('text-zinc-900');
                }
            }
        };

        // ─── Selección de Categoría y Subcategoría ────────────────────────────
        window.seleccionarCategoria = function(cat, sub = '') {
            const inputCat = document.getElementById('input-filtro-categoria');
            const inputSub = document.getElementById('input-filtro-subcategoria');

            inputCat.value = cat;
            inputSub.value = sub;

            // Abrir el acordeón si se seleccionó una categoría que tiene panel
            const keyMap = {
                'salas': 'salas',
                'dormitorio': 'recamaras',
                'comedor': 'comedor',
                'últimas piezas': 'ultimas_piezas',
                'ultimas piezas': 'ultimas_piezas'
            };
            const catNorm = (cat || '').toLowerCase().trim();
            const targetKey = keyMap[catNorm];
            if (targetKey) {
                const panel = document.getElementById(`subcat-panel-${targetKey}`);
                const chevron = document.getElementById(`chevron-${targetKey}`);
                if (panel && panel.classList.contains('hidden')) {
                    panel.classList.remove('hidden');
                    if (chevron) {
                        chevron.classList.add('rotate-180', 'text-zinc-900');
                    }
                }
            }

            actualizarCategoriaLabels();
            triggerFetch();
        };

        // ─── Chips dinámicos ──────────────────────────────────────────────────
        function actualizarChips() {
            const buscar   = document.querySelector('[name="buscar"]').value;
            const cat      = document.getElementById('input-filtro-categoria')?.value;
            const sub      = document.getElementById('input-filtro-subcategoria')?.value;
            const oferta   = document.getElementById('oferta').checked;
            let html = '';

            if (buscar) html += chip(`"${buscar.substring(0,14)}"`, "clearInput('buscar')");
            if (cat && cat !== 'todas') {
                html += chip(cat, "resetCategoria()");
            }
            if (sub) {
                const subLabels = {
                    'sillas': 'Sillas y Bancos',
                    'mesas': 'Mesas',
                    'sofas': 'Sofás y modulares',
                    'sillones': 'Sillones',
                    'camas': 'Camas y cabeceras',
                    'buros': 'Burós',
                    'divanes': 'Divanes'
                };
                const subTxt = subLabels[sub] || sub;
                html += chip(subTxt, "clearSubcategoria()");
            }
            if (oferta) html += chip('En oferta', "clearOferta()");

            if (html) {
                chipsBox.innerHTML = html;
                chipsBox.classList.remove('hidden');
                btnLimpiar.classList.remove('hidden');
            } else {
                chipsBox.innerHTML = '';
                chipsBox.classList.add('hidden');
                btnLimpiar.classList.add('hidden');
            }
        }

        function chip(text, fn) {
            return `<button type="button" onclick="${fn}" class="group inline-flex items-center gap-1.5 bg-zinc-100 hover:bg-zinc-200 text-zinc-700 hover:text-zinc-950 text-[11px] font-medium rounded-full px-2.5 py-0.5 transition-colors">
                        <span>${text}</span>
                        <svg class="h-3 w-3 text-zinc-400 group-hover:text-zinc-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>`;
        }

        window.limpiarFiltros = function() {
            document.querySelector('[name="buscar"]').value = '';
            document.getElementById('input-filtro-categoria').value = 'todas';
            document.getElementById('input-filtro-subcategoria').value = '';
            const ordenarEl = document.getElementById('ordenar');
            if (ordenarEl) ordenarEl.value = 'novedad';
            document.getElementById('oferta').checked = false;
            clearBuscar.classList.add('hidden');
            actualizarCategoriaLabels();
            triggerFetch();
        };

        window.resetCategoria = function() {
            document.getElementById('input-filtro-categoria').value = 'todas';
            document.getElementById('input-filtro-subcategoria').value = '';
            actualizarCategoriaLabels();
            triggerFetch();
        };

        window.clearSubcategoria = function() {
            document.getElementById('input-filtro-subcategoria').value = '';
            actualizarCategoriaLabels();
            triggerFetch();
        };

        window.clearOferta = function() {
            document.getElementById('oferta').checked = false;
            triggerFetch();
        };

        // ─── Resaltar estado visual de categorías y subcategorías ────────────
        function actualizarCategoriaLabels() {
            const cat = (document.getElementById('input-filtro-categoria')?.value || 'todas').toLowerCase().trim();
            const sub = (document.getElementById('input-filtro-subcategoria')?.value || '').toLowerCase().trim();
            const isTodas = (cat === 'todas' || !cat);

            // Botón Todas
            const btnTodas = document.getElementById('btn-cat-todas');
            if (btnTodas) {
                btnTodas.className = 'btn-categoria-item w-full flex items-center justify-between py-1 text-xs transition-colors text-left ' + 
                    (isTodas ? 'font-semibold text-zinc-950' : 'text-zinc-600 hover:text-zinc-950');
            }

            // Actualizar botones principales de categorías
            document.querySelectorAll('.cat-main-btn').forEach(btn => {
                const btnCat = (btn.dataset.catName || '').toLowerCase().trim();
                const active = (!isTodas && cat === btnCat);
                btn.className = 'cat-main-btn flex-1 flex items-center justify-between text-left transition-colors ' + 
                    (active && !sub ? 'font-semibold text-zinc-950' : 'text-zinc-600 hover:text-zinc-950');
            });

            // Actualizar subcategorías
            document.querySelectorAll('.subcat-btn').forEach(btn => {
                const parentCat = (btn.dataset.parentCat || '').toLowerCase().trim();
                const btnSub = (btn.dataset.subSlug || '').toLowerCase().trim();
                const catMatch = (!isTodas && cat === parentCat);
                const subMatch = (catMatch && ((!sub && !btnSub) || (sub && sub === btnSub)));
                btn.className = 'subcat-btn w-full flex items-center justify-between py-0.5 text-[11px] transition-colors ' + 
                    (subMatch ? 'font-semibold text-zinc-950' : 'text-zinc-500 hover:text-zinc-900');
            });
        }

        window.toggleMobileFilters = function() {
            const aside = document.getElementById('sidebar-filtros-container');
            if (aside) {
                aside.classList.toggle('hidden');
                if (!aside.classList.contains('hidden')) {
                    aside.scrollIntoView({ behavior: 'smooth' });
                }
            }
        };

        // Inicializar chips al cargar si vienen filtros de URL
        actualizarChips();
        actualizarCategoriaLabels();
    })();
    </script>
@endsection
