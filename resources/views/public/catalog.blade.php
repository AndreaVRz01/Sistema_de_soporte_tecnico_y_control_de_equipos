@extends($isInternalCatalog ? 'layouts.app' : 'layouts.public')

@section('title', 'Catálogo Institucional de Equipos y Préstamos')

@section('content')
<!-- Notificaciones Flash -->
@if (session('success'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 siga-alert-green neu-raised flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-emerald-600 siga-alert-icon text-xl">check_circle</span>
                <p class="font-body text-sm font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="text-emerald-700 dark:text-[#CBD5E1] hover:opacity-80 cursor-pointer">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>
    </div>
@endif

@if (session('error'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div class="p-4 rounded-xl bg-error-container border border-error/30 text-on-error-container siga-alert-red neu-raised flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-error siga-alert-icon text-xl">error</span>
                <p class="font-body text-sm font-medium">{{ session('error') }}</p>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="text-on-error-container dark:text-[#CBD5E1] hover:opacity-80 cursor-pointer">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div class="p-4 rounded-xl bg-error-container border border-error/30 text-on-error-container siga-alert-red neu-raised shadow-xs">
            <div class="flex items-center justify-between gap-2 font-bold mb-1">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-error siga-alert-icon text-xl">warning</span>
                    <span class="font-body text-sm siga-alert-title">Por favor verifique los siguientes datos:</span>
                </div>
                <button onclick="this.parentElement.parentElement.parentElement.remove()" class="text-on-error-container dark:text-[#CBD5E1] hover:opacity-80 cursor-pointer">
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
            </div>
            <ul class="list-disc list-inside text-xs font-body space-y-1 ml-6">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@auth
    @if (Auth::user()->isUsuario())
        @php
            $catalogWarningsCount = Auth::user()->activeWarningsCount();
            $catalogHasDirectBlock = Auth::user()->hasDirectBlock();
            $catalogCanBorrow = Auth::user()->canBorrow();
            $userActiveSanction = Auth::user()->sanctions()->where('status', 'activa')->latest('start_date')->latest('id')->first();
        @endphp
        @if (!$catalogCanBorrow)
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div class="p-4 rounded-xl bg-error-container border border-error/35 text-on-error-container siga-alert-red neu-raised flex flex-wrap items-center justify-between gap-3 shadow-xs">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-error siga-alert-icon text-xl mt-0.5">gavel</span>
                        <div class="space-y-0.5">
                            <p class="font-headline text-sm font-bold siga-alert-title">
                                @if ($catalogHasDirectBlock)
                                    Tu cuenta tiene un bloqueo directo activo y no puedes solicitar préstamos en este momento.
                                @elseif ($catalogWarningsCount >= \App\Models\Sanction::MAX_WARNINGS)
                                    Alcanzaste {{ $catalogWarningsCount }}/{{ \App\Models\Sanction::MAX_WARNINGS }} advertencias activas: tu cuenta está bloqueada y no puedes solicitar préstamos.
                                @else
                                    Tu cuenta está bloqueada y no puedes solicitar préstamos en este momento.
                                @endif
                            </p>
                            @if ($userActiveSanction)
                                <p class="font-body text-xs siga-alert-body">
                                    <strong>Motivo reciente:</strong> {{ $userActiveSanction->reason }}
                                    ({{ $userActiveSanction->start_date?->format('d/m/Y') }})
                                </p>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('dashboard') }}" class="rounded-xl siga-badge-red px-3.5 py-2 font-mono text-[11px] font-bold uppercase hover:brightness-95">
                        Ver mis advertencias
                    </a>
                </div>
            </div>
        @elseif ($catalogWarningsCount > 0)
            @php
                $catalogWarnAlertClass = $catalogWarningsCount >= 2
                    ? 'bg-orange-50 border-orange-300 text-orange-950 siga-alert-orange'
                    : 'bg-yellow-50 border-yellow-300 text-yellow-950 siga-alert-yellow';
                $catalogWarnIconClass = $catalogWarningsCount >= 2 ? 'text-orange-600' : 'text-yellow-700';
                $catalogWarnBtnClass = $catalogWarningsCount >= 2 ? 'siga-badge-orange' : 'siga-badge-yellow';
            @endphp
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div class="p-4 rounded-xl border {{ $catalogWarnAlertClass }} neu-raised flex flex-wrap items-center justify-between gap-3 shadow-xs">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined {{ $catalogWarnIconClass }} siga-alert-icon text-xl mt-0.5">warning</span>
                        <div class="space-y-0.5">
                            <p class="font-headline text-sm font-bold siga-alert-title">
                                Llevas {{ $catalogWarningsCount }} de {{ \App\Models\Sanction::MAX_WARNINGS }} advertencias activas.
                            </p>
                            <p class="font-body text-xs siga-alert-body">
                                Aún puedes solicitar préstamos, pero al llegar a {{ \App\Models\Sanction::MAX_WARNINGS }} advertencias tu cuenta se bloqueará automáticamente.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('dashboard') }}" class="rounded-xl {{ $catalogWarnBtnClass }} px-3.5 py-2 font-mono text-[11px] font-bold uppercase hover:brightness-95">
                        Ver detalle ({{ $catalogWarningsCount }}/{{ \App\Models\Sanction::MAX_WARNINGS }})
                    </a>
                </div>
            </div>
        @endif
    @endif
@endauth

<section class="relative z-30 mx-auto max-w-7xl px-4 pb-8 pt-8 sm:px-6 lg:px-8" id="hero">
    <div class="relative rounded-3xl bg-primary-container px-6 py-8 text-white shadow-lg sm:px-10 sm:py-10">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 font-mono text-[10px] font-bold uppercase tracking-wider text-secondary-container">
                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                Catálogo institucional
                @if ($showInventoryCounts)
                    · {{ $availableEquipmentCount }} unidades disponibles
                    @if ($totalKitsCount > 0)
                        · {{ $availableKitsCount }}/{{ $totalKitsCount }} kits disponibles
                    @endif
                @endif
            </span>
            <h1 class="mt-4 font-headline text-3xl font-bold tracking-tight sm:text-5xl">Encuentra el equipo que necesitas</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/75 sm:text-base">
                Explora el inventario disponible por categoría y solicita un préstamo desde tu cuenta institucional aprobada.
            </p>

            {{-- ============================================================ --}}
            {{-- BARRA DE BÚSQUEDA CON SUGERENCIAS (sólo aplica con el botón) --}}
            {{-- ============================================================ --}}
            <form method="GET" action="{{ route($catalogRoute) }}" id="catalogSearchForm" data-equipment-search data-suggestions-url="{{ route('public.catalog.suggestions') }}" class="mt-6 max-w-2xl relative">
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <div class="relative flex flex-col gap-2 rounded-2xl bg-surface p-2 shadow-lg dark:bg-primary sm:flex-row">
                    <label class="flex min-w-0 flex-1 items-center gap-2 px-3">
                        <span class="material-symbols-outlined text-outline">search</span>
                        <input
                            type="text"
                            name="q"
                            id="catalogSearchInput"
                            value="{{ request('q') }}"
                            placeholder="Buscar por nombre, marca o tipo de equipo…"
                            aria-label="Buscar equipos disponibles"
                            aria-controls="searchSuggestions"
                            aria-expanded="false"
                            aria-autocomplete="list"
                            aria-haspopup="listbox"
                            autocomplete="off"
                            class="w-full border-0 bg-transparent text-sm text-primary placeholder:text-outline focus:ring-0 dark:text-surface dark:placeholder:text-inverse-primary"
                        />
                        {{-- Botón limpiar búsqueda --}}
                        <button type="button" id="clearSearchBtn"
                            data-clear-equipment-search
                            class="{{ request('q') ? '' : 'hidden' }} text-outline hover:text-primary p-1 rounded-lg transition"
                            aria-label="Limpiar búsqueda"
                            title="Limpiar búsqueda">
                            <span class="material-symbols-outlined text-base">close</span>
                        </button>
                    </label>
                    <button type="submit" id="btnSubmitSearch" class="rounded-xl bg-secondary-container px-6 py-3 font-headline text-sm font-bold text-primary transition hover:brightness-95 flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-base">search</span>
                        <span>Buscar equipos</span>
                    </button>
                </div>

                {{-- Menú desplegable de sugerencias y semejanzas en tiempo real --}}
                <div id="searchSuggestions"
                     aria-live="polite"
                     class="hidden absolute z-[70] left-0 right-0 top-full mt-2 rounded-2xl bg-white text-[#001a2b] dark:bg-primary-container dark:text-surface shadow-2xl border border-outline-variant/40 dark:border-outline-variant/25 divide-y divide-outline-variant/20 max-h-80 overflow-y-auto">
                </div>
            </form>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 pb-12 sm:px-6 lg:px-8" id="catalogo">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[250px_minmax(0,1fr)]">

        {{-- ============================================================ --}}
        {{-- PANEL LATERAL DE CATEGORÍAS (nombres amigables y claros)     --}}
        {{-- ============================================================ --}}
        <aside aria-label="Categorías de equipos" class="h-fit rounded-2xl border border-outline-variant/50 bg-surface p-4 shadow-sm dark:bg-primary-container">
            <div class="mb-3 flex items-center gap-2 border-b border-outline-variant/40 pb-3">
                <span class="material-symbols-outlined text-secondary">category</span>
                <h2 class="font-headline text-base font-bold text-primary dark:text-surface">Tipo de equipo</h2>
            </div>
            @php
                $catIcons = [
                    'LAP'  => 'laptop_mac',
                    'PROY' => 'videocam',
                    'AUD'  => 'volume_up',
                    'RED'  => 'router',
                    'PER'  => 'keyboard',
                ];
                $friendlyNames = [
                    'LAP'  => 'Laptops y Computadoras',
                    'PROY' => 'Proyectores y Pantallas',
                    'AUD'  => 'Bocinas y Micrófonos',
                    'RED'  => 'Redes e Internet',
                    'PER'  => 'Accesorios y Cables',
                ];
            @endphp
            <nav class="space-y-1">
                <a
                    href="{{ route($catalogRoute, array_filter(['q' => request('q'), 'include_unavailable' => $includeUnavailable ? 1 : null])) }}"
                    @if (!request('category')) aria-current="page" @endif
                    class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm transition {{ !request('category') ? 'bg-primary-container font-bold text-white' : 'text-on-surface-variant hover:bg-surface-container-low dark:text-inverse-primary dark:hover:bg-primary/60' }}"
                >
                    <span class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-lg">apps</span>
                        Todos los equipos
                    </span>
                    @if ($showInventoryCounts)
                        <span class="font-mono text-xs">{{ $availableEquipmentCount }}</span>
                    @endif
                </a>
                @if ($totalKitsCount > 0)
                    <a
                        href="{{ route($catalogRoute, array_filter(['category' => 'KITS', 'q' => request('q')])) }}"
                        @if ($isKitsFilter) aria-current="page" @endif
                        class="flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm transition {{ $isKitsFilter ? 'bg-primary-container font-bold text-white' : 'text-on-surface-variant hover:bg-surface-container-low dark:text-inverse-primary dark:hover:bg-primary/60' }}"
                    >
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="material-symbols-outlined text-lg shrink-0">inventory_2</span>
                            <span class="min-w-0 truncate">Kits de Préstamo</span>
                        </span>
                        @if ($showInventoryCounts)
                            <span class="shrink-0 rounded-full bg-surface-container-low px-2 py-0.5 font-mono text-[10px] text-primary dark:bg-primary dark:text-surface">{{ $availableKitsCount }}/{{ $totalKitsCount }}</span>
                        @endif
                    </a>
                @endif
                @foreach ($categories as $cat)
                    @php
                        $cName = $friendlyNames[$cat->code] ?? $cat->name;
                        $catStock = (int) ($cat->available_stock_sum ?? $cat->available_equipment_count);
                    @endphp
                    <a
                        href="{{ route($catalogRoute, array_filter(['category' => $cat->code, 'q' => request('q'), 'include_unavailable' => $includeUnavailable ? 1 : null])) }}"
                        @if (request('category') === $cat->code) aria-current="page" @endif
                        class="flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm transition {{ request('category') === $cat->code ? 'bg-primary-container font-bold text-white' : 'text-on-surface-variant hover:bg-surface-container-low dark:text-inverse-primary dark:hover:bg-primary/60' }}"
                    >
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="material-symbols-outlined text-lg shrink-0">{{ $catIcons[$cat->code] ?? 'devices' }}</span>
                            <span class="min-w-0 truncate">{{ $cName }}</span>
                        </span>
                        @if ($showInventoryCounts)
                            <span class="shrink-0 rounded-full bg-surface-container-low px-2 py-0.5 font-mono text-[10px] text-primary dark:bg-primary dark:text-surface">{{ $catStock }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            @if (!$isKitsFilter)
                <div class="mt-3 border-t border-outline-variant/30 pt-3">
                    <a
                        href="{{ route($catalogRoute, array_filter(['category' => request('category'), 'q' => request('q'), 'include_unavailable' => $includeUnavailable ? null : 1])) }}"
                        class="flex items-center justify-between rounded-xl bg-surface-container-low px-3 py-2 text-xs font-medium text-on-surface-variant transition hover:text-primary dark:bg-primary dark:text-inverse-primary"
                    >
                        <span>{{ $includeUnavailable ? 'Ocultar equipos agotados' : 'Ver también agotados' }}</span>
                        <span class="material-symbols-outlined text-base">{{ $includeUnavailable ? 'visibility_off' : 'visibility' }}</span>
                    </a>
                </div>
            @endif
            @if (!$isInternalCatalog)
            <div class="mt-4 rounded-xl bg-surface-container-low p-3 dark:bg-primary">
                <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-secondary">¿Aún no tienes cuenta?</p>
                <p class="mt-1 text-xs text-on-surface-variant dark:text-inverse-primary">Regístrate y espera la aprobación del personal institucional.</p>
                <a href="{{ route('register') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline dark:text-secondary-container">
                    Crear cuenta <span class="material-symbols-outlined text-sm">arrow_forward</span>
                </a>
            </div>
            @endif
        </aside>

        {{-- ============================================================ --}}
        {{-- LISTADO DE PRODUCTOS / EQUIPOS                               --}}
        {{-- ============================================================ --}}
        <div class="min-w-0 space-y-8">
            @if ($kits->isNotEmpty())
                <section aria-label="Kits de préstamo disponibles y agotados" class="space-y-4">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <p class="font-mono text-[10px] font-bold uppercase tracking-widest text-secondary">Paquetes completos según inventario en tiempo real</p>
                            <h2 class="font-headline text-2xl font-bold text-primary dark:text-surface">Kits de Préstamo</h2>
                        </div>
                        @if ($showInventoryCounts)
                            <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">
                                {{ $availableKitsCount }} de {{ $kits->count() }} {{ $kits->count() === 1 ? 'kit completo disponible' : 'kits completos disponibles' }}
                            </p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        @foreach ($kits as $kit)
                            @php
                                $kitEval = $kitEvaluations->get($kit->id, [
                                    'is_available' => false,
                                    'available_kits' => 0,
                                    'missing_components' => [],
                                    'components' => [],
                                ]);
                                $kitAvailable = (bool) $kitEval['is_available'];
                            @endphp
                            <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border {{ $kitAvailable ? 'border-outline-variant/50' : 'border-error/40' }} bg-surface shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg dark:bg-primary-container">
                                <div class="flex items-center justify-between gap-3 border-b border-outline-variant/30 bg-surface-container-low px-5 py-3.5 dark:bg-primary/70">
                                    <div class="flex items-center gap-2">
                                        @if ($kitAvailable)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-2.5 py-1 font-mono text-[10px] font-bold uppercase text-white shadow-xs">
                                                <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                                                Disponible
                                                @if ($showInventoryCounts)
                                                    · {{ $kitEval['available_kits'] }} {{ $kitEval['available_kits'] === 1 ? 'kit' : 'kits' }}
                                                @endif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-error px-2.5 py-1 font-mono text-[10px] font-bold uppercase text-white shadow-xs">
                                                <span class="material-symbols-outlined text-xs">block</span>
                                                Agotado
                                            </span>
                                        @endif
                                    </div>
                                    <span class="rounded-full bg-primary/90 px-2.5 py-1 font-mono text-[10px] font-bold text-white">{{ $kit->code }}</span>
                                </div>

                                <div class="flex flex-1 flex-col p-5">
                                    <h3 class="font-headline text-lg font-bold text-primary dark:text-surface">{{ $kit->name }}</h3>
                                    @if ($kit->description)
                                        <p class="mt-1.5 text-xs leading-relaxed text-on-surface-variant dark:text-inverse-primary">{{ $kit->description }}</p>
                                    @endif

                                    <div class="mt-4 space-y-2 rounded-xl border border-outline-variant/40 bg-surface-container-low/70 p-3 dark:bg-primary/50">
                                        <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-secondary">Componentes requeridos</p>
                                        <ul class="space-y-1.5">
                                            @foreach ($kitEval['components'] as $comp)
                                                <li class="flex items-center justify-between gap-2 text-xs">
                                                    <span class="flex items-center gap-1.5 font-medium text-primary dark:text-surface">
                                                        <span class="material-symbols-outlined text-sm {{ $comp['is_sufficient'] ? 'text-emerald-600' : 'text-error' }}">
                                                            {{ $comp['is_sufficient'] ? 'check_circle' : 'cancel' }}
                                                        </span>
                                                        <span>{{ $comp['required'] }}× {{ $comp['label'] }}</span>
                                                    </span>
                                                    <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $comp['is_sufficient'] ? 'siga-badge-green' : 'siga-badge-red' }}">
                                                        @if ($showInventoryCounts)
                                                            {{ $comp['available'] }} disp.
                                                        @else
                                                            {{ $comp['is_sufficient'] ? 'Disponible' : 'Agotado' }}
                                                        @endif
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    @if (!$kitAvailable && !empty($kitEval['missing_components']))
                                        <div class="mt-3 rounded-xl border border-error/30 bg-error-container px-3 py-2 text-xs text-on-error-container siga-alert-red">
                                            <strong>Agotado por falta de:</strong> {{ implode(', ', $kitEval['missing_components']) }}.
                                        </div>
                                    @endif

                                    <div class="mt-5 pt-1">
                                        @if ($kitAvailable)
                                            @auth
                                                @if (Auth::user()->isUsuario())
                                                    @if (Auth::user()->canBorrow())
                                                        <button type="button"
                                                            onclick="openPublicKitLoanModal({{ $kit->id }}, @js($kit->name), @js($kit->code))"
                                                            class="w-full rounded-xl bg-primary-container px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide text-white transition hover:bg-primary flex items-center justify-center gap-2 shadow-xs cursor-pointer">
                                                            <span class="material-symbols-outlined text-base">inventory_2</span>
                                                            <span>Solicitar kit completo</span>
                                                        </button>
                                                    @else
                                                        <a href="{{ route('dashboard') }}" class="w-full rounded-xl siga-badge-red px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide flex items-center justify-center gap-2">
                                                            <span class="material-symbols-outlined text-base">gavel</span>
                                                            <span>Bloqueado por sanción</span>
                                                        </a>
                                                    @endif
                                                @else
                                                    <p class="rounded-xl bg-surface-container-low px-3 py-2.5 text-center text-xs text-outline dark:bg-primary">Inicia sesión con una cuenta solicitante para pedir este kit.</p>
                                                @endif
                                            @else
                                                <a href="{{ route('login') }}" class="w-full rounded-xl bg-primary-container px-4 py-2.5 text-center font-mono text-xs font-bold uppercase tracking-wide text-white transition hover:bg-primary flex items-center justify-center gap-2 shadow-xs">
                                                    <span class="material-symbols-outlined text-base">lock_open</span>
                                                    <span>Iniciar sesión para solicitar</span>
                                                </a>
                                            @endauth
                                        @else
                                            <button type="button" disabled
                                                class="w-full cursor-not-allowed rounded-xl border border-error/30 bg-error-container/60 px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide text-on-error-container opacity-80 flex items-center justify-center gap-2">
                                                <span class="material-symbols-outlined text-base">block</span>
                                                <span>Kit agotado</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (!$isKitsFilter)
            <div>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <p class="font-mono text-[10px] font-bold uppercase tracking-widest text-secondary">Inventario disponible para préstamo</p>
                    <h2 class="font-headline text-2xl font-bold text-primary dark:text-surface">
                        @if(request('category'))
                            {{ $friendlyNames[request('category')] ?? ($categories->firstWhere('code', request('category'))?->name ?? 'Equipos disponibles') }}
                        @else
                            Todos los equipos disponibles
                        @endif
                    </h2>
                    @if(request('q'))
                        <div class="mt-2 flex items-center gap-2 flex-wrap">
                            <span class="text-xs text-on-surface-variant dark:text-inverse-primary">Búsqueda activa:</span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container/20 border border-secondary text-primary dark:text-surface font-mono text-xs font-semibold">
                                "{{ request('q') }}"
                                <a href="{{ route($catalogRoute, array_filter(['category' => request('category')])) }}"
                                   class="text-primary hover:text-error dark:text-surface ml-1" title="Eliminar filtro de búsqueda">
                                    <span class="material-symbols-outlined text-sm">cancel</span>
                                </a>
                            </span>
                            <a href="{{ route($catalogRoute) }}" class="text-xs text-secondary hover:underline font-medium ml-2">
                                Restablecer todo
                            </a>
                        </div>
                    @endif
                </div>
                <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">{{ $equipment->total() }} {{ $equipment->total() === 1 ? 'resultado' : 'resultados' }}</p>
            </div>

            @if ($isFuzzySearch)
                <p role="status" class="mb-4 rounded-xl border border-secondary/30 bg-secondary-container/15 px-4 py-3 text-sm text-on-surface-variant dark:text-inverse-primary">
                    No encontramos una coincidencia exacta para <strong class="text-primary dark:text-surface">“{{ request('q') }}”</strong>; mostramos equipos similares.
                </p>
            @endif

            @php
                $catPlaceholderBg = [
                    'LAP'  => 'bg-blue-50',
                    'PROY' => 'bg-amber-50',
                    'AUD'  => 'bg-purple-50',
                    'RED'  => 'bg-teal-50',
                    'PER'  => 'bg-rose-50',
                ];
                $catPlaceholderIcon = [
                    'LAP'  => ['icon' => 'laptop_mac',  'color' => 'text-blue-500'],
                    'PROY' => ['icon' => 'videocam',     'color' => 'text-amber-500'],
                    'AUD'  => ['icon' => 'volume_up',    'color' => 'text-purple-500'],
                    'RED'  => ['icon' => 'router',       'color' => 'text-teal-500'],
                    'PER'  => ['icon' => 'keyboard',     'color' => 'text-rose-500'],
                ];
                $conditionLabels = [
                    'excelente' => ['label' => 'Excelente estado',  'class' => 'siga-badge-green'],
                    'bueno'     => ['label' => 'Buen estado',       'class' => 'siga-badge-green'],
                    'regular'   => ['label' => 'Estado regular',    'class' => 'siga-badge-yellow'],
                    'malo'      => ['label' => 'Requiere revisión', 'class' => 'siga-badge-red'],
                ];
            @endphp

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($equipment as $item)
                    @php
                        $code = $item->category?->code ?? '';
                        $placeholderBg   = $catPlaceholderBg[$code] ?? 'bg-surface-container-low';
                        $placeholderMeta = $catPlaceholderIcon[$code] ?? ['icon' => 'devices', 'color' => 'text-primary/50'];
                        $condInfo        = $conditionLabels[$item->physical_condition] ?? ['label' => ucfirst($item->physical_condition), 'class' => 'siga-badge-gray'];
                        $friendlyCategory = $friendlyNames[$code] ?? ($item->category->name ?? 'Equipo institucional');
                        $equipmentSpecs = trim((string) $item->specifications);
                        preg_match_all('/[^,;.\n]*(?:cargador|cable|control remoto|adaptador|funda|estuche|bater[ií]a|bolsa)[^,;.\n]*/iu', $equipmentSpecs, $accessoryMatches);
                        $loanIncludes = collect($accessoryMatches[0] ?? [])
                            ->map(fn ($accessory) => trim(preg_replace('/^incluye\s+/iu', '', trim($accessory))))
                            ->filter()
                            ->unique()
                            ->values()
                            ->all();
                        $catalogTitle = $item->catalogTitle();
                    @endphp
                    <article class="group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-outline-variant/50 bg-surface shadow-sm transition hover:-translate-y-1 hover:shadow-xl dark:bg-primary-container">

                        {{-- Imagen del producto --}}
                        <div class="relative flex h-52 items-center justify-center {{ $placeholderBg }} dark:bg-primary/70 overflow-hidden border-b border-outline-variant/30">
                            @if (!empty($item->image_url))
                                <img
                                    src="{{ $item->image_url }}"
                                    alt="Fotografía de {{ $catalogTitle }}"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    loading="lazy"
                                    onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                                />
                                <div class="hidden h-full w-full flex-col items-center justify-center p-4 text-center">
                                    <span class="material-symbols-outlined text-6xl {{ $placeholderMeta['color'] }}">{{ $placeholderMeta['icon'] }}</span>
                                    <span class="text-[11px] text-outline mt-1 font-body">Imagen no disponible</span>
                                </div>
                            @else
                                <div class="h-full w-full flex flex-col items-center justify-center p-4 text-center">
                                    <span class="material-symbols-outlined text-6xl {{ $placeholderMeta['color'] }}">{{ $placeholderMeta['icon'] }}</span>
                                    <span class="text-[11px] text-outline mt-1 font-body">Foto de referencia</span>
                                </div>
                            @endif

                            {{-- Estado de disponibilidad --}}
                            @if ($item->isAvailable())
                                <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-emerald-600/95 text-white px-2.5 py-1 font-mono text-[10px] font-bold uppercase shadow-md backdrop-blur-xs">
                                    <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                                    Disponible
                                    @if ($showInventoryCounts)
                                        · {{ $item->available_stock }} {{ (int) $item->available_stock === 1 ? 'unidad' : 'unidades' }}
                                    @endif
                                </span>
                            @else
                                <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-error/95 text-white px-2.5 py-1 font-mono text-[10px] font-bold uppercase shadow-md backdrop-blur-xs">
                                    <span class="material-symbols-outlined text-xs">block</span> Agotado
                                </span>
                            @endif
                            {{-- Código institucional --}}
                            <span class="absolute right-3 top-3 rounded-full bg-primary/90 text-white px-2.5 py-1 font-mono text-[10px] font-bold shadow-md border border-white/25 backdrop-blur-xs">
                                {{ $item->inventory_code }}
                            </span>
                        </div>

                        {{-- Información del producto --}}
                        <div class="flex flex-1 flex-col p-4 sm:p-5">
                            {{-- Categoría amigable --}}
                            <span class="font-mono text-[10px] font-semibold uppercase tracking-wider text-secondary">{{ $friendlyCategory }}</span>

                            {{-- Nombre del equipo --}}
                            <h3 class="mt-1 font-headline text-lg font-bold leading-snug text-primary dark:text-surface group-hover:text-secondary transition-colors">
                                {{ $catalogTitle }}
                            </h3>

                            {{-- Marca y Modelo --}}
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 font-body text-xs text-on-surface-variant dark:text-inverse-primary">
                                <span class="material-symbols-outlined text-sm text-outline">sell</span>
                                <span class="font-medium text-primary dark:text-surface">{{ $item->brand }}</span>
                                @if ($item->model)
                                    <span class="text-outline">·</span>
                                    <span>{{ $item->model }}</span>
                                @endif
                            </div>

                            <p class="mt-3 line-clamp-2 flex-1 text-xs leading-relaxed text-on-surface-variant dark:text-inverse-primary">
                                {{ $equipmentSpecs ?: 'Equipo disponible para actividades académicas, prácticas de laboratorio y proyectos institucionales.' }}
                            </p>
                            <button
                                type="button"
                                onclick="openEquipmentDetailsModal(@js([
                                    'title' => $catalogTitle,
                                    'brand' => $item->brand,
                                    'model' => $item->model,
                                    'code' => $item->inventory_code,
                                    'category' => $friendlyCategory,
                                    'specifications' => $equipmentSpecs,
                                    'includes' => $loanIncludes,
                                    'condition' => $condInfo['label'],
                                    'location' => $item->location,
                                    'available' => $item->isAvailable(),
                                    'stock' => $showInventoryCounts ? ($item->available_stock . ' / ' . $item->stock) : null,
                                ]))"
                                class="mt-2 inline-flex w-fit items-center gap-1 rounded-lg py-1 text-left text-xs font-bold text-primary underline decoration-outline-variant underline-offset-4 transition hover:text-secondary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary dark:text-inverse-primary dark:hover:text-secondary-container cursor-pointer"
                                aria-label="Ver más características de {{ $catalogTitle }}"
                            >
                                Ver más características
                                <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                            </button>

                            {{-- Datos lógicos: Stock (solo privado), Ubicación y Estado físico --}}
                            <div class="mt-4 space-y-2 border-t border-outline-variant/40 pt-3">
                                @if ($showInventoryCounts)
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-outline flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">inventory</span>
                                            Stock disponible:
                                        </span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $item->isAvailable() ? 'siga-badge-green' : 'siga-badge-red' }}">
                                            {{ $item->available_stock }} / {{ $item->stock }} {{ (int) $item->stock === 1 ? 'unidad' : 'unidades' }}
                                        </span>
                                    </div>
                                @endif
                                <div class="flex items-start justify-between gap-3 text-xs">
                                    <span class="text-outline flex items-center gap-1 shrink-0">
                                        <span class="material-symbols-outlined text-sm">location_on</span>
                                        Lugar de entrega:
                                    </span>
                                    <span class="font-medium text-primary dark:text-surface text-right break-words">{{ $item->location }}</span>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-outline flex items-center gap-1">
                                        <span class="material-symbols-outlined text-sm">verified</span>
                                        Estado físico:
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $condInfo['class'] }}">
                                        {{ $condInfo['label'] }}
                                    </span>
                                </div>
                            </div>

                            {{-- Botón de acción --}}
                            <div class="mt-5">
                                @if (!$item->isAvailable())
                                    <button type="button" disabled
                                        class="w-full cursor-not-allowed rounded-xl border border-error/30 bg-error-container/60 px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide text-on-error-container opacity-80 flex items-center justify-center gap-2">
                                        <span class="material-symbols-outlined text-base">block</span>
                                        <span>Agotado</span>
                                    </button>
                                @else
                                @auth
                                    @if (Auth::user()->isUsuario())
                                        @if (Auth::user()->canBorrow())
                                            <button type="button"
                                                onclick="openPublicLoanModal({{ $item->id }}, @js($catalogTitle), @js($item->inventory_code), {{ $showInventoryCounts ? (int) $item->available_stock : 1 }})"
                                                class="w-full rounded-xl bg-primary-container px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide text-white transition hover:bg-primary flex items-center justify-center gap-2 shadow-xs cursor-pointer">
                                                <span class="material-symbols-outlined text-base">handshake</span>
                                                <span>Solicitar préstamo</span>
                                            </button>
                                        @else
                                            <a href="{{ route('dashboard') }}"
                                               class="w-full rounded-xl siga-badge-red px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide transition hover:brightness-95 flex items-center justify-center gap-2">
                                                <span class="material-symbols-outlined text-base">gavel</span>
                                                <span>Bloqueado por sanción</span>
                                            </a>
                                        @endif
                                    @else
                                        <p class="rounded-xl bg-surface-container-low px-3 py-2.5 text-center text-xs text-outline dark:bg-primary">Inicia sesión con una cuenta solicitante para pedirlo.</p>
                                    @endif
                                @else
                                    <a href="{{ route('login') }}" class="block w-full rounded-xl bg-primary-container px-4 py-2.5 text-center font-mono text-xs font-bold uppercase tracking-wide text-white transition hover:bg-primary flex items-center justify-center gap-2 shadow-xs">
                                        <span class="material-symbols-outlined text-base">lock_open</span>
                                        <span>Iniciar sesión para solicitar</span>
                                    </a>
                                @endauth
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-3xl border border-outline-variant/50 bg-surface p-10 text-center shadow-sm dark:bg-primary-container">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-surface-container-low text-secondary mb-4">
                            <span class="material-symbols-outlined text-4xl">search_off</span>
                        </div>
                        <h3 class="font-headline text-lg font-bold text-primary dark:text-surface">No se encontraron equipos con los filtros seleccionados</h3>
                        <p class="mt-1 text-sm text-on-surface-variant dark:text-inverse-primary max-w-md mx-auto">
                            No hay resultados para la búsqueda actual. Puedes intentar con otras palabras o restablecer los filtros para ver todo el inventario disponible.
                        </p>
                        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                            @if (request()->hasAny(['q', 'category']))
                                <a href="{{ route($catalogRoute) }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant px-5 py-2.5 font-mono text-xs font-bold uppercase text-on-surface-variant transition hover:bg-surface-container dark:text-inverse-primary dark:hover:bg-primary">
                                    <span class="material-symbols-outlined text-base">filter_alt_off</span>
                                    <span>Limpiar filtros</span>
                                </a>
                            @else
                                <a href="{{ route($catalogRoute) }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant px-5 py-2.5 font-mono text-xs font-bold uppercase text-on-surface-variant transition hover:bg-surface-container dark:text-inverse-primary dark:hover:bg-primary">
                                    <span class="material-symbols-outlined text-base">restart_alt</span>
                                    <span>Ver catálogo completo</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>

            @if ($equipment->hasPages())
                <div class="pt-8">{{ $equipment->links() }}</div>
            @endif
            </div>
            @endif
        </div>
    </div>
