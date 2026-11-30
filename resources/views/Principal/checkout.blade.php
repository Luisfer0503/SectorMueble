@extends('layouts.app')

@section('titulo', 'Finalizar Compra | Sector Mueble')

@section('contenido')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-16">
        <h1 class="serif-title text-2xl sm:text-3xl font-bold text-zinc-950 mb-6 sm:mb-8 font-sans">Finalizar Compra</h1>

        <form id="checkout-form" action="{{ route('checkout.procesar') }}" method="POST" onsubmit="iniciarPagoStripe(event); return false;">
            @csrf
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-12">
                
                <!-- Formulario de Envío y Pago (Izquierda - Col 7) -->
                <div class="lg:col-span-7 space-y-6 sm:space-y-8">

                    <!-- Banner de Compra como Invitado y Opciones de Inicio de Sesión / Autocompletado -->
                    @guest
                    <div class="bg-gradient-to-r from-amber-50 to-orange-50/50 border border-amber-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-amber-200/60">
                            <div class="flex items-center space-x-2.5">
                                <span class="p-1.5 bg-[#88674B] text-white rounded-xl shadow-xs">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-xs sm:text-sm font-bold text-zinc-900">Comprando como Invitado</h3>
                                    <p class="text-[11px] text-zinc-600">Puedes finalizar tu pedido rápido sin crear contraseña, o iniciar sesión para autocompletar tus datos.</p>
                                </div>
                            </div>
                            <a href="{{ route('login') }}" class="text-xs font-bold text-[#88674B] hover:text-[#6e5138] underline shrink-0">
                                ¿Ya tienes cuenta? Inicia sesión
                            </a>
                        </div>

                        <!-- Botones de Acceso Rápido con Google y Facebook -->
                        <div class="mt-3.5 pt-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-500 mb-2">Autocompletar o iniciar sesión con tus redes:</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <a href="{{ route('social.redirect', 'google') }}?origen=checkout" class="flex items-center justify-center space-x-2 bg-white hover:bg-zinc-50 border border-zinc-300 text-zinc-800 text-xs font-bold py-2.5 px-3 rounded-xl shadow-2xs transition-all hover:border-zinc-400">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24">
                                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                    </svg>
                                    <span>Continuar con Google</span>
                                </a>
                                <a href="{{ route('social.redirect', 'facebook') }}?origen=checkout" class="flex items-center justify-center space-x-2 bg-[#1877F2] hover:bg-[#166fe5] text-white text-xs font-bold py-2.5 px-3 rounded-xl shadow-2xs transition-all">
                                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                    </svg>
                                    <span>Continuar con Facebook</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    @endguest

                    @auth
                    <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-2xl p-3.5 sm:p-4 flex items-center justify-between text-xs shadow-2xs">
                        <div class="flex items-center space-x-2.5 min-w-0">
                            <span class="w-2.5 h-2.5 bg-emerald-500 rounded-full shrink-0"></span>
                            <span class="text-zinc-700 truncate">Comprando como <strong class="text-zinc-900 font-bold">{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})</span>
                        </div>
                        <a href="{{ route('logout') }}" class="text-rose-600 hover:text-rose-800 font-semibold underline shrink-0 ml-2">
                            Cambiar de cuenta
                        </a>
                    </div>
                    @endauth

                    <!-- Paso 1: Datos de Contacto -->
                    <div class="bg-white border border-zinc-200 rounded-2xl p-4 sm:p-6 shadow-sm">
                        <div class="flex items-center space-x-3 mb-4 sm:mb-6">
                            <span class="bg-[#1E2440] text-white font-bold h-6 w-6 rounded-full flex items-center justify-center text-xs shadow-xs">1</span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-zinc-950 uppercase tracking-wider">Datos de Contacto</h2>
                                <p class="text-[11px] text-zinc-500">Información para confirmación de tu pago en la pasarela y coordinación de entrega.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="nombre_cliente" class="block text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nombre Completo *</label>
                                <input type="text" name="nombre_cliente" id="nombre_cliente" required value="{{ old('nombre_cliente', auth()->user()->name ?? '') }}" placeholder="Nombre y apellidos" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl text-base sm:text-sm px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-[#1E2440]">
                                @error('nombre_cliente')
                                    <span class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                            <div>
                                <label for="correo_cliente" class="block text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Correo Electrónico *</label>
                                <input type="email" name="correo_cliente" id="correo_cliente" required value="{{ old('correo_cliente', auth()->user()->email ?? '') }}" placeholder="Para recibir tu comprobante" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl text-base sm:text-sm px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-[#1E2440]">
                                <span class="text-[10.5px] text-zinc-400 mt-1 block">Aquí llegará tu recibo de pago y seguimiento.</span>
                                @error('correo_cliente')
                                    <span class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="telefono_cliente" class="block text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Teléfono móvil / WhatsApp *</label>
                                <input type="tel" name="telefono_cliente" id="telefono_cliente" required value="{{ old('telefono_cliente', auth()->user()->telefono ?? '') }}" placeholder="Ej. 2221234567" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl text-base sm:text-sm px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-[#1E2440]">
                                <span class="text-[10.5px] text-zinc-400 mt-1 block">Nos comunicaremos contigo para afinar los detalles de entrega.</span>
                                @error('telefono_cliente')
                                    <span class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Paso 2: Dirección de Envío -->
                    <div class="bg-white border border-zinc-200 rounded-2xl p-4 sm:p-6 shadow-sm">
                        <div class="flex items-center space-x-3 mb-4 sm:mb-6">
                            <span class="bg-[#1E2440] text-white font-bold h-6 w-6 rounded-full flex items-center justify-center text-xs shadow-xs">2</span>
                            <h2 class="text-sm sm:text-base font-bold text-zinc-950 uppercase tracking-wider">Dirección de Envío</h2>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-3">
                                <label for="direccion_envio" class="block text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Calle, número, piso y puerta</label>
                                <input type="text" name="direccion_envio" id="direccion_envio" required value="{{ old('direccion_envio') }}" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl text-base sm:text-sm px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-[#1E2440]">
                                @error('direccion_envio')
                                    <span class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ciudad" class="block text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Ciudad / Localidad</label>
                                <input type="text" name="ciudad" id="ciudad" required value="{{ old('ciudad', session('cobertura_info.municipio', '')) }}" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl text-base sm:text-sm px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-[#1E2440]">
                                @error('ciudad')
                                    <span class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                            <div>
                                <label for="codigo_postal" class="block text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Código Postal</label>
                                <input type="text" name="codigo_postal" id="codigo_postal" required maxlength="5" value="{{ old('codigo_postal', session('codigo_postal', '')) }}" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl text-base sm:text-sm px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-[#1E2440] font-mono font-bold">
                                <span id="cp-cobertura-status" class="text-xs font-semibold mt-1.5 hidden"></span>
                                @error('codigo_postal')
                                    <span class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="sm:col-span-3">
                                <label for="referencias" class="block text-xs font-semibold text-zinc-500 uppercase tracking-wider mb-1">Referencias de entrega <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                                <input type="text" name="referencias" id="referencias" value="{{ old('referencias') }}" placeholder="Ej. Entre calle Olivos y Sauces, fachada blanca con portón de madera" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl text-base sm:text-sm px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-[#1E2440]">
                            </div>

                    <!-- Mensaje Informativo de Envío a ancho completo debajo de todo el bloque de dirección -->
                            <div class="sm:col-span-3 mt-1 p-4 bg-[#1E2440] text-white border border-white/20 rounded-2xl text-xs flex items-start space-x-3 shadow-xs">
                                <div class="p-1.5 bg-white/20 text-white rounded-xl shrink-0 mt-0.5 shadow-2xs">
                                    <svg class="w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <span class="leading-relaxed font-medium">¡Queremos ayudarte a coordinar tu envío de la mejor manera! Nos comunicaremos contigo para dar seguimiento y afinar los detalles de entrega de tu pedido.</span>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 3: Facturación Electrónica SAT (Oculto temporalmente) -->
                    <div class="hidden bg-white border border-zinc-200 rounded-2xl p-4 sm:p-6 shadow-sm">
                        <div class="flex items-center space-x-3 mb-2">
                            <span class="bg-[#1E2440] text-white font-bold h-6 w-6 rounded-full flex items-center justify-center text-xs shadow-xs">3</span>
                            <h2 class="text-sm sm:text-base font-bold text-zinc-950 uppercase tracking-wider">Facturación Electrónica (SAT CFDI 4.0)</h2>
                        </div>

                        <div class="mt-3 pt-3 border-t border-zinc-100">
                            <label class="flex items-center space-x-3 cursor-pointer select-none">
                                <input type="checkbox" id="requiere_factura" name="requiere_factura" value="1" onchange="toggleFacturaSection()" class="h-4.5 w-4.5 text-[#4c6f4f] border-zinc-300 rounded focus:ring-[#4c6f4f]">
                                <span class="text-xs font-bold text-zinc-900">¿Requieres Factura Electrónica para esta compra?</span>
                            </label>

                            <div id="factura-fields" class="hidden mt-4 space-y-4 pt-4 border-t border-zinc-150">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-zinc-700 mb-1">RFC del Receptor *</label>
                                        <input type="text" id="rfc_receptor" name="rfc_receptor" placeholder="Ej. XAXX010101000" maxlength="13" class="w-full bg-zinc-50 text-xs px-3.5 py-2.5 rounded-xl border border-zinc-200 uppercase font-mono focus:ring-2 focus:ring-[#4c6f4f]/30">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-zinc-700 mb-1">Razón Social / Nombre Fiscal *</label>
                                        <input type="text" id="razon_social" name="razon_social" placeholder="Nombre completo o Empresa" class="w-full bg-zinc-50 text-xs px-3.5 py-2.5 rounded-xl border border-zinc-200 uppercase focus:ring-2 focus:ring-[#4c6f4f]/30">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-zinc-700 mb-1">Régimen Fiscal (SAT) *</label>
                                        <select id="regimen_fiscal" name="regimen_fiscal" class="w-full bg-zinc-50 text-xs px-3.5 py-2.5 rounded-xl border border-zinc-200 focus:ring-2 focus:ring-[#4c6f4f]/30">
                                            <option value="601">601 - General de Ley Personas Morales</option>
                                            <option value="605">605 - Sueldos y Salarios e Ingresos Asimilados</option>
                                            <option value="606">606 - Arrendamiento</option>
                                            <option value="612">612 - Personas Físicas con Actividades Empresariales</option>
                                            <option value="616" selected>616 - Sin obligaciones fiscales</option>
                                            <option value="625">625 - Actividades Empresariales con Plataformas Tecnológicas</option>
                                            <option value="626">626 - Régimen Simplificado de Confianza (RESICO)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-zinc-700 mb-1">Uso de CFDI *</label>
                                        <select id="uso_cfdi" name="uso_cfdi" class="w-full bg-zinc-50 text-xs px-3.5 py-2.5 rounded-xl border border-zinc-200 focus:ring-2 focus:ring-[#4c6f4f]/30">
                                            <option value="G01">G01 - Adquisición de mercancías</option>
                                            <option value="G03" selected>G03 - Gastos en general</option>
                                            <option value="S01">S01 - Sin efectos fiscales</option>
                                            <option value="CP01">CP01 - Pagos</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-zinc-700 mb-1">Código Postal Fiscal *</label>
                                        <input type="text" id="codigo_postal_fiscal" name="codigo_postal_fiscal" placeholder="CP Fiscal" maxlength="5" class="w-full bg-zinc-50 text-xs px-3.5 py-2.5 rounded-xl border border-zinc-200 focus:ring-2 focus:ring-[#4c6f4f]/30 font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-zinc-700 mb-1">Correo de Facturación *</label>
                                        <input type="email" id="correo_facturacion" name="correo_facturacion" value="{{ old('correo_cliente', auth()->user()->email ?? '') }}" placeholder="facturacion@correo.com" class="w-full bg-zinc-50 text-xs px-3.5 py-2.5 rounded-xl border border-zinc-200 focus:ring-2 focus:ring-[#4c6f4f]/30">
                                    </div>
                                </div>
                                <p class="text-[11px] text-zinc-500 italic">Tu comprobante fiscal será timbrado automáticamente y enviado a tu correo.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 3: Modalidad y Método de Pago Seguro (Stripe) -->
                    <div class="bg-white border border-zinc-200 rounded-2xl p-4 sm:p-6 shadow-sm">
                        <input type="hidden" name="tipo_pago" id="tipo_pago" value="{{ $tipoPagoInicial ?? 'contado' }}">
                        <input type="hidden" name="meses_msi" id="meses_msi" value="{{ $mesesMsiInicial ?? 12 }}">

                        @if($promoActiva ?? \App\Models\Producto::isCampanaPromocionalActiva())
                        <div class="flex items-center space-x-3 mb-4 sm:mb-6">
                            <span class="bg-[#1E2440] text-white font-bold h-6 w-6 rounded-full flex items-center justify-center text-xs shadow-xs">3</span>
                            <h2 class="text-sm sm:text-base font-bold text-zinc-950 uppercase tracking-wider">Elige tu Modalidad de Pago</h2>
                        </div>

                        {{-- Selector de Modalidad: Contado vs MSI --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                            {{-- Tarjeta Opción Contado --}}
                            <div id="card-opt-contado" onclick="seleccionarModalidadPago('contado')" class="relative border-2 border-emerald-600 bg-emerald-50/60 rounded-2xl p-4 cursor-pointer transition-all shadow-sm">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2.5">
                                        <input type="radio" name="radio_tipo_pago" id="radio_contado" value="contado" checked class="h-4 w-4 text-emerald-600 focus:ring-emerald-500">
                                        <span class="text-xs font-black uppercase text-emerald-950">Pago de Contado</span>
                                    </div>
                                    <span class="bg-rose-600 text-white text-[9.5px] font-black px-2 py-0.5 rounded shadow-xs uppercase">
                                        Hasta 50% OFF
                                    </span>
                                </div>
                                <div class="mt-2 pl-6">
                                    <span class="text-xl font-black text-emerald-900 font-sans block">$ {{ number_format($total, 2, '.', ',') }} <span class="text-xs font-semibold">MXN</span></span>
                                    <p class="text-[11px] text-zinc-600 mt-0.5">1 sola exhibición con tarjeta en Stripe.</p>
                                </div>
                            </div>

                            {{-- Tarjeta Opción Meses Sin Intereses --}}
                            <div id="card-opt-msi" onclick="seleccionarModalidadPago('msi')" class="relative border-2 border-zinc-200 bg-zinc-50/70 hover:border-emerald-400 rounded-2xl p-4 cursor-pointer transition-all">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2.5">
                                        <input type="radio" name="radio_tipo_pago" id="radio_msi" value="msi" class="h-4 w-4 text-emerald-600 focus:ring-emerald-500">
                                        <span class="text-xs font-black uppercase text-zinc-900">Meses Sin Intereses</span>
                                    </div>
                                    <span class="bg-[#1E2440] text-white border border-white/20 text-[9.5px] font-black px-2 py-0.5 rounded shadow-xs uppercase tracking-wider">
                                        Hasta 35% + MSI
                                    </span>
                                </div>
                                <div class="mt-2 pl-6">
                                    <span class="text-xl font-black text-emerald-900 font-sans block">$ {{ number_format($totalMsi, 2, '.', ',') }} <span class="text-xs font-semibold">MXN</span></span>
                                    <p class="text-[11px] text-zinc-600 mt-0.5">3, 6, 9 o 12 MSI con tarjetas participantes.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Desglose de Mensualidades Seleccionables (visible al elegir MSI) --}}
                        <div id="box-desglose-msi" class="hidden mb-5 bg-emerald-50/70 border border-emerald-200 rounded-2xl p-4 text-xs">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="font-extrabold text-emerald-950 block">Selecciona a cuántos meses deseas pagar en Stripe:</span>
                                <span class="text-[9.5px] text-zinc-500 font-bold uppercase tracking-wider">Toca tu plazo</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center font-sans font-bold">
                                <!-- 3 Meses -->
                                <button type="button" id="btn-msi-checkout-3" onclick="seleccionarMesesMsiCheckout(3)"
                                     class="cursor-pointer rounded-xl p-2.5 transition-all text-center flex flex-col justify-between {{ ($mesesMsiInicial ?? 12) == 3 ? 'border-2 border-emerald-600 bg-emerald-100/95 shadow-sm ring-2 ring-emerald-500/20' : 'bg-white border border-emerald-200/80 hover:border-emerald-400 hover:bg-emerald-50/50' }}">
                                    <span class="block text-[9px] uppercase font-bold text-center {{ ($mesesMsiInicial ?? 12) == 3 ? 'text-emerald-950 font-black' : 'text-zinc-500' }}">3 Meses</span>
                                    <span class="text-xs font-black block font-sans text-center mt-1 {{ ($mesesMsiInicial ?? 12) == 3 ? 'text-emerald-950' : 'text-zinc-900' }}">$ {{ number_format($cuotaMsi3, 2, '.', ',') }}</span>
                                    <span class="text-[8.5px] text-zinc-500 block text-center">/ mes</span>
                                </button>
                                <!-- 6 Meses -->
                                <button type="button" id="btn-msi-checkout-6" onclick="seleccionarMesesMsiCheckout(6)"
                                     class="cursor-pointer rounded-xl p-2.5 transition-all text-center flex flex-col justify-between {{ ($mesesMsiInicial ?? 12) == 6 ? 'border-2 border-emerald-600 bg-emerald-100/95 shadow-sm ring-2 ring-emerald-500/20' : 'bg-white border border-emerald-200/80 hover:border-emerald-400 hover:bg-emerald-50/50' }}">
                                    <span class="block text-[9px] uppercase font-bold text-center {{ ($mesesMsiInicial ?? 12) == 6 ? 'text-emerald-950 font-black' : 'text-zinc-500' }}">6 Meses</span>
                                    <span class="text-xs font-black block font-sans text-center mt-1 {{ ($mesesMsiInicial ?? 12) == 6 ? 'text-emerald-950' : 'text-zinc-900' }}">$ {{ number_format($cuotaMsi6, 2, '.', ',') }}</span>
                                    <span class="text-[8.5px] text-zinc-500 block text-center">/ mes</span>
                                </button>
                                <!-- 9 Meses -->
                                <button type="button" id="btn-msi-checkout-9" onclick="seleccionarMesesMsiCheckout(9)"
                                     class="cursor-pointer rounded-xl p-2.5 transition-all text-center flex flex-col justify-between {{ ($mesesMsiInicial ?? 12) == 9 ? 'border-2 border-emerald-600 bg-emerald-100/95 shadow-sm ring-2 ring-emerald-500/20' : 'bg-white border border-emerald-200/80 hover:border-emerald-400 hover:bg-emerald-50/50' }}">
                                    <span class="block text-[9px] uppercase font-bold text-center {{ ($mesesMsiInicial ?? 12) == 9 ? 'text-emerald-950 font-black' : 'text-zinc-500' }}">9 Meses</span>
                                    <span class="text-xs font-black block font-sans text-center mt-1 {{ ($mesesMsiInicial ?? 12) == 9 ? 'text-emerald-950' : 'text-zinc-900' }}">$ {{ number_format($cuotaMsi9, 2, '.', ',') }}</span>
                                    <span class="text-[8.5px] text-zinc-500 block text-center">/ mes</span>
                                </button>
                                <!-- 12 Meses -->
                                <button type="button" id="btn-msi-checkout-12" onclick="seleccionarMesesMsiCheckout(12)"
                                     class="cursor-pointer rounded-xl p-2.5 transition-all text-center flex flex-col justify-between {{ ($mesesMsiInicial ?? 12) == 12 ? 'border-2 border-emerald-600 bg-emerald-100/95 shadow-sm ring-2 ring-emerald-500/20' : 'bg-white border border-emerald-200/80 hover:border-emerald-400 hover:bg-emerald-50/50' }}">
                                    <span class="block text-[9px] uppercase font-bold text-center {{ ($mesesMsiInicial ?? 12) == 12 ? 'text-emerald-950 font-black' : 'text-zinc-500' }}">12 Meses</span>
                                    <span class="text-xs font-black block font-sans text-center mt-1 {{ ($mesesMsiInicial ?? 12) == 12 ? 'text-emerald-950' : 'text-zinc-900' }}">$ {{ number_format($cuotaMsi12, 2, '.', ',') }}</span>
                                    <span class="text-[8.5px] text-zinc-500 block text-center">/ mes</span>
                                </button>
                            </div>

                            <!-- Resumen Exacto del Plan -->
                            <div class="mt-3 p-3 bg-white rounded-xl border border-emerald-300 shadow-2xs">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-extrabold text-emerald-950 flex items-center gap-1.5">
                                        <span class="text-emerald-700 font-black">✓</span> Plan de pago elegido:
                                    </span>
                                    <strong id="checkout-msi-plan-summary" class="text-emerald-900 font-black font-sans text-sm">
                                        {{ $mesesMsiInicial ?? 12 }} mensualidades fijas de $ {{ number_format($mesesMsiInicial == 3 ? $cuotaMsi3 : ($mesesMsiInicial == 6 ? $cuotaMsi6 : ($mesesMsiInicial == 9 ? $cuotaMsi9 : $cuotaMsi12)), 2, '.', ',') }}
                                    </strong>
                                </div>
                                <div class="flex items-center justify-between mt-1 pt-1.5 border-t border-emerald-100 text-[11px] text-zinc-600">
                                    <span>Total exacto de la orden a meses:</span>
                                    <strong class="text-zinc-950 font-black font-sans">$ {{ number_format($totalMsi, 2, '.', ',') }} MXN</strong>
                                </div>
                            </div>
                            <p class="text-[10px] text-zinc-500 italic mt-2 leading-tight">* Stripe te permitirá confirmar tu plazo seleccionado de <strong id="checkout-msi-meses-hint" class="text-emerald-900">{{ $mesesMsiInicial ?? 12 }}</strong> meses directamente en el formulario seguro tras ingresar los datos de tu tarjeta de crédito participante.</p>
                        </div>
                        @endif

                        {{-- Pasarela Stripe Info --}}
                        <div class="bg-[#1E2440]/10 backdrop-blur-xs p-4 sm:p-5 rounded-2xl border border-[#1E2440]/20 shadow-xs">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="p-2.5 bg-[#1E2440] text-white rounded-xl shadow-xs">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-extrabold text-[#1E2440]">Tarjeta de Crédito / Débito (Stripe)</h3>
                                        <p class="text-xs text-zinc-600 mt-0.5">Procesamiento seguro directo en Stripe (Cifrado 256 bits)</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-1.5 opacity-90">
                                    <span class="text-[10px] font-bold bg-white text-[#1E2440] px-2 py-1 rounded shadow-2xs border border-[#1E2440]/15">VISA</span>
                                    <span class="text-[10px] font-bold bg-white text-[#1E2440] px-2 py-1 rounded shadow-2xs border border-[#1E2440]/15">MC</span>
                                    <span class="text-[10px] font-bold bg-white text-[#1E2440] px-2 py-1 rounded shadow-2xs border border-[#1E2440]/15">AMEX</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Resumen de Compra (Derecha - Col 5) -->
                <div class="lg:col-span-5">
                    <div class="bg-white border border-zinc-200 rounded-2xl p-4 sm:p-6 shadow-sm sticky top-24">
                        <h2 class="serif-title text-lg font-bold text-zinc-950 pb-4 border-b border-zinc-150">Resumen del Pedido</h2>
                        
                        <!-- Listado de Artículos -->
                        <div class="divide-y divide-zinc-100 max-h-64 overflow-y-auto py-2">
                            @foreach($carrito as $id => $item)
                                @php
                                    $baseItemOrig = (float) ($item['precio_base_original'] ?? $item['precio_original'] ?? $item['precio']);
                                    $esEspItem = !empty($item['es_promo_especial']);
                                    $pContadoUnit = (float) ($item['precio_contado'] ?? ($promoActiva ? round($baseItemOrig * ($esEspItem ? 0.50 : 0.60), 2) : $item['precio']));
                                    $pMsiUnit = (float) ($item['precio_msi'] ?? ($promoActiva ? round($baseItemOrig * ($esEspItem ? 0.65 : 0.70), 2) : $pContadoUnit));
                                    $totalItemContado = $pContadoUnit * $item['cantidad'];
                                    $totalItemMsi = $pMsiUnit * $item['cantidad'];
                                    $mesesSelInit = $mesesMsiInicial ?? 12;
                                @endphp
                                <div class="flex items-center justify-between py-3 gap-2">
                                    <div class="flex items-center space-x-3 min-w-0">
                                        <div class="w-12 h-12 bg-zinc-100 rounded overflow-hidden flex-shrink-0">
                                            <img src="{{ $item['imagen_url'] }}" alt="{{ $item['nombre'] }}" class="w-full h-full object-cover">
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-xs font-bold text-zinc-900 line-clamp-1">{{ $item['nombre'] }}</h3>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                                <span class="text-[11px] text-zinc-500">Cant: {{ $item['cantidad'] }}</span>
                                                @if($promoActiva ?? true)
                                                    <span class="checkout-item-badge-contado text-[9px] font-extrabold bg-emerald-100 text-emerald-800 px-1.5 py-0.2 rounded uppercase {{ ($tipoPagoInicial ?? 'contado') === 'msi' ? 'hidden' : '' }}">
                                                        -{{ $esEspItem ? '50' : '40' }}% Contado
                                                    </span>
                                                    <span class="checkout-item-badge-msi text-[9px] font-extrabold bg-[#1E2440] text-white border border-white/20 px-1.5 py-0.5 rounded shadow-2xs uppercase tracking-wider {{ ($tipoPagoInicial ?? 'contado') === 'msi' ? '' : 'hidden' }}">
                                                        -{{ $esEspItem ? '35' : '30' }}% MSI
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <!-- Precio del mueble en modo Contado -->
                                        <div class="checkout-item-price-contado {{ ($tipoPagoInicial ?? 'contado') === 'msi' ? 'hidden' : '' }}">
                                            <span class="text-xs font-bold text-zinc-900 font-sans block">$ {{ number_format($totalItemContado, 2, '.', ',') }}</span>
                                            @if(($promoActiva ?? true) && $baseItemOrig > $pContadoUnit)
                                                <span class="text-[10px] text-zinc-400 line-through font-sans block">$ {{ number_format($baseItemOrig * $item['cantidad'], 2, '.', ',') }}</span>
                                            @endif
                                        </div>
                                        <!-- Precio del mueble en modo MSI -->
                                        <div class="checkout-item-price-msi {{ ($tipoPagoInicial ?? 'contado') === 'msi' ? '' : 'hidden' }}" data-item-total-msi="{{ $totalItemMsi }}">
                                            <span class="text-xs font-bold text-zinc-900 font-sans block">$ {{ number_format($totalItemMsi, 2, '.', ',') }}</span>
                                            <span class="checkout-item-msi-cuota text-[10px] font-bold text-[#1E2440] font-sans block">
                                                {{ $mesesSelInit }} MSI de $ {{ number_format($totalItemMsi / $mesesSelInit, 2, '.', ',') }}/m
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Totales -->
                        <div class="space-y-3 py-4 border-t border-b border-zinc-150 text-xs mt-4">
                            <div class="flex justify-between text-zinc-500">
                                <span>Subtotal</span>
                                <span id="summary-subtotal-display" class="font-semibold text-zinc-900 font-sans">$ {{ number_format(($tipoPagoInicial ?? 'contado') === 'msi' ? $subtotalMsi : $subtotal, 2, '.', ',') }}</span>
                            </div>
                            @if(($descuento ?? 0) > 0 || ($descuentoMsi ?? 0) > 0)
                                <div class="flex justify-between text-rose-700 font-medium">
                                    <span>Descuento (Cupón: {{ $cuponAplicado['codigo'] ?? '' }})</span>
                                    <span id="summary-descuento-display" class="font-sans">-$ {{ number_format(($tipoPagoInicial ?? 'contado') === 'msi' ? ($descuentoMsi ?? $descuento) : $descuento, 2, '.', ',') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between text-zinc-500">
                                <span>Envío</span>
                                <span id="summary-envio-display">
                                    @if((($tipoPagoInicial ?? 'contado') === 'msi' ? ($envioMsi ?? $envio) : $envio) == 0)
                                        <span class="font-bold text-emerald-700 uppercase">Gratis</span>
                                    @else
                                        <span class="font-semibold text-zinc-900 font-sans">$ {{ number_format(($tipoPagoInicial ?? 'contado') === 'msi' ? ($envioMsi ?? $envio) : $envio, 2, '.', ',') }}</span>
                                    @endif
                                </span>
                            </div>
                            <div id="summary-msi-preview" class="hidden flex justify-center text-center items-center text-white font-extrabold bg-[#1E2440] p-2.5 rounded-xl border border-white/20 shadow-xs text-xs font-sans">
                                <span>({{ $mesesSelInit }} MSI de $ {{ number_format($totalMsi / $mesesSelInit, 2, '.', ',') }}/m)</span>
                            </div>
                            <p class="text-[10px] text-zinc-500 mt-1 italic font-normal">* Aplican términos y condiciones, no acumulable con otras promociones.</p>
                        </div>

                        <div class="flex justify-between items-center py-6 text-zinc-950">
                            <span class="text-sm font-semibold">Total a pagar</span>
                            <span id="summary-total-display" class="text-xl font-bold font-sans text-emerald-900">$ {{ number_format($total, 2, '.', ',') }}</span>
                        </div>

                        <!-- Términos y Condiciones Checkbox -->
                        <div class="mb-4 pt-2 border-t border-zinc-200">
                            <label class="flex items-start space-x-3 cursor-pointer select-none">
                                <input type="checkbox" id="aceptar_terminos" name="aceptar_terminos" required class="mt-1 h-4 w-4 text-[#88674B] border-zinc-300 rounded focus:ring-[#88674B]">
                                <span class="text-xs text-zinc-700 font-medium leading-tight">
                                    He leído y acepto los <button type="button" onclick="abrirModalTerminos(event)" class="text-[#88674B] font-bold underline hover:text-[#1E2440] focus:outline-none">Términos y Condiciones</button> de Sector Mueble para efectuar mi compra. *
                                </span>
                            </label>
                            <p id="error-terminos" class="hidden text-xs text-rose-600 font-semibold mt-1.5 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Debes aceptar los Términos y Condiciones para continuar con el pago.
                            </p>
                        </div>

                        <button type="button" 
                                id="btn-procesar-stripe"
                                onclick="iniciarPagoStripe(event)"
                                class="w-full bg-[#6B4F37] hover:bg-[#5A412D] active:scale-[0.99] text-white text-xs sm:text-sm font-bold uppercase tracking-wider py-4 rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center space-x-2 cursor-pointer border border-white/20">
                            <svg id="btn-stripe-icon" class="w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <span id="btn-stripe-texto" class="font-bold">Pagar $ {{ number_format($total, 2, '.', ',') }} MXN</span>
                        </button>


                        <!-- Alerta Informativa / Bloqueo por CP -->
                        <div id="cp-bloqueo-alerta" class="hidden mt-4 p-4 bg-zinc-900 border border-zinc-700 rounded-2xl text-xs text-white leading-relaxed shadow-sm">
                            <div class="flex items-start space-x-3">
                                <div class="p-1.5 bg-white/20 text-white rounded-full shrink-0 mt-0.5 shadow-sm">
                                    <svg class="w-5 h-5 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <strong id="cp-bloqueo-titulo" class="font-bold text-sm block text-white mb-1">Tu código postal está fuera de nuestra cobertura habitual.</strong>
                                    <span id="cp-bloqueo-mensaje" class="text-xs text-zinc-300 leading-relaxed block font-medium">Escríbenos y revisamos opciones de entrega.</span>
                                    <a id="btn-checkout-whatsapp" 
                                       href="https://wa.me/5212226702641?text={{ urlencode('Hola, mi código postal está fuera de su cobertura habitual. Escríbenos y revisamos opciones de entrega.') }}" 
                                       target="_blank" 
                                       rel="noopener noreferrer"
                                       class="mt-3.5 inline-flex items-center justify-center space-x-2 w-full bg-[#25D366] hover:bg-[#20bd5a] text-white text-xs font-bold uppercase tracking-wider py-3 px-4 rounded-xl transition-all shadow-sm">
                                        <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24">
                                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                                        </svg>
                                        <span>Escribir por WhatsApp</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Botón Contactar Agente de Ventas (Oculto) -->
                        <button type="button" 
                                id="btn-contactar-agente"
                                onclick="contactarAgenteVentas()"
                                class="hidden w-full bg-[#25D366] hover:bg-[#20bd5a] active:scale-[0.99] text-white text-xs sm:text-sm font-bold uppercase tracking-wider py-4 px-4 rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center space-x-2.5 mt-3 cursor-pointer border border-white/20"
                                style="display: none !important;">
                            <svg class="w-5 h-5 fill-current text-white" viewBox="0 0 24 24">
                                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                            </svg>
                            <span>Contactar agente de ventas</span>
                        </button>
                        
                        <a href="{{ route('carrito') }}" class="w-full block text-center border border-zinc-200 hover:bg-zinc-50 text-zinc-700 text-xs font-bold uppercase tracking-wider py-3 mt-3 rounded-xl transition-colors">
                            Volver al Carrito
                        </a>
                    </div>
                </div>

            </div>
        </form>
    </div>

    <script>
        const carritoItemsCheckout = @json(array_values($carrito));
        const totalContadoFormatted = "{{ number_format($total, 2, '.', ',') }}";
        const totalMsiFormatted = "{{ number_format($totalMsi, 2, '.', ',') }}";
        const subtotalContadoFormatted = "{{ number_format($subtotal, 2, '.', ',') }}";
        const subtotalMsiFormatted = "{{ number_format($subtotalMsi, 2, '.', ',') }}";
        const descuentoContadoFormatted = "{{ number_format($descuento ?? 0, 2, '.', ',') }}";
        const descuentoMsiFormatted = "{{ number_format($descuentoMsi ?? $descuento ?? 0, 2, '.', ',') }}";
        const envioContadoVal = {{ (float) ($envio ?? 0) }};
        const envioMsiVal = {{ (float) ($envioMsi ?? $envio ?? 0) }};
        const envioContadoFormatted = "{{ number_format($envio ?? 0, 2, '.', ',') }}";
        const envioMsiFormatted = "{{ number_format($envioMsi ?? $envio ?? 0, 2, '.', ',') }}";

        const cuotaMsi3Formatted = "{{ number_format($cuotaMsi3, 2, '.', ',') }}";
        const cuotaMsi6Formatted = "{{ number_format($cuotaMsi6, 2, '.', ',') }}";
        const cuotaMsi9Formatted = "{{ number_format($cuotaMsi9, 2, '.', ',') }}";
        const cuotaMsi12Formatted = "{{ number_format($cuotaMsi12, 2, '.', ',') }}";

        const promoActiva = {{ ($promoActiva ?? \App\Models\Producto::isCampanaPromocionalActiva()) ? 'true' : 'false' }};
        let tipoPagoActual = '{{ $tipoPagoInicial ?? "contado" }}';
        let mesesMsiActual = {{ $mesesMsiInicial ?? 12 }};
        let cpValidadoEnBD = false;

        function formatMXNCheckout(num) {
            return Number(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function getCuotaMsiFormatted(meses) {
            if (meses === 3) return cuotaMsi3Formatted;
            if (meses === 6) return cuotaMsi6Formatted;
            if (meses === 9) return cuotaMsi9Formatted;
            return cuotaMsi12Formatted;
        }

        function seleccionarMesesMsiCheckout(meses) {
            mesesMsiActual = meses;
            const inputMeses = document.getElementById('meses_msi');
            if (inputMeses) inputMeses.value = meses;

            // Actualizar botones de plazo
            [3, 6, 9, 12].forEach(m => {
                const btn = document.getElementById('btn-msi-checkout-' + m);
                if (btn) {
                    if (m === meses) {
                        btn.className = 'cursor-pointer rounded-xl p-2.5 transition-all text-center flex flex-col justify-between border-2 border-emerald-600 bg-emerald-100/95 shadow-sm ring-2 ring-emerald-500/20';
                        const spans = btn.querySelectorAll('span');
                        if (spans[0]) spans[0].className = 'block text-[9px] uppercase font-black text-emerald-950 text-center';
                        if (spans[1]) spans[1].className = 'text-xs font-black block font-sans text-center mt-1 text-emerald-950';
                    } else {
                        btn.className = 'cursor-pointer rounded-xl p-2.5 transition-all text-center flex flex-col justify-between bg-white border border-emerald-200/80 hover:border-emerald-400 hover:bg-emerald-50/50';
                        const spans = btn.querySelectorAll('span');
                        if (spans[0]) spans[0].className = 'block text-[9px] uppercase font-bold text-zinc-500 text-center';
                        if (spans[1]) spans[1].className = 'text-xs font-black block font-sans text-center mt-1 text-zinc-900';
                    }
                }
            });

            // Actualizar la cuota mensual individual de cada mueble en el Resumen del Pedido
            document.querySelectorAll('.checkout-item-price-msi').forEach(box => {
                const itemTotalMsi = parseFloat(box.getAttribute('data-item-total-msi') || '0');
                const cuotaElem = box.querySelector('.checkout-item-msi-cuota');
                if (cuotaElem && itemTotalMsi > 0) {
                    const cuotaItem = formatMXNCheckout(itemTotalMsi / meses);
                    cuotaElem.textContent = `${meses} MSI de $ ${cuotaItem}/m`;
                }
            });

            const cuotaStr = getCuotaMsiFormatted(meses);
            const summaryLabel = document.getElementById('checkout-msi-plan-summary');
            if (summaryLabel) {
                summaryLabel.textContent = `${meses} mensualidades fijas de $ ${cuotaStr}`;
            }

            const hint = document.getElementById('checkout-msi-meses-hint');
            if (hint) {
                hint.textContent = meses;
            }

            const summaryMsiPreview = document.getElementById('summary-msi-preview');
            if (summaryMsiPreview) {
                summaryMsiPreview.textContent = `(${meses} MSI de $ ${cuotaStr}/m)`;
            }

            const btnTexto = document.getElementById('btn-stripe-texto');
            if (btnTexto && cpValidadoEnBD && tipoPagoActual === 'msi') {
                btnTexto.textContent = `Pagar en ${meses} Meses Sin Intereses ($ ${cuotaStr}/mes)`;
            }
        }

        function seleccionarModalidadPago(tipo) {
            tipoPagoActual = tipo;
            const inputTipo = document.getElementById('tipo_pago');
            if (inputTipo) inputTipo.value = tipo;

            const radioContado = document.getElementById('radio_contado');
            const radioMsi = document.getElementById('radio_msi');
            const cardContado = document.getElementById('card-opt-contado');
            const cardMsi = document.getElementById('card-opt-msi');
            const boxDesglose = document.getElementById('box-desglose-msi');
            const summarySubtotal = document.getElementById('summary-subtotal-display');
            const summaryDescuento = document.getElementById('summary-descuento-display');
            const summaryEnvio = document.getElementById('summary-envio-display');
            const summaryTotal = document.getElementById('summary-total-display');
            const summaryMsiPreview = document.getElementById('summary-msi-preview');
            const btnTexto = document.getElementById('btn-stripe-texto');

            // Alternar precios y etiquetas individuales por mueble en el Resumen del Pedido
            document.querySelectorAll('.checkout-item-price-contado').forEach(el => {
                el.classList.toggle('hidden', tipo === 'msi');
            });
            document.querySelectorAll('.checkout-item-price-msi').forEach(el => {
                el.classList.toggle('hidden', tipo !== 'msi');
            });
            document.querySelectorAll('.checkout-item-badge-contado').forEach(el => {
                el.classList.toggle('hidden', tipo === 'msi');
            });
            document.querySelectorAll('.checkout-item-badge-msi').forEach(el => {
                el.classList.toggle('hidden', tipo !== 'msi');
            });

            if (tipo === 'msi') {
                if (radioMsi) radioMsi.checked = true;
                if (cardContado) {
                    cardContado.className = 'relative border-2 border-zinc-200 bg-zinc-50/70 hover:border-emerald-400 rounded-2xl p-4 cursor-pointer transition-all';
                }
                if (cardMsi) {
                    cardMsi.className = 'relative border-2 border-emerald-600 bg-emerald-50/70 rounded-2xl p-4 cursor-pointer transition-all shadow-sm';
                }
                if (boxDesglose) boxDesglose.classList.remove('hidden');
                if (summarySubtotal) summarySubtotal.textContent = `$ ${subtotalMsiFormatted}`;
                if (summaryDescuento) summaryDescuento.textContent = `-$ ${descuentoMsiFormatted}`;
                if (summaryEnvio) {
                    summaryEnvio.innerHTML = envioMsiVal <= 0
                        ? '<span class="font-bold text-emerald-700 uppercase">Gratis</span>'
                        : `<span class="font-semibold text-zinc-900 font-sans">$ ${envioMsiFormatted}</span>`;
                }
                if (summaryTotal) {
                    summaryTotal.textContent = `$ ${totalMsiFormatted}`;
                    summaryTotal.className = 'text-xl font-bold font-sans text-emerald-900';
                }
                if (summaryMsiPreview) summaryMsiPreview.classList.remove('hidden');

                seleccionarMesesMsiCheckout(mesesMsiActual);
            } else {
                if (radioContado) radioContado.checked = true;
                if (cardContado) {
                    cardContado.className = 'relative border-2 border-emerald-600 bg-emerald-50/60 rounded-2xl p-4 cursor-pointer transition-all shadow-sm';
                }
                if (cardMsi) {
                    cardMsi.className = 'relative border-2 border-zinc-200 bg-zinc-50/70 hover:border-emerald-400 rounded-2xl p-4 cursor-pointer transition-all';
                }
                if (boxDesglose) boxDesglose.classList.add('hidden');
                if (summarySubtotal) summarySubtotal.textContent = `$ ${subtotalContadoFormatted}`;
                if (summaryDescuento) summaryDescuento.textContent = `-$ ${descuentoContadoFormatted}`;
                if (summaryEnvio) {
                    summaryEnvio.innerHTML = envioContadoVal <= 0
                        ? '<span class="font-bold text-emerald-700 uppercase">Gratis</span>'
                        : `<span class="font-semibold text-zinc-900 font-sans">$ ${envioContadoFormatted}</span>`;
                }
                if (summaryTotal) {
                    summaryTotal.textContent = `$ ${totalContadoFormatted}`;
                    summaryTotal.className = 'text-xl font-bold font-sans text-emerald-900';
                }
                if (summaryMsiPreview) summaryMsiPreview.classList.add('hidden');
                if (btnTexto && cpValidadoEnBD) {
                    btnTexto.textContent = `Pagar $ ${totalContadoFormatted} MXN${promoActiva ? ' de Contado' : ''}`;
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            // Inicializar modalidad de pago preseleccionada
            seleccionarModalidadPago(tipoPagoActual);

            const inputCP = document.getElementById('codigo_postal');
            if (inputCP) {
                inputCP.addEventListener('input', function () {
                    const cpVal = this.value.trim();
                    if (cpVal.length === 5 && /^[0-9]{5}$/.test(cpVal)) {
                        verificarCPCheckout(cpVal);
                    } else {
                        bloquearPagoCP('Ingresa un Código Postal válido de 5 dígitos.');
                    }
                });

                // Si ya tiene un CP cargado al iniciar la página
                if (inputCP.value.trim().length === 5) {
                    verificarCPCheckout(inputCP.value.trim());
                } else {
                    bloquearPagoCP('Ingresa un Código Postal para verificar la cobertura de envío.');
                }
            }
        });

        async function verificarCPCheckout(cp) {
            const statusElem = document.getElementById('cp-cobertura-status');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const response = await fetch("{{ route('cp.verificar') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ codigo_postal: cp })
                });

                const data = await response.json();

                if (data.success && data.tiene_cobertura) {
                    cpValidadoEnBD = true;
                    desbloquearPagoCP();

                    if (statusElem) {
                        statusElem.className = 'text-xs font-semibold mt-1.5 text-emerald-700 block';
                        statusElem.innerText = `✓ Cobertura confirmada para ${data.data.municipio}, ${data.data.estado}.`;
                    }

                    const ciudadInput = document.getElementById('ciudad');
                    if (ciudadInput && !ciudadInput.value) {
                        ciudadInput.value = data.data.municipio;
                    }
                } else {
                    cpValidadoEnBD = false;
                    bloquearPagoCP();

                    if (statusElem) {
                        statusElem.className = 'text-xs font-semibold mt-1.5 text-rose-600 block';
                        statusElem.innerText = 'Tu código postal está fuera de nuestra cobertura habitual.';
                    }

                    if (data.data && data.data.whatsapp_url) {
                        const whatsBtn = document.getElementById('btn-checkout-whatsapp');
                        if (whatsBtn) whatsBtn.href = data.data.whatsapp_url;
                    }
                }
            } catch (err) {
                console.error(err);
                bloquearPagoCP('No se pudo verificar el Código Postal. Inténtalo de nuevo.');
            }
        }

        function bloquearPagoCP(mensaje) {
            const btnPagar = document.getElementById('btn-procesar-stripe');
            const alertaBox = document.getElementById('cp-bloqueo-alerta');
            const mensajeElem = document.getElementById('cp-bloqueo-mensaje');
            const btnTexto = document.getElementById('btn-stripe-texto');

            if (btnPagar) {
                btnPagar.disabled = true;
                btnPagar.style.backgroundColor = '#e4e4e7';
                btnPagar.style.color = '#52525b';
                btnPagar.style.border = '2px dashed #d4d4d8';
                btnPagar.style.cursor = 'not-allowed';
                btnPagar.style.opacity = '1';
                btnPagar.style.boxShadow = 'none';
            }

            if (btnTexto) {
                const totalDisplay = (tipoPagoActual === 'msi') ? totalMsiFormatted : totalContadoFormatted;
                btnTexto.innerText = `Pagar $ ${totalDisplay} MXN (No disponible)`;
            }

            if (alertaBox) {
                alertaBox.classList.remove('hidden');
            }

            if (mensajeElem) {
                mensajeElem.innerText = mensaje || 'Escríbenos y revisamos opciones de entrega.';
            }
        }

        function desbloquearPagoCP() {
            const btnPagar = document.getElementById('btn-procesar-stripe');
            const alertaBox = document.getElementById('cp-bloqueo-alerta');
            const btnTexto = document.getElementById('btn-stripe-texto');

            if (btnPagar) {
                btnPagar.disabled = false;
                btnPagar.style.backgroundColor = '';
                btnPagar.style.color = '';
                btnPagar.style.border = '';
                btnPagar.style.cursor = 'pointer';
                btnPagar.style.opacity = '1';
                btnPagar.style.boxShadow = '';
                btnPagar.className = "w-full bg-[#6B4F37] hover:bg-[#5A412D] active:scale-[0.99] text-white text-xs sm:text-sm font-bold uppercase tracking-wider py-4 rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center space-x-2 cursor-pointer border border-white/20";
            }

            if (btnTexto) {
                const cuotaStr = getCuotaMsiFormatted(mesesMsiActual);
                btnTexto.innerText = (tipoPagoActual === 'msi')
                    ? `Pagar en ${mesesMsiActual} Meses Sin Intereses ($ ${cuotaStr}/mes)`
                    : `Pagar $ ${totalContadoFormatted} MXN de Contado`;
            }

            if (alertaBox) {
                alertaBox.classList.add('hidden');
            }
        }

        async function contactarAgenteVentas() {
            const cpInput = document.getElementById('codigo_postal')?.value || '';
            const nombreInput = document.getElementById('nombre_cliente')?.value || '';
            const telInput = document.getElementById('telefono_cliente');
            const direccionInput = document.getElementById('direccion_envio')?.value || '';
            const ciudadInput = document.getElementById('ciudad')?.value || '';
            const referenciasInput = document.getElementById('referencias')?.value || '';
            const btnAgente = document.getElementById('btn-contactar-agente');

            const telefonoVal = telInput ? telInput.value.trim() : '';

            if (!telefonoVal || telefonoVal.length < 10) {
                alert('Por favor ingresa tu número de teléfono móvil en los Datos de Contacto (Paso 1) para que nuestro agente pueda contactarte por WhatsApp.');
                if (telInput) {
                    telInput.focus();
                    telInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    telInput.classList.add('ring-2', 'ring-rose-500');
                    setTimeout(() => telInput.classList.remove('ring-2', 'ring-rose-500'), 3000);
                }
                return;
            }

            if (btnAgente) {
                btnAgente.disabled = true;
                btnAgente.classList.add('opacity-75', 'cursor-wait');
                btnAgente.innerText = '⏳ Enviando solicitud a ventas...';
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const response = await fetch("{{ route('carrito.contactar_agente') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        nombre_cliente: nombreInput,
                        telefono_cliente: telefonoVal,
                        codigo_postal: cpInput,
                        direccion_envio: direccionInput,
                        ciudad: ciudadInput,
                        referencias: referenciasInput
                    })
                });

                const data = await response.json();

                if (data.success) {
                    alert('¡Solicitud enviada con éxito! En breve nuestro agente de ventas te contactará a tu número de WhatsApp (' + telefonoVal + ').');
                } else {
                    alert(data.message || 'Ocurrió un error al enviar la solicitud. Por favor inténtalo nuevamente.');
                }
            } catch (err) {
                console.error(err);
                alert('En breve nuestro agente de ventas te contactará a tu número de WhatsApp (' + telefonoVal + ').');
            } finally {
                if (btnAgente) {
                    btnAgente.disabled = false;
                    btnAgente.classList.remove('opacity-75', 'cursor-wait');
                    btnAgente.innerHTML = `<svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg><span>Contactar agente de ventas</span>`;
                }
            }
        }

        async function iniciarPagoStripe(e) {
            if (e) e.preventDefault();

            const cpVal = (document.getElementById('codigo_postal')?.value || '').trim();
            if (!cpValidadoEnBD && cpVal.length === 5 && /^[0-9]{5}$/.test(cpVal)) {
                await verificarCPCheckout(cpVal);
            }

            if (!cpValidadoEnBD) {
                alert('El Código Postal ingresado no cuenta con cobertura de envío directa para pago en línea. Por favor contacta a un agente de ventas.');
                return;
            }

            const checkTerminos = document.getElementById('aceptar_terminos');
            const errorTerminos = document.getElementById('error-terminos');

            if (checkTerminos && !checkTerminos.checked) {
                if (errorTerminos) errorTerminos.classList.remove('hidden');
                checkTerminos.focus();
                checkTerminos.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            } else if (errorTerminos) {
                errorTerminos.classList.add('hidden');
            }

            const form = document.getElementById('checkout-form') || document.querySelector('form');
            const btn = document.getElementById('btn-procesar-stripe');
            const btnTexto = document.getElementById('btn-stripe-texto');

            if (!form) return;

            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-75');
            }
            if (btnTexto) {
                btnTexto.innerText = 'Conectando con pasarela segura...';
            }

            try {
                const formData = new FormData(form);
                const data = {};
                formData.forEach((value, key) => data[key] = value);

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                const response = await fetch("{{ route('checkout.stripe.session') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });

                if (response.status === 419) {
                    alert('Tu sesión ha expirado por inactividad. La página se recargará para continuar con tu pago seguro.');
                    window.location.reload();
                    return;
                }

                if (response.status === 401) {
                    window.location.href = "{{ route('login') }}";
                    return;
                }

                const resData = await response.json();

                if (resData.success && resData.checkout_url) {
                    window.location.href = resData.checkout_url;
                } else {
                    let msgError = resData.message || 'Ocurrió un error al preparar la sesión de pago de Stripe.';
                    if (resData.errors && typeof resData.errors === 'object') {
                        const firstErrorList = Object.values(resData.errors)[0];
                        if (Array.isArray(firstErrorList) && firstErrorList.length > 0) {
                            msgError = firstErrorList[0];
                        }
                    }
                    alert(msgError);
                    if (btn) {
                        btn.disabled = false;
                        btn.classList.remove('opacity-75');
                    }
                    if (btnTexto) btnTexto.innerText = 'Reintentar Pago con Stripe';
                }
            } catch (err) {
                console.error(err);
                alert("Error al conectar con la pasarela de pagos: " + (err.message || 'Inténtalo de nuevo.'));
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-75');
                }
                if (btnTexto) btnTexto.innerText = 'Reintentar Pago con Stripe';
            }
        }

        function toggleFacturaSection() {
            const check = document.getElementById('requiere_factura');
            const fields = document.getElementById('factura-fields');
            if (check && fields) {
                if (check.checked) {
                    fields.classList.remove('hidden');
                    document.getElementById('rfc_receptor')?.setAttribute('required', 'required');
                    document.getElementById('razon_social')?.setAttribute('required', 'required');
                    document.getElementById('codigo_postal_fiscal')?.setAttribute('required', 'required');
                    document.getElementById('correo_facturacion')?.setAttribute('required', 'required');
                } else {
                    fields.classList.add('hidden');
                    document.getElementById('rfc_receptor')?.removeAttribute('required');
                    document.getElementById('razon_social')?.removeAttribute('required');
                    document.getElementById('codigo_postal_fiscal')?.removeAttribute('required');
                    document.getElementById('correo_facturacion')?.removeAttribute('required');
                }
            }
        }

        function abrirModalTerminos(e) {
            if (e) e.preventDefault();
            const modal = document.getElementById('modal-terminos');
            if (modal) modal.classList.remove('hidden');
        }

        function cerrarModalTerminos() {
            const modal = document.getElementById('modal-terminos');
            if (modal) modal.classList.add('hidden');
        }

        function aceptarTerminosDesdeModal() {
            const checkTerminos = document.getElementById('aceptar_terminos');
            const errorTerminos = document.getElementById('error-terminos');
            if (checkTerminos) {
                checkTerminos.checked = true;
            }
            if (errorTerminos) {
                errorTerminos.classList.add('hidden');
            }
            cerrarModalTerminos();
        }
    </script>

    <!-- Modal Términos y Condiciones -->
    <div id="modal-terminos" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 transition-opacity">
        <div class="bg-white w-full max-w-3xl max-h-[85vh] rounded-2xl shadow-2xl flex flex-col overflow-hidden border border-zinc-200">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-zinc-100 flex items-center justify-between bg-zinc-50">
                <h3 class="text-base font-bold text-zinc-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#88674B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Términos y Condiciones - Sector Mueble
                </h3>
                <button type="button" onclick="cerrarModalTerminos()" class="text-zinc-400 hover:text-zinc-700 p-1 rounded-lg transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto text-xs sm:text-sm text-zinc-700 space-y-4 leading-relaxed font-sans">
                {!! nl2br(e(\App\Models\TerminoCondicion::obtenerContenido())) !!}
            </div>
            <!-- Modal Footer -->
            <div class="px-6 py-4 border-t border-zinc-100 bg-zinc-50 flex justify-end gap-3">
                <button type="button" onclick="cerrarModalTerminos()" class="px-5 py-2.5 bg-zinc-200 hover:bg-zinc-300 text-zinc-800 text-xs font-bold uppercase rounded-xl transition-all">
                    Cerrar
                </button>
                <button type="button" onclick="aceptarTerminosDesdeModal()" style="background-color: #88674B;" class="px-5 py-2.5 text-white text-xs font-bold uppercase rounded-xl transition-all shadow hover:brightness-110">
                    Aceptar Términos
                </button>
            </div>
        </div>
    </div>
@endsection
