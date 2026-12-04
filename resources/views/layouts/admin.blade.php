<!DOCTYPE html>
<html lang="es" class="h-full bg-white">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Panel de Administración | Sector Mueble</title>
    
    <!-- Google Fonts CDN -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- Styles and Scripts via Vite con Fallback Garantizado para Producción -->
    @php
        $cssBuildFile = null;
        $jsBuildFile = null;
        $manifestPath = public_path('build/manifest.json');
        if (file_exists($manifestPath)) {
            $manifest = json_decode(@file_get_contents($manifestPath), true);
            $cssBuildFile = $manifest['resources/css/app.css']['file'] ?? null;
            $jsBuildFile = $manifest['resources/js/app.js']['file'] ?? null;
        }
    @endphp

    @if($cssBuildFile && !file_exists(public_path('hot')))
        <link rel="stylesheet" href="{{ asset('build/' . $cssBuildFile) }}">
        @if($jsBuildFile)
            <script type="module" src="{{ asset('build/' . $jsBuildFile) }}"></script>
        @endif
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <!-- Tailwind CDN Fallback para seguridad total de estilos en el servidor de producción -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        /* Reglas defensivas globales para evitar desbordamiento de imágenes o SVGs */
        img, svg {
            max-width: 100%;
            height: auto;
        }
        img.brand-logo-img {
            max-height: 40px !important;
            width: auto !important;
            object-fit: contain !important;
        }

        body {
            font-family: 'Poppins', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #0B0A0A;
        }
        .serif-title, h1, h2, h3, .font-heading {
            font-family: 'Playfair Display', 'Poppins', Georgia, serif;
        }

        /* Estilos base para el Menú Lateral Desplegable */
        #adminSidebarDrawer {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 9999;
            width: 18rem;
            background-color: #18181b;
            color: #ffffff;
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        #adminSidebarBackdrop {
            position: fixed;
            inset: 0;
            z-index: 9990;
            background-color: rgba(9, 9, 11, 0.7);
            backdrop-filter: blur(4px);
            display: none;
        }
    </style>