</section>

<div id="equipmentDetailsModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-primary/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="equipmentDetailsTitle">
    <div class="neu-raised flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-outline-variant/40 shadow-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-outline-variant/40 p-5 sm:p-6">
            <div class="min-w-0">
                <span id="equipmentDetailsCategory" class="font-mono text-[10px] font-bold uppercase tracking-widest text-secondary"></span>
                <h2 id="equipmentDetailsTitle" class="mt-1 font-headline text-xl font-bold text-primary dark:text-surface sm:text-2xl"></h2>
                <p id="equipmentDetailsModel" class="mt-1 text-sm text-on-surface-variant dark:text-inverse-primary"></p>
            </div>
            <button type="button" id="closeEquipmentDetailsModal" aria-label="Cerrar características del equipo" class="shrink-0 rounded-lg p-2 text-outline transition hover:bg-surface-container hover:text-primary dark:hover:bg-primary-container cursor-pointer">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <div class="space-y-5 overflow-y-auto p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-surface-container-low p-3 dark:bg-primary/60">
                    <span class="font-mono text-[10px] font-bold uppercase text-outline">Código de inventario</span>
                    <p id="equipmentDetailsCode" class="mt-1 break-all font-mono text-sm font-bold text-primary dark:text-surface"></p>
                </div>
                <div class="rounded-xl bg-surface-container-low p-3 dark:bg-primary/60">
                    <span class="font-mono text-[10px] font-bold uppercase text-outline">Disponibilidad</span>
                    <p id="equipmentDetailsAvailability" class="mt-1 text-sm font-bold"></p>
                </div>
                <div class="rounded-xl bg-surface-container-low p-3 dark:bg-primary/60">
                    <span class="font-mono text-[10px] font-bold uppercase text-outline">Estado físico</span>
                    <p id="equipmentDetailsCondition" class="mt-1 text-sm font-bold text-primary dark:text-surface"></p>
                </div>
                <div class="rounded-xl bg-surface-container-low p-3 dark:bg-primary/60">
                    <span class="font-mono text-[10px] font-bold uppercase text-outline">Lugar de entrega</span>
                    <p id="equipmentDetailsLocation" class="mt-1 text-sm font-bold text-primary dark:text-surface"></p>
                </div>
            </div>
            <section>
                <h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Especificaciones técnicas</h3>
                <p id="equipmentDetailsSpecs" class="mt-2 whitespace-pre-line rounded-xl border border-outline-variant/40 bg-surface-container-low/70 p-4 text-sm leading-relaxed text-on-surface-variant dark:bg-primary/50 dark:text-inverse-primary"></p>
            </section>
            <section>
                <h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Qué incluye el préstamo</h3>
                <ul id="equipmentDetailsIncludes" class="mt-2 space-y-2 text-sm text-on-surface-variant dark:text-inverse-primary"></ul>
            </section>
        </div>
    </div>
