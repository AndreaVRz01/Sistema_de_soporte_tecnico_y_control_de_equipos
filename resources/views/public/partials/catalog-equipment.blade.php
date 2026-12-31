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
        'malo'      => ['label' => 'Requiere revisi�n', 'class' => 'siga-badge-red'],
    ];
@endphp

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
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
                    <article class="group flex min-w-0 flex-col overflow-hidden rounded-xl sm:rounded-2xl border border-outline-variant/50 bg-surface shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg dark:bg-primary-container">

                        {{-- Imagen del producto --}}
                        <div class="relative flex h-28 sm:h-36 items-center justify-center {{ $placeholderBg }} dark:bg-primary/70 overflow-hidden border-b border-outline-variant/30">
                            @if (!empty($item->image_url))
                                <img
                                    src="{{ $item->image_url }}"
                                    alt="Fotografía de {{ $catalogTitle }}"
                                    class="block h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    loading="lazy"
                                    onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                                />
                                <div class="hidden h-full w-full flex-col items-center justify-center p-2 text-center">
                                    <span class="material-symbols-outlined text-4xl sm:text-5xl {{ $placeholderMeta['color'] }}">{{ $placeholderMeta['icon'] }}</span>
                                    <span class="text-[10px] text-outline mt-0.5 font-body hidden sm:inline">Imagen no disponible</span>
                                </div>
                            @else
                                <div class="h-full w-full flex flex-col items-center justify-center p-2 text-center">
                                    <span class="material-symbols-outlined text-4xl sm:text-5xl {{ $placeholderMeta['color'] }}">{{ $placeholderMeta['icon'] }}</span>
                                    <span class="text-[10px] text-outline mt-0.5 font-body hidden sm:inline">Foto de referencia</span>
                                </div>
                            @endif

                            {{-- Estado de disponibilidad --}}
                            @if ($item->isAvailable())
                                <span class="absolute left-2 top-2 inline-flex items-center gap-1 rounded-full bg-emerald-600/95 text-white px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold uppercase shadow-sm backdrop-blur-xs">
                                    <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                                    Disp.
                                </span>
                            @else
                                <span class="absolute left-2 top-2 inline-flex items-center gap-1 rounded-full bg-error/95 text-white px-2 py-0.5 font-mono text-[9px] sm:text-[10px] font-bold uppercase shadow-sm backdrop-blur-xs">
                                    <span class="material-symbols-outlined text-[11px]">block</span> Agotado
                                </span>
                            @endif
                            {{-- Código institucional --}}
                            <span class="hidden sm:inline-flex absolute right-2 top-2 rounded-full bg-primary/90 text-white px-2 py-0.5 font-mono text-[9px] font-bold shadow-sm border border-white/25 backdrop-blur-xs">
                                {{ $item->inventory_code }}
                            </span>
                        </div>

                        {{-- Información del producto --}}
                        <div class="flex flex-1 flex-col p-2.5 sm:p-3.5">
                            {{-- Nombre del equipo --}}
                            <h3 class="font-headline text-xs sm:text-sm font-bold leading-snug text-primary dark:text-surface group-hover:text-secondary transition-colors line-clamp-2">
                                {{ $catalogTitle }}
                            </h3>

                            {{-- Estado y Stock esenciales --}}
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-1.5 text-[10px] sm:text-xs">
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] sm:text-[10px] font-bold border {{ $condInfo['class'] }}">
                                    {{ $condInfo['label'] }}
                                </span>
                                @if ($showInventoryCounts)
                                    <span class="font-mono text-[10px] font-bold {{ $item->isAvailable() ? 'text-emerald-600 dark:text-emerald-400' : 'text-error' }}">
                                        Stock: {{ $item->available_stock }}/{{ $item->stock }}
                                    </span>
                                @endif
                            </div>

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
                                class="mt-2 inline-flex w-fit items-center gap-1 text-[11px] font-bold text-primary underline decoration-outline-variant underline-offset-2 transition hover:text-secondary dark:text-inverse-primary dark:hover:text-secondary-container cursor-pointer"
                                aria-label="Ver más características de {{ $catalogTitle }}"
                            >
                                Detalles
                                <span class="material-symbols-outlined text-xs" aria-hidden="true">arrow_forward</span>
                            </button>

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

            @if ($equipment->total() > 0)
                @php
                    $currentPage = $equipment->currentPage();
                    $lastPage = $equipment->lastPage();
                    $startPage = max(1, $currentPage - 1);
                    $endPage = min($lastPage, $currentPage + 1);
                    if ($currentPage <= 2) {
                        $endPage = min($lastPage, 3);
                    }
                    if ($currentPage >= $lastPage - 1) {
                        $startPage = max(1, $lastPage - 2);
                    }
                @endphp
                <nav aria-label="Paginación del catálogo" data-catalog-pagination class="mt-6 flex flex-wrap items-center justify-start gap-3 rounded-2xl border border-outline-variant/40 bg-surface px-3.5 py-3 shadow-sm dark:bg-primary-container">
                    {{-- Contador corto --}}
                    <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">
                        Mostrando <span class="font-bold text-primary dark:text-surface">{{ $equipment->firstItem() }}–{{ $equipment->lastItem() }}</span> de <span class="font-bold text-primary dark:text-surface">{{ $equipment->total() }}</span>
                    </p>

                    {{-- Controles compactos de navegación alineados a la izquierda --}}
                    @if ($equipment->hasPages())
                        <div class="flex flex-wrap items-center justify-start gap-1">
                            {{-- Primera página « y Anterior ‹ --}}
                            @if ($equipment->onFirstPage())
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/30 text-xs text-outline/50 cursor-not-allowed" aria-disabled="true">«</span>
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/30 text-xs text-outline/50 cursor-not-allowed" aria-disabled="true">&lsaquo;</span>
                            @else
                                <a href="{{ $equipment->url(1) }}" aria-label="Primera página" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/40 bg-surface-container-low text-xs font-bold text-primary transition hover:border-secondary dark:bg-primary dark:text-surface">«</a>
                                <a href="{{ $equipment->previousPageUrl() }}" aria-label="Página anterior" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/40 bg-surface-container-low text-xs font-bold text-primary transition hover:border-secondary dark:bg-primary dark:text-surface">&lsaquo;</a>
                            @endif

                            @if ($startPage > 1)
                                <a href="{{ $equipment->url(1) }}" class="hidden sm:inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border border-outline-variant/40 bg-surface-container-low px-2 font-mono text-xs text-on-surface-variant transition hover:border-secondary dark:bg-primary dark:text-inverse-primary">1</a>
                                @if ($startPage > 2)
                                    <span class="hidden sm:inline-flex h-8 items-center px-1 font-mono text-xs text-outline">…</span>
                                @endif
                            @endif

                            @for ($page = $startPage; $page <= $endPage; $page++)
                                @if ($page === $currentPage)
                                    <span aria-current="page" class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg bg-secondary px-2 font-mono text-xs font-bold text-white shadow-xs">{{ $page }}</span>
                                @else
                                    <a href="{{ $equipment->url($page) }}" class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border border-outline-variant/40 bg-surface-container-low px-2 font-mono text-xs text-on-surface-variant transition hover:border-secondary dark:bg-primary dark:text-inverse-primary">{{ $page }}</a>
                                @endif
                            @endfor

                            @if ($endPage < $lastPage)
                                @if ($endPage < $lastPage - 1)
                                    <span class="hidden sm:inline-flex h-8 items-center px-1 font-mono text-xs text-outline">…</span>
                                @endif
                                <a href="{{ $equipment->url($lastPage) }}" class="hidden sm:inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border border-outline-variant/40 bg-surface-container-low px-2 font-mono text-xs text-on-surface-variant transition hover:border-secondary dark:bg-primary dark:text-inverse-primary">{{ $lastPage }}</a>
                            @endif

                            {{-- Siguiente › y Última » --}}
                            @if ($equipment->hasMorePages())
                                <a href="{{ $equipment->nextPageUrl() }}" aria-label="Página siguiente" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/40 bg-surface-container-low text-xs font-bold text-primary transition hover:border-secondary dark:bg-primary dark:text-surface">&rsaquo;</a>
                                <a href="{{ $equipment->url($lastPage) }}" aria-label="Última página" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/40 bg-surface-container-low text-xs font-bold text-primary transition hover:border-secondary dark:bg-primary dark:text-surface">»</a>
                            @else
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/30 text-xs text-outline/50 cursor-not-allowed" aria-disabled="true">&rsaquo;</span>
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-outline-variant/30 text-xs text-outline/50 cursor-not-allowed" aria-disabled="true">»</span>
                            @endif
                        </div>
                    @endif
                </nav>
            @endif

