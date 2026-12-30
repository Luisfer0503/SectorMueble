@extends('layouts.app')

@section('titulo', 'Sector Mueble | Muebles de Diseño para tu Hogar')

@section('contenido')

    <!-- ── 1. HERO BANNER PRINCIPAL EN CARRUSEL DESLIZANTE (BUEN FIN / NOVIEMBRE) ── -->
    @php
        $bannerSlides = [
            [
                'imagen' => asset('milan30.webp'),
                'alt' => 'Hasta 30% de descuento en productos seleccionados y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('aura20.webp'),
                'alt' => 'Hasta 30% de descuento en productos seleccionados y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('bombay30.webp'),
                'alt' => 'Hasta 30% de descuento en productos seleccionados y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('concherto20.webp'),
                'alt' => 'Hasta 30% de descuento en todos los productos y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('bimba30.webp'),
                'alt' => 'Hasta 30% de descuento en productos seleccionados y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('milan20.webp'),
                'alt' => 'Hasta 30% de descuento en todos los productos y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('zenit30.webp'),
                'alt' => 'Hasta 30% de descuento en productos seleccionados y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('bimba20.webp'),
                'alt' => 'Hasta 30% de descuento en todos los productos y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('aura30.webp'),
                'alt' => 'Hasta 30% de descuento en productos seleccionados y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('bombay20.webp'),
                'alt' => 'Hasta 30% de descuento en todos los productos y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('concherto30.webp'),
                'alt' => 'Hasta 30% de descuento en productos seleccionados y 12 MSI',
                'link' => route('catalogo'),
            ],
            [
                'imagen' => asset('zenit20.webp'),
                'alt' => 'Hasta 30% de descuento en todos los productos y 12 MSI',
                'link' => route('catalogo'),
            ],
        ];
    @endphp

    <style>
        /* Carrusel con paneo panorámico completo de derecha a izquierda en móviles (Buen Fin) */
        @media (max-width: 639px) {
            #hero-slider {
                height: 260px !important;
                min-height: 260px !important;
            }
            .hero-banner-img {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                object-position: 100% center;
                will-change: object-position;
            }
            /* La imagen se va moviendo poco a poco empezando de derecha a izquierda */
            .hero-slide-item.active-pan .hero-banner-img {
                animation: panPromoMobile 7.2s ease-in-out forwards;
            }
            @keyframes panPromoMobile {
                0%, 15% {
                    object-position: 100% center; /* Inicia mostrando ofertas y promociones a la derecha */
                }
                85%, 100% {
                    object-position: 0% center; /* Se desplaza gradualmente hacia la izquierda mostrando los muebles completos */
                }
            }
        }
        @media (min-width: 640px) {
            #hero-slider {
                aspect-ratio: 1920 / 680 !important;
                height: auto !important;
                max-height: 680px !important;
            }
            .hero-banner-img {
                object-position: center center !important;
            }
        }
    </style>

    <div id="hero-slider" 
         tabindex="0"
         class="relative w-full overflow-hidden bg-[#FAF8F5] select-none border-b border-[#88674B]/20 group focus:outline-none touch-pan-y shadow-xs">
        
        <!-- Pista Deslizante (Slide Track - Desplazamiento Continuo de Derecha a Izquierda) -->
        <div id="hero-slider-track" 
             class="flex w-full h-full will-change-transform"
             style="transform: translateX(-100%);">
            
            <!-- Clone del último slide (para loop infinito de derecha a izquierda) -->
            <div class="hero-slide-item w-full h-full shrink-0 flex-none" aria-hidden="true">
                <a href="{{ $bannerSlides[count($bannerSlides)-1]['link'] }}" class="block w-full h-full" tabindex="-1">
                    <img src="{{ $bannerSlides[count($bannerSlides)-1]['imagen'] }}" 
                         alt="" 
                         class="hero-banner-img w-full h-full object-cover pointer-events-none select-none"
                         loading="lazy"
                         decoding="async">
                </a>
            </div>

            <!-- Slides Principales -->
            @foreach($bannerSlides as $index => $slide)
                <div class="hero-slide-item w-full h-full shrink-0 flex-none" data-index="{{ $index }}">
                    <a href="{{ $slide['link'] }}" class="block w-full h-full" title="{{ $slide['alt'] }}">
                        <img src="{{ $slide['imagen'] }}" 
                             alt="{{ $slide['alt'] }}" 
                             class="hero-banner-img w-full h-full object-cover pointer-events-none select-none"
                             decoding="async"
                             {{ $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' }}>
                    </a>
                </div>
            @endforeach

            <!-- Clone del primer slide (para loop infinito de derecha a izquierda) -->
            <div class="hero-slide-item w-full h-full shrink-0 flex-none" aria-hidden="true">
                <a href="{{ $bannerSlides[0]['link'] }}" class="block w-full h-full" tabindex="-1">
                    <img src="{{ $bannerSlides[0]['imagen'] }}" 
                         alt="" 
                         class="hero-banner-img w-full h-full object-cover pointer-events-none select-none"
                         loading="lazy"
                         decoding="async">
                </a>
            </div>
        </div>

        <!-- Botón Anterior (Desktop y Tablet) -->
        <button id="slider-prev-btn" 
                type="button" 
                aria-label="Diapositiva anterior"
                class="hidden sm:flex absolute left-3 sm:left-6 top-1/2 -translate-y-1/2 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-black/35 hover:bg-black/70 text-white backdrop-blur-md border border-white/20 items-center justify-center transition-all duration-300 shadow-xl opacity-0 group-hover:opacity-100 focus:opacity-100 transform hover:scale-110 active:scale-95 cursor-pointer">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
            </svg>
        </button>

        <!-- Botón Siguiente (Desktop y Tablet) -->
        <button id="slider-next-btn" 
                type="button" 
                aria-label="Diapositiva siguiente"
                class="hidden sm:flex absolute right-3 sm:right-6 top-1/2 -translate-y-1/2 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-black/35 hover:bg-black/70 text-white backdrop-blur-md border border-white/20 items-center justify-center transition-all duration-300 shadow-xl opacity-0 group-hover:opacity-100 focus:opacity-100 transform hover:scale-110 active:scale-95 cursor-pointer">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
            </svg>
        </button>

        <!-- Indicadores / Dots (Diseño estilizado y compacto en celular) -->
        <div class="absolute bottom-2 sm:bottom-5 left-1/2 -translate-x-1/2 z-20 flex items-center space-x-1.5 sm:space-x-2 bg-black/40 backdrop-blur-md px-2.5 sm:px-4 py-1 sm:py-1.5 rounded-full border border-white/20 shadow-lg">
            @foreach($bannerSlides as $index => $slide)
                <button type="button" 
                        class="slider-dot transition-all duration-300 rounded-full h-1.5 sm:h-2.5 {{ $index === 0 ? 'w-6 sm:w-8 bg-[#FAF3E0]' : 'w-1.5 sm:w-2.5 bg-white/50 hover:bg-white' }} shadow cursor-pointer" 
                        data-slide="{{ $index }}" 
                        aria-label="Ir a diapositiva {{ $index + 1 }}">
                </button>
            @endforeach
        </div>

    </div>


    <!-- ── 2. BARRA DE BENEFICIOS Y GARANTÍAS ── -->
    <div class="bg-[#FAF8F5] py-2.5 sm:py-12 border-b border-[#88674B]/20 relative z-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-6">
                
                <!-- Envío Gratuito -->
                <div class="hover-lift bg-[#FAF8F5] p-3.5 sm:p-6 rounded-2xl border border-zinc-300/80 shadow-xs flex items-start space-x-3 sm:space-x-4 group hover:border-[#4A4746] transition-all duration-300">
                    <div class="p-2.5 sm:p-3.5 bg-[#4A4746] text-white rounded-2xl group-hover:bg-[#383534] transition-colors duration-300 shadow-md flex-shrink-0">
                        <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xs sm:text-sm font-bold text-zinc-950">Envío Gratuito Premium</h3>
                        <p class="mt-0.5 sm:mt-1 text-[11px] sm:text-xs text-zinc-600 leading-relaxed">Aplica en compras desde $10,000 MXN dentro de la zona de cobertura(Puebla Capital, San Andrés Cholula y San Pedro Cholula).</p>
                    </div>
                </div>

                <!-- Pago Seguro (Oculto en celular, visible en desktop/tablet) -->
                <div class="hidden sm:flex hover-lift bg-[#FAF8F5] p-5 sm:p-6 rounded-2xl border border-zinc-300/80 shadow-xs items-start space-x-4 group hover:border-[#4A4746] transition-all duration-300">
                    <div class="p-3.5 bg-[#4A4746] text-white rounded-2xl group-hover:bg-[#383534] transition-colors duration-300 shadow-md flex-shrink-0">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-zinc-950">Pago 100% Seguro</h3>
                        <p class="mt-1 text-xs text-zinc-600 leading-relaxed">Encriptación bancaria SSL y meses sin intereses en tarjetas elegibles.</p>
                    </div>
                </div>

            </div>
        </div>
    </div>


    <!-- ── 3. HERO EDITORIAL Y COLECCIÓN DE AUTOR ── -->
    <div class="relative bg-[#0B0A0A] overflow-hidden min-h-[440px] sm:min-h-[580px] lg:min-h-[640px] flex items-center justify-center border-y border-[#88674B]/20">
        
        <!-- Imagen de Fondo Llamativa de Alta Resolución -->
        <div class="absolute inset-0 z-0">
            <img src="{{ asset('inicio.webp') }}" alt="Colección de Muebles de Autor Sector Mueble" loading="lazy" decoding="async" class="w-full h-full object-cover object-center brightness-[1.02] contrast-[1.02] transition-transform duration-1000">
            <!-- Overlay Ultra Transparente para Máxima Visibilidad de la Foto -->
            <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/20 to-black/30"></div>
        </div>

        <!-- Contenido Centrado Enfrente -->
        <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-24 text-center w-full">
            
            <!-- Sub-badge Superior Centrado -->
            <div class="inline-flex items-center space-x-2 px-4 py-1.5 rounded-full bg-[#88674B]/80 border border-[#FAF3E0]/30 text-white text-[11px] sm:text-xs font-extrabold uppercase tracking-widest shadow-lg mb-6 backdrop-blur-md">
                <span>Colección Editorial 2026</span>
                <span class="w-1.5 h-1.5 rounded-full bg-[#FAF3E0] animate-pulse"></span>
            </div>

            <!-- Título Principal con Cápsula Ultra Transparente -->
            <h2 class="serif-title text-3xl sm:text-5xl lg:text-6xl font-bold tracking-tight text-white leading-tight">
                <span class="inline-block bg-black/5 backdrop-blur-xs px-6 sm:px-8 py-3.5 sm:py-4 rounded-3xl border border-white/20 shadow-md">
                    La belleza de la simplicidad <span style="color: #4c6f4f;" class="font-extrabold drop-shadow-sm">en tu hogar</span>
                </span>
            </h2>

            <!-- Subtítulo Exclusivo Centrado -->
            <p class="mt-6 text-sm sm:text-base lg:text-xl text-zinc-100/95 max-w-2xl mx-auto font-normal leading-relaxed drop-shadow-md">
                Descubre nuestra colección exclusiva de muebles minimalistas de autor. Diseños concebidos para transformar tus espacios con elegancia, calidez y confort artesanal.
            </p>

            <!-- Botones Principales -->
            <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ route('catalogo') }}" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2.5 bg-[#4c6f4f] hover:bg-[#3c583e] text-white text-xs sm:text-sm font-bold px-9 py-4 rounded-2xl shadow-2xl hover:shadow-emerald-900/50 transition-all duration-300 transform hover:-translate-y-0.5 border border-white/20">
                    <span>Explorar Catálogo</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
                <a href="#hotspots-section" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-bold px-8 py-4 rounded-2xl border border-white/30 backdrop-blur-md shadow-lg transition-all duration-300">
                    <span>Inspírate en la Sala</span>
                </a>
            </div>

        </div>

    </div>


    <!-- ── 4. CATEGORÍAS "INSPIRACIÓN POR ESTANCIAS" ── -->
    <div class="py-20 sm:py-28 bg-white border-b border-zinc-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto">
                <span class="text-xs font-extrabold uppercase tracking-widest text-[#5C4033] bg-[#F5EBE0] border border-[#D9C5B2] px-4 py-1.5 rounded-full">Espacios Inspiradores</span>
                <h2 class="serif-title text-3xl sm:text-5xl font-bold text-zinc-950 mt-3">Inspiración por Estancias</h2>
                <p class="mt-3 text-zinc-600 text-sm sm:text-base">Amuebla cada ambiente con piezas concebidas para coordinar perfectamente entre sí.</p>
            </div>

            <div class="mt-14 grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Salas -->
                @if(!empty($navMenuCategorias['salas']['visible']))
                <a href="{{ route('catalogo', ['categoria' => 'Salas']) }}" class="group relative h-84 rounded-3xl overflow-hidden shadow-md hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-1.5">
                    <img src="{{ asset('SALAS.webp') }}" alt="Salas" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-transparent"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white flex flex-col justify-end">
                        <span class="text-[10px] font-bold text-[#FAF3E0] uppercase tracking-widest">Estancia Salas</span>
                        <h3 class="text-2xl font-bold mt-1 text-white group-hover:text-[#FAF3E0] transition-colors">Salas</h3>
                        <span class="mt-2 inline-flex items-center text-xs font-extrabold text-[#FAF3E0] group-hover:text-white group-hover:translate-x-1.5 transition-all">
                            Explorar salas &rarr;
                        </span>
                    </div>
                </a>
                @endif

                <!-- Recámaras -->
                @if(!empty($navMenuCategorias['recamaras']['visible']))
                <a href="{{ route('catalogo', ['categoria' => 'Dormitorio']) }}" class="group relative h-84 rounded-3xl overflow-hidden shadow-md hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-1.5">
                    <img src="{{ asset('recamara.webp') }}" alt="Recámaras" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-transparent"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white flex flex-col justify-end">
                        <span class="text-[10px] font-bold text-[#FAF3E0] uppercase tracking-widest">Estancia Recámaras</span>
                        <h3 class="text-2xl font-bold mt-1 text-white group-hover:text-[#FAF3E0] transition-colors">Recámaras</h3>
                        <span class="mt-2 inline-flex items-center text-xs font-extrabold text-[#FAF3E0] group-hover:text-white group-hover:translate-x-1.5 transition-all">
                            Explorar recámaras &rarr;
                        </span>
                    </div>
                </a>
                @endif

                <!-- Comedor -->
                @if(!empty($navMenuCategorias['comedor']['visible']))
                <a href="{{ route('catalogo', ['categoria' => 'Comedor']) }}" class="group relative h-84 rounded-3xl overflow-hidden shadow-md hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-1.5">
                    <img src="{{ asset('Comedor.webp') }}" alt="Comedor" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-transparent"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white flex flex-col justify-end">
                        <span class="text-[10px] font-bold text-[#FAF3E0] uppercase tracking-widest">Estancia Comedor</span>
                        <h3 class="text-2xl font-bold mt-1 text-white group-hover:text-[#FAF3E0] transition-colors">Comedor</h3>
                        <span class="mt-2 inline-flex items-center text-xs font-extrabold text-[#FAF3E0] group-hover:text-white group-hover:translate-x-1.5 transition-all">
                            Explorar comedor &rarr;
                        </span>
                    </div>
                </a>
                @endif
            </div>
        </div>
    </div>


    <!-- ── 5. SECCIÓN INTERACTIVA "SHOP THE LOOK / HOTSPOTS" (BOUTIQUE CLARA) ── -->
    <div id="hotspots-section" class="py-20 sm:py-28 bg-[#FAF8F4] text-zinc-950 border-b border-zinc-200/80 relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-widest text-[#74563C] bg-[#FAF3E0] border border-[#E6D7C3] px-3.5 py-1.5 rounded-full">Experiencia Interactiva</span>
                    <h2 class="serif-title text-3xl sm:text-5xl font-bold mt-3">Inspírate en la Estancia Real</h2>
                    <p class="mt-2 text-zinc-600 text-sm sm:text-base font-normal">Pasa el cursor o haz clic sobre los puntos flotantes <span class="text-[#88674B] font-bold">(+)</span> para explorar los muebles destacados de esta sala.</p>
                </div>
            </div>

            <!-- Contenedor Imagen con Hotspots -->
            <div class="relative w-full h-[450px] sm:h-[580px] rounded-3xl overflow-hidden shadow-2xl border border-stone-300/80">
                <img src="{{ asset('imageninicio.webp') }}" alt="Sala de Exhibición Interactiva" loading="lazy" decoding="async" class="w-full h-full object-cover">

                @php
                    $hotspotsConfig = [
                        ['id' => 39, 'top' => '42%', 'left' => '48%'],
                        ['id' => 47, 'top' => '58%', 'left' => '20%'],
                        ['id' => 22, 'top' => '72%', 'left' => '62%'],
                    ];
                @endphp

                @foreach($hotspotsConfig as $hs)
                    @php
                        $prod = isset($productosHotspots) ? $productosHotspots->get($hs['id']) : null;
                    @endphp
                    @if($prod)
                        <!-- Hotspot {{ $prod->nombre }} -->
                        <div class="absolute z-20 group hotspot-item" style="top: {{ $hs['top'] }}; left: {{ $hs['left'] }};">
                            <button type="button" onclick="event.stopPropagation(); window.toggleHotspotCard && window.toggleHotspotCard(this);" aria-label="Ver {{ $prod->nombre }}" class="w-9 h-9 rounded-full bg-[#88674B] text-white flex items-center justify-center font-bold text-lg shadow-2xl animate-pulse hover:scale-125 focus:scale-125 transition-transform border-2 border-white cursor-pointer focus:outline-none">
                                +
                            </button>
                            <!-- Popover Card Clara (Centrada en pantalla en Celular, Flotante en Desktop) -->
                            <div class="max-sm:fixed max-sm:top-1/2 max-sm:left-1/2 max-sm:-translate-x-1/2 max-sm:-translate-y-1/2 max-sm:w-[calc(100vw-2rem)] max-sm:max-w-xs max-sm:z-50 sm:absolute sm:top-auto sm:bottom-12 sm:left-1/2 sm:-translate-x-1/2 sm:translate-y-0 sm:w-64 bg-white/95 backdrop-blur-md border border-amber-900/15 p-4 rounded-2xl shadow-2xl opacity-0 pointer-events-none group-hover:opacity-100 group-hover:pointer-events-auto group-[.active]:opacity-100 group-[.active]:pointer-events-auto transition-all duration-300 transform group-hover:translate-y-0 group-[.active]:translate-y-0 translate-y-2">
                                <span class="text-[10px] font-extrabold text-[#88674B] uppercase tracking-widest">{{ $prod->categoria }}</span>
                                <h4 class="text-sm font-bold text-zinc-950 mt-1 line-clamp-1">{{ $prod->nombre }}</h4>
                                
                                @php
                                    $promoActivaObjInicio = \App\Models\Promocion::getActiva();
                                    $prodTienePromoHotspot = $prod->tienePromoMensualActiva();
                                    $prodTieneMsiHotspot = $prod->tieneMsiActivo();
                                    $maxMsiInicio = $promoActivaObjInicio?->max_meses_msi ?? 12;
                                @endphp
                                <div class="mt-1 flex flex-col font-mono">
                                    @if($prodTienePromoHotspot)
                                        @if($prod->porcentaje_descuento_contado > 0)
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-xs text-zinc-400 line-through font-sans">$ {{ number_format($prod->precio, 2, '.', ',') }}</span>
                                                <span class="text-[11px] text-rose-600 font-black font-sans">(-{{ $prod->porcentaje_descuento_contado }}%)</span>
                                            </div>
                                        @endif
                                        <span class="text-xs text-[#88674B] font-extrabold font-sans">$ {{ number_format($prod->precio_contado, 2, '.', ',') }} MXN</span>
                                        @if($prodTieneMsiHotspot)
                                            <span class="text-[10px] text-zinc-600 font-sans font-bold">o {{ $maxMsiInicio }} MSI de $ {{ number_format($prod->getMensualidadMsi($maxMsiInicio), 2, '.', ',') }}</span>
                                        @endif
                                    @else
                                        @if($prod->tieneDescuento())
                                            <span class="text-xs text-zinc-400 line-through font-sans">$ {{ number_format($prod->precio, 2, '.', ',') }}</span>
                                            <span class="text-xs text-[#88674B] font-extrabold font-sans">$ {{ number_format($prod->precio_descuento, 2, '.', ',') }} MXN</span>
                                        @else
                                            <span class="text-xs text-[#88674B] font-extrabold font-sans">$ {{ number_format($prod->precio, 2, '.', ',') }} MXN</span>
                                        @endif
                                    @endif
                                </div>

                                <a href="{{ route('productos.detalle', $prod->id) }}" class="mt-3 block text-center bg-[#88674B] hover:bg-[#74563C] text-white text-xs font-bold py-2 rounded-xl transition-colors shadow-xs">
                                    Ver Producto
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    <script>
    (function() {
        window.toggleHotspotCard = function(btn) {
            const parent = btn.closest('.hotspot-item');
            if (!parent) return;
            const isCurrentlyActive = parent.classList.contains('active');
            document.querySelectorAll('.hotspot-item').forEach(el => el.classList.remove('active'));
            if (!isCurrentlyActive) {
                parent.classList.add('active');
            }
        };

        // Al deslizar/scrollear la pantalla, ocultar automáticamente cualquier hotspot abierto
        window.addEventListener('scroll', function() {
            document.querySelectorAll('.hotspot-item').forEach(el => el.classList.remove('active'));
        }, { passive: true });

        // Al hacer clic fuera de cualquier hotspot, ocultar
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.hotspot-item')) {
                document.querySelectorAll('.hotspot-item').forEach(el => el.classList.remove('active'));
            }
        });
    })();
    </script>


    <!-- ── 6. SHOWCASE DE PRODUCTOS DESTACADOS CON PESTAÑAS ── -->
    <div id="destacados" class="py-20 sm:py-28 bg-white border-b border-zinc-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="flex flex-col md:flex-row md:items-end justify-between border-b border-zinc-200/80 pb-6 gap-6">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-widest text-[#74563C] bg-[#FAF3E0] border border-[#E6D7C3] px-3.5 py-1.5 rounded-full">Diseños Exclusivos</span>
                    <h2 class="serif-title text-3xl sm:text-4xl font-bold text-zinc-950 mt-2">Muebles Destacados</h2>
                    <p class="mt-1 text-zinc-500 text-sm">Nuestras piezas más aclamadas por arquitectos e interioristas.</p>
                </div>
                
                <!-- Pestañas de Filtrado Rápido (Categorías Principales: Salas, Recámaras, Comedor) -->
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="tab-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-[#88674B] text-white shadow-md" data-category="todos">
                        Todos
                    </button>
                    <button type="button" class="tab-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-zinc-100 hover:bg-[#FAF3E0] text-zinc-700 hover:text-[#74563C] border border-zinc-200/80" data-category="Salas">
                        Salas
                    </button>
                    <button type="button" class="tab-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-zinc-100 hover:bg-[#FAF3E0] text-zinc-700 hover:text-[#74563C] border border-zinc-200/80" data-category="Dormitorio">
                        Recámaras
                    </button>
                    <button type="button" class="tab-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-zinc-100 hover:bg-[#FAF3E0] text-zinc-700 hover:text-[#74563C] border border-zinc-200/80" data-category="Comedor">
                        Comedor
                    </button>
                    <button type="button" class="tab-btn px-4 py-2 rounded-xl text-xs font-bold transition-all bg-zinc-100 hover:bg-[#FAF3E0] text-zinc-700 hover:text-[#74563C] border border-zinc-200/80" data-category="Últimas Piezas">
                        Últimas Piezas
                    </button>
                </div>
            </div>

            <!-- Products Grid con Tarjetas Rediseñadas Estilo Minimalista Williams-Sonoma -->
            <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                @foreach($productosDestacados as $producto)
                    @php
                        $promoObjDest = \App\Models\Promocion::getActiva();
                        $esUltimaPiezaProd = (bool)($producto->isUltimaPieza() || $producto->ultima_pieza || $producto->categoria === 'Últimas Piezas');
                        $destAgotado = (bool)($producto->isAgotado() || $producto->agotado || $producto->stock <= 0);
                        $prodTienePromoDest = $producto->tienePromoMensualActiva();
                        $prodTieneMsiDest = $producto->tieneMsiActivo();
                        $maxMsiDest = $promoObjDest?->max_meses_msi ?? 12;
                        $tieneDescuento = ($prodTienePromoDest && $producto->porcentaje_descuento_contado > 0) || (!$prodTienePromoDest && $producto->tieneDescuento());
                        $precioVenta = $prodTienePromoDest ? $producto->precio_contado : ($producto->tieneDescuento() ? $producto->precio_descuento : $producto->precio);
                        $pctDescuento = $prodTienePromoDest ? $producto->porcentaje_descuento_contado : $producto->porcentaje_descuento;
                    @endphp
                    <div class="product-item group relative bg-white border border-zinc-200/80 rounded-2xl p-3.5 flex flex-col justify-between h-full hover:border-zinc-300 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1" data-cat="{{ $producto->categoria }}" data-ultima="{{ $esUltimaPiezaProd ? '1' : '0' }}">
                        
                        <!-- Contenedor de Imagen Limpio (Sin badges invasivos para visualizar el producto) -->
                        <div class="relative w-full h-72 sm:h-80 rounded-xl bg-zinc-50 overflow-hidden">
                            <a href="{{ route('productos.detalle', $producto->id) }}" class="block w-full h-full">
                                <!-- Foto 1 (Principal) -->
                                <img id="img-prod-dest-{{ $producto->id }}" src="{{ $producto->imagen_url }}" alt="{{ $producto->nombre }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                                
                                <!-- Foto 2 (Secundaria en Hover) -->
                                @if($producto->imagen_secundaria_url)
                                    <img id="sec-img-prod-dest-{{ $producto->id }}" src="{{ $producto->imagen_secundaria_url }}" alt="{{ $producto->nombre }} (Vista alternativa)" loading="lazy" class="absolute inset-0 w-full h-full object-cover opacity-0 group-hover:opacity-100 group-hover:scale-105 transition-all duration-700 ease-out">
                                @endif
                            </a>

                            <!-- Insignia sutil solo si es estrictamente necesario -->
                            @if($destAgotado)
                                <div class="absolute top-2.5 left-2.5 z-10">
                                    <span class="bg-zinc-900/85 backdrop-blur-xs text-white text-[9px] font-semibold tracking-wider uppercase px-2.5 py-1 rounded shadow-xs">
                                        Agotado
                                    </span>
                                </div>
                            @elseif($esUltimaPiezaProd)
                                <div class="absolute top-2.5 left-2.5 z-10">
                                    <span class="bg-amber-950/80 backdrop-blur-xs text-amber-100 text-[9px] font-semibold tracking-wider uppercase px-2 py-0.5 rounded shadow-xs">
                                        Última Pieza
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Información del producto (Estilo Minimalista Williams-Sonoma) -->
                        <div class="pt-3.5 flex-grow flex flex-col justify-between">
                            <div>
                                <!-- Categoría estilo Williams-Sonoma -->
                                <span class="text-[11px] font-semibold text-zinc-500 uppercase tracking-widest block mb-1">
                                    {{ $producto->categoria }}
                                </span>

                                <!-- Nombre del producto -->
                                <h3 class="text-sm sm:text-base font-normal sm:font-medium text-zinc-900 leading-snug line-clamp-2 min-h-[2.5rem]">
                                    <a href="{{ route('productos.detalle', $producto->id) }}" class="hover:text-amber-850 transition-colors">
                                        {{ $producto->nombre }}
                                    </a>
                                </h3>

                                <!-- Precios estilo Williams-Sonoma: Rojo elegante para oferta + precio tachado en gris -->
                                <div class="mt-2.5">
                                    @if($tieneDescuento)
                                        <div class="flex items-baseline flex-wrap gap-x-2">
                                            <span class="text-base sm:text-lg font-bold text-red-700 font-sans tracking-tight">
                                                $ {{ number_format($precioVenta, 2, '.', ',') }}
                                            </span>
                                            <span class="text-xs sm:text-sm text-zinc-400 line-through font-normal font-sans">
                                                $ {{ number_format($producto->precio, 2, '.', ',') }}
                                            </span>
                                            @if($pctDescuento > 0)
                                                <span class="text-xs font-semibold text-red-700 font-sans">
                                                    (-{{ $pctDescuento }}%)
                                                </span>
                                            @endif
                                        </div>
                                        @if($prodTieneMsiDest)
                                            <p class="text-[11px] text-zinc-500 mt-0.5 font-sans">
                                                o {{ $maxMsiDest }} MSI de <strong class="font-semibold text-zinc-700">$ {{ number_format($producto->getMensualidadMsi($maxMsiDest), 2, '.', ',') }}</strong>
                                            </p>
                                        @endif
                                    @else
                                        <div class="flex items-baseline">
                                            <span class="text-base sm:text-lg font-bold text-zinc-900 font-sans tracking-tight">
                                                $ {{ number_format($producto->precio, 2, '.', ',') }}
                                            </span>
                                        </div>
                                        @if($prodTieneMsiDest)
                                            <p class="text-[11px] text-zinc-500 mt-0.5 font-sans">
                                                o {{ $maxMsiDest }} MSI de <strong class="font-semibold text-zinc-700">$ {{ number_format($producto->getMensualidadMsi($maxMsiDest), 2, '.', ',') }}</strong>
                                            </p>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <!-- Botón de Acción Sutil / Añadir -->
                            <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between">
                                <a href="{{ route('productos.detalle', $producto->id) }}" class="text-xs font-semibold text-zinc-600 hover:text-amber-850 transition-colors inline-flex items-center gap-1">
                                    <span>Ver producto</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>

                                @if($destAgotado)
                                    <span class="text-xs text-zinc-400 font-medium">No disponible</span>
                                @else
                                    <form
                                        id="form-add-dest-{{ $producto->id }}"
                                        action="{{ route('carrito.agregar', $producto->id) }}"
                                        method="POST"
                                        data-nombre="{{ $producto->nombre }}"
                                        data-img="{{ $producto->imagen_url }}"
                                        onsubmit="return window.SM && window.SM.agregarCarrito(event, this)">
                                        @csrf
                                        <input type="hidden" name="subarticulo_id" value="{{ $producto->detalles ? optional($producto->detalles->where('activo', true)->first())->id : '' }}">
                                        <button type="submit" aria-label="Añadir {{ $producto->nombre }} al carrito" class="w-8 h-8 rounded-full bg-zinc-100 hover:bg-zinc-900 text-zinc-700 hover:text-white flex items-center justify-center transition-all duration-200" title="Añadir al carrito">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                    </div>
                @endforeach
            </div>

            <div class="mt-12 text-center">
                <a href="{{ route('catalogo') }}" class="inline-flex items-center space-x-2 bg-zinc-900 hover:bg-[#88674B] text-white text-xs font-bold uppercase tracking-wider px-8 py-4 rounded-2xl transition-all shadow-lg hover:shadow-xl">
                    <span>Ver Catálogo Completo (+120 Piezas)</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>

        </div>
    </div>







    <!-- ── SCRIPTS INTERACTIVOS SENIOR FRONTEND ── -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // ── 1. Hero Slider Logic (Desplazamiento Continuo Derecha -> Izquierda / Loop Infinito) ──
            const track = document.getElementById('hero-slider-track');
            const dots = document.querySelectorAll('.slider-dot');
            const prevBtn = document.getElementById('slider-prev-btn');
            const nextBtn = document.getElementById('slider-next-btn');
            const slider = document.getElementById('hero-slider');
            const realSlidesCount = dots.length || 2;

            let currentTrackIndex = 1; // Inicia en el primer slide real (después del clon)
            let isTransitioning = false;
            let slideInterval = null;

            function updateDots(realIndex) {
                dots.forEach((dot, idx) => {
                    if (idx === realIndex) {
                        dot.className = 'slider-dot transition-all duration-300 rounded-full h-1.5 sm:h-2.5 w-6 sm:w-8 bg-[#FAF3E0] shadow cursor-pointer';
                    } else {
                        dot.className = 'slider-dot transition-all duration-300 rounded-full h-1.5 sm:h-2.5 w-1.5 sm:w-2.5 bg-white/50 hover:bg-white shadow cursor-pointer';
                    }
                });
            }

            // Dispara el paneo suave de derecha a izquierda en la imagen activa en celulares
            function triggerSlidePan(trackIndex) {
                if (window.innerWidth >= 640 || !track) return;
                const slideItems = track.querySelectorAll('.hero-slide-item');
                slideItems.forEach((item, idx) => {
                    item.classList.remove('active-pan');
                    if (idx === trackIndex) {
                        void item.offsetWidth; // Forzar reflow para reiniciar la animación
                        item.classList.add('active-pan');
                    }
                });
            }

            function moveToTrackIndex(index, animate = true) {
                if (!track) return;
                currentTrackIndex = index;

                if (animate) {
                    track.style.transition = 'transform 600ms cubic-bezier(0.25, 1, 0.5, 1)';
                    isTransitioning = true;
                } else {
                    track.style.transition = 'none';
                    isTransitioning = false;
                }

                track.style.transform = `translateX(-${index * 100}%)`;

                // Activar animación de paneo gradual de derecha a izquierda en móvil
                triggerSlidePan(index);

                // Calcular índice de dot activo (0 a realSlidesCount - 1)
                let realIndex = 0;
                if (index === 0) {
                    realIndex = realSlidesCount - 1;
                } else if (index === realSlidesCount + 1) {
                    realIndex = 0;
                } else {
                    realIndex = index - 1;
                }
                updateDots(realIndex);
            }

            function nextSlide() {
                if (isTransitioning) return;
                moveToTrackIndex(currentTrackIndex + 1, true);
            }

            function prevSlide() {
                if (isTransitioning) return;
                moveToTrackIndex(currentTrackIndex - 1, true);
            }

            if (track) {
                track.addEventListener('transitionend', () => {
                    isTransitioning = false;
                    // Si llegamos al clon del final (índice 3), saltamos instantáneamente al slide real 1
                    if (currentTrackIndex === realSlidesCount + 1) {
                        moveToTrackIndex(1, false);
                    }
                    // Si retrocedemos al clon del inicio (índice 0), saltamos instantáneamente al último slide real (2)
                    else if (currentTrackIndex === 0) {
                        moveToTrackIndex(realSlidesCount, false);
                    }
                });
            }

            function getAutoplayDelay() {
                return window.innerWidth < 640 ? 7800 : 5000;
            }

            function startAutoplay() {
                if (!slideInterval && realSlidesCount > 1) {
                    slideInterval = setInterval(nextSlide, getAutoplayDelay());
                }
            }

            function stopAutoplay() {
                if (slideInterval) {
                    clearInterval(slideInterval);
                    slideInterval = null;
                }
            }

            if (nextBtn) {
                nextBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    nextSlide();
                    stopAutoplay();
                    startAutoplay();
                });
            }

            if (prevBtn) {
                prevBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    prevSlide();
                    stopAutoplay();
                    startAutoplay();
                });
            }

            dots.forEach((dot) => {
                dot.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (isTransitioning) return;
                    const realIndex = parseInt(dot.getAttribute('data-slide'));
                    moveToTrackIndex(realIndex + 1, true);
                    stopAutoplay();
                    startAutoplay();
                });
            });

            if (slider && track) {
                slider.addEventListener('mouseenter', stopAutoplay);
                slider.addEventListener('mouseleave', startAutoplay);

                // Soporte táctil / Swipe suave para dispositivos móviles
                let isDragging = false;
                let startX = 0;
                let startY = 0;
                let currentX = 0;
                let diffX = 0;
                let diffY = 0;
                let isHorizontalSwipe = null;
                let trackWidth = 0;

                slider.addEventListener('touchstart', (e) => {
                    if (isTransitioning) return;
                    isDragging = true;
                    startX = e.touches[0].clientX;
                    startY = e.touches[0].clientY;
                    currentX = startX;
                    diffX = 0;
                    diffY = 0;
                    isHorizontalSwipe = null;
                    trackWidth = slider.offsetWidth || 1;
                    stopAutoplay();
                }, { passive: true });

                slider.addEventListener('touchmove', (e) => {
                    if (!isDragging) return;
                    currentX = e.touches[0].clientX;
                    const currentY = e.touches[0].clientY;
                    diffX = currentX - startX;
                    diffY = currentY - startY;

                    // Distinguir entre scroll vertical de página y deslizamiento horizontal del banner
                    if (isHorizontalSwipe === null) {
                        if (Math.abs(diffX) > 7 || Math.abs(diffY) > 7) {
                            isHorizontalSwipe = Math.abs(diffX) > Math.abs(diffY);
                        }
                    }

                    if (isHorizontalSwipe) {
                        track.style.transition = 'none';
                        const percentMoved = (diffX / trackWidth) * 100;
                        track.style.transform = `translateX(calc(-${currentTrackIndex * 100}% + ${percentMoved}%))`;
                    }
                }, { passive: true });

                slider.addEventListener('touchend', () => {
                    if (!isDragging) return;
                    isDragging = false;

                    if (isHorizontalSwipe) {
                        const threshold = 40;
                        if (diffX < -threshold) {
                            // Deslizó hacia la izquierda -> avanzar a la siguiente (pasa de derecha a izquierda)
                            nextSlide();
                        } else if (diffX > threshold) {
                            // Deslizó hacia la derecha -> diapositiva anterior
                            prevSlide();
                        } else {
                            moveToTrackIndex(currentTrackIndex, true);
                        }
                    }
                    isHorizontalSwipe = null;
                    startAutoplay();
                }, { passive: true });

                // Prevenir clics accidentales en los enlaces si el usuario estaba arrastrando/deslizando
                slider.querySelectorAll('a').forEach(link => {
                    link.addEventListener('click', (e) => {
                        if (Math.abs(diffX) > 10) {
                            e.preventDefault();
                        }
                    });
                });

                // Navegación con teclado cuando tiene foco
                slider.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowRight') {
                        nextSlide();
                        stopAutoplay();
                        startAutoplay();
                    } else if (e.key === 'ArrowLeft') {
                        prevSlide();
                        stopAutoplay();
                        startAutoplay();
                    }
                });
            }

            // Pausar autoplay cuando la pestaña está oculta o el carrusel está fuera de pantalla
            let sliderInView = true;
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    stopAutoplay();
                } else if (sliderInView) {
                    startAutoplay();
                }
            });

            if (slider && 'IntersectionObserver' in window) {
                const sliderObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        sliderInView = entry.isIntersecting;
                        if (sliderInView && !document.hidden) {
                            startAutoplay();
                        } else {
                            stopAutoplay();
                        }
                    });
                }, { threshold: 0.1 });
                sliderObserver.observe(slider);
            }

            startAutoplay();
            triggerSlidePan(1);


            /*
            // ── 2. Flash Sale Split Telón Curtain Reveal & October Countdown (Temporalmente desactivado) ──
            let telonAbiertoPorScroll = false;

            window.abrirTelonSplit = function() {
                const leftCurtain = document.getElementById('telon-curtain-left');
                const rightCurtain = document.getElementById('telon-curtain-right');
                const triggerWrapper = document.getElementById('telon-trigger-wrapper');
                const promoImgBg = document.getElementById('promo-img-bg');

                if (leftCurtain && rightCurtain && triggerWrapper) {
                    leftCurtain.style.transform = 'translateX(-100%)';
                    rightCurtain.style.transform = 'translateX(100%)';
                    triggerWrapper.style.opacity = '0';
                    triggerWrapper.style.pointerEvents = 'none';
                    triggerWrapper.style.transform = 'scale(0.9)';
                    telonAbiertoPorScroll = true;

                    if (promoImgBg) {
                        promoImgBg.classList.remove('scale-105');
                        promoImgBg.classList.add('scale-100');
                    }
                }
            };

            window.cerrarTelonSplit = function() {
                const leftCurtain = document.getElementById('telon-curtain-left');
                const rightCurtain = document.getElementById('telon-curtain-right');
                const triggerWrapper = document.getElementById('telon-trigger-wrapper');
                const promoImgBg = document.getElementById('promo-img-bg');

                if (leftCurtain && rightCurtain && triggerWrapper) {
                    leftCurtain.style.transform = 'translateX(0)';
                    rightCurtain.style.transform = 'translateX(0)';
                    triggerWrapper.style.opacity = '1';
                    triggerWrapper.style.pointerEvents = 'auto';
                    triggerWrapper.style.transform = 'scale(1)';

                    if (promoImgBg) {
                        promoImgBg.classList.remove('scale-100');
                        promoImgBg.classList.add('scale-105');
                    }
                }
            };

            // Apertura automática del telón conforme el usuario va bajando en la página (Scroll Trigger)
            const telonSection = document.getElementById('telon-promo-section');
            if (telonSection && 'IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting && !telonAbiertoPorScroll) {
                            window.abrirTelonSplit();
                        }
                    });
                }, { threshold: 0.25 });

                observer.observe(telonSection);
            }

            const targetOctDate = new Date('2026-10-31T23:59:59').getTime();
            const daysEl = document.getElementById('flash-days');
            const hoursEl = document.getElementById('flash-hours');
            const minsEl = document.getElementById('flash-minutes');
            const secsEl = document.getElementById('flash-seconds');

            function updateFlashClock() {
                const now = new Date().getTime();
                let distance = targetOctDate - now;

                if (distance <= 0) {
                    distance = 0;
                }

                const d = Math.floor(distance / (1000 * 60 * 60 * 24));
                const h = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const m = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const s = Math.floor((distance % (1000 * 60)) / 1000);

                if (daysEl) daysEl.textContent = String(d).padStart(2, '0');
                if (hoursEl) hoursEl.textContent = String(h).padStart(2, '0');
                if (minsEl) minsEl.textContent = String(m).padStart(2, '0');
                if (secsEl) secsEl.textContent = String(s).padStart(2, '0');
            }

            setInterval(updateFlashClock, 1000);
            updateFlashClock();
            */


            // ── 3. Category Tab Filtering ──
            const tabBtns = document.querySelectorAll('.tab-btn');
            const productItems = document.querySelectorAll('.product-item');

            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const category = btn.getAttribute('data-category');

                    tabBtns.forEach(b => {
                        b.classList.remove('bg-[#88674B]', 'text-white', 'shadow-md');
                        b.classList.add('bg-zinc-100', 'text-zinc-700', 'border', 'border-zinc-200/80');
                    });

                    btn.classList.remove('bg-zinc-100', 'text-zinc-700', 'border', 'border-zinc-200/80');
                    btn.classList.add('bg-[#88674B]', 'text-white', 'shadow-md');

                    productItems.forEach(item => {
                        const itemCat = item.getAttribute('data-cat');
                        const isUltima = item.getAttribute('data-ultima') === '1';
                        const isMatch = (category === 'todos') ||
                                        (category === itemCat) ||
                                        (category === 'Salas' && itemCat === 'Salas') ||
                                        (category === 'Dormitorio' && (itemCat === 'Recámaras' || itemCat === 'Dormitorio')) ||
                                        (category === 'Comedor' && itemCat === 'Comedor') ||
                                        (category === 'Últimas Piezas' && (isUltima || itemCat === 'Últimas Piezas'));

                        if (isMatch) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });
        });

        // ── 4. Copy Coupon Code Function ──
        function copyCouponCode() {
            const couponVal = document.getElementById('coupon-code-val')?.innerText || 'SECTOR2026';
            navigator.clipboard.writeText(couponVal).then(() => {
                const copyBtn = document.getElementById('copy-coupon-btn');
                if (copyBtn) {
                    const originalText = copyBtn.innerText;
                    copyBtn.innerText = '¡Copiado! ✓';
                    copyBtn.classList.remove('bg-[#4A4746]');
                    copyBtn.classList.add('bg-emerald-700');
                    setTimeout(() => {
                        copyBtn.innerText = originalText;
                        copyBtn.classList.remove('bg-emerald-700');
                        copyBtn.classList.add('bg-[#4A4746]');
                    }, 2000);
                }
            }).catch(err => console.error('Error al copiar cupón:', err));
        }



        // ── 6. Switcher de Modelos 3D Interactivo ──
        function switch3DModel(modelKey, title, modelUrl, btnEl) {
            const viewer = document.getElementById('furniture-3d-viewer');
            const titleEl = document.getElementById('model-3d-title');
            
            if (viewer) {
                viewer.setAttribute('src', modelUrl);
            }
            if (titleEl) {
                titleEl.textContent = title + ' (3D)';
            }

            const btns = document.querySelectorAll('.model-select-btn');
            btns.forEach(b => {
                b.classList.remove('bg-[#88674B]', 'text-white', 'border-[#88674B]', 'shadow-sm');
                b.classList.add('bg-zinc-100', 'hover:bg-[#FAF3E0]', 'text-zinc-700', 'border-zinc-200/90');
            });

            if (btnEl) {
                btnEl.classList.remove('bg-zinc-100', 'hover:bg-[#FAF3E0]', 'text-zinc-700', 'border-zinc-200/90');
                btnEl.classList.add('bg-[#88674B]', 'text-white', 'border-[#88674B]', 'shadow-sm');
            }
        }
    </script>
@endsection