</div>

@if (!$isInternalCatalog)
<!-- ========================================================================= -->
<!-- SECCIÓN DE INFORMACIÓN: CÓMO FUNCIONA EL PRÉSTAMO                         -->
<!-- ========================================================================= -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16" id="como-funciona">
    <div class="p-8 sm:p-12 rounded-3xl neu-inset">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="font-mono text-xs text-secondary uppercase tracking-widest font-bold">Procedimiento Institucional</span>
            <h2 class="font-headline text-2xl sm:text-3xl font-bold text-primary dark:text-surface mt-1">¿Cómo solicitar un equipo?</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="p-6 rounded-2xl neu-raised text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-xl bg-primary-container text-secondary-container flex items-center justify-center font-headline font-bold text-lg">
                    1
                </div>
                <h3 class="font-headline text-base font-bold text-primary dark:text-surface">Consulta & Solicitud</h3>
                <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary leading-relaxed">
                    Localiza el equipo en el catálogo y genera tu folio digital de solicitud con tu matrícula o número de empleado institucional.
                </p>
            </div>

            <div class="p-6 rounded-2xl neu-raised text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-xl bg-primary-container text-secondary-container flex items-center justify-center font-headline font-bold text-lg">
                    2
                </div>
                <h3 class="font-headline text-base font-bold text-primary dark:text-surface">Recepción en Ventanilla</h3>
                <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary leading-relaxed">
                    Presenta tu credencial universitaria en el módulo central de préstamos para validación de accesorios y entrega del bien.
                </p>
            </div>

            <div class="p-6 rounded-2xl neu-raised text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-xl bg-primary-container text-secondary-container flex items-center justify-center font-headline font-bold text-lg">
                    3
                </div>
                <h3 class="font-headline text-base font-bold text-primary dark:text-surface">Devolución y Checklist</h3>
                <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary leading-relaxed">
                    Entrega el equipo en la fecha pactada. El técnico validará el estado funcional y emitirá tu liberación de resguardo.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- ========================================================================= -->
