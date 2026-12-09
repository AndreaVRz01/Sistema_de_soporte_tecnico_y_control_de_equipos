@extends('layouts.app')

@section('title', 'Control Maestro de Activos e Inventario')

@section('header')
    <div>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface tracking-tight">
            Control Maestro de Activos e Inventario
        </h1>
        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mt-1">
            Gestión patrimonial, seriales, estado físico, asignaciones y bajas lógicas.
        </p>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('kits.index') }}" class="neu-btn-secondary px-3.5 py-2 rounded-xl font-mono text-xs font-bold text-secondary flex items-center gap-1.5 hover:text-primary transition-all">
            <span class="material-symbols-outlined text-base">inventory_2</span>
            <span>Kits</span>
        </a>
        <a href="{{ route('refacciones.index') }}" class="neu-btn-secondary px-3.5 py-2 rounded-xl font-mono text-xs font-bold text-secondary flex items-center gap-2 hover:text-primary transition-all">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3.75h9l3.75 3.75v9l-3.75 3.75h-9L3.75 16.5v-9L7.5 3.75Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 9h6v6H9zM12 6.75v2.25m0 6v2.25m5.25-5.25H15m-6 0H6.75" />
            </svg>
            <span>Refacciones</span>
        </a>
        <a href="{{ route('equipment.export') }}" class="neu-btn-secondary px-3.5 py-2 rounded-xl font-mono text-xs font-bold text-secondary flex items-center gap-1.5 hover:text-primary transition-all">
            <span class="material-symbols-outlined text-base">download</span>
            <span>Exportar CSV</span>
        </a>
        @if (in_array(Auth::user()->role, ['admin', 'supervisor', 'encargado_activos'], true))
            <button type="button" onclick="openCreateModal()" class="neu-btn-primary px-4 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base">add_box</span>
                <span>+ Registrar Activo</span>
            </button>
        @endif
        <a href="{{ route('equipment.index') }}" class="neu-btn-secondary px-3.5 py-2 rounded-xl font-mono text-xs font-bold text-secondary flex items-center gap-1.5 hover:text-primary transition-all">
            <span class="material-symbols-outlined text-base">fact_check</span>
            <span>Revisar equipos</span>
        </a>
    </div>
@endsection

