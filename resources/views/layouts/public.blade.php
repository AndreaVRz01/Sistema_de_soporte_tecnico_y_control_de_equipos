<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Público de Equipos y Préstamos') | PresFAM</title>
    <meta name="description" content="@yield('meta_description', 'Portal institucional de consulta, catálogo y solicitud de préstamos de equipo técnico y cómputo.')">

    <!-- Tipografías Oficiales del Sistema: Space Grotesk, Hanken Grotesk, JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:ital,wght@0,300..900;1,300..900&family=JetBrains+Mono:ital,wght@0,100..800;1,100..800&family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet">
    
    <!-- Material Symbols Outlined -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <!-- Carga de Estilos (Tailwind CSS CDN + Vite Fallback para desarrollo sin compilador previo) -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#001a2b",
                        "primary-container": "#003049",
                        "on-primary": "#ffffff",
                        "on-primary-container": "#7398b6",
                        "inverse-primary": "#a5cbea",
                        secondary: "#835500",
                        "secondary-container": "#feb956",
                        "secondary-fixed": "#ffddb4",
                        "on-secondary": "#ffffff",
                        "on-secondary-container": "#734a00",
                        tertiary: "#675f2b",
                        "tertiary-container": "#b6ac6f",
                        surface: "#fff8f7",
                        "surface-container-lowest": "#ffffff",
                        "surface-container-low": "#fff0ef",
                        "surface-container": "#ffe9e7",
                        "surface-container-high": "#ffe1df",
                        "on-surface": "#410004",
                        "on-surface-variant": "#42474d",
                        outline: "#72787e",
                        "outline-variant": "#c2c7cd",
                        error: "#ba1a1a",
                        "error-container": "#ffdad6",
                        "on-error": "#ffffff",
                        background: "#fff8f7"
                    },
                    fontFamily: {
                        headline: ["Space Grotesk", "sans-serif"],
                        body: ["Hanken Grotesk", "sans-serif"],
                        mono: ["JetBrains Mono", "monospace"]
                    }
                }
            }
        };
    </script>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        body {
            font-family: 'Hanken Grotesk', sans-serif;
            background-color: #fff8f7;
            color: #410004;
        }
        .dark body {
            background-color: #001a2b;
            color: #fff8f7;
        }
        .dark body { color: #eef4f7; }
        .dark .text-primary:not([class~="dark:text-surface"]):not([class~="dark:text-primary"]):not([class~="dark:text-primary-fixed"]):not([class~="dark:text-inverse-primary"]):not([class~="bg-surface-container"]):not([class~="bg-surface-container-low"]):not([class~="bg-secondary-container"]):not([class~="bg-error-container"]):not([class~="bg-amber-50"]):not([class~="bg-blue-50"]):not([class~="bg-emerald-50"]):not([class~="bg-gray-100"]):not(.neu-btn-primary):not(.neu-btn-secondary) { color: #e8f1f5 !important; }
        .dark .text-on-surface:not([class~="bg-surface-container"]):not([class~="bg-surface-container-low"]):not([class~="bg-secondary-container"]):not([class~="bg-error-container"]) { color: #e8f1f5 !important; }
        .dark .text-on-surface-variant:not([class~="dark:text-inverse-primary"]):not([class~="bg-surface-container"]):not([class~="bg-surface-container-low"]):not([class~="bg-error-container"]) { color: #c9d5dc !important; }
        .dark .text-outline { color: #a9bac5 !important; }
        .dark .text-secondary:not([class~="dark:text-secondary-fixed"]):not([class~="bg-secondary-container"]):not([class~="bg-amber-50"]):not(.neu-btn-secondary) { color: #ffd27b !important; }
        .dark input::placeholder, .dark textarea::placeholder { color: #a9bac5 !important; opacity: 1; }
        .dark select, .dark input, .dark textarea { color-scheme: dark; }
        .dark .minimal-auth-layout .text-primary { color: #e8f1f5 !important; }
        .dark .minimal-auth-layout .text-error { color: #f87171 !important; }
        .dark .minimal-auth-layout input,
        .dark .minimal-auth-layout select { color: #eef4f7 !important; }
        .font-headline { font-family: 'Space Grotesk', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }

        /* Neumorphic Tokens */
        .neu-raised {
            background: #fff8f7;
            box-shadow: -6px -6px 14px rgba(255, 255, 255, 0.95), 6px 6px 16px rgba(0, 48, 73, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.7);
        }
        .dark .neu-raised {
            background: #001a2b;
            box-shadow: -4px -4px 12px rgba(255, 243, 176, 0.04), 6px 6px 18px rgba(0, 10, 18, 0.75);
            border: 1px solid rgba(224, 159, 62, 0.15);
        }

        .neu-inset {
            background: #fff0ef;
            box-shadow: inset 3px 3px 6px rgba(0, 48, 73, 0.08), inset -3px -3px 6px rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(0, 48, 73, 0.06);
        }
        .dark .neu-inset {
            background: #001524;
            box-shadow: inset 3px 3px 6px rgba(0, 10, 18, 0.85), inset -2px -2px 5px rgba(255, 243, 176, 0.03);
            border: 1px solid rgba(0, 0, 0, 0.6);
        }

        .neu-btn-primary {
            background: #003049;
            color: #ffffff;
            box-shadow: -3px -3px 8px rgba(255, 255, 255, 0.6), 4px 5px 12px rgba(0, 48, 73, 0.25);
            border: 1px solid rgba(255, 243, 176, 0.2);
            transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .neu-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: -4px -4px 12px rgba(255, 255, 255, 0.8), 6px 8px 16px rgba(0, 48, 73, 0.32);
        }
        .neu-btn-primary:active {
            transform: scale(0.98);
            box-shadow: inset 3px 3px 6px rgba(0, 10, 20, 0.6), inset -2px -2px 5px rgba(255, 243, 176, 0.2);
        }

        .neu-btn-secondary {
            background: #fff8f7;
            color: #001a2b;
            box-shadow: -4px -4px 10px rgba(255, 255, 255, 0.95), 4px 4px 10px rgba(0, 48, 73, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.7);
            transition: all 0.15s ease-in-out;
        }
        .neu-btn-secondary:active {
            transform: scale(0.98);
            box-shadow: inset 2px 2px 4px rgba(0, 48, 73, 0.12), inset -2px -2px 4px rgba(255, 255, 255, 0.8);
        }
        .dark .neu-btn-secondary {
            background: #002238;
            color: #cae6ff;
            box-shadow: -3px -3px 8px rgba(255, 243, 176, 0.04), 4px 4px 10px rgba(0, 10, 18, 0.6);
            border: 1px solid rgba(224, 159, 62, 0.15);
        }

        .neu-floating {
            box-shadow: 0 20px 35px -10px rgba(0, 48, 73, 0.18), 0 1px 4px rgba(0, 48, 73, 0.06);
        }
        .dark .neu-floating {
            box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.85);
            border: 1px solid rgba(224, 159, 62, 0.2);
        }

        @keyframes live-pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(1.15); }
        }
        .animate-live-dot {
            animation: live-pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* ==========================================================================
           SISTEMA SEMÁNTICO UNIFICADO (5 COLORES FIJOS + CONTRASTE MODO OSCURO)
           ========================================================================== */
        .siga-badge-green {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .dark .siga-badge-green {
            background-color: rgba(74, 222, 128, 0.15) !important;
            color: #4ADE80 !important;
            border: 1px solid rgba(74, 222, 128, 0.30) !important;
        }
        .siga-badge-yellow {
            background-color: #fefce8;
            color: #854d0e;
            border: 1px solid #fde047;
        }
        .dark .siga-badge-yellow {
            background-color: rgba(250, 204, 21, 0.15) !important;
            color: #FACC15 !important;
            border: 1px solid rgba(250, 204, 21, 0.30) !important;
        }
        .siga-badge-orange {
            background-color: #fff7ed;
            color: #9a3412;
            border: 1px solid #fdba74;
        }
        .dark .siga-badge-orange {
            background-color: rgba(249, 115, 22, 0.15) !important;
            color: #F97316 !important;
            border: 1px solid rgba(249, 115, 22, 0.30) !important;
        }
        .siga-badge-red {
            background-color: #ffdad6;
            color: #93000a;
            border: 1px solid rgba(186, 26, 26, 0.35);
        }
        .dark .siga-badge-red {
            background-color: rgba(248, 113, 113, 0.15) !important;
            color: #F87171 !important;
            border: 1px solid rgba(248, 113, 113, 0.30) !important;
        }
        .siga-badge-gray {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .dark .siga-badge-gray {
            background-color: rgba(148, 163, 184, 0.15) !important;
            color: #94A3B8 !important;
            border: 1px solid rgba(148, 163, 184, 0.30) !important;
        }

        .dark .siga-alert-red {
            background-color: rgba(248, 113, 113, 0.12) !important;
            border-color: rgba(248, 113, 113, 0.35) !important;
            color: #F8FAFC !important;
        }
        .dark .siga-alert-red h1, .dark .siga-alert-red h2, .dark .siga-alert-red h3, .dark .siga-alert-red strong, .dark .siga-alert-red .siga-alert-title { color: #F8FAFC !important; }
        .dark .siga-alert-red p, .dark .siga-alert-red li, .dark .siga-alert-red .siga-alert-body { color: #CBD5E1 !important; }
        .dark .siga-alert-red .siga-alert-icon { color: #F87171 !important; }

        .dark .siga-alert-orange {
            background-color: rgba(249, 115, 22, 0.12) !important;
            border-color: rgba(249, 115, 22, 0.35) !important;
            color: #F8FAFC !important;
        }
        .dark .siga-alert-orange h1, .dark .siga-alert-orange h2, .dark .siga-alert-orange h3, .dark .siga-alert-orange strong, .dark .siga-alert-orange .siga-alert-title { color: #F8FAFC !important; }
        .dark .siga-alert-orange p, .dark .siga-alert-orange li, .dark .siga-alert-orange .siga-alert-body { color: #CBD5E1 !important; }
        .dark .siga-alert-orange .siga-alert-icon { color: #F97316 !important; }

        .dark .siga-alert-yellow {
            background-color: rgba(250, 204, 21, 0.12) !important;
            border-color: rgba(250, 204, 21, 0.35) !important;
            color: #F8FAFC !important;
        }
        .dark .siga-alert-yellow h1, .dark .siga-alert-yellow h2, .dark .siga-alert-yellow h3, .dark .siga-alert-yellow strong, .dark .siga-alert-yellow .siga-alert-title { color: #F8FAFC !important; }
        .dark .siga-alert-yellow p, .dark .siga-alert-yellow li, .dark .siga-alert-yellow .siga-alert-body { color: #CBD5E1 !important; }
        .dark .siga-alert-yellow .siga-alert-icon { color: #FACC15 !important; }

        .dark .siga-alert-green {
            background-color: rgba(74, 222, 128, 0.12) !important;
            border-color: rgba(74, 222, 128, 0.35) !important;
            color: #F8FAFC !important;
        }
        .dark .siga-alert-green h1, .dark .siga-alert-green h2, .dark .siga-alert-green h3, .dark .siga-alert-green strong { color: #F8FAFC !important; }
        .dark .siga-alert-green p, .dark .siga-alert-green li { color: #CBD5E1 !important; }
        .dark .siga-alert-green .siga-alert-icon { color: #4ADE80 !important; }

        .dark .siga-text-green,
        .dark .text-emerald-700,
        .dark .text-emerald-600,
        .dark .text-emerald-800,
        .dark .dark\:text-emerald-400 { color: #4ADE80 !important; }
        .dark .siga-text-yellow { color: #FACC15 !important; }
        .dark .siga-text-orange { color: #F97316 !important; }
        .dark .siga-text-red,
        .dark .text-error { color: #F87171 !important; }
        .dark .siga-text-gray { color: #94A3B8 !important; }

    </style>

    @stack('styles')
</head>
<body class="bg-surface dark:bg-primary text-on-surface dark:text-surface antialiased transition-colors duration-200 min-h-screen flex flex-col {{ View::hasSection('minimal-auth-layout') ? 'minimal-auth-layout justify-between selection:bg-secondary-container font-body' : '' }}">

    <!-- ========================================================================= -->
    <!-- HEADER PÚBLICO INSTITUCIONAL (TopNavBar)                                  -->
    <!-- ========================================================================= -->
    @if (View::hasSection('minimal-auth-layout'))
    <header class="w-full bg-surface/90 dark:bg-primary/95 backdrop-blur-md sticky top-0 z-40 shadow-xs border-b border-outline-variant/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex justify-between items-center h-16">
            <div class="flex items-center gap-3">
                <div class="neu-raised w-10 h-10 rounded-xl flex items-center justify-center text-primary-container dark:text-secondary-fixed">
                    <span class="material-symbols-outlined text-xl" style="font-variation-settings: 'FILL' 1;">terminal</span>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('public.catalog') }}" class="font-headline text-lg sm:text-xl font-bold text-primary dark:text-primary-fixed tracking-tight rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary">SIGA Enterprise</a>
                        <span class="px-2 py-0.5 rounded-full bg-secondary-container/40 text-on-secondary-container font-mono text-[10px] font-bold uppercase"></span>
                    </div>
                    <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary hidden sm:block">Consola de Operaciones &amp; Control Relacional</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a class="hidden sm:flex items-center gap-1.5 font-mono text-xs text-on-surface-variant hover:text-primary transition-colors px-3 py-1.5 rounded-lg neu-btn-secondary" href="{{ route('public.catalog') }}">
                    <span class="material-symbols-outlined text-base">menu_book</span>
                    <span>Catálogo Público</span>
                </a>
                <button aria-label="Cambiar tema de color" class="w-9 h-9 rounded-xl neu-btn-secondary flex items-center justify-center text-primary dark:text-primary-fixed cursor-pointer" id="theme-toggle" type="button">
                    <span class="material-symbols-outlined text-base" id="theme-icon">dark_mode</span>
                </button>
            </div>
        </div>
    </header>
    @else
    <header id="public-topbar" class="sticky top-0 z-40 w-full bg-surface dark:bg-primary border-b border-outline-variant/60 dark:border-primary-container shadow-xs transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            
            <!-- Marca y Disparador Menú Móvil -->
            <div class="flex items-center gap-3">
                <button aria-label="Abrir menú de navegación" aria-controls="public-side-drawer" aria-expanded="false" class="fixed left-4 top-3 z-[60] flex items-center justify-center rounded-xl p-2 text-primary transition-all hover:bg-surface-container active:scale-95 neu-raised dark:text-inverse-primary dark:hover:bg-primary-container lg:hidden" id="public-drawer-toggle" type="button" title="Mostrar u ocultar menú">
                    <span class="material-symbols-outlined text-2xl">menu</span>
                </button>

                <a href="{{ url('/') }}" class="group flex items-center gap-2.5 pl-12 lg:pl-0">
                    <div class="w-10 h-10 rounded-xl bg-primary-container text-secondary-container flex items-center justify-center font-headline font-bold neu-raised group-hover:scale-105 transition-transform">
                        <span class="material-symbols-outlined text-2xl text-secondary-container" style="font-variation-settings: 'FILL' 1;">inventory_2</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-headline text-lg sm:text-xl font-bold text-primary dark:text-surface tracking-tight leading-none">SIGA Enterprise</span>
                        <span class="font-mono text-[10px] text-secondary dark:text-secondary-fixed uppercase tracking-wider font-semibold">Portal Público de Préstamos</span>
                    </div>
                </a>
            </div>

            <nav aria-label="Navegación principal" class="hidden items-center gap-5 lg:flex">
                <a href="{{ url('/') }}#catalogo" class="font-mono text-xs font-semibold text-on-surface-variant transition-colors hover:text-secondary dark:text-inverse-primary">Catálogo</a>
                <a href="{{ url('/') }}#como-funciona" class="font-mono text-xs font-semibold text-on-surface-variant transition-colors hover:text-secondary dark:text-inverse-primary">Cómo solicitar</a>
                <a href="{{ url('/') }}#horarios" class="font-mono text-xs font-semibold text-on-surface-variant transition-colors hover:text-secondary dark:text-inverse-primary">Horarios</a>
                <a href="{{ url('/') }}#terminos" class="font-mono text-xs font-semibold text-on-surface-variant transition-colors hover:text-secondary dark:text-inverse-primary">Políticas</a>
            </nav>

            <!-- Acciones de Cabecera: Modo Oscuro & Botón de Acceso Privado -->
            <div class="flex items-center gap-3">
                <!-- Conmutador Tema Claro/Oscuro -->
                <button aria-label="Cambiar tema visual" class="p-2 w-10 h-10 rounded-xl text-primary dark:text-secondary-container neu-raised flex items-center justify-center cursor-pointer transition-transform active:scale-95" id="theme-toggle-btn" type="button" title="Cambiar tema">
                    <span class="material-symbols-outlined text-xl" id="theme-toggle-icon">dark_mode</span>
                </button>

                <!-- Acceso a la Consola Privada -->
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 neu-btn-primary px-4 py-2 rounded-xl font-mono text-xs font-bold tracking-wider uppercase transition-all">
                            <span class="material-symbols-outlined text-base">dashboard</span>
                            <span class="hidden sm:inline">Ir al Panel</span>
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center gap-2 rounded-xl border border-primary/20 px-4 py-2 font-mono text-xs font-bold uppercase tracking-wider text-primary transition-all hover:bg-surface-container dark:border-secondary-container/30 dark:text-surface dark:hover:bg-primary-container">
                            <span class="material-symbols-outlined text-base">person_add</span>
                            <span>Crear cuenta</span>
                        </a>
                        <a href="{{ route('login') }}" aria-label="Iniciar sesión" title="Iniciar sesión" class="inline-flex items-center justify-center gap-2 neu-btn-primary px-2.5 py-2 sm:px-4 rounded-xl font-mono text-xs font-bold tracking-wider uppercase transition-all">
                            <span class="material-symbols-outlined text-base">person</span>
                            <span class="hidden sm:inline">Iniciar sesión</span>
                        </a>
                    @endauth
                @else
                    <a href="{{ url('/login') }}" aria-label="Iniciar sesión" title="Iniciar sesión" class="inline-flex items-center justify-center gap-2 neu-btn-primary px-2.5 py-2 sm:px-4 rounded-xl font-mono text-xs font-bold tracking-wider uppercase transition-all">
                        <span class="material-symbols-outlined text-base">person</span>
                        <span class="hidden sm:inline">Acceso Personal</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- ========================================================================= -->
    <!-- DRAWER LATERAL OFFCANVAS (Móvil y Navegación Rápida)                       -->
    <!-- ========================================================================= -->
    <div class="fixed inset-0 z-40 hidden bg-primary/40 backdrop-blur-xs transition-opacity lg:hidden" id="drawer-backdrop"></div>
    <aside aria-label="Menú principal de navegación" aria-hidden="true" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col justify-between overflow-y-auto border-r border-outline-variant/60 bg-surface p-5 shadow-2xl transition-transform duration-300 ease-in-out dark:border-primary dark:bg-primary-container lg:hidden" id="public-side-drawer">
        <div>
            <!-- Cabecera del Drawer -->
            <div class="flex items-center justify-between pb-4 border-b border-outline-variant/30 dark:border-primary">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-primary text-secondary-container flex items-center justify-center neu-raised">
                        <span class="material-symbols-outlined text-2xl">hub</span>
                    </div>
                    <div>
                        <h2 class="font-headline text-base font-bold text-primary dark:text-surface leading-tight">SIGA Enterprise</h2>
                        <p class="font-mono text-[11px] text-on-surface-variant dark:text-inverse-primary">Catálogo & Préstamos</p>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <button aria-label="Cerrar panel lateral" class="p-2 rounded-xl text-outline hover:text-primary dark:hover:text-surface cursor-pointer lg:hidden" id="public-drawer-close" type="button">
                        <span class="material-symbols-outlined text-2xl">close</span>
                    </button>
                </div>
            </div>

            <!-- Navegación tipo exposición -->
            <nav class="mt-6 flex flex-col gap-2">
                <a href="{{ url('/') }}" class="text-primary dark:text-surface bg-surface-container dark:bg-primary font-bold rounded-xl px-4 py-3 flex items-center gap-3 neu-raised transition-all active:scale-[0.98]">
                    <span class="material-symbols-outlined text-secondary text-xl">home</span>
                    <span class="font-mono text-xs uppercase tracking-wider">Inicio</span>
                </a>
                <a href="{{ url('/') }}#catalogo" class="text-on-surface-variant dark:text-inverse-primary hover:bg-surface-container dark:hover:bg-primary/50 font-medium rounded-xl px-4 py-3 flex items-center gap-3 transition-colors">
                    <span class="material-symbols-outlined text-secondary text-xl">inventory_2</span>
                    <span class="font-mono text-xs uppercase tracking-wider">Catálogo Público</span>
                </a>
                <a href="{{ url('/') }}#como-funciona" class="text-on-surface-variant dark:text-inverse-primary hover:bg-surface-container dark:hover:bg-primary/50 font-medium rounded-xl px-4 py-3 flex items-center gap-3 transition-colors">
                    <span class="material-symbols-outlined text-secondary text-xl">help</span>
                    <span class="font-mono text-xs uppercase tracking-wider">Cómo Solicitar</span>
                </a>
                <a href="{{ url('/') }}#horarios" class="text-on-surface-variant dark:text-inverse-primary hover:bg-surface-container dark:hover:bg-primary/50 font-medium rounded-xl px-4 py-3 flex items-center gap-3 transition-colors">
                    <span class="material-symbols-outlined text-secondary text-xl">schedule</span>
                    <span class="font-mono text-xs uppercase tracking-wider">Horarios de Entrega</span>
                </a>
                <a href="{{ url('/') }}#terminos" class="text-on-surface-variant dark:text-inverse-primary hover:bg-surface-container dark:hover:bg-primary/50 font-medium rounded-xl px-4 py-3 flex items-center gap-3 transition-colors">
                    <span class="material-symbols-outlined text-secondary text-xl">policy</span>
                    <span class="font-mono text-xs uppercase tracking-wider">Políticas de Resguardo</span>
                </a>
            </nav>

            <!-- Tarjeta de Mesa de Ayuda en el Drawer -->
            <div class="mt-8 p-4 rounded-2xl bg-surface-container-low dark:bg-primary neu-inset border border-outline-variant/30">
                <div class="flex items-center gap-2 mb-2 text-secondary font-mono text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-secondary inline-block animate-live-dot"></span>
                    <span>Soporte Técnico</span>
                </div>
                <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mb-3">
                    ¿Tienes dudas con un equipo o necesitas un préstamo especial para laboratorio?
                </p>
                <div class="font-mono text-xs text-primary dark:text-surface font-semibold flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-secondary">call</span>
                    <span>Ext. 4022 / Mesa Técnica</span>
                </div>
            </div>
        </div>

        <div class="pt-6 border-t border-outline-variant/20">
            <p class="font-mono text-[10px] text-outline text-center uppercase tracking-widest">
                SIGA v1.0 • Tactile Design System
            </p>
        </div>
    </aside>
    @endif

    <!-- ========================================================================= -->
    <!-- CONTENIDO PRINCIPAL                                                       -->
    <!-- ========================================================================= -->
    <main id="public-main" class="{{ View::hasSection('minimal-auth-layout') ? 'flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 flex flex-col justify-center' : 'ml-0 w-full flex-1' }}">
        @yield('content')
    </main>

    <!-- ========================================================================= -->
    <!-- FOOTER INSTITUCIONAL PÚBLICO                                              -->
    <!-- ========================================================================= -->
    @if (View::hasSection('minimal-auth-layout'))
    <footer class="w-full py-4 text-center border-t border-outline-variant/30 text-on-surface-variant font-mono text-[11px]">
        <p>SIGA Enterprise • Sistema Institucional de Gestión de Activos, Préstamos y Mantenimiento • UPTex 2026</p>
    </footer>
    @else
    <footer id="public-footer" class="mt-16 w-full border-t border-outline-variant/60 bg-surface transition-colors duration-200 dark:border-primary-container dark:bg-primary">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                <!-- Columna 1: Identidad -->
                <div class="md:col-span-2 space-y-3">
                    <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2.5 rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary">
                        <div class="w-8 h-8 rounded-lg bg-primary-container text-secondary-container flex items-center justify-center neu-raised">
                            <span class="material-symbols-outlined text-xl">inventory_2</span>
                        </div>
                        <span class="font-headline text-lg font-bold text-primary dark:text-surface">SIGA Enterprise</span>
                    </a>
                    <p class="font-body text-sm text-on-surface-variant dark:text-inverse-primary max-w-md">
                        Sistema Institucional de Gestión de Activos, Control de Préstamos y Trazabilidad Operativa para Laboratorios y Departamentos Técnicos.
                    </p>
                    <div class="flex items-center gap-2 pt-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full neu-inset text-[11px] font-mono text-secondary font-semibold">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-live-dot"></span>
                            Sistema Operativo En Línea
                        </span>
                    </div>
                </div>

                <!-- Columna 2: Enlaces Rápidos -->
                <div>
                    <h3 class="font-mono text-xs uppercase tracking-wider text-secondary font-bold mb-3">Navegación</h3>
                    <ul class="space-y-2 font-body text-sm text-on-surface-variant dark:text-inverse-primary">
                        <li><a href="{{ url('/') }}#catalogo" class="hover:text-primary dark:hover:text-surface transition-colors">Catálogo Completo</a></li>
                        <li><a href="{{ url('/') }}#como-funciona" class="hover:text-primary dark:hover:text-surface transition-colors">Proceso de Préstamo</a></li>
                        <li><a href="{{ url('/') }}#horarios" class="hover:text-primary dark:hover:text-surface transition-colors">Ventanilla de Recepción</a></li>
                        <li><a href="{{ url('/') }}#terminos" class="hover:text-primary dark:hover:text-surface transition-colors">Responsivas y Firmas</a></li>
                    </ul>
                </div>

                <!-- Columna 3: Mesa de Ayuda -->
                <div>
                    <h3 class="font-mono text-xs uppercase tracking-wider text-secondary font-bold mb-3">Mantenimiento</h3>
                    <ul class="space-y-2 font-body text-sm text-on-surface-variant dark:text-inverse-primary">
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-secondary">location_on</span>
                            <span>Edificio Central, Módulo B</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-secondary">schedule</span>
                            <span>Lun - Vie: 07:00 a 20:00 hrs</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-secondary">mail</span>
                            <a href="mailto:prestamo.siga@gmail.com" class="font-mono text-xs font-semibold text-primary underline decoration-transparent underline-offset-2 transition-colors hover:text-secondary hover:decoration-current focus-visible:rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary dark:text-surface">prestamo.siga@gmail.com</a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Barra Inferior de Copyright -->
            <div class="pt-6 border-t border-outline-variant/30 flex flex-col sm:flex-row items-center justify-between gap-4 font-mono text-xs text-outline">
                <p>&copy; {{ date('Y') }} SIGA Enterprise. Todos los derechos reservados.</p>
                <div class="flex items-center gap-4">
                    <button type="button" data-open-terms class="hover:text-primary transition-colors">Aviso de Privacidad</button>
                    <span>•</span>
                    <button type="button" data-open-terms class="hover:text-primary transition-colors">Términos de Resguardo</button>
                </div>
            </div>
        </div>
    </footer>
    @endif

    <!-- Modales Globales -->
    @yield('modals')

    <!-- ========================================================================= -->
    <!-- SCRIPTS BASE: MODO OSCURO Y DRAWER OFFCANVAS                               -->
    <!-- ========================================================================= -->
    <script>
        // Manejo de Tema Claro / Oscuro con persistencia en localStorage
        const themeToggleBtn = document.getElementById('theme-toggle-btn') || document.getElementById('theme-toggle');
        const themeToggleIcon = document.getElementById('theme-toggle-icon') || document.getElementById('theme-icon');

        function applyTheme(isDark) {
            if (isDark) {
                document.documentElement.classList.add('dark');
                if (themeToggleIcon) themeToggleIcon.textContent = 'light_mode';
            } else {
                document.documentElement.classList.remove('dark');
                if (themeToggleIcon) themeToggleIcon.textContent = 'dark_mode';
            }
        }

        // Inicialización del tema
        const savedTheme = localStorage.getItem('siga_theme') || localStorage.getItem('theme');
        if (savedTheme) localStorage.setItem('siga_theme', savedTheme);
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            applyTheme(true);
        } else {
            applyTheme(false);
        }

        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', () => {
                const isCurrentlyDark = document.documentElement.classList.contains('dark');
                const newTheme = !isCurrentlyDark;
                applyTheme(newTheme);
                localStorage.setItem('siga_theme', newTheme ? 'dark' : 'light');
            });
        }

        // Control del Drawer Móvil
        const drawerToggle = document.getElementById('public-drawer-toggle');
        const drawerClose = document.getElementById('public-drawer-close');
        const drawer = document.getElementById('public-side-drawer');
        const backdrop = document.getElementById('drawer-backdrop');

        function setDrawerOpen(isOpen) {
            if (!drawer || !backdrop) return;
            drawer.classList.toggle('-translate-x-full', !isOpen);
            drawer.setAttribute('aria-hidden', String(!isOpen));
            drawerToggle?.setAttribute('aria-expanded', String(isOpen));
            drawerToggle?.setAttribute('aria-label', isOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
            backdrop.classList.toggle('hidden', !isOpen);
            document.body.style.overflow = isOpen ? 'hidden' : '';
        }

        function isDrawerOpen() {
            return drawer && !drawer.classList.contains('-translate-x-full');
        }

        if (drawerToggle) drawerToggle.addEventListener('click', () => setDrawerOpen(!isDrawerOpen()));
        if (drawerClose) drawerClose.addEventListener('click', () => setDrawerOpen(false));
        if (backdrop) backdrop.addEventListener('click', () => setDrawerOpen(false));
        if (drawer) drawer.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setDrawerOpen(false)));
        document.addEventListener('click', (event) => {
            if (isDrawerOpen() && !drawer.contains(event.target) && !drawerToggle?.contains(event.target)) {
                setDrawerOpen(false);
            }
        });

        // Cerrar con Escape
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isDrawerOpen()) setDrawerOpen(false);
        });
    </script>

    @stack('scripts')
</body>
</html>