<!-- HORARIOS DE ATENCIÓN Y ENTREGA                                            -->
<!-- ========================================================================= -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16" id="horarios">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
        <div>
            <span class="font-mono text-xs text-secondary uppercase tracking-widest font-bold">Ventanilla y bodega central</span>
            <h2 class="font-headline text-2xl sm:text-3xl font-bold text-primary dark:text-surface mt-1 mb-4">Horarios de Atención y Entrega de Equipamiento</h2>
            <p class="font-body text-sm text-on-surface-variant dark:text-inverse-primary leading-relaxed mb-6">Las entregas y devoluciones se realizan en los bloques autorizados para revisar la condición y los accesorios de cada activo.</p>
            <div class="space-y-3">
                <div class="neu-raised rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3"><span class="material-symbols-outlined text-secondary">wb_sunny</span><div><h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Turno Matutino</h3><p class="font-body text-xs text-outline">Lunes a viernes · Despacho principal</p></div></div>
                    <span class="font-mono text-xs font-bold text-secondary">07:30 - 13:00 hrs</span>
                </div>
                <div class="neu-raised rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3"><span class="material-symbols-outlined text-secondary">wb_twilight</span><div><h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Turno Vespertino</h3><p class="font-body text-xs text-outline">Lunes a viernes · Devoluciones y cierre</p></div></div>
                    <span class="font-mono text-xs font-bold text-secondary">14:30 - 18:30 hrs</span>
                </div>
                <div class="neu-raised rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3"><span class="material-symbols-outlined text-secondary">notification_important</span><div><h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Guardia Sabatina</h3><p class="font-body text-xs text-outline">Sábados · Solo urgencias TI con ticket aprobado</p></div></div>
                    <span class="font-mono text-xs font-bold text-secondary">09:00 - 13:00 hrs</span>
                </div>
            </div>
            <p class="mt-4 font-body text-xs text-on-surface-variant dark:text-inverse-primary"><strong>Ubicación:</strong> Edificio Central Corporativo, Planta Baja, Módulo C-12.</p>
        </div>

        <div class="neu-inset rounded-2xl p-6 sm:p-8">
            <span class="font-mono text-xs text-secondary uppercase tracking-widest font-bold">Política de préstamo</span>
            <h2 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface mt-1 mb-6">Reglas y Políticas de Custodia de Equipos</h2>
            <ol class="space-y-5">
                <li class="flex gap-3"><span class="font-mono text-xs font-bold text-secondary">01</span><div><h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Identificación obligatoria</h3><p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">La entrega requiere credencial institucional y firma de recepción. No se entregan activos a terceros sin autorización.</p></div></li>
                <li class="flex gap-3"><span class="font-mono text-xs font-bold text-secondary">02</span><div><h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Devolución en fecha</h3><p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">Laptops y proyectores: hasta 15 días, con una posible prórroga de 5 días. Las herramientas se devuelven al finalizar la jornada o el proyecto.</p></div></li>
                <li class="flex gap-3"><span class="font-mono text-xs font-bold text-secondary">03</span><div><h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Inspección de retorno</h3><p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">Al devolver el activo se revisan equipo, pantalla, accesorios y cables. Reporta cualquier falla mediante un ticket.</p></div></li>
                <li class="flex gap-3"><span class="font-mono text-xs font-bold text-secondary">04</span><div><h3 class="font-headline text-sm font-bold text-primary dark:text-surface">Responsabilidad de resguardo</h3><p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">La persona solicitante es responsable del cuidado del bien durante el periodo del préstamo.</p></div></li>
            </ol>
        </div>
    </div>