@section('content')
<div id="filter-results" data-ajax-filter-results class="space-y-6">

    <!-- Tarjetas de Conteo Rápido por Estatus -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <a href="{{ route('equipment.index') }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ !request('status') ? 'border-2 border-secondary' : '' }}">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Total Activos</span>
            <span class="font-headline text-xl font-bold text-primary dark:text-surface mt-1">{{ $counts['total'] }} <span class="font-mono text-[10px] font-normal text-outline">({{ $counts['total_units'] }} u.)</span></span>
        </a>
        <a href="{{ route('equipment.index', ['status' => 'disponible']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'disponible' ? 'border-2 border-emerald-500' : '' }}">
            <span class="font-mono text-[10px] text-emerald-700 dark:text-emerald-400 uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Disponibles
            </span>
            <span class="font-headline text-xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $counts['disponible'] }} <span class="font-mono text-[10px] font-normal text-outline">({{ $counts['available_units'] }} u.)</span></span>
        </a>
        <a href="{{ route('equipment.index', ['status' => 'prestado']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'prestado' ? 'border-2 border-amber-500' : '' }}">
            <span class="font-mono text-[10px] text-amber-700 dark:text-amber-400 uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> En Préstamo
            </span>
            <span class="font-headline text-xl font-bold text-amber-700 dark:text-amber-400 mt-1">{{ $counts['prestado'] }}</span>
        </a>
        <a href="{{ route('equipment.index', ['status' => 'en_mantenimiento']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'en_mantenimiento' ? 'border-2 border-error' : '' }}">
            <span class="font-mono text-[10px] text-error uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-error"></span> En Taller
            </span>
            <span class="font-headline text-xl font-bold text-error mt-1">{{ $counts['en_mantenimiento'] }}</span>
        </a>
        <a href="{{ route('equipment.index', ['status' => 'baja']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'baja' ? 'border-2 border-outline' : '' }}">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Bajas Lógicas</span>
            <span class="font-headline text-xl font-bold text-outline mt-1">{{ $counts['baja'] }}</span>
        </a>
    </div>

    <!-- Barra de Filtros y Búsqueda Relacional -->
    <div class="neu-raised rounded-2xl p-4">
        <form method="GET" action="{{ route('equipment.index') }}" data-ajax-filter data-filter-target="#filter-results" data-equipment-search data-suggestions-url="{{ route('equipment.suggestions') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            
            <!-- Campo Buscador -->
            <div class="sm:col-span-4 relative neu-inset rounded-xl flex items-center px-3 py-1.5">
                <span class="material-symbols-outlined text-secondary mr-2 text-lg">search</span>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Nombre, serie, código, categoría..."
                    aria-label="Buscar activos"
                    aria-controls="privateEquipmentSuggestions"
                    aria-expanded="false"
                    aria-autocomplete="list"
                    aria-haspopup="listbox"
                    autocomplete="off"
                    class="w-full bg-transparent border-0 font-body text-xs text-on-surface dark:text-surface focus:outline-none focus:ring-0 placeholder:text-outline dark:placeholder:text-inverse-primary p-0"
                />
                <div id="privateEquipmentSuggestions" data-equipment-suggestions aria-label="Sugerencias de equipos" class="neu-floating hidden absolute left-0 right-0 top-full z-50 mt-2 max-h-80 overflow-y-auto rounded-xl border border-outline-variant/40 bg-surface dark:bg-primary-container"></div>
            </div>

            <!-- Filtro Categoría -->
            <div class="sm:col-span-3">
                <select name="category_id" class="neu-inset w-full px-3 py-1.5 rounded-xl font-body text-xs text-on-surface dark:text-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Todas las Categorías</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $cat->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filtro Condición Física -->
            <div class="sm:col-span-3">
                <select name="physical_condition" class="neu-inset w-full px-3 py-1.5 rounded-xl font-body text-xs text-on-surface dark:text-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Cualquier Condición</option>
                    <option value="excelente" {{ request('physical_condition') === 'excelente' ? 'selected' : '' }}>Excelente</option>
                    <option value="bueno" {{ request('physical_condition') === 'bueno' ? 'selected' : '' }}>Bueno</option>
                    <option value="regular" {{ request('physical_condition') === 'regular' ? 'selected' : '' }}>Regular</option>
                    <option value="malo" {{ request('physical_condition') === 'malo' ? 'selected' : '' }}>Malo / Dañado</option>
                </select>
            </div>

            <!-- Botones de Acción -->
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="w-full neu-btn-primary py-1.5 px-3 rounded-xl font-headline text-xs font-semibold">
                    Filtrar
                </button>
                @if (request()->hasAny(['search', 'category_id', 'status', 'physical_condition', 'location']))
                    <a href="{{ route('equipment.index') }}" class="neu-btn-secondary p-1.5 rounded-xl text-outline hover:text-error" title="Limpiar filtros">
                        <span class="material-symbols-outlined text-base">filter_alt_off</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if ($isFuzzySearch)
        <p role="status" class="rounded-xl border border-secondary/30 bg-secondary-container/15 px-4 py-3 text-sm text-on-surface-variant dark:text-inverse-primary">
            No encontramos una coincidencia exacta para <strong class="text-primary dark:text-surface">“{{ request('search') }}”</strong>; mostramos activos similares.
        </p>
    @endif

    <!-- Tabla Maestra de Activos -->
    <div class="neu-raised rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-body text-xs">
                <thead>
                    <tr class="border-b border-outline-variant/40 bg-surface-container-low dark:bg-primary-container/40">
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Código & Serial</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Activo / Modelo</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Categoría</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Ubicación Física</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Stock</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Estatus</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Condición</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30">
                    @forelse ($equipment as $item)
                        <tr class="hover:bg-surface-container/50 dark:hover:bg-primary/40 transition-colors">
                            <!-- Código & Serial -->
                            <td class="p-3.5">
                                <span class="font-mono font-bold text-primary dark:text-surface block">{{ $item->inventory_code }}</span>
                                <span class="font-mono text-[11px] text-outline {{ $item->status === 'baja' ? 'line-through text-error' : '' }}">
                                    SN: {{ $item->serial_number }}
                                </span>
                            </td>

                            <!-- Activo / Modelo -->
                            <td class="p-3.5">
                                <p class="font-headline font-semibold text-primary dark:text-surface">{{ $item->name }}</p>
                                <p class="font-mono text-[11px] text-outline">{{ $item->brand }} • {{ $item->model }}</p>
                            </td>

                            <!-- Categoría -->
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] bg-surface-container dark:bg-primary-container text-primary dark:text-surface font-semibold">
                                    {{ $item->category->name ?? 'General' }}
                                </span>
                            </td>

                            <!-- Ubicación -->
                            <td class="p-3.5 font-mono text-[11px] text-on-surface-variant dark:text-inverse-primary">
                                {{ $item->location }}
                            </td>

                            <!-- Stock -->
                            <td class="p-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold {{ (int) $item->available_stock > 0 ? 'siga-badge-green' : 'siga-badge-red' }}">
                                    {{ $item->available_stock }} / {{ $item->stock }}
                                </span>
                                @if ((int) $item->available_stock === 0)
                                    <span class="block mt-0.5 font-mono text-[10px] font-bold text-error uppercase">Agotado</span>
                                @endif
                            </td>

                            <!-- Estatus -->
                            <td class="p-3.5">
                                @if ($item->status === 'disponible')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full siga-badge-green font-mono text-[11px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-live-dot"></span>
                                        Disponible
                                    </span>
                                @elseif ($item->status === 'prestado')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full siga-badge-yellow font-mono text-[11px] font-semibold">
                                        <span class="material-symbols-outlined text-xs">schedule</span>
                                        En Préstamo
                                    </span>
                                @elseif ($item->status === 'en_mantenimiento')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full siga-badge-yellow font-mono text-[11px] font-semibold">
                                        <span class="material-symbols-outlined text-xs">build</span>
                                        En mantenimiento
                                    </span>
                                @elseif ($item->status === 'baja')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full siga-badge-gray font-mono text-[11px] font-semibold">
                                        Baja Lógica
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-yellow font-mono text-[11px] font-semibold">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Condición Física -->
                            <td class="p-3.5">
                                <span class="font-mono text-[11px] text-on-surface-variant dark:text-inverse-primary">
                                    {{ ucfirst($item->physical_condition) }}
                                </span>
                            </td>

                            <!-- Acciones -->
                            <td class="p-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <!-- Ver detalle -->
                                    <button type="button" onclick="viewAssetDetails({{ $item->id }})" class="p-1 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors" title="Ver ficha técnica" aria-label="Ver detalle de {{ $item->name }}">
                                        <span class="material-symbols-outlined text-base">visibility</span>
                                    </button>

                                    @if (in_array(Auth::user()->role, ['admin', 'supervisor', 'encargado_activos'], true))
                                        <button type="button" onclick="editAssetDetails({{ $item->id }})" class="p-1 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors" title="Editar activo" aria-label="Editar {{ $item->name }}">
                                            <span class="material-symbols-outlined text-base">edit</span>
                                        </button>
                                        @if ($item->status === 'baja')
                                            <form method="POST" action="{{ route('equipment.reactivate', $item) }}" data-confirm-title="Reactivar activo" data-confirm-message="Confirma que deseas reactivar este activo." data-confirm-label="Reactivar">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 font-mono text-[10px] font-bold text-emerald-700 transition-colors hover:bg-emerald-50 hover:text-emerald-900 dark:text-emerald-400" title="Reactivar activo" aria-label="Reactivar {{ $item->name }}">
                                                    <span class="material-symbols-outlined text-base">published_with_changes</span>
                                                    <span>Reactivar</span>
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('equipment.deactivate', $item) }}" data-confirm-title="Desactivar activo" data-confirm-message="El activo se conservará en el inventario y en la bitácora." data-confirm-label="Desactivar" data-confirm-variant="danger">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 font-mono text-[10px] font-bold text-on-surface-variant transition-colors hover:bg-error-container/40 hover:text-error" title="Desactivar activo" aria-label="Desactivar {{ $item->name }}">
                                                    <span class="material-symbols-outlined text-base">block</span>
                                                    <span>Desactivar</span>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-on-surface-variant dark:text-inverse-primary">
                                <span class="material-symbols-outlined text-3xl mb-1 block">inventory_2</span>
                                <p class="font-headline font-semibold text-sm text-primary dark:text-surface">No se encontraron activos con los filtros indicados.</p>
                                <p class="font-body text-xs mt-0.5">Intente con otros criterios o registre un nuevo activo.</p>
                                @if (request()->hasAny(['search', 'category_id', 'status', 'physical_condition', 'location']))
                                    <a href="{{ route('equipment.index') }}" class="mt-3 inline-flex items-center gap-1 font-mono text-xs font-bold text-secondary hover:underline">
                                        <span class="material-symbols-outlined text-sm">filter_alt_off</span>
                                        Limpiar filtros
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        @if ($equipment->hasPages())
            <div class="p-3.5 border-t border-outline-variant/30 flex justify-between items-center">
                {{ $equipment->links() }}
            </div>
        @endif
    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL: REGISTRAR NUEVO ACTIVO                                             -->
