@extends('layouts.app')

@section('titulo', 'Iniciar Sesión | Sector Mueble')

@section('contenido')
    <div class="min-h-[80vh] flex items-center justify-center px-4 py-8 sm:py-16">
        <div class="w-full max-w-md bg-white/95 backdrop-blur-md border border-amber-900/10 rounded-3xl p-6 sm:p-10 shadow-xl relative overflow-hidden">
            
            <!-- Glow background accents -->
            <div class="absolute -top-20 -right-20 w-40 h-40 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-20 -left-20 w-40 h-40 bg-amber-800/10 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Header -->
            <div class="text-center mb-8 relative z-10">
                <a href="{{ route('inicio') }}" class="inline-flex items-center justify-center space-x-2.5 mb-4 group">
                    <div class="p-1.5 bg-gradient-to-br from-amber-500/10 to-amber-800/10 rounded-2xl border border-amber-800/15 shadow-sm group-hover:scale-105 transition-all">
                        <img src="{{ asset('logo2.png') }}" alt="Isotipo Sector Mueble" class="h-8 sm:h-10 w-auto object-contain" style="max-height: 40px; max-width: 120px;">
                    </div>
                    <img src="{{ asset('logo1.png') }}" alt="Sector Mueble Logotipo" class="h-9 sm:h-11 w-auto object-contain" style="max-height: 48px; max-width: 220px;">
                </a>
                <h1 class="serif-title text-2xl sm:text-3xl font-bold text-zinc-950 tracking-wide">¡Hola de nuevo!</h1>
                <p class="text-xs sm:text-sm text-zinc-500 mt-1">Ingresa a tu cuenta para gestionar tus compras y favoritos</p>
            </div>

            <!-- Botones de Inicio de Sesión Social (Google y Facebook) -->
            <div class="space-y-2.5 mb-6 relative z-10">
                <a href="{{ route('social.redirect', 'google') }}" class="w-full flex items-center justify-center space-x-3 bg-white hover:bg-zinc-50 border border-zinc-300 hover:border-zinc-400 text-zinc-800 text-xs sm:text-sm font-bold py-3.5 px-4 rounded-2xl shadow-xs transition-all active:scale-[0.98]">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>Continuar con Google</span>
                </a>
                <a href="{{ route('social.redirect', 'facebook') }}" class="w-full flex items-center justify-center space-x-3 bg-[#1877F2] hover:bg-[#166fe5] text-white text-xs sm:text-sm font-bold py-3.5 px-4 rounded-2xl shadow-xs transition-all active:scale-[0.98]">
                    <svg class="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    <span>Continuar con Facebook</span>
                </a>
            </div>

            <div class="relative flex py-2 items-center mb-5 relative z-10">
                <div class="flex-grow border-t border-zinc-200"></div>
                <span class="flex-shrink mx-3 text-zinc-400 text-xs uppercase tracking-wider font-semibold">o con tu correo</span>
                <div class="flex-grow border-t border-zinc-200"></div>
            </div>

            <!-- Login Form -->
            <form action="{{ route('login.procesar') }}" method="POST" class="space-y-5 relative z-10">
                @csrf
                
                <!-- Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider mb-1.5">Correo Electrónico</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <input type="email" name="email" id="email" required value="{{ old('email') }}" placeholder="tu@correo.com" class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-4 py-3.5 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                    </div>
                    @error('email')
                        <span class="text-xs text-rose-600 font-semibold mt-1.5 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password -->
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <label for="password" class="block text-xs font-bold text-zinc-600 uppercase tracking-wider">Contraseña</label>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <input type="password" name="password" id="password" required placeholder="••••••••" class="w-full bg-zinc-50/80 focus:bg-white text-base sm:text-sm pl-11 pr-11 py-3.5 rounded-2xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-amber-700/40 focus:border-amber-700 transition-all shadow-inner">
                        <button type="button" onclick="const p = document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password';" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-zinc-400 hover:text-zinc-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <span class="text-xs text-rose-600 font-semibold mt-1.5 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Remember Me -->
                <div class="flex items-center pt-1">
                    <input type="checkbox" name="remember" id="remember" class="h-4.5 w-4.5 text-amber-800 border-zinc-300 rounded-lg focus:ring-amber-700 cursor-pointer">
                    <label for="remember" class="ml-2.5 text-xs text-zinc-600 font-medium cursor-pointer select-none">Mantener sesión iniciada</label>
                </div>

                <!-- Submit Button (Color 1 Sólido #88674B) -->
                <button type="submit" class="w-full bg-[#88674B] hover:bg-[#74563C] text-white font-bold text-xs sm:text-sm uppercase tracking-wider py-4 rounded-2xl shadow-lg hover:shadow-xl transition-all duration-300 active:scale-[0.98]">
                    Entrar a mi Cuenta
                </button>
            </form>

            <!-- Links -->
            <div class="mt-8 pt-6 border-t border-zinc-150 text-center text-xs text-zinc-500 relative z-10">
                <span>¿No tienes una cuenta aún?</span>
                <a href="{{ route('registro') }}" class="font-bold text-amber-800 hover:text-amber-700 underline ml-1.5">Regístrate gratis</a>
            </div>
        </div>
    </div>
@endsection