</section>

<!-- ========================================================================= -->
<!-- REGLAMENTO DE RESGUARDO Y PRIVACIDAD                                      -->
<!-- ========================================================================= -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16" id="terminos">
    <div class="neu-raised rounded-2xl p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
        <div>
            <span class="font-mono text-xs text-secondary uppercase tracking-widest font-bold">Reglamento institucional</span>
            <h2 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface mt-1">Reglas de resguardo y uso responsable</h2>
            <p class="font-body text-sm text-on-surface-variant dark:text-inverse-primary mt-2 max-w-2xl">Consulta las reglas de custodia aquí y abre los términos completos de privacidad y responsabilidad cuando necesites revisarlos.</p>
        </div>
        <button type="button" data-open-terms class="neu-btn-primary shrink-0 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl font-mono text-xs font-bold uppercase tracking-wider cursor-pointer">
            <span class="material-symbols-outlined text-lg">description</span>
            <span>Ver términos</span>
        </button>
    </div>
</section>

<!-- Modal de términos completos -->
<div id="terms-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-primary/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="terms-modal-title">
    <div class="neu-raised neu-floating flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-outline-variant/40 p-5 sm:p-6">
            <div>
                <span class="font-mono text-xs font-bold uppercase tracking-widest text-secondary">Reglamento institucional</span>
                <h2 id="terms-modal-title" class="mt-1 font-headline text-xl font-bold text-primary dark:text-surface">Términos de Resguardo de Activos y Privacidad</h2>
            </div>
            <button type="button" data-close-terms aria-label="Cerrar términos" class="rounded-lg p-2 text-outline hover:bg-surface-container hover:text-primary dark:hover:bg-primary-container cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="space-y-6 overflow-y-auto p-5 font-body text-sm leading-relaxed text-on-surface-variant dark:text-inverse-primary sm:p-6">
            <div><h3 class="mb-1 font-headline font-bold text-primary dark:text-surface">1. Objeto y Propiedad Institucional</h3><p>Todos los dispositivos electrónicos, equipos de cómputo portátil, periféricos, herramientas técnicas y accesorios disponibles en SIGA Enterprise son propiedad exclusiva de la empresa. El préstamo concede una custodia temporal estrictamente para actividades laborales inherentes al cargo del empleado.</p></div>
            <div><h3 class="mb-1 font-headline font-bold text-primary dark:text-surface">2. Custodia, Cuidado y Pérdida</h3><p>El usuario solicitante es el único responsable legal y administrativo del resguardo físico del activo desde su retiro de ventanilla hasta su recepción formal en almacén. En caso de robo con violencia o extravío fuera de las instalaciones, se deberá tramitar de inmediato el acta judicial correspondiente y notificar a la mesa de control dentro de las primeras 12 horas.</p></div>
            <div><h3 class="mb-1 font-headline font-bold text-primary dark:text-surface">3. Seguridad Informática y Datos Corporativos</h3><p>Queda prohibida la instalación de software no homologado, la desactivación de agentes de telemetría y antivirus, así como la transferencia de datos confidenciales a dispositivos de almacenamiento externos no encriptados. El área de Seguridad Informática se reserva el derecho de borrado remoto preventivo en casos de alerta de extravío.</p></div>
            <div><h3 class="mb-1 font-headline font-bold text-primary dark:text-surface">4. Retorno y Sanciones por Incumplimiento</h3><p>La falta de devolución en la fecha estipulada derivará en el bloqueo de solicitudes posteriores y reporte automático a la Gerencia de Recursos Humanos y Auditoría Interna. Los daños ocasionados por dolo o negligencia comprobable podrán ser sujetos a deducción conforme a la legislación laboral aplicable.</p></div>
            <div><h3 class="mb-1 font-headline font-bold text-primary dark:text-surface">5. Privacidad y Protección de Datos Personales</h3><p>Los datos recabados en los formularios (número de empleado, departamento, firmas biométricas) se almacenan bajo rigurosos protocolos de cifrado y se emplean exclusivamente para la trazabilidad operativa y el control patrimonial de la institución.</p></div>
        </div>
        <div class="flex justify-end border-t border-outline-variant/40 p-5 sm:p-6">
            <button type="button" data-close-terms class="neu-btn-primary inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 font-mono text-xs font-bold uppercase tracking-wider cursor-pointer">
                <span class="material-symbols-outlined text-lg">check</span>
                <span>Aceptar términos</span>
            </button>
        </div>
    </div>
