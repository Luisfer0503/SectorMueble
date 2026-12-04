@extends('layouts.admin')

@section('contenido')
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-6 border-b border-zinc-200 mb-8 gap-4">
        <div>
            <h1 class="serif-title text-3xl font-bold text-zinc-950">Promociones del Mes</h1>
            <p class="text-zinc-500 text-sm mt-1">Crea campañas con descuentos de Pago de Contado y Pago a Meses (MSI) y elige cuál colocar activa en la tienda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.productos') }}" class="bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold uppercase tracking-wider px-5 py-3 rounded-xl transition-colors">
                Ver Catálogo de Muebles
            </a>
            <a href="{{ route('admin.promociones.crear') }}" class="bg-amber-800 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider px-6 py-3 rounded-xl shadow transition-colors flex items-center gap-2">
                <span>+ Crear Nueva Promoción</span>
            </a>
        </div>
    </div>

    <!-- Panel Superior: Selector Rápido de Promoción del Mes + Estado Actual -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
        <!-- Estado de la Promoción Activa Actual -->
        <div class="lg:col-span-7 bg-white border {{ $promocionActiva ? 'border-emerald-300 ring-1 ring-emerald-500/20' : 'border-zinc-200' }} rounded-2xl p-6 shadow-sm flex flex-col justify-between">
            @if($promocionActiva)
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-900 border border-emerald-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            Promoción Activa en Tienda
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                            📅 {{ $promocionActiva->mes_nombre }}
                        </span>
                    </div>

                    <h2 class="serif-title text-2xl font-bold text-zinc-950">{{ $promocionActiva->nombre }}</h2>
                    @if($promocionActiva->descripcion)
                        <p class="text-xs text-zinc-500 mt-1 leading-relaxed">{{ $promocionActiva->descripcion }}</p>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                        <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block">Muebles Seleccionados ({{ $promocionActiva->productos_count ?? $promocionActiva->productos()->count() }})</span>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-zinc-900 text-white text-xs font-extrabold">
                                    Contado: -{{ $promocionActiva->porcentaje_contado }}%
                                </span>
                                @if($promocionActiva->tieneMsi())
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-950 border border-amber-300 text-xs font-extrabold">
                                        MSI: -{{ $promocionActiva->porcentaje_msi }}% ({{ implode(', ', $promocionActiva->meses_msi_lista) }}m)
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-zinc-200 text-zinc-600 text-xs font-bold">
                                        Sin MSI
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block">Resto del Catálogo</span>
                            <div class="mt-1.5">
                                @if($promocionActiva->aplica_a_todos)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-900 text-xs font-extrabold">
                                            Contado: -{{ $promocionActiva->porcentaje_contado_general }}%
                                        </span>
                                        @if($promocionActiva->tieneMsiGeneral())
                                            <span class="px-2.5 py-1 rounded-lg bg-blue-100 text-blue-900 text-xs font-extrabold">
                                                MSI: -{{ $promocionActiva->porcentaje_msi_general }}%
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-lg bg-zinc-200 text-zinc-600 text-xs font-bold">
                                                Sin MSI (Solo Contado)
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs font-semibold text-zinc-600">Solo aplica a los muebles seleccionados (el resto mantiene precio regular).</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-zinc-100 flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.promociones.editar', $promocionActiva->id) }}" class="bg-zinc-900 hover:bg-black text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 rounded-xl transition-colors">
                        Editar Promoción Activa
                    </a>
                    <form action="{{ route('admin.promociones.desactivar', $promocionActiva->id) }}" method="POST" onsubmit="return confirm('¿Deseas desactivar la promoción actual? La tienda volverá a mostrar precios regulares.')">
                        @csrf
                        <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold uppercase tracking-wider px-4 py-2.5 rounded-xl transition-colors cursor-pointer">
                            Desactivar Promoción
                        </button>
                    </form>
                </div>
            @else
                <div class="flex flex-col justify-center h-full py-4">
                    <span class="inline-flex w-fit items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-zinc-100 text-zinc-600 border border-zinc-200 mb-3">
                        Sin Promoción Mensual Activa
                    </span>
                    <h2 class="serif-title text-xl font-bold text-zinc-900">La tienda muestra actualmente precios regulares</h2>
                    <p class="text-xs text-zinc-500 mt-1">Selecciona una promoción existente en el panel de la derecha o crea una nueva para aplicarla al instante en toda la tienda.</p>
                </div>
            @endif
        </div>

        <!-- Selector Rápido para Colocar Promoción del Mes -->
        <div class="lg:col-span-5 bg-zinc-950 text-white rounded-2xl p-6 shadow-md flex flex-col justify-between">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Selector del Mes</span>
                <h3 class="serif-title text-xl font-bold text-white mt-1">¿Qué promoción colocar ahora?</h3>
                <p class="text-xs text-zinc-400 mt-1">Cambia con un clic la promoción vigente en la tienda. Los precios de Contado y MSI se actualizarán automáticamente en catálogo, ficha de producto, carrito y checkout.</p>

                <form action="{{ route('admin.promociones.seleccionar_mes') }}" method="POST" class="mt-5 space-y-3">
                    @csrf
                    <div>
                        <label for="selector_promocion_id" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-300 mb-1.5">
                            Promoción a colocar en la tienda
                        </label>
                        <select name="promocion_id" id="selector_promocion_id" class="w-full bg-zinc-900 border border-zinc-700 text-white text-xs font-semibold rounded-xl px-3.5 py-3 focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="ninguna" {{ !$promocionActiva ? 'selected' : '' }}>
                                — Ninguna (Mostrar precios regulares sin campaña) —
                            </option>
                            @foreach($todasLasPromociones as $pOpt)
                                <option value="{{ $pOpt->id }}" {{ ($promocionActiva && $promocionActiva->id === $pOpt->id) ? 'selected' : '' }}>
                                    {{ $pOpt->activa ? '● [ACTIVA] ' : '' }}{{ $pOpt->nombre }} ({{ $pOpt->mes_nombre }}) — {{ $pOpt->porcentaje_contado }}% Contado / {{ $pOpt->porcentaje_msi }}% MSI
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full bg-amber-500 hover:bg-amber-400 text-zinc-950 text-xs font-extrabold uppercase tracking-wider py-3 px-4 rounded-xl shadow transition-colors cursor-pointer">
                        Aplicar Promoción Seleccionada
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Filtro por Mes -->
    <div class="bg-white border border-zinc-200 rounded-2xl p-4 shadow-xs mb-6 flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold text-zinc-500 mr-1">Filtrar por Mes:</span>
        <a href="{{ route('admin.promociones') }}" class="px-3 py-1 rounded-full text-xs font-bold transition-all {{ !request('mes') ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}">
            Todos ({{ $todasLasPromociones->count() }})
        </a>
        @foreach($meses as $numMes => $nombreMes)
            <a href="{{ route('admin.promociones', ['mes' => $numMes]) }}" class="px-3 py-1 rounded-full text-xs font-bold transition-all {{ (int)request('mes') === $numMes ? 'bg-amber-800 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}">
                {{ $nombreMes }}
            </a>
        @endforeach
    </div>

    <!-- Listado de Promociones -->
    @if($promociones->isEmpty())
        <div class="bg-white border border-zinc-200 rounded-2xl p-16 text-center shadow-xs">
            <span class="text-4xl block mb-3">🏷️</span>
            <h3 class="text-base font-bold text-zinc-900">No hay promociones registradas{{ request('mes') ? ' para ' . ($meses[(int)request('mes')] ?? '') : '' }}</h3>
            <p class="text-xs text-zinc-500 mt-1 mb-5">Crea tu primera promoción mensual eligiendo porcentajes de contado, pago a meses y los muebles participantes.</p>
            <a href="{{ route('admin.promociones.crear') }}" class="inline-flex items-center bg-amber-800 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider px-6 py-3 rounded-xl shadow transition-colors">
                + Crear Promoción
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($promociones as $promo)
                <div class="bg-white border {{ $promo->activa ? 'border-emerald-400 ring-2 ring-emerald-500/15 shadow-md' : 'border-zinc-200 shadow-xs' }} rounded-2xl p-6 flex flex-col justify-between transition-all hover:shadow-md">
                    <div>
                        <!-- Encabezado Tarjeta -->
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    @if($promo->activa)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-900 border border-emerald-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                            Activa en Tienda
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-zinc-100 text-zinc-500 border border-zinc-200">
                                            Inactiva
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                        📅 {{ $promo->mes_nombre }}
                                    </span>
                                </div>
                                <h3 class="serif-title text-xl font-bold text-zinc-950">{{ $promo->nombre }}</h3>
                            </div>
                        </div>

                        @if($promo->descripcion)
                            <p class="text-xs text-zinc-500 mt-1.5 line-clamp-2">{{ $promo->descripcion }}</p>
                        @endif

                        <!-- Descuentos configurados -->
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="bg-zinc-50 border border-zinc-200/80 rounded-xl p-3">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block">Pago de Contado</span>
                                <span class="text-xl font-black text-zinc-950 font-sans block mt-0.5">-{{ $promo->porcentaje_contado }}%</span>
                                @if($promo->aplica_a_todos)
                                    <span class="text-[10px] text-emerald-700 font-semibold block mt-0.5">General resto: -{{ $promo->porcentaje_contado_general }}%</span>
                                @else
                                    <span class="text-[10px] text-zinc-400 block mt-0.5">Solo en seleccionados</span>
                                @endif
                            </div>

                            <div class="bg-zinc-50 border border-zinc-200/80 rounded-xl p-3">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block">Pago a Meses (MSI)</span>
                                @if($promo->tieneMsi())
                                    <span class="text-xl font-black text-amber-900 font-sans block mt-0.5">-{{ $promo->porcentaje_msi }}%</span>
                                    <span class="text-[10px] text-zinc-600 font-semibold block mt-0.5">
                                        Plazos: {{ implode(', ', $promo->meses_msi_lista) }} MSI
                                        @if($promo->aplica_a_todos)
                                            · {{ $promo->tieneMsiGeneral() ? 'Resto: -' . $promo->porcentaje_msi_general . '%' : 'Solo seleccionados' }}
                                        @endif
                                    </span>
                                @else
                                    <span class="text-sm font-bold text-zinc-400 block mt-1.5">Deshabilitado</span>
                                @endif
                            </div>
                        </div>

                        <!-- Muebles seleccionados -->
                        <div class="mt-4 pt-3 border-t border-zinc-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold text-zinc-600">
                                    Muebles seleccionados: <strong class="text-zinc-950">{{ $promo->productos_count }}</strong>
                                    @if($promo->aplica_a_todos)
                                        <span class="text-emerald-700 font-semibold">(+ Todo el catálogo con % general)</span>
                                    @endif
                                </span>
                            </div>

                            @if($promo->productos->isNotEmpty())
                                <div class="flex items-center flex-wrap gap-1.5">
                                    @foreach($promo->productos->take(6) as $prodThumb)
                                        <span class="inline-flex items-center gap-1.5 bg-zinc-50 border border-zinc-200 rounded-lg pr-2 pl-1 py-0.5 text-[11px] font-medium text-zinc-700">
                                            <img src="{{ $prodThumb->imagen_url }}" alt="{{ $prodThumb->nombre }}" class="w-5 h-5 rounded object-cover">
                                            <span class="max-w-[120px] truncate">{{ $prodThumb->nombre }}</span>
                                        </span>
                                    @endforeach
                                    @if($promo->productos_count > 6)
                                        <span class="text-[11px] font-bold text-amber-900 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-lg">
                                            +{{ $promo->productos_count - 6 }} más
                                        </span>
                                    @endif
                                </div>
                            @else
                                <p class="text-[11px] text-zinc-400 italic">Sin muebles especiales seleccionados (aplica descuento general al catálogo).</p>
                            @endif
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="mt-5 pt-4 border-t border-zinc-100 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            @if(!$promo->activa)
                                <form action="{{ route('admin.promociones.activar', $promo->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2 rounded-xl shadow-xs transition-colors cursor-pointer">
                                        Colocar en Tienda
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('admin.promociones.desactivar', $promo->id) }}" method="POST" onsubmit="return confirm('¿Desactivar esta promoción en la tienda?')">
                                    @csrf
                                    <button type="submit" class="bg-zinc-100 hover:bg-zinc-200 text-zinc-700 text-xs font-bold uppercase tracking-wider px-4 py-2 rounded-xl transition-colors cursor-pointer">
                                        Desactivar
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('admin.promociones.editar', $promo->id) }}" class="bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold uppercase tracking-wider px-4 py-2 rounded-xl transition-colors">
                                Editar
                            </a>
                        </div>

                        <form action="{{ route('admin.promociones.eliminar', $promo->id) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar la promoción &quot;{{ addslashes($promo->nombre) }}&quot;?')">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-800 hover:underline px-2 py-1 cursor-pointer">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