</head>
<body class="flex flex-col h-full min-h-screen text-zinc-800">

    <!-- Backdrop Overlay (Fondo oscuro para el menú) -->
    <div id="adminSidebarBackdrop" onclick="cerrarSidebar()"></div>

    <!-- Sidebar Drawer Unificado (Oculto fuera de pantalla por defecto) -->
    <aside id="adminSidebarDrawer" class="flex flex-col justify-between border-r border-zinc-800">
        <div>
            <!-- Header del Menú con Botón Cerrar X -->
            <div class="h-20 flex items-center justify-between px-6 border-b border-zinc-800 bg-zinc-950">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3">
                    <img src="{{ asset('logo2.png') }}" alt="Logo 2" class="h-8 w-auto object-contain brightness-0 invert brand-logo-img" style="max-height: 32px; width: auto;">
                    <img src="{{ asset('logo1.png') }}" alt="Logo 1" class="h-10 w-auto object-contain brightness-0 invert brand-logo-img" style="max-height: 40px; width: auto;">
                </a>
                <button type="button" onclick="cerrarSidebar()" class="text-zinc-400 hover:text-white p-1 rounded-lg hover:bg-zinc-800 transition-colors" title="Cerrar menú">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Opciones del Menú de Administración -->
            <nav class="mt-4 px-4 space-y-1 overflow-y-auto max-h-[calc(100vh-160px)]">
                @if(auth()->check() && (int)auth()->user()->id === 1)
                    <a href="{{ route('admin.buscador_universal') }}" class="flex items-center px-4 py-3 text-sm font-extrabold rounded-lg transition-colors {{ Route::is('admin.buscador_universal') ? 'bg-purple-800 text-white font-bold shadow' : 'text-purple-300 hover:bg-purple-950/80 hover:text-white border border-purple-800/60' }}">
                        <svg class="mr-3 h-5 w-5 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>🔍 Buscador Universal (U1)</span>
                    </a>
                @endif

                @if(auth()->check() && !(auth()->user()->id >= 2 && auth()->user()->id <= 6))
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.dashboard') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"/>
                        </svg>
                        Dashboard
                    </a>

                    <a href="{{ route('admin.productos') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.productos') || Route::is('admin.productos.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                        Muebles (Catálogo)
                    </a>

                    <a href="{{ route('admin.promociones') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.promociones') || Route::is('admin.promociones.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                        Promociones del Mes
                    </a>

                    <a href="{{ route('admin.cupones') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.cupones') || Route::is('admin.cupones.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/>
                        </svg>
                        Cupones Descuento
                    </a>

                    <a href="{{ route('admin.ruleta') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.ruleta') || Route::is('admin.ruleta.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                        </svg>
                        Ruleta de Premios
                    </a>
                @endif

                @if(auth()->check() && (auth()->user()->id == 1 || (auth()->user()->id >= 2 && auth()->user()->id <= 6)))
                    <a href="{{ route('admin.zapatos') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.zapatos') || Route::is('admin.zapatos.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        Inventario Zapatos (Escáner IA)
                    </a>
                    <a href="{{ route('admin.ropa') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.ropa') || Route::is('admin.ropa.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10v10H7z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 3l-4 4-4-4H3v6l3 3v9h12v-9l3-3V3h-5z"/>
                        </svg>
                        Inventario Ropa (Escáner IA)
                    </a>
                    <a href="{{ route('admin.accesorios') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.accesorios') || Route::is('admin.accesorios.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                        </svg>
                        Inventario Accesorios (Barras + IA)
                    </a>
                @endif

                @if(auth()->check() && !(auth()->user()->id >= 2 && auth()->user()->id <= 6))
                    <a href="{{ route('admin.pedidos') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.pedidos') || Route::is('admin.pedidos.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                        Pedidos
                    </a>

                    <a href="{{ route('admin.terminos') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.terminos') || Route::is('admin.terminos.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Términos y Condiciones
                    </a>

                    <a href="{{ route('admin.privacidad') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.privacidad') || Route::is('admin.privacidad.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Aviso de Privacidad
                    </a>

                    <a href="{{ route('admin.politicas_envio') }}" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-colors {{ Route::is('admin.politicas_envio') || Route::is('admin.politicas_envio.*') ? 'bg-amber-800 text-white font-bold' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white' }}">
                        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20"/>
                        </svg>
                        Políticas de Envío
                    </a>
                @endif

                <div class="pt-4 mt-4 border-t border-zinc-800">
                    <a href="{{ route('inicio') }}" class="flex items-center px-4 py-3 text-xs font-semibold text-zinc-400 hover:text-white rounded-lg uppercase tracking-wider transition-colors">
                        <svg class="mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Volver a la Tienda
                    </a>
                </div>
            </nav>
        </div>

        <!-- Info de Sesión del Usuario al Pie -->
        <div class="p-4 border-t border-zinc-800 bg-zinc-950 flex items-center justify-between">
            <div class="truncate pr-2">
                <span class="block text-xs font-semibold text-white truncate">{{ auth()->user()->name }}</span>
                <span class="block text-[10px] text-zinc-400 truncate">{{ auth()->user()->email }}</span>
            </div>
            <a href="{{ route('logout') }}" class="text-zinc-400 hover:text-rose-500 p-2 rounded transition-colors" title="Cerrar Sesión">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
            </a>
        </div>
    </aside>

    <!-- Main Layout Container -->
    <div class="flex-grow flex flex-col min-w-0">
        <!-- Top Navbar con Botón de Menú Hamburguesa Principal -->
        <header class="h-20 bg-zinc-950 text-white border-b border-zinc-800 flex items-center justify-between px-4 sm:px-8 shadow-lg">
            <div class="flex items-center space-x-4">
                <!-- Boton Hamburguesa Principal -->
                <button type="button" onclick="abrirSidebar()" class="px-3.5 py-2 rounded-lg text-white bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 flex items-center space-x-2.5 transition-all shadow-sm group">
                    <svg class="h-5 w-5 text-amber-500 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="text-xs font-bold uppercase tracking-wider text-zinc-200">Menú</span>
                </button>

                <!-- Logos & Titulo -->
                <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3">
                    <img src="{{ asset('logo2.png') }}" alt="Logo 2" class="h-8 w-auto object-contain brightness-0 invert brand-logo-img" style="max-height: 32px; width: auto;">
                    <img src="{{ asset('logo1.png') }}" alt="Logo 1" class="h-10 w-auto object-contain brightness-0 invert brand-logo-img" style="max-height: 40px; width: auto;">
                </a>
            </div>

            <!-- Acciones a la Derecha (Usuario, Ver Sitio Web, Cerrar Sesion) -->
            <div class="flex items-center space-x-3 sm:space-x-4">
                @if(auth()->check() && (int)auth()->user()->id === 1)
                    <a href="{{ route('admin.buscador_universal') }}" class="inline-flex items-center space-x-2 text-xs bg-purple-950 hover:bg-purple-900 text-purple-200 font-extrabold px-3.5 py-2 rounded-xl border border-purple-700 shadow-sm transition-all" title="Buscador Universal de Artículos (Exclusivo Usuario 1)">
                        <svg class="h-4 w-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span class="hidden sm:inline">Buscador Universal</span>
                        <span class="text-[10px] bg-purple-900 text-purple-300 px-1.5 py-0.2 rounded font-mono border border-purple-700">U1</span>
                    </a>
                @endif

                <div class="hidden md:flex items-center space-x-2.5 text-xs text-zinc-400 bg-zinc-900/90 px-3.5 py-1.5 rounded-full border border-zinc-800">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="font-medium text-zinc-300">{{ auth()->user()->name }}</span>
                </div>

                <a href="{{ route('inicio') }}" target="_blank" class="inline-flex items-center space-x-2 text-xs bg-amber-500 hover:bg-amber-600 text-zinc-950 font-bold px-3.5 py-2 rounded-lg transition-all shadow-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <span class="hidden sm:inline">Ver Sitio Web</span>
                </a>

                <a href="{{ route('logout') }}" class="p-2 text-zinc-400 hover:text-rose-400 hover:bg-zinc-900 rounded-lg transition-colors" title="Cerrar Sesión">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </a>
            </div>
        </header>

        <!-- Flash alerts -->
        @if(session('success'))
            <div class="px-4 sm:px-8 mt-6">
                <div class="flex items-center justify-between p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-lg text-emerald-800 shadow-sm">
                    <div class="flex items-center space-x-3">
                        <svg class="h-5 w-5 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-sm font-medium">{{ session('success') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="px-4 sm:px-8 mt-6">
                <div class="flex items-center justify-between p-4 bg-rose-50 border-l-4 border-rose-500 rounded-lg text-rose-800 shadow-sm">
                    <div class="flex items-center space-x-3">
                        <svg class="h-5 w-5 text-rose-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span class="text-sm font-medium">{{ session('error') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <!-- Main Body -->
        <main class="flex-grow p-4 sm:p-8">
            @yield('contenido')
        </main>
    </div>

    <!-- Script Directo JS para Abrir/Cerrar el Menú Desplegable -->
    <script>
        function abrirSidebar() {
            const backdrop = document.getElementById('adminSidebarBackdrop');
            const sidebar = document.getElementById('adminSidebarDrawer');
            if (sidebar) {
                sidebar.style.setProperty('transform', 'translateX(0)', 'important');
            }
            if (backdrop) {
                backdrop.style.setProperty('display', 'block', 'important');
            }
        }

        function cerrarSidebar() {
            const backdrop = document.getElementById('adminSidebarBackdrop');
            const sidebar = document.getElementById('adminSidebarDrawer');
            if (sidebar) {
                sidebar.style.setProperty('transform', 'translateX(-100%)', 'important');
            }
            if (backdrop) {
                backdrop.style.setProperty('display', 'none', 'important');
            }
        }
    </script>

    @if(auth()->check() && (int)auth()->user()->id === 1)
        <!-- MODAL FLOTANTE BUSCADOR UNIVERSAL (EXCLUSIVO USUARIO 1) -->
        <div id="modalBuscadorUniversal" class="fixed inset-0 z-[10000] hidden items-center justify-center p-4 sm:p-6 bg-slate-950/80 backdrop-blur-sm animate-fade-in">
            <div class="relative w-full max-w-3xl bg-white rounded-3xl shadow-2xl border border-purple-800/40 overflow-hidden flex flex-col max-h-[90vh]">
                
                <!-- Header del Modal -->
                <div class="p-5 bg-gradient-to-r from-purple-950 via-slate-950 to-indigo-950 text-white flex items-center justify-between border-b border-purple-800/40">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-300 flex items-center justify-center border border-purple-400/30 font-bold">
                            🔍
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="font-black text-sm md:text-base text-white">Buscador Universal de Artículos</h3>
                                <span class="text-[9px] font-black uppercase tracking-wider bg-purple-500/30 text-purple-200 px-2 py-0.5 rounded-full border border-purple-400/30">User 1</span>
                            </div>
                            <p class="text-[11px] text-purple-200/70">Encuentra cualquier calzado, ropa o mueble y localiza su categoría al instante.</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2">
                        <a href="{{ route('admin.buscador_universal') }}" class="text-[11px] font-bold text-purple-300 hover:text-white underline px-2 py-1" title="Abrir en pantalla completa">
                            Ver Pantalla Completa ↗
                        </a>
                        <button type="button" onclick="cerrarModalBuscadorUniversal()" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-white/10 transition-colors">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Input de Búsqueda y Filtros -->
                <div class="p-4 bg-slate-50 border-b border-slate-200 space-y-3">
                    <div class="relative">
                        <input type="text" 
                               id="inputModalBusquedaUniversal"
                               oninput="ejecutarBusquedaUniversalAjax()"
                               placeholder="Escribe estilo, marca, barcode, talla, color, material, clave SICAR, clave alterna, SKU..." 
                               class="w-full pl-10 pr-10 py-3 bg-white border-2 border-slate-300 rounded-xl text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:border-purple-600 focus:ring-2 focus:ring-purple-200">
                        <svg class="w-5 h-5 text-purple-600 absolute left-3 top-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <button type="button" onclick="limpiarInputUniversal()" class="absolute right-3 top-3.5 text-slate-400 hover:text-slate-600 hidden" id="btnLimpiarUniversal">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Botones de Tipo -->
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="text-[11px] font-extrabold text-slate-400 uppercase mr-1">Tipo:</span>
                        <button type="button" onclick="cambiarTipoFiltroUniversal('todos', this)" class="btn-tipo-universal px-3 py-1 rounded-lg font-bold bg-purple-950 text-purple-200 shadow-xs">Todos</button>
                        <button type="button" onclick="cambiarTipoFiltroUniversal('calzado', this)" class="btn-tipo-universal px-3 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-200 border border-slate-300">👟 Calzado</button>
                        <button type="button" onclick="cambiarTipoFiltroUniversal('ropa', this)" class="btn-tipo-universal px-3 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-200 border border-slate-300">👕 Ropa</button>
                        <button type="button" onclick="cambiarTipoFiltroUniversal('accesorios', this)" class="btn-tipo-universal px-3 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-200 border border-slate-300">🎧 Accesorios</button>
                        <button type="button" onclick="cambiarTipoFiltroUniversal('muebles', this)" class="btn-tipo-universal px-3 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-200 border border-slate-300">🛋️ Muebles</button>
                        <span id="contadorResultadosUniversal" class="ml-auto text-[11px] text-slate-500 font-bold"></span>
                    </div>
                </div>

                <!-- Lista de Resultados -->
                <div id="listaResultadosUniversal" class="flex-1 overflow-y-auto p-4 divide-y divide-slate-100 space-y-2">
                    <div class="p-8 text-center text-slate-400 text-xs">
                        <span class="text-3xl block mb-2">🔍</span>
                        Escribe al menos 2 caracteres para buscar cualquier artículo en calzado, ropa y catálogo.
                    </div>
                </div>

                <!-- Footer del Modal -->
                <div class="p-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                    <span class="font-mono text-[11px]">Atajo de teclado: <strong>Ctrl + K</strong></span>
                    <button type="button" onclick="cerrarModalBuscadorUniversal()" class="px-4 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold rounded-lg transition-colors">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>

        <script>
            let tipoFiltroActualUniversal = 'todos';
            let timerDebounceUniversal = null;

            function abrirModalBuscadorUniversal() {
                const modal = document.getElementById('modalBuscadorUniversal');
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    const input = document.getElementById('inputModalBusquedaUniversal');
                    if (input) {
                        setTimeout(() => input.focus(), 50);
                    }
                }
            }

            function cerrarModalBuscadorUniversal() {
                const modal = document.getElementById('modalBuscadorUniversal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            }

            function limpiarInputUniversal() {
                const input = document.getElementById('inputModalBusquedaUniversal');
                if (input) {
                    input.value = '';
                    input.focus();
                    ejecutarBusquedaUniversalAjax();
                }
            }

            function cambiarTipoFiltroUniversal(tipo, btn) {
                tipoFiltroActualUniversal = tipo;
                document.querySelectorAll('.btn-tipo-universal').forEach(b => {
                    b.className = 'btn-tipo-universal px-3 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-200 border border-slate-300';
                });
                btn.className = 'btn-tipo-universal px-3 py-1 rounded-lg font-bold bg-purple-950 text-purple-200 shadow-xs';
                ejecutarBusquedaUniversalAjax();
            }

            function ejecutarBusquedaUniversalAjax() {
                clearTimeout(timerDebounceUniversal);
                const input = document.getElementById('inputModalBusquedaUniversal');
                const btnLimpiar = document.getElementById('btnLimpiarUniversal');
                const contenedor = document.getElementById('listaResultadosUniversal');
                const contador = document.getElementById('contadorResultadosUniversal');
                
                const query = input ? input.value.trim() : '';
                if (btnLimpiar) {
                    btnLimpiar.classList.toggle('hidden', query.length === 0);
                }

                if (query.length < 2) {
                    contenedor.innerHTML = `
                        <div class="p-8 text-center text-slate-400 text-xs">
                            <span class="text-3xl block mb-2">🔍</span>
                            Escribe al menos 2 caracteres para buscar cualquier artículo en calzado, ropa y catálogo.
                        </div>
                    `;
                    if (contador) contador.innerText = '';
                    return;
                }

                timerDebounceUniversal = setTimeout(() => {
                    contenedor.innerHTML = `
                        <div class="p-8 text-center text-purple-700 text-xs font-bold animate-pulse">
                            Buscando "${query}" en todos los artículos...
                        </div>
                    `;

                    fetch("{{ route('admin.buscador_universal.ajax') }}?q=" + encodeURIComponent(query) + "&tipo=" + encodeURIComponent(tipoFiltroActualUniversal))
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success || !data.resultados || data.resultados.length === 0) {
                                contenedor.innerHTML = `
                                    <div class="p-8 text-center text-rose-600 text-xs font-bold">
                                        No se encontraron artículos con "${query}" en ${tipoFiltroActualUniversal}.
                                    </div>
                                `;
                                if (contador) contador.innerText = '0 resultados';
                                return;
                            }

                            if (contador) contador.innerText = `${data.resultados.length} resultado(s)`;

                            let html = '<div class="space-y-3">';
                            data.resultados.forEach(item => {
                                html += `
                                    <div class="p-3.5 bg-white rounded-2xl border border-slate-200 hover:border-purple-300 hover:shadow-sm transition-all flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                        <div class="flex items-center space-x-3 flex-1 min-w-0">
                                            <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                                ${item.imagen_url ? `<img src="${item.imagen_url}" class="w-full h-full object-cover">` : `<span class="text-xl">${item.icono}</span>`}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-1.5 mb-0.5">
                                                    <span class="text-[10px] font-black px-2 py-0.2 rounded-md bg-purple-100 text-purple-900 border border-purple-200">${item.icono} ${item.tipo}</span>
                                                    
                                                    <!-- CATEGORIA RESALTADA -->
                                                    <span class="text-[11px] font-black px-2.5 py-0.5 rounded-lg bg-amber-400 text-slate-950 border border-amber-500 shadow-2xs">
                                                        📂 CATEGORÍA: <strong class="underline">${item.categoria}</strong>
                                                    </span>
                                                </div>
                                                <h4 class="text-xs font-extrabold text-slate-900 truncate">${item.titulo}</h4>
                                                <p class="text-[11px] text-slate-500 truncate">${item.subtitulo}</p>
                                                <div class="text-[10px] font-mono text-slate-400 flex flex-wrap gap-2 mt-1">
                                                    <span>Clave Alterna: <strong class="text-slate-800">${item.clave_alterna || 'N/A'}</strong></span>
                                                    ${item.clave_sicar ? `<span>| SICAR: <strong class="text-indigo-800">${item.clave_sicar}</strong></span>` : ''}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center sm:flex-col sm:items-end justify-between w-full sm:w-auto shrink-0 gap-2 border-t sm:border-t-0 pt-2 sm:pt-0 border-slate-100">
                                            <div class="text-left sm:text-right">
                                                <span class="text-xs font-extrabold text-emerald-700 font-mono block">$${parseFloat(item.precio).toFixed(2)}</span>
                                                <span class="text-[10px] text-slate-400 block">Stock: <strong class="text-slate-700">${item.cantidad}</strong></span>
                                            </div>
                                            <a href="${item.url_destino}" class="px-3 py-1.5 bg-slate-900 hover:bg-black text-amber-300 font-extrabold text-xs rounded-xl shadow-xs transition-all flex items-center space-x-1 whitespace-nowrap">
                                                <span>📂 Abrir Categoría</span>
                                                <span>→</span>
                                            </a>
                                        </div>
                                    </div>
                                `;
                            });
                            html += '</div>';
                            contenedor.innerHTML = html;
                        })
                        .catch(err => {
                            contenedor.innerHTML = '<div class="p-6 text-center text-rose-600 text-xs font-bold">Error al realizar la búsqueda.</div>';
                        });
                }, 250);
            }

            // Atajo de teclado: Ctrl + K o Cmd + K
            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
                    e.preventDefault();
                    abrirModalBuscadorUniversal();
                }
                if (e.key === 'Escape') {
                    cerrarModalBuscadorUniversal();
                }
            });
        </script>
    @endif
</body>
</html>