<!-- ========================================================================= -->
<div id="modalCreateAsset" class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" onclick="if(event.target === this) closeCreateModal()">
    <div class="neu-raised rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary text-xl">inventory_2</span>
                <h3 class="font-headline text-lg font-bold text-primary dark:text-surface">Registrar Nuevo Activo Institucional</h3>
            </div>
            <button type="button" onclick="closeCreateModal()" class="text-outline hover:text-primary">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('equipment.store') }}" class="space-y-4">
            @csrf
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Categoría *</label>
                    <select name="category_id" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Código de Inventario</label>
                    <input type="text" name="inventory_code" placeholder="Auto-generado si se omite" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Nombre del Activo *</label>
                <input type="text" name="name" required placeholder="Ej. ThinkPad P16 Gen 2 Workstation" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Marca *</label>
                    <input type="text" name="brand" required placeholder="Ej. Lenovo" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Modelo *</label>
                    <input type="text" name="model" required placeholder="Ej. P16v" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Número de Serie *</label>
                    <input type="text" name="serial_number" required placeholder="Ej. SN-8923019842" class="neu-inset w-full px-3 py-2 rounded-xl text-xs font-mono" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Ubicación Física *</label>
                    <input type="text" name="location" required placeholder="Ej. Laboratorio Central A-102" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Stock Total *</label>
                    <input type="number" name="stock" value="1" min="1" max="9999" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Condición Física *</label>
                    <select name="physical_condition" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="excelente">Excelente</option>
                        <option value="bueno" selected>Bueno</option>
                        <option value="regular">Regular</option>
                        <option value="malo">Malo</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Fecha de Adquisición</label>
                    <x-schedule-picker
                        name="acquisition_date"
                        mode="date"
                        :required="false"
                        :value="old('acquisition_date', \App\Support\OperatingSchedule::nextValidDate()->format('Y-m-d'))"
                    />
                </div>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Enlace de Imagen / Fotografía del Producto (URL)</label>
                <input type="url" name="image_url" placeholder="https://ejemplo.com/foto-equipo.jpg" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                <p class="text-[10px] text-outline font-body">Pega el enlace a una imagen para que los solicitantes vean el producto en el catálogo público.</p>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Detalles y Especificaciones del Equipo</label>
                <textarea name="specifications" rows="2" placeholder="CPU, Memoria RAM, Almacenamiento, Accesorios incluidos..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeCreateModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">check</span>
                    <span>Guardar Activo</span>
                </button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditAsset" class="fixed inset-0 z-50 hidden items-center justify-center bg-primary/60 p-4 backdrop-blur-xs" aria-hidden="true" onclick="if(event.target === this) closeEditModal()">
    <div class="neu-raised max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-outline-variant/40 p-5 shadow-xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="editAssetTitle">
        <div class="mb-4 flex items-center justify-between gap-3 border-b border-outline-variant/30 pb-3">
            <div>
                <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-secondary">Inventario institucional</p>
                <h2 id="editAssetTitle" class="font-headline text-lg font-bold text-primary dark:text-surface">Editar activo</h2>
            </div>
            <button type="button" onclick="closeEditModal()" aria-label="Cerrar edición" class="rounded-lg p-2 text-outline hover:bg-surface-container hover:text-primary dark:hover:bg-primary-container">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <p id="editAssetError" role="alert" class="mb-4 hidden rounded-xl border border-error/30 bg-error-container siga-alert-red px-3 py-2 text-sm text-on-error-container"></p>
        <form id="editAssetForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Categoría *</span>
                    <select name="category_id" required class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Código de inventario *</span>
                    <input type="text" name="inventory_code" required maxlength="50" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1 sm:col-span-2">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Nombre del activo *</span>
                    <input type="text" name="name" required maxlength="255" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Marca *</span>
                    <input type="text" name="brand" required maxlength="60" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Modelo *</span>
                    <input type="text" name="model" required maxlength="60" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Número de serie *</span>
                    <input type="text" name="serial_number" required maxlength="80" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs font-mono">
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Ubicación física *</span>
                    <input type="text" name="location" required maxlength="100" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Condición física *</span>
                    <select name="physical_condition" required class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                        <option value="excelente">Excelente</option>
                        <option value="bueno">Bueno</option>
                        <option value="regular">Regular</option>
                        <option value="malo">Malo</option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Estado operativo *</span>
                    <select name="status" required class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                        <option value="disponible">Disponible</option>
                        <option value="prestado">Prestado</option>
                        <option value="en_mantenimiento">En mantenimiento</option>
                        <option value="reservado">Reservado</option>
                        <option value="baja">Baja</option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Stock total *</span>
                    <input type="number" name="stock" min="1" max="9999" required class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Stock disponible *</span>
                    <input type="number" name="available_stock" min="0" max="9999" required class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Fecha de adquisición</span>
                    <input type="date" name="acquisition_date" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1 sm:col-span-2">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Enlace de imagen</span>
                    <input type="url" name="image_url" maxlength="500" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs">
                </label>
                <label class="space-y-1 sm:col-span-2">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Especificaciones</span>
                    <textarea name="specifications" rows="3" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs"></textarea>
                </label>
                <label class="space-y-1 sm:col-span-2">
                    <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Notas</span>
                    <textarea name="notes" rows="2" class="neu-inset w-full rounded-xl border-0 px-3 py-2 text-xs"></textarea>
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t border-outline-variant/30 pt-4">
                <button type="button" onclick="closeEditModal()" class="neu-btn-secondary rounded-xl px-4 py-2 font-mono text-xs font-bold text-outline">Cancelar</button>
                <button type="submit" class="neu-btn-primary rounded-xl px-5 py-2 font-headline text-xs font-semibold">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<div id="modalAssetDetails" class="fixed inset-0 z-50 hidden items-center justify-center bg-primary/60 p-4 backdrop-blur-xs" aria-hidden="true" onclick="if(event.target === this) closeAssetDetails()">
    <section class="neu-raised max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-outline-variant/40 p-5 shadow-xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="assetDetailsTitle">
        <div class="mb-5 flex items-start justify-between gap-4 border-b border-outline-variant/30 pb-4">
            <div class="min-w-0">
                <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-secondary">Ficha de inventario</p>
                <h2 id="assetDetailsTitle" class="mt-1 break-words font-headline text-xl font-bold text-primary dark:text-surface">Detalle del activo</h2>
            </div>
            <button type="button" onclick="closeAssetDetails()" aria-label="Cerrar detalle del activo" class="shrink-0 rounded-lg p-2 text-outline hover:bg-surface-container hover:text-primary dark:hover:bg-primary-container">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <p id="assetDetailsLoading" class="py-8 text-center text-sm text-on-surface-variant dark:text-inverse-primary">Cargando información del activo…</p>
        <p id="assetDetailsError" role="alert" class="hidden rounded-xl border border-error/30 bg-error-container siga-alert-red px-3 py-2 text-sm text-on-error-container"></p>
        <dl id="assetDetailsContent" class="hidden grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ([
                'inventory_code' => 'Código de inventario',
                'serial_number' => 'Número de serie',
                'name' => 'Nombre',
                'brand' => 'Marca',
                'model' => 'Modelo',
                'category' => 'Categoría',
                'stock' => 'Stock disponible / total',
                'status' => 'Estado operativo',
                'physical_condition' => 'Condición física',
                'location' => 'Ubicación',
                'acquisition_date' => 'Fecha de adquisición',
                'image_url' => 'Enlace de imagen',
                'specifications' => 'Especificaciones',
                'notes' => 'Notas',
            ] as $field => $label)
                <div class="{{ in_array($field, ['specifications', 'notes'], true) ? 'sm:col-span-2' : '' }} rounded-xl bg-surface-container-low p-3 dark:bg-primary-container/60">
                    <dt class="font-mono text-[10px] font-bold uppercase tracking-wide text-outline">{{ $label }}</dt>
                    <dd data-asset-detail="{{ $field }}" class="mt-1 break-words font-body text-sm text-primary dark:text-surface"></dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>

