{{-- Partial: grid de productos del catálogo --}}
{{-- Se usa tanto en la carga inicial como en respuestas AJAX --}}

<div id="productos-wrapper" class="transition-opacity duration-200">

    @if($productos->isEmpty())
        {{-- Estado vacío --}}
        <div class="flex flex-col items-center justify-center py-24 bg-white border border-zinc-200 rounded-2xl text-center px-8">
            <div class="w-16 h-16 bg-zinc-100 rounded-full flex items-center justify-center mb-4">
                <svg class="h-8 w-8 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-zinc-900">Sin resultados</h3>
            <p class="mt-1 text-zinc-500 text-sm max-w-xs">No encontramos muebles con esos criterios. Prueba cambiando los filtros.</p>
        </div>

    @else

        {{-- Contador oculto para JS --}}
        <span id="span-total" class="hidden">{{ $productos->total() }}</span>

        {{-- Grid de productos (2 columnas en móviles, 3 en desktop) --}}
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6">
            @foreach($productos as $producto)
                @php
                    $promoObjGrid = \App\Models\Promocion::getActiva();
                    $prodTienePromo = $producto->tienePromoMensualActiva();
                    $prodTieneMsi = $producto->tieneMsiActivo();
                    $maxMsiGrid = $promoObjGrid?->max_meses_msi ?? 12;
                    $tieneDescuento = ($prodTienePromo && $producto->porcentaje_descuento_contado > 0) || (!$prodTienePromo && $producto->tieneDescuento());
                    $precioVenta = $prodTienePromo ? $producto->precio_contado : ($producto->tieneDescuento() ? $producto->precio_descuento : $producto->precio);
                    $pctDescuento = $prodTienePromo ? $producto->porcentaje_descuento_contado : $producto->porcentaje_descuento;
                    $esUltimaPiezaProd = (bool)($producto->isUltimaPieza() || $producto->ultima_pieza);
                    $detallesActivos = $producto->detalles ? $producto->detalles->where('activo', true) : collect();
                    $primerDetalleActivo = $detallesActivos->first();
                    $inicialCardAgotado = (bool)($producto->isAgotado() || $producto->agotado || ($primerDetalleActivo && $primerDetalleActivo->agotado) || $producto->stock <= 0);
                @endphp
                <article class="group relative bg-white flex flex-col border border-zinc-200/80 rounded-2xl overflow-hidden shadow-xs hover:border-zinc-300 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1">

                    {{-- Imagen Limpia y Visible (Estilo Williams-Sonoma) --}}
                    <div class="relative w-full h-48 sm:h-64 bg-zinc-50 overflow-hidden">
                        <a href="{{ route('productos.detalle', $producto->id) }}" class="block w-full h-full">
                            {{-- Foto 1 (Principal) --}}
                            <img
                                id="img-prod-{{ $producto->id }}"
                                src="{{ $producto->imagen_url }}"
                                alt="{{ $producto->nombre }}"
                                loading="lazy"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                            >

                            {{-- Foto 2 (Secundaria en Hover) --}}
                            @if($producto->imagen_secundaria_url)
                                <img
                                    id="sec-img-prod-{{ $producto->id }}"
                                    src="{{ $producto->imagen_secundaria_url }}"
                                    alt="{{ $producto->nombre }} (Secundaria)"
                                    loading="lazy"
                                    class="absolute inset-0 w-full h-full object-cover opacity-0 group-hover:opacity-100 group-hover:scale-105 transition-all duration-500 ease-out"
                                >
                            @endif
                        </a>

                        {{-- Insignia sutil solo si es estrictamente necesario --}}
                        @if($inicialCardAgotado)
                            <div class="absolute top-2.5 left-2.5 z-10">
                                <span class="bg-zinc-900/85 backdrop-blur-xs text-white text-[8.5px] sm:text-[9px] font-semibold tracking-wider uppercase px-2 py-0.5 rounded shadow-xs">
                                    Agotado
                                </span>
                            </div>
                        @elseif($esUltimaPiezaProd)
                            <div class="absolute top-2.5 left-2.5 z-10">
                                <span class="bg-amber-950/80 backdrop-blur-xs text-amber-100 text-[8.5px] sm:text-[9px] font-semibold tracking-wider uppercase px-2 py-0.5 rounded shadow-xs">
                                    Última Pieza
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- Info del producto --}}
                    <div class="p-3.5 sm:p-5 flex-grow flex flex-col justify-between">
                        <div>
                            {{-- Categoría estilo Williams-Sonoma --}}
                            <span class="text-[10px] sm:text-[11px] font-semibold text-zinc-500 uppercase tracking-widest block truncate mb-1">
                                {{ $producto->categoria }}
                            </span>

                            {{-- Nombre del Mueble --}}
                            <h3 class="text-xs sm:text-[15px] font-medium text-zinc-900 leading-snug line-clamp-2 min-h-[2.25rem] sm:min-h-[2.5rem]">
                                <a href="{{ route('productos.detalle', $producto->id) }}" class="hover:text-amber-850 transition-colors">
                                    {{ $producto->nombre }}
                                </a>
                            </h3>

                            {{-- Precios estilo Williams-Sonoma: Rojo elegante para oferta + precio original tachado en gris --}}
                            <div class="mt-2.5">
                                @if($tieneDescuento)
                                    <div class="flex items-baseline flex-wrap gap-x-1.5 sm:gap-x-2">
                                        <span class="text-sm sm:text-base font-bold text-red-700 font-sans tracking-tight">
                                            $ {{ number_format($precioVenta, 2, '.', ',') }}
                                        </span>
                                        <span class="text-[11px] sm:text-xs text-zinc-400 line-through font-normal font-sans">
                                            $ {{ number_format($producto->precio, 2, '.', ',') }}
                                        </span>
                                        @if($pctDescuento > 0)
                                            <span class="text-[11px] sm:text-xs font-semibold text-red-700 font-sans">
                                                (-{{ $pctDescuento }}%)
                                            </span>
                                        @endif
                                    </div>
                                    @if($prodTieneMsi)
                                        <p class="text-[10px] sm:text-[11px] text-zinc-500 mt-0.5 font-sans">
                                            o {{ $maxMsiGrid }} MSI de <strong class="font-semibold text-zinc-700">$ {{ number_format($producto->getMensualidadMsi($maxMsiGrid), 2, '.', ',') }}</strong>
                                        </p>
                                    @endif
                                @else
                                    <div class="flex items-baseline">
                                        <span class="text-sm sm:text-base font-bold text-zinc-900 font-sans tracking-tight">
                                            $ {{ number_format($producto->precio, 2, '.', ',') }}
                                        </span>
                                    </div>
                                    @if($prodTieneMsi)
                                        <p class="text-[10px] sm:text-[11px] text-zinc-500 mt-0.5 font-sans">
                                            o {{ $maxMsiGrid }} MSI de <strong class="font-semibold text-zinc-700">$ {{ number_format($producto->getMensualidadMsi($maxMsiGrid), 2, '.', ',') }}</strong>
                                        </p>
                                    @endif
                                @endif
                            </div>

                            {{-- Combinaciones / Acabados disponibles (sutiles y limpios) --}}
                            @if($detallesActivos->count() > 1)
                                <div class="mt-2.5 pt-2 border-t border-zinc-100 flex items-center gap-1.5 overflow-x-auto py-1 scrollbar-none">
                                    @foreach($detallesActivos as $idx => $det)
                                        <button
                                            type="button"
                                            title="{{ $det->nombre }} {{ $det->agotado ? '(Agotado)' : '' }}"
                                            data-agotado="{{ $det->agotado ? '1' : '0' }}"
                                            data-ultima-pieza="{{ $det->ultima_pieza ? '1' : '0' }}"
                                            onclick="event.stopPropagation(); cambiarImagenCard(this, 'img-prod-{{ $producto->id }}', '{{ $det->imagen_url }}', '{{ $det->id }}', 'form-add-{{ $producto->id }}')"
                                            class="btn-var-thumb relative w-6 h-6 sm:w-7 sm:h-7 rounded-full overflow-hidden border-2 transition-all duration-200 shrink-0 focus:outline-none {{ $idx === 0 ? 'border-zinc-800 ring-1 ring-zinc-400' : 'border-zinc-200 hover:border-zinc-500' }}">
                                            <img src="{{ $det->imagen_url }}" alt="{{ $det->nombre }}" class="w-full h-full object-cover">
                                            @if($det->agotado)
                                                <div class="absolute inset-0 bg-black/50 flex items-center justify-center">
                                                    <span class="text-[6px] text-white font-bold">✕</span>
                                                </div>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Barra de acción inferior --}}
                        <div class="mt-3.5 pt-3 border-t border-zinc-100 flex items-center justify-between">
                            <a href="{{ route('productos.detalle', $producto->id) }}" class="text-[11px] sm:text-xs font-semibold text-zinc-600 hover:text-amber-850 transition-colors inline-flex items-center gap-1">
                                <span>Ver detalle</span>
                                <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>

                            <form
                                id="form-add-{{ $producto->id }}"
                                action="{{ route('carrito.agregar', $producto->id) }}"
                                method="POST"
                                data-nombre="{{ $producto->nombre }}"
                                data-img="{{ $producto->imagen_url }}"
                                data-prod-agotado="{{ $producto->agotado ? '1' : '0' }}"
                                onsubmit="if(this.querySelector('button[type=submit]')?.disabled) { return false; } return window.SM && window.SM.agregarCarrito(event, this)">
                                @csrf
                                <input type="hidden" name="subarticulo_id" value="{{ $detallesActivos->first()->id ?? '' }}">
                                <button type="submit"
                                    id="btn-card-add-{{ $producto->id }}"
                                    {{ $inicialCardAgotado ? 'disabled' : '' }}
                                    aria-label="Añadir {{ $producto->nombre }} al carrito"
                                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center transition-all duration-200 {{ $inicialCardAgotado ? 'bg-zinc-100 text-zinc-300 cursor-not-allowed pointer-events-none' : 'bg-zinc-100 hover:bg-zinc-900 text-zinc-700 hover:text-white' }}"
                                    title="{{ $inicialCardAgotado ? 'Agotado' : 'Añadir al carrito' }}">
                                    @if($inicialCardAgotado)
                                        <span class="text-[8px] font-bold">✕</span>
                                    @else
                                        <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    @endif
                                </button>
                            </form>
                        </div>
                    </div>

                </article>
            @endforeach
        </div>

        <script>
        if (typeof window.cambiarImagenCard !== 'function') {
            window.cambiarImagenCard = function(btn, imgId, newSrc, subId, formId) {
                if (!newSrc || newSrc.trim() === '') return;

                const imgEl = document.getElementById(imgId);
                if (imgEl) {
                    imgEl.src = newSrc;
                    imgEl.setAttribute('src', newSrc);
                    imgEl.style.transition = 'opacity 0.15s ease-in-out, transform 0.15s ease-in-out';
                    imgEl.style.opacity = '0.4';
                    imgEl.style.transform = 'scale(0.97)';

                    setTimeout(() => {
                        imgEl.style.opacity = '1';
                        imgEl.style.transform = 'scale(1)';
                    }, 100);
                }

                const secImgEl = document.getElementById('sec-' + imgId);
                if (secImgEl) {
                    secImgEl.style.display = 'none';
                }

                if (formId) {
                    const formEl = document.getElementById(formId);
                    if (formEl) {
                        const subInput = formEl.querySelector('input[name="subarticulo_id"]');
                        if (subInput) subInput.value = subId;
                        formEl.setAttribute('data-img', newSrc);

                        const isProdAgotado = formEl.dataset.prodAgotado === '1';
                        const isSubAgotado = btn && btn.dataset.agotado === '1';
                        const btnAdd = formEl.querySelector('button[type="submit"]');
                        if (btnAdd) {
                            if (isProdAgotado || isSubAgotado) {
                                btnAdd.disabled = true;
                                btnAdd.className = 'w-full sm:w-auto flex items-center justify-center space-x-1.5 text-xs font-bold rounded-xl px-3.5 py-2.5 transition-all duration-300 bg-zinc-200 text-zinc-400 cursor-not-allowed pointer-events-none shadow-none';
                                btnAdd.innerHTML = '<span>Agotado</span>';
                            } else {
                                btnAdd.disabled = false;
                                btnAdd.className = 'w-full sm:w-auto flex items-center justify-center space-x-1.5 text-xs font-bold rounded-xl px-3.5 py-2.5 transition-all duration-300 bg-zinc-950 hover:bg-amber-800 text-white shadow active:scale-95 group/btn';
                                btnAdd.innerHTML = `
                                    <svg class="h-3.5 w-3.5 transition-transform group-hover/btn:rotate-90 duration-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>Añadir</span>
                                `;
                            }
                        }
                    }
                }

                if (btn) {
                    const parent = btn.closest('.flex') || btn.parentElement;
                    if (parent) {
                        parent.querySelectorAll('.btn-var-thumb').forEach(b => {
                            b.classList.remove('border-[#88674B]', 'border-amber-700', 'border-amber-800', 'ring-2', 'ring-[#88674B]/30', 'ring-[#88674B]/20', 'ring-amber-700/20', 'scale-105');
                            b.classList.add('border-zinc-200');
                        });
                        btn.classList.remove('border-zinc-200');
                        btn.classList.add('border-[#88674B]', 'ring-2', 'ring-[#88674B]/30', 'scale-105');
                    }
                }
            };
        }
        </script>

        {{-- Paginación --}}
        @if($productos->hasPages())
            <div class="mt-10">
                {{ $productos->links() }}
            </div>
        @endif

    @endif

</div>