</div>
@endif

<!-- ========================================================================= -->
<!-- MODAL: SOLICITUD DE PRÉSTAMO PÚBLICA                                      -->
<!-- ========================================================================= -->
@auth
<div id="modalPublicLoan" class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="neu-raised rounded-2xl w-full max-w-lg p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary text-xl">handshake</span>
                <h3 class="font-headline text-lg font-bold text-primary dark:text-surface">
                    Solicitar Préstamo de Activo
                </h3>
            </div>
            <button type="button" onclick="closePublicLoanModal()" class="text-outline hover:text-primary cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route($isInternalCatalog ? 'portal.catalog.request' : 'public.catalog.request') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="equipment_id" id="publicLoanEquipId" value="" />
            <input type="hidden" name="kit_id" id="publicLoanKitId" value="" />

            <div class="p-3 rounded-xl neu-inset bg-surface-container-low">
                <span class="font-mono text-[10px] text-outline uppercase font-bold block" id="publicLoanSelectionType">Equipo Seleccionado:</span>
                <p class="font-headline font-bold text-sm text-primary dark:text-surface" id="publicLoanEquipName"></p>
                <span class="font-mono text-xs text-secondary" id="publicLoanEquipCode"></span>
            </div>

            <div id="publicLoanQuantityWrapper" class="hidden space-y-1">
                <label for="publicLoanQuantity" class="block font-mono text-xs font-bold text-primary dark:text-surface">Cantidad de unidades *</label>
                <input id="publicLoanQuantity" type="number" name="quantity" value="1" min="1" max="1" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
            </div>

            <div class="rounded-xl bg-surface-container-low p-3 dark:bg-primary space-y-2">
                <div>
                    <span class="font-mono text-[10px] font-bold uppercase text-outline">Solicitante:</span>
                    <p class="mt-1 font-headline text-sm font-bold text-primary dark:text-surface">{{ Auth::user()->name }}</p>
                    <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">La solicitud se vinculará a tu cuenta institucional aprobada.</p>
                </div>
                <div class="pt-2 border-t border-outline-variant/30">
                    <span class="font-mono text-[10px] font-bold uppercase text-outline">Lugar donde se realiza el préstamo:</span>
                    <p class="mt-0.5 font-headline text-xs font-bold text-primary dark:text-surface flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm text-secondary">location_on</span>
                        <span>Módulo de Préstamos Edificio A planta baja</span>
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Lugar donde se usará *</label>
                    <input type="text" name="location_of_use" value="{{ old('location_of_use') }}" required placeholder="Ej. Aula 12, Laboratorio B..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Fecha y hora pactada de devolución *</label>
                    <x-schedule-picker
                        name="expected_return_date"
                        mode="datetime"
                        :required="true"
                        :max-days="30"
                        :value="old('expected_return_date', \App\Support\OperatingSchedule::defaultReturnDateTime()->format('Y-m-d\TH:i'))"
                    />
                </div>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Motivo de la solicitud *</label>
                <textarea name="purpose" required rows="2" placeholder="Práctica de laboratorio, presentación, proyecto terminal..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closePublicLoanModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">send</span>
                    <span>Enviar Solicitud de Préstamo</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endauth

