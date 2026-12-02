@extends('layouts.app')

@section('titulo', $producto->nombre . ' | Sector Mueble')

@section('contenido')
    <!-- Breadcrumbs -->
    <div class="bg-zinc-50 border-b border-zinc-150 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex text-xs font-medium text-zinc-500 space-x-2">
                <a href="{{ route('inicio') }}" class="hover:text-zinc-950 transition-colors">Inicio</a>
                <span>/</span>
                <a href="{{ route('catalogo') }}" class="hover:text-zinc-950 transition-colors">Catálogo</a>
                <span>/</span>
                <a href="{{ route('catalogo', ['categoria' => $producto->categoria]) }}" class="hover:text-zinc-950 transition-colors">{{ $producto->categoria }}</a>
                <span>/</span>
                <span class="text-zinc-800 truncate">{{ $producto->nombre }}</span>
            </nav>
        </div>
    </div>

    <!-- Product Details Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
            
            <!-- Left Column: Full Image & Configured Material Options Below -->
            <div class="flex flex-col space-y-4">
                <!-- Main Image Box (Enhanced framing & presentation) -->
                <div class="relative bg-gradient-to-b from-zinc-50 via-zinc-50/80 to-zinc-100/60 border border-zinc-200/90 rounded-2xl overflow-hidden aspect-square shadow-sm max-h-[520px] flex items-center justify-center p-2 sm:p-3 group cursor-pointer"
                     onclick="openDimensionModal(document.getElementById('main-product-image').src, '{{ $producto->nombre }}')">
                    <!-- Foto 1 (Principal) -->
                    <img id="main-product-image" 
                         src="{{ $producto->imagen_url }}" 
                         alt="{{ $producto->nombre }}" 
                         data-original-src="{{ $producto->imagen_url }}"
                         class="w-full h-full object-contain p-2 transition-all duration-500 ease-out group-hover:scale-105 filter drop-shadow-sm">

                    <!-- Foto 2 (Secundaria en Hover) -->
                    @if($producto->imagen_secundaria_url)
                        <img id="secondary-product-image"
                             src="{{ $producto->imagen_secundaria_url }}"
                             alt="{{ $producto->nombre }} (Secundaria)"
                             class="absolute inset-0 w-full h-full object-contain p-2 sm:p-3 opacity-0 group-hover:opacity-100 group-hover:scale-105 transition-all duration-500 ease-out bg-gradient-to-b from-zinc-50 via-zinc-50/90 to-zinc-100/90 pointer-events-none filter drop-shadow-sm">
                    @endif

                    @if($producto->destacado)
                        <span class="absolute top-4 left-4 bg-zinc-950/90 text-white text-[9.5px] font-semibold px-2.5 py-0.5 uppercase rounded-full tracking-wider shadow-xs z-10 backdrop-blur-sm">Destacado</span>
                    @endif

                    <!-- Zoom Overlay Hint -->
                    <div class="absolute bottom-3 right-3 bg-white/95 backdrop-blur-md border border-zinc-200/80 text-zinc-900 text-xs font-semibold px-3 py-1.5 rounded-full shadow-xs opacity-0 group-hover:opacity-100 transition-all duration-300 flex items-center space-x-1.5 pointer-events-none">
                        <svg class="w-4 h-4 text-zinc-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/>
                        </svg>
                        <span>Clic para ampliar</span>
                    </div>
                </div>

                <!-- Mini Galería de Fotografías del Producto (Foto Principal y Secundaria) -->
                <div class="flex items-center space-x-3 pt-1">
                    <button type="button" 
                            onclick="setMainProductPhoto('{{ $producto->imagen_url }}', this)" 
                            class="photo-thumb-btn border-2 border-zinc-950 rounded-xl p-1.5 w-16 h-16 bg-white flex items-center justify-center shadow-xs overflow-hidden focus:outline-none transition-all cursor-pointer hover:scale-105"
                            title="Foto Principal">
                        <img src="{{ $producto->imagen_url }}" alt="Foto Principal" class="max-w-full max-h-full object-contain">
                    </button>

                    @if($producto->imagen_secundaria_url)
                        <button type="button" 
                                onclick="setMainProductPhoto('{{ $producto->imagen_secundaria_url }}', this)" 
                                class="photo-thumb-btn border border-zinc-200 hover:border-zinc-400 rounded-xl p-1.5 w-16 h-16 bg-white flex items-center justify-center shadow-xs overflow-hidden focus:outline-none transition-all cursor-pointer hover:scale-105"
                                title="Foto Secundaria">
                            <img src="{{ $producto->imagen_secundaria_url }}" alt="Foto Secundaria" class="max-w-full max-h-full object-contain">
                        </button>
                    @endif

                    <button type="button" 
                            onclick="openDimensionModal(document.getElementById('main-product-image').src, '{{ $producto->nombre }}')" 
                            class="text-xs font-semibold text-zinc-700 hover:text-zinc-950 flex items-center space-x-1.5 border border-zinc-200 bg-white hover:bg-zinc-50 px-3.5 py-2.5 rounded-xl transition-all cursor-pointer ml-auto shadow-2xs">
                        <svg class="w-4 h-4 text-zinc-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/>
                        </svg>
                        <span>Ampliar Fotografía</span>
                    </button>
                </div>

                <!-- Subartículos & Acabados Selector Configured from producto_detalles -->
                @php
                    $detalles = $producto->detalles->where('activo', true);
                    $primerDetalle = $detalles->first();
                @endphp
                <div class="bg-white border border-zinc-200/90 rounded-2xl p-4 shadow-xs">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-2">
                            <svg class="w-4 h-4 text-zinc-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                            <span class="text-xs font-bold uppercase tracking-wider text-zinc-800">Subartículos y Acabados</span>
                        </div>
                        <span id="selected-color-label" class="text-xs font-semibold text-zinc-800 bg-zinc-100 border border-zinc-200/80 px-2.5 py-0.5 rounded-full">
                            {{ $primerDetalle->nombre ?? 'Original / Natural' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                        @foreach($detalles as $idx => $det)
                            <button type="button" 
                                    id="subart-btn-{{ $det->id }}"
                                    data-id="{{ $det->id }}"
                                    data-nombre="{{ $det->nombre }}"
                                    data-imagen="{{ $det->imagen_url }}"
                                    data-stock="{{ $det->stock }}"
                                    data-precio="{{ (float)($det->precio ?? $producto->precio) }}"
                                    data-pct-contado="{{ $det->porcentaje_descuento_contado }}"
                                    data-pct-msi="{{ $det->porcentaje_descuento_msi }}"
                                    data-descuento-pct="{{ $det->porcentaje_descuento_contado }}"
                                    data-agotado="{{ $det->agotado ? '1' : '0' }}"
                                    data-ultima-pieza="{{ $det->ultima_pieza ? '1' : '0' }}"
                                    onclick="switchSubArticulo('{{ $det->id }}')" 
                                    class="subarticulo-btn relative flex flex-col items-center p-2 sm:p-2.5 rounded-xl border-2 {{ $idx === 0 ? 'border-zinc-950 bg-zinc-50 shadow-xs ring-1 ring-zinc-950/20' : 'border-zinc-200/90 bg-white hover:border-zinc-400' }} transition-all cursor-pointer group">
                                
                                {{-- Contenedor de la foto pequeña del subartículo con su badge directo --}}
                                <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-xl shadow-xs border border-zinc-200 overflow-hidden bg-zinc-100 group-hover:scale-105 transition-transform flex items-center justify-center">
                                    @if(!empty($det->imagen))
                                        <img src="{{ $det->imagen_url }}" alt="{{ $det->nombre }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-xs font-bold text-zinc-700">🪵</span>
                                    @endif

                                    @if($det->agotado)
                                        <div class="absolute inset-0 bg-black/60 backdrop-blur-[0.5px] flex items-center justify-center p-0.5">
                                            <span class="text-[7.5px] font-bold uppercase text-white bg-zinc-900 px-1 py-0.5 rounded shadow leading-none text-center">Agotado</span>
                                        </div>
                                    @elseif($det->ultima_pieza)
                                        <div class="absolute bottom-0 inset-x-0 bg-zinc-900 text-white text-[7.5px] font-bold uppercase text-center py-0.5 leading-none shadow-sm">
                                            ⚡ Última
                                        </div>
                                    @endif
                                </div>

                                <span class="text-[11px] font-bold text-zinc-900 mt-1.5 truncate max-w-full text-center leading-tight">{{ $det->nombre }}</span>
                                <span class="text-[9.5px] font-bold text-zinc-700 mt-0.5 font-sans">$ {{ number_format((float)($det->precio ?? $producto->precio), 2, '.', ',') }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right Column: Details Info -->
            <div class="flex flex-col justify-between">
                <div>
                    <!-- Category & Title -->
                    @php
                        $inicialAgotado = (bool)($producto->agotado || ($primerDetalle && $primerDetalle->agotado));
                        $inicialUltimaPieza = !$inicialAgotado && (bool)($producto->ultima_pieza || ($primerDetalle && $primerDetalle->ultima_pieza));
                    @endphp
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs text-zinc-400 font-bold uppercase tracking-wider">{{ $producto->categoria }}</span>
                        <span id="badge-ultima-pieza-display" class="inline-flex items-center gap-1 bg-orange-600 text-white text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase tracking-wider shadow {{ $inicialUltimaPieza ? '' : 'hidden' }}">
                            ⚡ Última Pieza
                        </span>
                        <span id="badge-agotado-general-display" class="inline-flex items-center gap-1 bg-rose-600 text-white text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase tracking-wider shadow {{ $inicialAgotado ? '' : 'hidden' }}">
                            🚫 Agotado
                        </span>
                    </div>
                    <h1 class="serif-title text-3xl sm:text-4xl font-bold text-zinc-950 mt-2 leading-tight">{{ $producto->nombre }}</h1>
                    
                    <!-- Subartículo Seleccionado (Información de producto_detalles) -->
                    <div class="mt-2.5 flex items-center space-x-2">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Subartículo:</span>
                        <span id="selected-subarticulo-nombre" class="text-xs font-semibold text-zinc-800 bg-zinc-100 border border-zinc-200/80 px-3 py-0.5 rounded-full shadow-2xs">
                            {{ $primerDetalle->nombre ?? $producto->nombre }}
                        </span>
                    </div>

                    <!-- Price Section (Contado vs MSI durante campaña o Precio Regular) -->
                    @php
                        $promoObjDetalle = \App\Models\Promocion::getActiva();
                        $promoActivaDetalle = $producto->tienePromoMensualActiva();
                        $msiHabilitadoDetalle = $producto->tieneMsiActivo();
                        $mesesMsiDisponibles = $promoObjDetalle ? $promoObjDetalle->meses_msi_lista : [];
                        $maxMesesMsiDetalle = !empty($mesesMsiDisponibles) ? max($mesesMsiDisponibles) : 12;

                        $precioInicialSub = (float)($primerDetalle->precio ?? $producto->precio);
                        $descPctSub = (float)($primerDetalle->porcentaje_descuento ?? $producto->porcentaje_descuento ?? 0);
                        $tieneDescSub = $descPctSub > 0;
                        $precioDescInicialSub = $tieneDescSub ? round($precioInicialSub * (1 - $descPctSub / 100), 2) : $precioInicialSub;

                        $pctContado = $primerDetalle ? $primerDetalle->porcentaje_descuento_contado : $producto->porcentaje_descuento_contado;
                        $pctMsi = $primerDetalle ? $primerDetalle->porcentaje_descuento_msi : $producto->porcentaje_descuento_msi;
                        $precioContadoInicial = round($precioInicialSub * (1 - $pctContado / 100), 2);
                        $precioMsiInicial = round($precioInicialSub * (1 - $pctMsi / 100), 2);
                        $ahorroContado = $precioInicialSub - $precioContadoInicial;
                        $ahorroMsi = $precioInicialSub - $precioMsiInicial;
                        $msi12Inicial = round($precioMsiInicial / 12, 2);
                        $msi9Inicial = round($precioMsiInicial / 9, 2);
                        $msi6Inicial = round($precioMsiInicial / 6, 2);
                        $msi3Inicial = round($precioMsiInicial / 3, 2);
                        $cuotaPrincipalMsi = round($precioMsiInicial / $maxMesesMsiDetalle, 2);
                    @endphp

                    @if($promoActivaDetalle)
                        <div class="mt-6 space-y-3" id="price-container" data-pct-contado="{{ $pctContado }}" data-pct-msi="{{ $pctMsi }}">
                            {{-- Precio base tachado --}}
                            @if($pctContado > 0 || $pctMsi > 0)
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Precio regular:</span>
                                    <span id="price-original-display" class="text-base text-zinc-400 line-through font-sans font-medium">
                                        $ {{ number_format($precioInicialSub, 2, '.', ',') }} MXN
                                    </span>
                                </div>
                            @endif

                            {{-- Cuadrículas de Opciones Promocionales: Contado y MSI --}}
                            <div class="grid grid-cols-1 {{ $msiHabilitadoDetalle ? 'sm:grid-cols-2' : '' }} gap-3.5 pt-1">
                                {{-- Opción 1: Pago de Contado --}}
                                <div id="card-detalle-contado" onclick="seleccionarModalidadDetalle('contado')" class="relative bg-zinc-50/70 border-2 border-zinc-950 rounded-2xl p-4 shadow-xs transition-all cursor-pointer flex flex-col justify-between ring-1 ring-zinc-950/10">
                                    <div>
                                        <div class="flex items-center justify-between gap-1 mb-2">
                                            <div class="flex items-center gap-1.5">
                                                <span id="badge-check-contado" class="h-4 w-4 rounded-full bg-zinc-950 text-white flex items-center justify-center text-[10px] font-bold">✓</span>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-950">Pago de Contado</span>
                                            </div>
                                            @if($pctContado > 0)
                                                <span id="badge-pct-contado-display" class="bg-zinc-950 text-white text-[9.5px] font-semibold px-2 py-0.5 rounded-full uppercase tracking-wider">
                                                    -{{ $pctContado }}% OFF
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex items-baseline gap-1 mt-1">
                                            <span id="price-contado-display" class="text-2xl sm:text-3xl font-bold text-zinc-950 font-sans tracking-tight">
                                                $ {{ number_format($precioContadoInicial, 2, '.', ',') }}
                                            </span>
                                            <span class="text-[11px] font-bold text-zinc-500">MXN</span>
                                        </div>
                                        @if($ahorroContado > 0)
                                            <p class="text-xs font-medium text-zinc-500 mt-1 flex items-center gap-1">
                                                <span>Ahorras <strong id="price-ahorro-contado-display" class="font-bold text-zinc-950">$ {{ number_format($ahorroContado, 2, '.', ',') }} MXN</strong></span>
                                            </p>
                                        @endif
                                    </div>
                                    <span class="text-[10px] text-zinc-400 block mt-2.5 pt-2 border-t border-zinc-200/60">1 sola exhibición (Tarjeta, Transferencia o Efectivo)</span>
                                </div>

                                @if($msiHabilitadoDetalle)
                                {{-- Opción 2: Meses Sin Intereses --}}
                                <div id="card-detalle-msi" onclick="seleccionarModalidadDetalle('msi')" class="relative bg-white border border-zinc-200 rounded-2xl p-4 shadow-2xs transition-all hover:border-zinc-400 cursor-pointer flex flex-col justify-between">
                                    <div>
                                        <div class="flex items-center justify-between gap-1 mb-2">
                                            <div class="flex items-center gap-1.5">
                                                <span id="badge-check-msi" class="hidden h-4 w-4 rounded-full bg-zinc-950 text-white flex items-center justify-center text-[10px] font-bold">✓</span>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-950">Meses Sin Intereses</span>
                                            </div>
                                            <span id="badge-pct-msi-display" class="bg-zinc-100 text-zinc-800 border border-zinc-200 text-[9.5px] font-semibold px-2 py-0.5 rounded-full uppercase tracking-wider">
                                                {{ $pctMsi > 0 ? "-{$pctMsi}% + MSI" : 'Sin Intereses' }}
                                            </span>
                                        </div>
                                        <div class="flex items-baseline gap-1 mt-1">
                                            <span id="price-msi-12-display" class="text-2xl sm:text-3xl font-bold text-zinc-950 font-sans tracking-tight">
                                                $ {{ number_format($cuotaPrincipalMsi, 2, '.', ',') }}
                                            </span>
                                            <span id="price-msi-quota-label" class="text-[11px] font-bold text-zinc-600">/ mes ({{ $maxMesesMsiDetalle }} MSI)</span>
                                        </div>
                                        <p class="text-xs font-medium text-zinc-500 mt-1">
                                            Total a MSI: <strong id="price-msi-total-display" class="font-bold text-zinc-950">$ {{ number_format($precioMsiInicial, 2, '.', ',') }} MXN</strong>
                                        </p>
                                    </div>

                                    {{-- Desplegable / Detalle de plazos MSI seleccionables --}}
                                    @php
                                        $colsMsiGrid = count($mesesMsiDisponibles) === 1 ? 'grid-cols-1' : (count($mesesMsiDisponibles) === 2 ? 'grid-cols-2' : (count($mesesMsiDisponibles) === 3 ? 'grid-cols-3' : 'grid-cols-4'));
                                        $cuotasMapDet = [3 => $msi3Inicial, 6 => $msi6Inicial, 9 => $msi9Inicial, 12 => $msi12Inicial];
                                        $idMapDet = [3 => 'price-msi-3-display', 6 => 'price-msi-6-display', 9 => 'price-msi-9-display', 12 => 'price-msi-12-sub-display'];
                                    @endphp
                                    <div class="mt-2.5 pt-2 border-t border-zinc-200/60 text-[10px] text-zinc-600">
                                        <span class="font-bold text-zinc-950 block mb-1">Elige a cuántos meses pagar:</span>
                                        <div class="grid {{ $colsMsiGrid }} gap-1 text-center font-sans font-bold">
                                            @foreach($mesesMsiDisponibles as $plazoM)
                                                @php $esPlazoDef = ($plazoM === $maxMesesMsiDetalle); @endphp
                                                <div id="btn-msi-det-{{ $plazoM }}" onclick="seleccionarMesesMsiDetalle({{ $plazoM }}, event)" class="cursor-pointer rounded-lg py-1 px-0.5 transition-all {{ $esPlazoDef ? 'bg-zinc-950 border-2 border-zinc-950 shadow-xs text-white' : 'bg-white border border-zinc-200 hover:border-zinc-400' }}">
                                                    <span class="block text-[8.5px] uppercase font-sans {{ $esPlazoDef ? 'text-zinc-300 font-bold' : 'text-zinc-500' }}">{{ $plazoM }} Meses</span>
                                                    <span id="{{ $idMapDet[$plazoM] }}" class="text-[10px] font-sans font-bold block {{ $esPlazoDef ? 'text-white' : 'text-zinc-900' }}">$ {{ number_format($cuotasMapDet[$plazoM], 2, '.', ',') }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>

                            <p class="text-xs text-zinc-400 pt-1">IVA incluido. Envío seguro garantizado y entrega coordinada con tu agente de ventas.</p>
                        </div>
                    @else
                        {{-- Formato Tradicional de Precio (Fuera de Campaña) --}}
                        <div class="mt-6" id="price-container" data-descuento-pct="{{ $descPctSub }}">
                            <div class="flex items-center space-x-3 {{ $tieneDescSub ? '' : 'hidden' }}" id="price-discount-wrapper">
                                <span id="price-discounted-display" class="text-2xl font-bold text-zinc-950 font-sans">$ {{ number_format($precioDescInicialSub, 2, '.', ',') }} MXN</span>
                                <span id="price-original-display" class="text-base text-zinc-400 line-through font-sans">$ {{ number_format($precioInicialSub, 2, '.', ',') }}</span>
                                <span id="price-badge-display" class="text-[10px] font-semibold text-zinc-800 bg-zinc-100 border border-zinc-200/80 px-2 py-0.5 rounded-full">-{{ (int)$descPctSub }}%</span>
                            </div>
                            <span id="price-main-display" class="text-2xl font-bold text-zinc-950 font-sans {{ $tieneDescSub ? 'hidden' : '' }}">$ {{ number_format($precioInicialSub, 2, '.', ',') }} MXN</span>
                            <p class="text-xs text-zinc-500 font-medium mt-1 {{ $tieneDescSub ? '' : 'hidden' }}" id="price-savings-text">
                                Ahorras <strong class="text-zinc-900 font-bold">${{ number_format($precioInicialSub - $precioDescInicialSub, 2, '.', ',') }} MXN</strong>
                            </p>
                            <p class="text-xs text-zinc-400 pt-1">IVA incluido. Envío seguro garantizado y entrega coordinada con tu agente de ventas.</p>
                        </div>
                    @endif

                    <!-- Description -->
                    <div class="mt-8 border-t border-zinc-200 pt-6">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-500">Descripción del Mueble</h3>
                        <p class="mt-3 text-sm text-zinc-600 leading-relaxed">{{ $producto->descripcion }}</p>
                    </div>

                    <!-- Dimensiones Section (Miniaturas compactas) -->
                    <div class="mt-8 border-t border-zinc-200 pt-6">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center space-x-2">
                                <span class="text-sm">📐</span>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-700">Dimensiones del Mueble</h3>
                            </div>
                            <span class="text-[10px] text-zinc-400 font-medium">Clic para ampliar vista</span>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5">
                            <!-- Vista Lateral -->
                            <div class="bg-white border border-zinc-200/90 rounded-xl p-2 text-center flex flex-col items-center justify-between group transition-all hover:border-zinc-400 hover:shadow-xs">
                                <span class="text-[10px] font-bold text-zinc-600 uppercase tracking-wider block mb-1">Vista Lateral</span>
                                <div class="relative h-16 sm:h-20 w-full rounded-lg overflow-hidden bg-zinc-50 border border-zinc-200/70 flex items-center justify-center p-1 cursor-pointer" 
                                     @if($producto->imagen_dimension_lateral_url) onclick="openDimensionModal('{{ $producto->imagen_dimension_lateral_url }}', 'Vista Lateral - Dimensiones')" @endif>
                                    @if($producto->imagen_dimension_lateral_url)
                                        <img src="{{ $producto->imagen_dimension_lateral_url }}" alt="Vista Lateral" class="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-300">
                                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center rounded-lg">
                                            <span class="bg-white/95 text-zinc-900 text-[9px] font-bold px-1.5 py-0.5 rounded shadow">🔍 Ampliar</span>
                                        </div>
                                    @else
                                        <div class="flex flex-col items-center justify-center text-zinc-300 text-center">
                                            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            <span class="text-[9px] font-medium text-zinc-400">Sin plano</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Vista Frontal -->
                            <div class="bg-white border border-zinc-200/90 rounded-xl p-2 text-center flex flex-col items-center justify-between group transition-all hover:border-zinc-400 hover:shadow-xs">
                                <span class="text-[10px] font-bold text-zinc-600 uppercase tracking-wider block mb-1">Vista Frontal</span>
                                <div class="relative h-16 sm:h-20 w-full rounded-lg overflow-hidden bg-zinc-50 border border-zinc-200/70 flex items-center justify-center p-1 cursor-pointer" 
                                     @if($producto->imagen_dimension_frontal_url) onclick="openDimensionModal('{{ $producto->imagen_dimension_frontal_url }}', 'Vista Frontal - Dimensiones')" @endif>
                                    @if($producto->imagen_dimension_frontal_url)
                                        <img src="{{ $producto->imagen_dimension_frontal_url }}" alt="Vista Frontal" class="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-300">
                                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center rounded-lg">
                                            <span class="bg-white/95 text-zinc-900 text-[9px] font-bold px-1.5 py-0.5 rounded shadow">🔍 Ampliar</span>
                                        </div>
                                    @else
                                        <div class="flex flex-col items-center justify-center text-zinc-300 text-center">
                                            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            <span class="text-[9px] font-medium text-zinc-400">Sin plano</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Vista Superior -->
                            <div class="bg-white border border-zinc-200/90 rounded-xl p-2 text-center flex flex-col items-center justify-between group transition-all hover:border-zinc-400 hover:shadow-xs">
                                <span class="text-[10px] font-bold text-zinc-600 uppercase tracking-wider block mb-1">Vista Superior</span>
                                <div class="relative h-16 sm:h-20 w-full rounded-lg overflow-hidden bg-zinc-50 border border-zinc-200/70 flex items-center justify-center p-1 cursor-pointer" 
                                     @if($producto->imagen_dimension_superior_url) onclick="openDimensionModal('{{ $producto->imagen_dimension_superior_url }}', 'Vista Superior - Dimensiones')" @endif>
                                    @if($producto->imagen_dimension_superior_url)
                                        <img src="{{ $producto->imagen_dimension_superior_url }}" alt="Vista Superior" class="max-w-full max-h-full object-contain group-hover:scale-105 transition-transform duration-300">
                                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center rounded-lg">
                                            <span class="bg-white/95 text-zinc-900 text-[9px] font-bold px-1.5 py-0.5 rounded shadow">🔍 Ampliar</span>
                                        </div>
                                    @else
                                        <div class="flex flex-col items-center justify-center text-zinc-300 text-center">
                                            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            <span class="text-[9px] font-medium text-zinc-400">Sin plano</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stock Status Badge -->
                    <div class="mt-6 flex items-center space-x-2" id="stock-badge-container">
                        <span id="stock-badge-available" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $inicialUltimaPieza ? 'bg-zinc-900 text-white border border-zinc-900 font-semibold' : 'bg-zinc-100 text-zinc-800 border border-zinc-200/80' }} {{ $inicialAgotado || $producto->stock <= 0 ? 'hidden' : '' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $inicialUltimaPieza ? 'bg-white mr-1.5 animate-ping' : 'bg-zinc-900 mr-1.5' }}"></span>
                            {{ $inicialUltimaPieza ? 'Última Pieza en stock' : 'En stock' }}
                        </span>
                        <span id="stock-badge-soldout" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 text-zinc-500 border border-zinc-200 {{ $inicialAgotado || $producto->stock <= 0 ? '' : 'hidden' }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-zinc-400 mr-1.5"></span>
                            Agotado
                        </span>
                    </div>
                </div>

                <!-- Add to Cart Form -->
                <div class="mt-8 border-t border-zinc-200 pt-6">
                    <form
                        id="form-add-to-cart"
                        action="{{ route('carrito.agregar', $producto->id) }}"
                        method="POST"
                        class="flex flex-row items-center space-x-3"
                        data-nombre="{{ $producto->nombre }}"
                        data-img="{{ $primerDetalle->imagen_url ?? $producto->imagen_url }}"
                        onsubmit="if(document.getElementById('btn-add-to-cart-submit')?.disabled) { return false; } return window.SM && window.SM.agregarCarrito(event, this)">
                        @csrf
                        <input type="hidden" name="color" id="input-color-seleccionado" value="{{ $primerDetalle->nombre ?? 'Original / Natural' }}">
                        <input type="hidden" name="subarticulo_id" id="input-subarticulo-id" value="{{ $primerDetalle->id ?? '' }}">
                        <input type="hidden" name="tipo_pago" id="input-tipo-pago-detalle" value="contado">
                        <input type="hidden" name="meses_msi" id="input-meses-msi-detalle" value="{{ $maxMesesMsiDetalle ?? 12 }}">
                        <!-- Quantity -->
                        <div class="flex items-center border border-zinc-200 rounded-xl overflow-hidden h-12 bg-white flex-shrink-0">
                            <button type="button" onclick="const qty = document.getElementById('cantidad'); if(qty.value > 1) qty.value = parseInt(qty.value)-1;" class="qty-control-btn px-3 sm:px-4 py-2 hover:bg-zinc-50 text-zinc-700 font-bold transition-colors text-base" {{ $inicialAgotado || $producto->stock <= 0 ? 'disabled' : '' }}>-</button>
                            <input type="number" name="cantidad" id="cantidad" value="1" min="1" max="{{ $producto->stock }}" class="w-10 sm:w-12 text-center text-sm font-semibold border-none focus:outline-none focus:ring-0 text-zinc-950" readonly {{ $inicialAgotado || $producto->stock <= 0 ? 'disabled' : '' }}>
                            <button type="button" onclick="const qty = document.getElementById('cantidad'); if(qty.value < {{ $producto->stock }}) qty.value = parseInt(qty.value)+1;" class="qty-control-btn px-3 sm:px-4 py-2 hover:bg-zinc-50 text-zinc-700 font-bold transition-colors text-base" {{ $inicialAgotado || $producto->stock <= 0 ? 'disabled' : '' }}>+</button>
                        </div>

                        <!-- Submit Button (Bloqueado visualmente si está agotado) -->
                        <button type="submit" 
                                id="btn-add-to-cart-submit" 
                                {{ $inicialAgotado || $producto->stock <= 0 ? 'disabled' : '' }} 
                                class="flex-grow {{ $inicialAgotado || $producto->stock <= 0 ? 'bg-zinc-200 text-zinc-400 cursor-not-allowed pointer-events-none' : 'bg-zinc-950 hover:bg-black text-white shadow-xs' }} text-xs sm:text-sm font-bold uppercase tracking-wider h-12 px-4 sm:px-8 rounded-xl transition-all flex items-center justify-center space-x-2">
                            @if($inicialAgotado || $producto->stock <= 0)
                                <svg class="w-4 h-4 text-zinc-400 hidden sm:inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                </svg>
                                <span>Agotado</span>
                            @else
                                <svg class="w-4 h-4 text-white hidden sm:inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                                <span>Añadir al Carrito</span>
                            @endif
                        </button>
                    </form>

                    <!-- Sticky Bottom Bar Solo para Móviles -->
                    <div class="md:hidden fixed bottom-14 left-0 right-0 z-[70] bg-white/95 backdrop-blur-md border-t border-zinc-200 p-3 shadow-2xl flex items-center justify-between gap-3">
                        <div class="flex flex-col min-w-0">
                            <span class="text-[11px] font-bold text-zinc-900 truncate">{{ $producto->nombre }}</span>
                            <span class="text-xs font-bold text-zinc-950 font-sans">
                                $ {{ number_format($producto->precio_descuento ?? $producto->precio, 2, '.', ',') }} MXN
                            </span>
                        </div>
                        <form id="form-add-to-cart-mobile" action="{{ route('carrito.agregar', $producto->id) }}" method="POST" data-nombre="{{ $producto->nombre }}" data-img="{{ $primerDetalle->imagen_url ?? $producto->imagen_url }}" onsubmit="if(document.getElementById('btn-add-to-cart-mobile-submit')?.disabled) { return false; } return window.SM && window.SM.agregarCarrito(event, this)">
                            @csrf
                            <input type="hidden" name="color" id="input-color-seleccionado-mobile" value="{{ $primerDetalle->nombre ?? 'Original / Natural' }}">
                            <input type="hidden" name="subarticulo_id" id="input-subarticulo-id-mobile" value="{{ $primerDetalle->id ?? '' }}">
                            <input type="hidden" name="tipo_pago" id="input-tipo-pago-detalle-mobile" value="contado">
                            <input type="hidden" name="meses_msi" id="input-meses-msi-detalle-mobile" value="{{ $maxMesesMsiDetalle ?? 12 }}">
                            <button type="submit" 
                                    id="btn-add-to-cart-mobile-submit" 
                                    {{ $inicialAgotado || $producto->stock <= 0 ? 'disabled' : '' }} 
                                    class="{{ $inicialAgotado || $producto->stock <= 0 ? 'bg-zinc-200 text-zinc-400 cursor-not-allowed pointer-events-none' : 'bg-zinc-950 hover:bg-black text-white shadow-xs' }} text-xs font-bold px-4 py-2.5 rounded-xl uppercase tracking-wider whitespace-nowrap">
                                <span>{{ $inicialAgotado || $producto->stock <= 0 ? '🚫 Agotado' : '🛒 Añadir' }}</span>
                            </button>
                        </form>
                    </div>
                </div>
                                <span>{{ $inicialAgotado || $producto->stock <= 0 ? '🚫 Agotado' : '🛒 Añadir' }}</span>
                            </button>
                        </form>
                    </div>
                </div>



            </div>
        </div>

        <!-- Related Products Section -->
        @if(!$productosRelacionados->isEmpty())
            <div class="mt-24 border-t border-zinc-200 pt-16">
                <h2 class="serif-title text-2xl font-bold text-zinc-950">Muebles similares que te pueden gustar</h2>
                
                <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                    @foreach($productosRelacionados as $rel)
                        @php
                            $relPromoObj = \App\Models\Promocion::getActiva();
                            $relPromoActiva = $rel->tienePromoMensualActiva();
                            $relTieneMsi = $rel->tieneMsiActivo();
                            $relMaxMsi = $relPromoObj?->max_meses_msi ?? 12;
                            $relTieneDescuento = ($relPromoActiva && $rel->porcentaje_descuento_contado > 0) || (!$relPromoActiva && $rel->tieneDescuento());
                            $relPrecioVenta = $relPromoActiva ? $rel->precio_contado : ($rel->tieneDescuento() ? $rel->precio_descuento : $rel->precio);
                            $relPctDescuento = $relPromoActiva ? $rel->porcentaje_descuento_contado : $rel->porcentaje_descuento;
                            $relAgotado = (bool)($rel->isAgotado() || $rel->agotado || $rel->stock <= 0);
                            $relUltimaPieza = (bool)($rel->isUltimaPieza() || $rel->ultima_pieza);
                        @endphp
                        <div class="group relative bg-white flex flex-col justify-between h-full border border-zinc-200/80 rounded-2xl p-3.5 hover:border-zinc-300 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1">
                            <!-- Image Limpia (Sin badges invasivos) -->
                            <div class="relative w-full h-64 rounded-xl bg-zinc-50 overflow-hidden">
                                <a href="{{ route('productos.detalle', $rel->id) }}" class="block w-full h-full">
                                    <img src="{{ $rel->imagen_url }}" alt="{{ $rel->nombre }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                </a>

                                <!-- Insignia sutil solo si es estrictamente necesario -->
                                @if($relAgotado)
                                    <div class="absolute top-2.5 left-2.5 z-10">
                                        <span class="bg-zinc-900/85 backdrop-blur-xs text-white text-[9px] font-semibold tracking-wider uppercase px-2 py-0.5 rounded shadow-xs">
                                            Agotado
                                        </span>
                                    </div>
                                @elseif($relUltimaPieza)
                                    <div class="absolute top-2.5 left-2.5 z-10">
                                        <span class="bg-zinc-900/85 backdrop-blur-xs text-white text-[9px] font-semibold tracking-wider uppercase px-2 py-0.5 rounded shadow-xs">
                                            Última Pieza
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <!-- Info Estilo Williams-Sonoma -->
                            <div class="pt-3.5 flex-grow flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] sm:text-[11px] font-semibold text-zinc-500 uppercase tracking-widest block mb-1">{{ $rel->categoria }}</span>
                                    <h3 class="text-sm sm:text-[15px] font-medium text-zinc-900 leading-snug line-clamp-2 min-h-[2.5rem]">
                                        <a href="{{ route('productos.detalle', $rel->id) }}" class="hover:text-zinc-950 transition-colors">
                                            {{ $rel->nombre }}
                                        </a>
                                    </h3>

                                    <!-- Precios elegantes -->
                                    <div class="mt-2.5">
                                        @if($relTieneDescuento)
                                            <div class="flex items-baseline flex-wrap gap-x-2">
                                                <span class="text-base font-bold text-zinc-950 font-sans tracking-tight">
                                                    $ {{ number_format($relPrecioVenta, 2, '.', ',') }}
                                                </span>
                                                <span class="text-xs text-zinc-400 line-through font-normal font-sans">
                                                    $ {{ number_format($rel->precio, 2, '.', ',') }}
                                                </span>
                                                @if($relPctDescuento > 0)
                                                    <span class="text-[10px] font-semibold text-zinc-800 bg-zinc-100 border border-zinc-200/80 px-1.5 py-0.5 rounded">
                                                        -{{ $relPctDescuento }}%
                                                    </span>
                                                @endif
                                            </div>
                                            @if($relTieneMsi)
                                                <p class="text-[11px] text-zinc-500 mt-0.5 font-sans">
                                                    o {{ $relMaxMsi }} MSI de <strong class="font-semibold text-zinc-700">$ {{ number_format($rel->getMensualidadMsi($relMaxMsi), 2, '.', ',') }}</strong>
                                                </p>
                                            @endif
                                        @else
                                            <div class="flex items-baseline">
                                                <span class="text-base font-bold text-zinc-950 font-sans tracking-tight">
                                                    $ {{ number_format($rel->precio, 2, '.', ',') }}
                                                </span>
                                            </div>
                                            @if($relTieneMsi)
                                                <p class="text-[11px] text-zinc-500 mt-0.5 font-sans">
                                                    o {{ $relMaxMsi }} MSI de <strong class="font-semibold text-zinc-700">$ {{ number_format($rel->getMensualidadMsi($relMaxMsi), 2, '.', ',') }}</strong>
                                                </p>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between">
                                    <a href="{{ route('productos.detalle', $rel->id) }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950 transition-colors inline-flex items-center gap-1">
                                        <span>Ver detalle</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Zoom de Dimensiones -->
    <div id="dimension-modal" class="fixed inset-0 z-[100] hidden bg-black/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeDimensionModal()">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-2xl relative" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between border-b border-zinc-200 pb-4 mb-4">
                <h4 id="dimension-modal-title" class="text-base font-bold text-zinc-900 uppercase tracking-wider">Esquema de Dimensiones</h4>
                <button type="button" onclick="closeDimensionModal()" class="text-zinc-400 hover:text-zinc-700 p-1">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="flex items-center justify-center max-h-[75vh] overflow-hidden bg-zinc-50 rounded-xl p-3">
                <img id="dimension-modal-img" src="" alt="Plano de Dimensiones" class="max-w-full max-h-[70vh] object-contain">
            </div>
        </div>
    </div>

    <script>
        function setMainProductPhoto(src, btn) {
            const mainImg = document.getElementById('main-product-image');
            const secImg = document.getElementById('secondary-product-image');
            if (mainImg && src) {
                mainImg.src = src;
                mainImg.setAttribute('src', src);
                mainImg.style.transition = 'opacity 0.15s ease-in-out';
                mainImg.style.opacity = '0.4';
                setTimeout(() => {
                    mainImg.style.opacity = '1';
                }, 100);
            }
            if (secImg) {
                secImg.style.display = '';
            }
            if (btn) {
                document.querySelectorAll('.photo-thumb-btn').forEach(b => {
                    b.className = 'photo-thumb-btn border border-zinc-200 hover:border-zinc-400 rounded-xl p-1.5 w-16 h-16 bg-white flex items-center justify-center shadow-xs overflow-hidden focus:outline-none transition-all cursor-pointer hover:scale-105';
                });
                btn.className = 'photo-thumb-btn border-2 border-zinc-950 rounded-xl p-1.5 w-16 h-16 bg-white flex items-center justify-center shadow-xs overflow-hidden focus:outline-none transition-all cursor-pointer hover:scale-105';
            }
        }

        function openDimensionModal(imgSrc, title) {
            const modal = document.getElementById('dimension-modal');
            const img = document.getElementById('dimension-modal-img');
            const titleEl = document.getElementById('dimension-modal-title');
            if (modal && img && titleEl) {
                img.src = imgSrc;
                titleEl.textContent = title;
                modal.classList.remove('hidden');
            }
        }

        function closeDimensionModal() {
            const modal = document.getElementById('dimension-modal');
            if (modal) {
                modal.classList.add('hidden');
            }
        }

        function switchSubArticulo(id) {
            const btn = document.getElementById('subart-btn-' + id);
            if (!btn) return;

            const nombre = btn.dataset.nombre;
            const imagen = btn.dataset.imagen;
            const precioRaw = parseFloat(btn.dataset.precio || 0);

            const mainImg = document.getElementById('main-product-image');
            const secImg = document.getElementById('secondary-product-image');
            const selectedLabel = document.getElementById('selected-color-label');
            const subTitleLabel = document.getElementById('selected-subarticulo-nombre');

            if (mainImg && imagen && imagen.trim() !== '') {
                mainImg.src = imagen;
                mainImg.setAttribute('src', imagen);
                mainImg.style.transition = 'opacity 0.15s ease-in-out';
                mainImg.style.opacity = '0.4';
                setTimeout(() => {
                    mainImg.style.opacity = '1';
                }, 100);
            }

            if (secImg) {
                secImg.style.display = 'none';
            }

            const hiddenColorInput = document.getElementById('input-color-seleccionado');
            const hiddenColorMobileInput = document.getElementById('input-color-seleccionado-mobile');
            const hiddenSubartInput = document.getElementById('input-subarticulo-id');
            const hiddenSubartMobileInput = document.getElementById('input-subarticulo-id-mobile');

            if (subTitleLabel) {
                subTitleLabel.textContent = nombre;
            }

            if (selectedLabel) {
                selectedLabel.textContent = nombre;
            }

            if (hiddenColorInput) {
                hiddenColorInput.value = nombre;
            }
            if (hiddenColorMobileInput) {
                hiddenColorMobileInput.value = nombre;
            }

            if (hiddenSubartInput) {
                hiddenSubartInput.value = id;
            }
            if (hiddenSubartMobileInput) {
                hiddenSubartMobileInput.value = id;
            }

            // Actualizar datasets de los formularios para la animación de vuelo y el modal
            const mainForm = document.getElementById('form-add-to-cart');
            const mobileForm = document.getElementById('form-add-to-cart-mobile');
            if (mainForm) {
                if (nombre) mainForm.dataset.nombre = nombre;
                if (imagen) mainForm.dataset.img = imagen;
            }
            if (mobileForm) {
                if (nombre) mobileForm.dataset.nombre = nombre;
                if (imagen) mobileForm.dataset.img = imagen;
            }

            // Actualizar Precio Dinámicamente (Contado y MSI)
            if (precioRaw > 0) {
                const pctContado = parseFloat(btn.dataset.pctContado || 40);
                const pctMsi = parseFloat(btn.dataset.pctMsi || 0);
                const descPct = parseFloat(btn.dataset.descuentoPct || 0);

                const formatMoney = (amount) => {
                    return amount.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                };

                const precioContado = Math.round(precioRaw * (1 - pctContado / 100) * 100) / 100;
                const precioMsi = Math.round(precioRaw * (1 - pctMsi / 100) * 100) / 100;
                const ahorroContado = precioRaw - precioContado;
                const msi12 = Math.round((precioMsi / 12) * 100) / 100;
                const msi9 = Math.round((precioMsi / 9) * 100) / 100;
                const msi6 = Math.round((precioMsi / 6) * 100) / 100;
                const msi3 = Math.round((precioMsi / 3) * 100) / 100;

                const priceOriginal = document.getElementById('price-original-display');
                if (priceOriginal) priceOriginal.textContent = `$ ${formatMoney(precioRaw)} MXN`;

                const priceContadoEl = document.getElementById('price-contado-display');
                if (priceContadoEl) {
                    priceContadoEl.textContent = `$ ${formatMoney(precioContado)}`;
                }

                const badgeContado = document.getElementById('badge-pct-contado-display');
                if (badgeContado) badgeContado.textContent = `-${Math.round(pctContado)}% OFF`;

                const ahorroContadoEl = document.getElementById('price-ahorro-contado-display');
                if (ahorroContadoEl) ahorroContadoEl.textContent = `$ ${formatMoney(ahorroContado)} MXN`;

                let currentMsiAmount = msi12;
                if (typeof mesesMsiDetalleActual !== 'undefined') {
                    if (mesesMsiDetalleActual === 3) currentMsiAmount = msi3;
                    else if (mesesMsiDetalleActual === 6) currentMsiAmount = msi6;
                    else if (mesesMsiDetalleActual === 9) currentMsiAmount = msi9;
                }

                const priceMsi12El = document.getElementById('price-msi-12-display');
                if (priceMsi12El) priceMsi12El.textContent = `$ ${formatMoney(currentMsiAmount)}`;

                const badgeMsi = document.getElementById('badge-pct-msi-display');
                if (badgeMsi) badgeMsi.textContent = pctMsi > 0 ? `-${Math.round(pctMsi)}% + MSI` : 'Sin Intereses';

                const priceMsiTotal = document.getElementById('price-msi-total-display');
                if (priceMsiTotal) priceMsiTotal.textContent = `$ ${formatMoney(precioMsi)} MXN`;

                const msi3El = document.getElementById('price-msi-3-display');
                if (msi3El) msi3El.textContent = `$ ${formatMoney(msi3)}`;

                const msi6El = document.getElementById('price-msi-6-display');
                if (msi6El) msi6El.textContent = `$ ${formatMoney(msi6)}`;

                const msi9El = document.getElementById('price-msi-9-display');
                if (msi9El) msi9El.textContent = `$ ${formatMoney(msi9)}`;

                const msi12SubEl = document.getElementById('price-msi-12-sub-display');
                if (msi12SubEl) msi12SubEl.textContent = `$ ${formatMoney(msi12)}`;

                // Actualizar formato tradicional cuando la campaña no esté activa
                const priceDiscountWrapper = document.getElementById('price-discount-wrapper');
                const priceMainDisplay = document.getElementById('price-main-display');
                const priceDiscountedDisplay = document.getElementById('price-discounted-display');
                const priceBadgeDisplay = document.getElementById('price-badge-display');
                const priceSavingsText = document.getElementById('price-savings-text');

                const tieneDescTradicional = descPct > 0;
                const precioDescTradicional = tieneDescTradicional ? Math.round(precioRaw * (1 - descPct / 100) * 100) / 100 : precioRaw;
                const ahorroTradicional = precioRaw - precioDescTradicional;

                if (priceMainDisplay || priceDiscountedDisplay) {
                    if (tieneDescTradicional) {
                        if (priceDiscountWrapper) priceDiscountWrapper.classList.remove('hidden');
                        if (priceMainDisplay) priceMainDisplay.classList.add('hidden');
                        if (priceDiscountedDisplay) priceDiscountedDisplay.textContent = `$ ${formatMoney(precioDescTradicional)} MXN`;
                        if (priceOriginal) priceOriginal.textContent = `$ ${formatMoney(precioRaw)}`;
                        if (priceBadgeDisplay) priceBadgeDisplay.textContent = `-${Math.round(descPct)}%`;
                        if (priceSavingsText) {
                            priceSavingsText.classList.remove('hidden');
                            priceSavingsText.textContent = `¡Ahorras $${formatMoney(ahorroTradicional)} MXN!`;
                        }
                    } else {
                        if (priceDiscountWrapper) priceDiscountWrapper.classList.add('hidden');
                        if (priceMainDisplay) {
                            priceMainDisplay.classList.remove('hidden');
                            priceMainDisplay.textContent = `$ ${formatMoney(precioRaw)} MXN`;
                        }
                        if (priceSavingsText) priceSavingsText.classList.add('hidden');
                    }
                }

                const mobilePriceSpan = document.querySelector('#form-add-to-cart-mobile')?.previousElementSibling?.querySelector('.text-zinc-950');
                if (mobilePriceSpan) {
                    mobilePriceSpan.textContent = `$ ${formatMoney(priceContadoEl ? precioContado : precioDescTradicional)} MXN`;
                }
            }

            // Actualizar apariencia visual de botones de subartículos
            document.querySelectorAll('.subarticulo-btn').forEach(b => {
                b.className = 'subarticulo-btn relative flex flex-col items-center p-2 sm:p-2.5 rounded-xl border border-zinc-200/90 bg-white transition-all cursor-pointer hover:border-zinc-400 group';
            });

            btn.className = 'subarticulo-btn relative flex flex-col items-center p-2 sm:p-2.5 rounded-xl border-2 border-zinc-950 bg-zinc-50 shadow-xs ring-1 ring-zinc-950/20 transition-all cursor-pointer group';

            // Estado visual Agotado y Última Pieza (Mutuamente Excluyentes)
            const productoGeneralAgotado = {{ $producto->agotado ? 'true' : 'false' }};
            const productoGeneralUltimaPieza = {{ $producto->ultima_pieza ? 'true' : 'false' }};
            const isAgotado = productoGeneralAgotado || (btn.dataset.agotado === '1');
            const isUltimaPieza = !isAgotado && (productoGeneralUltimaPieza || (btn.dataset.ultimaPieza === '1'));

            // Actualizar Badge Última Pieza en título
            const ultimaPiezaBadge = document.getElementById('badge-ultima-pieza-display');
            if (ultimaPiezaBadge) {
                if (isUltimaPieza) {
                    ultimaPiezaBadge.classList.remove('hidden');
                } else {
                    ultimaPiezaBadge.classList.add('hidden');
                }
            }

            // Actualizar Badge Agotado general en título
            const agotadoGeneralBadge = document.getElementById('badge-agotado-general-display');
            if (agotadoGeneralBadge) {
                if (isAgotado) {
                    agotadoGeneralBadge.classList.remove('hidden');
                } else {
                    agotadoGeneralBadge.classList.add('hidden');
                }
            }

            // Actualizar Insignia de Stock
            const badgeAvail = document.getElementById('stock-badge-available');
            const badgeSold = document.getElementById('stock-badge-soldout');
            if (badgeAvail && badgeSold) {
                if (isAgotado) {
                    badgeAvail.classList.add('hidden');
                    badgeSold.classList.remove('hidden');
                } else {
                    badgeAvail.classList.remove('hidden');
                    badgeSold.classList.add('hidden');
                    if (isUltimaPieza) {
                        badgeAvail.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-zinc-900 text-white border border-zinc-900';
                        badgeAvail.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-white mr-1.5 animate-ping"></span>Última Pieza en stock';
                    } else {
                        badgeAvail.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-zinc-100 text-zinc-800 border border-zinc-200/80';
                        badgeAvail.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-zinc-900 mr-1.5"></span>En stock';
                    }
                }
            }

            // Bloquear / Desbloquear botón Añadir al Carrito (Desktop)
            const btnSubmit = document.getElementById('btn-add-to-cart-submit');
            const qtyInput = document.getElementById('cantidad');
            const qtyBtns = document.querySelectorAll('.qty-control-btn');

            if (btnSubmit) {
                if (isAgotado) {
                    btnSubmit.disabled = true;
                    btnSubmit.className = 'flex-grow bg-zinc-200 text-zinc-400 cursor-not-allowed pointer-events-none text-xs sm:text-sm font-bold uppercase tracking-wider h-12 px-4 sm:px-8 rounded-xl transition-colors flex items-center justify-center space-x-2';
                    btnSubmit.innerHTML = `
                        <svg class="w-4 h-4 text-zinc-400 hidden sm:inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                        <span>Agotado</span>
                    `;
                } else {
                    btnSubmit.disabled = false;
                    btnSubmit.className = 'flex-grow bg-zinc-950 hover:bg-black text-white shadow-xs text-xs sm:text-sm font-bold uppercase tracking-wider h-12 px-4 sm:px-8 rounded-xl transition-all flex items-center justify-center space-x-2';
                    btnSubmit.innerHTML = `
                        <svg class="w-4 h-4 text-white hidden sm:inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <span>Añadir al Carrito</span>
                    `;
                }
            }

            // Bloquear / Desbloquear botón Añadir al Carrito (Móvil)
            const btnSubmitMobile = document.getElementById('btn-add-to-cart-mobile-submit');
            if (btnSubmitMobile) {
                if (isAgotado) {
                    btnSubmitMobile.disabled = true;
                    btnSubmitMobile.className = 'bg-zinc-200 text-zinc-400 cursor-not-allowed pointer-events-none text-xs font-bold px-4 py-2.5 rounded-xl uppercase tracking-wider whitespace-nowrap';
                    btnSubmitMobile.innerHTML = '<span>🚫 Agotado</span>';
                } else {
                    btnSubmitMobile.disabled = false;
                    btnSubmitMobile.className = 'bg-zinc-950 hover:bg-black text-white shadow-xs text-xs font-bold px-4 py-2.5 rounded-xl uppercase tracking-wider whitespace-nowrap';
                    btnSubmitMobile.innerHTML = '<span>🛒 Añadir</span>';
                }
            }

            // Deshabilitar selector de cantidad si está agotado
            if (qtyInput) {
                qtyInput.disabled = isAgotado;
            }
            qtyBtns.forEach(qb => qb.disabled = isAgotado);
        }

        function switchProductAcabado(key) {
            const btn = document.getElementById('swatch-btn-' + key);
            if (!btn) return;

            const acabadoNombre = btn.dataset.nombre;
            const muebleImagen = btn.dataset.muebleImagen;

            const mainImg = document.getElementById('main-product-image');
            const selectedLabel = document.getElementById('selected-color-label');
            const subTitleLabel = document.getElementById('selected-subarticulo-nombre');
            const hiddenColorInput = document.getElementById('input-color-seleccionado');

            if (mainImg) {
                const targetSrc = (muebleImagen && muebleImagen.trim() !== '') 
                    ? muebleImagen 
                    : mainImg.dataset.originalSrc;

                mainImg.style.opacity = '0';
                setTimeout(() => {
                    mainImg.src = targetSrc;
                    mainImg.style.opacity = '1';
                }, 150);
            }

            if (subTitleLabel) {
                subTitleLabel.textContent = acabadoNombre;
            }

            if (selectedLabel) {
                selectedLabel.textContent = acabadoNombre;
            }

            if (hiddenColorInput) {
                hiddenColorInput.value = acabadoNombre;
            }

            // Actualizar apariencia visual de botones de acabado
            document.querySelectorAll('.color-swatch-btn').forEach(b => {
                b.className = 'color-swatch-btn relative flex flex-col items-center p-2 rounded-xl border border-zinc-200 bg-white transition-all cursor-pointer hover:border-zinc-400';
            });

            btn.className = 'color-swatch-btn relative flex flex-col items-center p-2 rounded-xl border-2 border-zinc-950 bg-zinc-50 shadow-xs ring-1 ring-zinc-950/20 transition-all cursor-pointer';
        }

        // Retrocompatibilidad
        function switchProductColor(key) {
            switchProductAcabado(key);
        }

        let mesesMsiDetalleActual = {{ $maxMesesMsiDetalle ?? 12 }};

        function seleccionarMesesMsiDetalle(meses, event) {
            if (event) event.stopPropagation();
            mesesMsiDetalleActual = meses;

            seleccionarModalidadDetalle('msi');

            const inputDesktop = document.getElementById('input-meses-msi-detalle');
            const inputMobile = document.getElementById('input-meses-msi-detalle-mobile');
            if (inputDesktop) inputDesktop.value = meses;
            if (inputMobile) inputMobile.value = meses;

            // Actualizar apariencia de los botones de plazos
            [3, 6, 9, 12].forEach(m => {
                const btn = document.getElementById('btn-msi-det-' + m);
                if (btn) {
                    if (m === meses) {
                        btn.className = 'cursor-pointer bg-zinc-950 border-2 border-zinc-950 rounded-lg py-1 px-0.5 shadow-xs transition-all text-white';
                        const spans = btn.querySelectorAll('span');
                        if (spans[0]) spans[0].className = 'block text-[8.5px] text-zinc-300 font-bold uppercase font-sans';
                        if (spans[1]) spans[1].className = 'text-[10px] text-white font-bold font-sans block';
                    } else {
                        btn.className = 'cursor-pointer bg-white border border-zinc-200 hover:border-zinc-400 rounded-lg py-1 px-0.5 transition-all text-zinc-900';
                        const spans = btn.querySelectorAll('span');
                        if (spans[0]) spans[0].className = 'block text-[8.5px] text-zinc-500 uppercase font-sans';
                        if (spans[1]) spans[1].className = 'text-[10px] text-zinc-900 font-sans font-bold block';
                    }
                }
            });

            // Actualizar gran display de precio mensual
            let valElem = null;
            if (meses === 3) valElem = document.getElementById('price-msi-3-display');
            else if (meses === 6) valElem = document.getElementById('price-msi-6-display');
            else if (meses === 9) valElem = document.getElementById('price-msi-9-display');
            else if (meses === 12) valElem = document.getElementById('price-msi-12-sub-display');

            const mainMsiDisplay = document.getElementById('price-msi-12-display');
            const labelQuota = document.getElementById('price-msi-quota-label');
            if (valElem && mainMsiDisplay) {
                mainMsiDisplay.textContent = valElem.textContent;
            }
            if (labelQuota) {
                labelQuota.textContent = `/ mes (${meses} MSI)`;
            }
        }

        function seleccionarModalidadDetalle(tipo) {
            const cardContado = document.getElementById('card-detalle-contado');
            const cardMsi = document.getElementById('card-detalle-msi');
            const inputDesktop = document.getElementById('input-tipo-pago-detalle');
            const inputMobile = document.getElementById('input-tipo-pago-detalle-mobile');
            const badgeContado = document.getElementById('badge-check-contado');
            const badgeMsi = document.getElementById('badge-check-msi');

            if (inputDesktop) inputDesktop.value = tipo;
            if (inputMobile) inputMobile.value = tipo;

            if (tipo === 'msi') {
                if (cardMsi) {
                    cardMsi.className = 'relative bg-zinc-50/70 border-2 border-zinc-950 rounded-2xl p-4 shadow-xs transition-all cursor-pointer flex flex-col justify-between ring-1 ring-zinc-950/10';
                }
                if (cardContado) {
                    cardContado.className = 'relative bg-white border border-zinc-200 rounded-2xl p-4 shadow-2xs transition-all hover:border-zinc-400 cursor-pointer flex flex-col justify-between';
                }
                if (badgeMsi) badgeMsi.classList.remove('hidden');
                if (badgeContado) badgeContado.classList.add('hidden');
            } else {
                if (cardContado) {
                    cardContado.className = 'relative bg-zinc-50/70 border-2 border-zinc-950 rounded-2xl p-4 shadow-xs transition-all cursor-pointer flex flex-col justify-between ring-1 ring-zinc-950/10';
                }
                if (cardMsi) {
                    cardMsi.className = 'relative bg-white border border-zinc-200 rounded-2xl p-4 shadow-2xs transition-all hover:border-zinc-400 cursor-pointer flex flex-col justify-between';
                }
                if (badgeContado) badgeContado.classList.remove('hidden');
                if (badgeMsi) badgeMsi.classList.add('hidden');
            }
        }
    </script>
@endsection