<script>
    const assetShowUrlTemplate = @js(route('equipment.show', ['equipment' => '__EQUIPMENT__']));
    const assetUpdateUrlTemplate = @js(route('equipment.update', ['equipment' => '__EQUIPMENT__']));

    function openCreateModal() {
        document.getElementById('modalCreateAsset').classList.remove('hidden');
        if (window.sigaInitSchedulePickers) window.sigaInitSchedulePickers();
    }
    function closeCreateModal() {
        document.getElementById('modalCreateAsset').classList.add('hidden');
    }

    function openAssetModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeAssetModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
    }

    function closeEditModal() {
        closeAssetModal('modalEditAsset');
    }

    function closeAssetDetails() {
        closeAssetModal('modalAssetDetails');
    }

    function showAssetError(id, message) {
        const error = document.getElementById(id);
        error.textContent = message;
        error.classList.remove('hidden');
    }

    async function fetchAsset(assetId) {
        const response = await fetch(assetShowUrlTemplate.replace('__EQUIPMENT__', encodeURIComponent(assetId)), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) throw new Error('No fue posible consultar la información del activo.');
        return response.json();
    }

    function viewAssetDetails(assetId) {
        const loading = document.getElementById('assetDetailsLoading');
        const error = document.getElementById('assetDetailsError');
        const content = document.getElementById('assetDetailsContent');
        content.classList.add('hidden');
        content.classList.remove('grid');
        error.classList.add('hidden');
        loading.classList.remove('hidden');
        openAssetModal('modalAssetDetails');

        fetchAsset(assetId).then(data => {
            const statusLabels = {
                disponible: 'Disponible',
                prestado: 'En préstamo',
                en_mantenimiento: 'En mantenimiento',
                reservado: 'Reservado',
                baja: 'Baja lógica',
            };
            const conditionLabels = {
                excelente: 'Excelente',
                bueno: 'Bueno',
                regular: 'Regular',
                malo: 'Malo',
            };
            const fields = {
                inventory_code: data.inventory_code,
                serial_number: data.serial_number,
                name: data.name,
                brand: data.brand,
                model: data.model,
                category: data.category?.name,
                stock: `${data.available_stock ?? 0} / ${data.stock ?? 1} unidades`,
                status: statusLabels[data.status] || data.status,
                physical_condition: conditionLabels[data.physical_condition] || data.physical_condition,
                location: data.location,
                acquisition_date: data.acquisition_date,
                image_url: data.image_url,
                specifications: data.specifications,
                notes: data.notes,
            };
            Object.entries(fields).forEach(([field, value]) => {
                content.querySelector(`[data-asset-detail="${field}"]`).textContent = value || 'No especificado';
            });
            document.getElementById('assetDetailsTitle').textContent = data.name || 'Detalle del activo';
            loading.classList.add('hidden');
            content.classList.remove('hidden');
            content.classList.add('grid');
        }).catch(() => {
            loading.classList.add('hidden');
            showAssetError('assetDetailsError', 'No fue posible cargar el detalle. Intenta nuevamente.');
        });
    }

    function editAssetDetails(assetId) {
        const form = document.getElementById('editAssetForm');
        const error = document.getElementById('editAssetError');
        error.classList.add('hidden');
        form.action = assetUpdateUrlTemplate.replace('__EQUIPMENT__', encodeURIComponent(assetId));
        openAssetModal('modalEditAsset');

        fetchAsset(assetId).then(data => {
            ['category_id', 'inventory_code', 'serial_number', 'name', 'brand', 'model', 'location', 'physical_condition', 'status', 'stock', 'available_stock', 'acquisition_date', 'image_url', 'specifications', 'notes']
                .forEach(field => {
                    const input = form.elements.namedItem(field);
                    if (input) input.value = data[field] ?? '';
                });
            document.getElementById('editAssetTitle').textContent = `Editar: ${data.name}`;
        }).catch(() => {
            showAssetError('editAssetError', 'No fue posible cargar los datos del activo. Intenta nuevamente.');
        });
    }

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (!document.getElementById('modalCreateAsset').classList.contains('hidden')) closeCreateModal();
        if (!document.getElementById('modalEditAsset').classList.contains('hidden')) closeEditModal();
        if (!document.getElementById('modalAssetDetails').classList.contains('hidden')) closeAssetDetails();
    });
</script>
@endsection