<script>
    const equipmentDetailsModal = document.getElementById('equipmentDetailsModal');
    const equipmentDetailsCloseButton = document.getElementById('closeEquipmentDetailsModal');
    let equipmentDetailsPreviousFocus = null;
    let equipmentDetailsPreviousOverflow = '';

    function openEquipmentDetailsModal(equipment) {
        if (!equipmentDetailsModal) return;

        equipmentDetailsPreviousFocus = document.activeElement;
        equipmentDetailsPreviousOverflow = document.body.style.overflow;
        document.getElementById('equipmentDetailsTitle').textContent = equipment.title || 'Equipo';
        document.getElementById('equipmentDetailsCategory').textContent = equipment.category || 'Equipo institucional';
        document.getElementById('equipmentDetailsModel').textContent = [
            equipment.brand,
            equipment.model ? `Modelo ${equipment.model}` : '',
        ].filter(Boolean).join(' · ');
        document.getElementById('equipmentDetailsCode').textContent = equipment.code || 'No registrado';
        document.getElementById('equipmentDetailsAvailability').textContent = equipment.stock
            ? (equipment.available ? `Disponible · Stock ${equipment.stock}` : `No disponible · Stock ${equipment.stock}`)
            : (equipment.available ? 'Disponible' : 'No disponible');
        document.getElementById('equipmentDetailsAvailability').className = equipment.available
            ? 'mt-1 text-sm font-bold text-emerald-700 dark:text-emerald-400'
            : 'mt-1 text-sm font-bold text-error';
        document.getElementById('equipmentDetailsCondition').textContent = equipment.condition || 'No registrada';
        document.getElementById('equipmentDetailsLocation').textContent = equipment.location || 'Consulta el lugar de entrega con el personal';
        document.getElementById('equipmentDetailsSpecs').textContent = equipment.specifications || 'No se registraron especificaciones técnicas para este equipo.';

        const includesList = document.getElementById('equipmentDetailsIncludes');
        includesList.replaceChildren();
        if (equipment.includes && equipment.includes.length > 0) {
            equipment.includes.forEach((item) => {
                const listItem = document.createElement('li');
                listItem.className = 'flex items-start gap-2';
                const icon = document.createElement('span');
                icon.className = 'material-symbols-outlined text-base text-secondary';
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = 'check_circle';
                const text = document.createElement('span');
                text.textContent = item;
                listItem.append(icon, text);
                includesList.append(listItem);
            });
        } else {
            const listItem = document.createElement('li');
            listItem.textContent = 'No se registraron accesorios específicos para este equipo.';
            includesList.append(listItem);
        }

        equipmentDetailsModal.classList.remove('hidden');
        equipmentDetailsModal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        equipmentDetailsCloseButton?.focus();
    }

    function closeEquipmentDetailsModal() {
        if (!equipmentDetailsModal) return;
        equipmentDetailsModal.classList.add('hidden');
        equipmentDetailsModal.classList.remove('flex');
        document.body.style.overflow = equipmentDetailsPreviousOverflow;
        equipmentDetailsPreviousFocus?.focus();
    }

    equipmentDetailsCloseButton?.addEventListener('click', closeEquipmentDetailsModal);
    equipmentDetailsModal?.addEventListener('click', (event) => {
        if (event.target === equipmentDetailsModal) closeEquipmentDetailsModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && equipmentDetailsModal && !equipmentDetailsModal.classList.contains('hidden')) {
            closeEquipmentDetailsModal();
        }
    });

    // Términos y condiciones
    const termsModal = document.getElementById('terms-modal');
    const termsClosers = document.querySelectorAll('[data-close-terms]');

    function openTermsModal() {
        if (!termsModal) return;
        termsModal.classList.remove('hidden');
        termsModal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        termsClosers[0]?.focus();
    }

    function closeTermsModal() {
        if (!termsModal) return;
        termsModal.classList.add('hidden');
        termsModal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('[data-open-terms]')) openTermsModal();
    });
    termsClosers.forEach((button) => button.addEventListener('click', closeTermsModal));
    if (termsModal) {
        termsModal.addEventListener('click', (event) => {
            if (event.target === termsModal) closeTermsModal();
        });
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && termsModal && !termsModal.classList.contains('hidden')) closeTermsModal();
    });

    // Modal de solicitud de préstamo
    const showInventoryCounts = @js($showInventoryCounts);
    const inventoryCountLabel = @js($showInventoryCounts ? ' · Stock disponible: ' : '');
    function openPublicLoanModal(id, name, code, availableStock = 1) {
        document.getElementById('publicLoanEquipId').value = id;
        document.getElementById('publicLoanKitId').value = '';
        document.getElementById('publicLoanSelectionType').textContent = 'Equipo Seleccionado:';
        document.getElementById('publicLoanEquipName').textContent = name;
        document.getElementById('publicLoanEquipCode').textContent = showInventoryCounts
            ? `Código: ${code}${inventoryCountLabel}${availableStock}`
            : `Código: ${code}`;

        const qtyWrapper = document.getElementById('publicLoanQuantityWrapper');
        const qtyInput = document.getElementById('publicLoanQuantity');
        if (availableStock > 1) {
            qtyInput.max = availableStock;
            qtyInput.value = 1;
            qtyWrapper.classList.remove('hidden');
        } else {
            qtyInput.value = 1;
            qtyInput.max = 1;
            qtyWrapper.classList.add('hidden');
        }

        document.getElementById('modalPublicLoan').classList.remove('hidden');
        if (window.sigaInitSchedulePickers) window.sigaInitSchedulePickers();
    }
    function openPublicKitLoanModal(kitId, name, code) {
        document.getElementById('publicLoanEquipId').value = '';
        document.getElementById('publicLoanKitId').value = kitId;
        document.getElementById('publicLoanSelectionType').textContent = 'Kit de Préstamo Seleccionado:';
        document.getElementById('publicLoanEquipName').textContent = name;
        document.getElementById('publicLoanEquipCode').textContent = `Código de Kit: ${code}`;
        document.getElementById('publicLoanQuantityWrapper').classList.add('hidden');
        document.getElementById('publicLoanQuantity').value = 1;
        document.getElementById('modalPublicLoan').classList.remove('hidden');
        if (window.sigaInitSchedulePickers) window.sigaInitSchedulePickers();
    }
    function closePublicLoanModal() {
        document.getElementById('modalPublicLoan').classList.add('hidden');
    }

    // =========================================================================
    // LÓGICA DE BÚSQUEDA Y SUGERENCIAS EN TIEMPO REAL (con semejanzas)
    // =========================================================================
    const searchInput = document.getElementById('catalogSearchInput');
    const searchSuggestions = document.getElementById('searchSuggestions');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    let debounceTimer = null;

    function clearSearchInput() {
        if (!searchInput) return;
        searchInput.value = '';
        if (clearSearchBtn) clearSearchBtn.classList.add('hidden');
        if (searchSuggestions) searchSuggestions.classList.add('hidden');
        // Enviar formulario para recargar resultados limpios
        document.getElementById('catalogSearchForm').submit();
    }

    if (searchInput) {
        function escapeHtml(text) {
            return String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function fetchAndRenderSuggestions(query) {
            fetch(`{{ route('public.catalog.suggestions') }}?q=${encodeURIComponent(query)}`, {
                headers: { 'Accept': 'application/json' }
            })
                .then(res => {
                    if (!res.ok) throw new Error('Error al consultar sugerencias');
                    return res.json();
                })
                .then(data => {
                    if (!Array.isArray(data) || data.length === 0) {
                        searchSuggestions.innerHTML = `
                            <div class="p-4 text-center text-xs text-[#42474d] dark:text-inverse-primary font-body">
                                No se encontraron sugerencias para "<span class="font-semibold text-[#001a2b] dark:text-surface">${escapeHtml(query)}</span>".
                                <br><span class="text-[11px]">Pulsa "Buscar equipos" para hacer una búsqueda amplia.</span>
                            </div>
                        `;
                        searchSuggestions.classList.remove('hidden');
                        return;
                    }

                    let html = `
                        <div class="px-4 py-2 bg-surface-container-low dark:bg-primary text-[10px] font-mono uppercase tracking-wider text-[#835500] dark:text-secondary-container font-bold flex items-center justify-between gap-2">
                            <span>Sugerencias (${data.length}) · selecciona un equipo o continúa la búsqueda</span>
                            <span class="text-[10px] lowercase text-[#72787e] dark:text-inverse-primary shrink-0">clic para autocompletar</span>
                        </div>
                    `;

                    data.forEach(item => {
                        const imgHtml = item.image_url
                            ? `<img src="${escapeHtml(item.image_url)}" alt="" class="w-9 h-9 rounded-lg object-cover shrink-0 border border-outline-variant/30" />`
                            : `<div class="w-9 h-9 rounded-lg bg-surface-container dark:bg-primary flex items-center justify-center shrink-0 text-[#835500] dark:text-secondary-container"><span class="material-symbols-outlined text-lg">devices</span></div>`;

                        html += `
                            <button type="button"
                                    data-suggestion-item
                                    data-suggestion-name="${escapeHtml(item.name)}"
                                    class="w-full text-left px-4 py-2.5 hover:bg-surface-container dark:hover:bg-primary/60 flex items-center gap-3 cursor-pointer transition-colors">
                                ${imgHtml}
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-bold text-[#001a2b] dark:text-surface truncate">${escapeHtml(item.name)}</p>
                                    <p class="text-[11px] text-[#42474d] dark:text-inverse-primary flex items-center gap-2 truncate">
                                        <span>${escapeHtml(item.brand)} ${escapeHtml(item.model)}</span>
                                        <span>·</span>
                                        <span class="text-[#835500] dark:text-secondary-container font-mono">${escapeHtml(item.category_name)}</span>
                                    </p>
                                </div>
                                <span class="font-mono text-[10px] bg-surface-container-low dark:bg-primary px-2 py-0.5 rounded text-[#001a2b] dark:text-surface border border-outline-variant/30 shrink-0">${escapeHtml(item.inventory_code)}</span>
                            </button>
                        `;
                    });

                    searchSuggestions.innerHTML = html;
                    searchSuggestions.classList.remove('hidden');
                })
                .catch(() => {
                    searchSuggestions.classList.add('hidden');
                });
        }

        searchInput.addEventListener('input', function() {
            const query = this.value.trim();

            if (clearSearchBtn) {
                clearSearchBtn.classList.toggle('hidden', query.length === 0);
            }

            clearTimeout(debounceTimer);

            if (query.length < 2) {
                if (searchSuggestions) searchSuggestions.classList.add('hidden');
                return;
            }

            debounceTimer = setTimeout(() => fetchAndRenderSuggestions(query), 200);
        });

        searchInput.addEventListener('focus', function() {
            const query = this.value.trim();
            if (query.length >= 2) {
                fetchAndRenderSuggestions(query);
            }
        });

        searchSuggestions.addEventListener('click', (e) => {
            const option = e.target instanceof Element ? e.target.closest('[data-suggestion-item]') : null;
            if (!option) return;
            selectSuggestion(option.dataset.suggestionName || '');
        });

        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !searchSuggestions.contains(e.target)) {
                searchSuggestions.classList.add('hidden');
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                searchSuggestions.classList.add('hidden');
            }
        });
    }

    function selectSuggestion(name) {
        if (!searchInput) return;
        searchInput.value = name;
        if (searchSuggestions) searchSuggestions.classList.add('hidden');
        if (clearSearchBtn) clearSearchBtn.classList.remove('hidden');
        document.getElementById('catalogSearchForm').submit();
    }
</script>
@endsection
