@extends('layouts.app')

@section('titulo', 'Registrarse | Sector Mueble')

@section('contenido')
    <div class="min-h-[85vh] flex items-center justify-center px-4 py-8 sm:py-16">
        <div class="w-full max-w-md bg-white/95 backdrop-blur-md border border-amber-900/10 rounded-3xl p-6 sm:p-10 shadow-xl relative overflow-hidden">
            
            <!-- Glow background accents -->
            <div class="absolute -top-20 -right-20 w-40 h-40 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-20 -left-20 w-40 h-40 bg-amber-800/10 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Header -->
            <div class="text-center mb-6 relative z-10">
                <a href="{{ route('inicio') }}" class="inline-flex items-center justify-center space-x-2.5 mb-4 group">
                    <div class="p-1.5 bg-gradient-to-br from-amber-500/10 to-amber-800/10 rounded-2xl border border-amber-800/15 shadow-sm group-hover:scale-105 transition-all">
                        <img src="{{ asset('logo2.png') }}" alt="Isotipo Sector Mueble" class="h-8 sm:h-10 w-auto object-contain" style="max-height: 40px; max-width: 120px;">
                    </div>
                    <img src="{{ asset('logo1.png') }}" alt="Sector Mueble Logotipo" class="h-9 sm:h-11 w-auto object-contain" style="max-height: 48px; max-width: 220px;">
                </a>
                <h1 class="serif-title text-2xl sm:text-3xl font-bold text-zinc-950 tracking-wide">Crear Cuenta</h1>
                <p class="text-xs sm:text-sm text-zinc-500 mt-1">Únete a Sector Mueble y disfruta de beneficios exclusivos</p>
            </div>

            <!-- Botones de Registro Social (Google y Facebook) -->
            <div class="space-y-2.5 mb-5 relative z-10">
                <a href="{{ route('social.redirect', 'google') }}" class="w-full flex items-center justify-center space-x-3 bg-white hover:bg-zinc-50 border border-zinc-300 hover:border-zinc-400 text-zinc-800 text-xs sm:text-sm font-bold py-3.5 px-4 rounded-2xl shadow-xs transition-all active:scale-[0.98]">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>Registrarse con Google</span>
                </a>
                <a href="{{ route('social.redirect', 'facebook') }}" class="w-full flex items-center justify-center space-x-3 bg-[#1877F2] hover:bg-[#166fe5] text-white text-xs sm:text-sm font-bold py-3.5 px-4 rounded-2xl shadow-xs transition-all active:scale-[0.98]">
                    <svg class="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    <span>Registrarse con Facebook</span>
                </a>
            </div>

            <div class="relative flex py-2 items-center mb-4 relative z-10">
                <div class="flex-grow border-t border-zinc-200"></div>
                <span class="flex-shrink mx-3 text-zinc-400 text-xs uppercase tracking-wider font-semibold">o con tu correo electrónico</span>
                <div class="flex-grow border-t border-zinc-200"></div>
            </div>

            <!-- Register Form -->
            <form action="{{ route('registro.procesar') }}" method="POST" class="space-y-4 relative z-10">
                @csrf
                
                <!-- Name -->
                <div>
                    <label for="name" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider mb-1">Nombre Completo</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <input type="text" name="name" id="name" required value="{{ old('name') }}" placeholder="Tu nombre y apellido" class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-4 py-3 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                    </div>
                    @error('name')
                        <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider mb-1">Correo Electrónico</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <input type="email" name="email" id="email" required value="{{ old('email') }}" placeholder="tu@correo.com" class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-4 py-3 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                    </div>
                    @error('email')
                        <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Teléfono Móvil -->
                <div>
                    <label for="telefono" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider mb-1">Teléfono Móvil <span class="text-zinc-400 text-[10px] font-normal normal-case">(para seguimiento y envíos)</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <input type="tel" name="telefono" id="telefono" required value="{{ old('telefono') }}" placeholder="Ej. 2221234567" class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-4 py-3 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                    </div>
                    @error('telefono')
                        <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Código Postal -->
                <div>
                    <label for="reg_codigo_postal" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider mb-1">
                        Código Postal <span class="text-zinc-400 text-[10px] font-normal normal-case">(para envíos)</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <input type="text" 
                               name="codigo_postal" 
                               id="reg_codigo_postal" 
                               maxlength="5" 
                               inputmode="numeric" 
                               pattern="[0-9]{5}" 
                               value="{{ old('codigo_postal', session('codigo_postal', '')) }}" 
                               placeholder="Ej. 72760" 
                               class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-4 py-3 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                    </div>
                    @error('codigo_postal')
                        <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const inputCP = document.getElementById('reg_codigo_postal');
                        if (inputCP && !inputCP.value) {
                            const cpLocal = localStorage.getItem('sm_codigo_postal');
                            if (cpLocal) {
                                inputCP.value = cpLocal;
                            }
                        }
                    });
                </script>


                <!-- Password -->
                <div>
                    <label for="password" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider mb-1">Contraseña</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <input type="password" name="password" id="password" required placeholder="Al menos 8 caracteres" class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-4 py-3 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                    </div>
                    @error('password')
                        <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password Confirmation -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider mb-1">Confirmar Contraseña</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <input type="password" name="password_confirmation" id="password_confirmation" required placeholder="Repite tu contraseña" class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-4 py-3 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full bg-gradient-to-r from-amber-800 via-amber-800 to-amber-950 hover:from-amber-700 hover:to-amber-900 text-white font-bold text-xs sm:text-sm uppercase tracking-wider py-4 rounded-2xl shadow-lg hover:shadow-xl transition-all duration-300 active:scale-[0.98] mt-2">
                    Crear mi Cuenta
                </button>
            </form>

            <!-- Links -->
            <div class="mt-6 pt-5 border-t border-zinc-150 text-center text-xs text-zinc-500 relative z-10">
                <span>¿Ya tienes una cuenta registrada?</span>
                <a href="{{ route('login') }}" class="font-bold text-amber-800 hover:text-amber-700 underline ml-1.5">Inicia sesión</a>
            </div>
        </div>
    </div>
@endsection
