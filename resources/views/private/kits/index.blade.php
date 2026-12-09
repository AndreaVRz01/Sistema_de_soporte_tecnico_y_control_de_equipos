@extends('layouts.app')

@section('title', 'Gestión de Kits de Préstamo')

@section('header')
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('equipment.index') }}" class="text-secondary hover:text-primary flex items-center font-mono text-xs gap-1">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                <span>Volver a Activos</span>
            </a>
        </div>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface tracking-tight">
            Kits de Préstamo e Integración de Stock
        </h1>
        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mt-1">
            Paquetes compuestos por varios equipos. Si algún componente se queda sin existencias, el kit se marca como agotado automáticamente.
        </p>
    </div>

    <div class="flex items-center gap-2">
        <button type="button" onclick="openCreateKitModal()" class="neu-btn-primary px-4 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-base">add_box</span>
            <span>+ Nuevo Kit</span>
        </button>
    </div>
@endsection

@section('content')
<div class="space-y-6">
    @php
        $availableKitsCount = $kitEvaluations->filter(fn (array $eval): bool => $eval['is_available'])->count();
        $outOfStockKitsCount = $kits->count() - $availableKitsCount;
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="neu-raised rounded-2xl p-4">
            <p class="font-mono text-[10px] font-bold uppercase text-outline">Total de Kits</p>
            <p class="mt-1 font-headline text-2xl font-bold text-primary dark:text-surface">{{ $kits->count() }}</p>
        </div>
        <div class="neu-raised rounded-2xl p-4">
            <p class="font-mono text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400">Kits Completos Disponibles</p>
            <p class="mt-1 font-headline text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $availableKitsCount }}</p>
        </div>
        <div class="neu-raised rounded-2xl p-4">
            <p class="font-mono text-[10px] font-bold uppercase text-error">Kits Agotados / Incompletos</p>
            <p class="mt-1 font-headline text-2xl font-bold text-error">{{ $outOfStockKitsCount }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        @forelse ($kits as $kit)
            @php
                $eval = $kitEvaluations->get($kit->id, [
                    'is_available' => false,
                    'available_kits' => 0,
                    'missing_components' => [],
                    'components' => [],
                ]);
            @endphp
            <article class="neu-raised rounded-2xl p-5 flex flex-col justify-between gap-4 border {{ $eval['is_available'] ? 'border-emerald-500/20' : 'border-error/30' }}">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-[11px] font-bold text-secondary">{{ $kit->code }}</span>
                                @if (!$kit->is_active)
                                    <span class="px-2 py-0.5 rounded-full siga-badge-gray font-mono text-[10px] font-bold">Inactivo</span>
                                @elseif ($eval['is_available'])
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-green font-mono text-[10px] font-bold">
                                        Disponible · {{ $eval['available_kits'] }} {{ $eval['available_kits'] === 1 ? 'kit' : 'kits' }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-red font-mono text-[10px] font-bold">
                                        Agotado
                                    </span>
                                @endif
                            </div>
                            <h2 class="mt-1 font-headline text-lg font-bold text-primary dark:text-surface">{{ $kit->name }}</h2>
                            @if ($kit->description)
                                <p class="mt-1 font-body text-xs text-on-surface-variant dark:text-inverse-primary">{{ $kit->description }}</p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('kits.toggle', $kit) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="neu-btn-secondary px-3 py-1.5 rounded-xl font-mono text-[10px] font-bold cursor-pointer">
                                {{ $kit->is_active ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </div>

                    <div class="neu-inset rounded-xl p-3 space-y-2">
                        <p class="font-mono text-[10px] font-bold uppercase text-secondary">Componentes y stock actual</p>
                        @foreach ($eval['components'] as $component)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-primary dark:text-surface">
                                    {{ $component['required'] }}× {{ $component['label'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-bold {{ $component['is_sufficient'] ? 'siga-badge-green' : 'siga-badge-red' }}">
                                    {{ $component['available'] }} {{ $component['available'] === 1 ? 'disp.' : 'disp.' }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if (!$eval['is_available'] && !empty($eval['missing_components']))
                        <div class="rounded-xl bg-error-container px-3 py-2 text-xs text-on-error-container siga-alert-red">
                            <strong>Agotado por falta de:</strong> {{ implode(', ', $eval['missing_components']) }}
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="col-span-full neu-raised rounded-2xl p-8 text-center text-on-surface-variant">
                <span class="material-symbols-outlined text-4xl text-secondary mb-2 block">inventory_2</span>
                <p class="font-headline font-bold text-base text-primary dark:text-surface">No hay kits configurados todavía</p>
                <p class="font-body text-xs mt-1">Crea tu primer kit combinando equipos (por ejemplo: Laptop + Cañón + Cable HDMI).</p>
            </div>
        @endforelse
    </div>
</div>

<!-- MODAL: NUEVO KIT -->
<div id="modalCreateKit" class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" onclick="if(event.target === this) closeCreateKitModal()">
    <div class="neu-raised rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <h3 class="font-headline text-lg font-bold text-primary dark:text-surface">Crear Kit de Préstamo</h3>
            <button type="button" onclick="closeCreateKitModal()" class="text-outline hover:text-primary cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('kits.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Nombre del Kit *</label>
                    <input type="text" name="name" required placeholder="Ej. Kit Presentación Completa" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Código (opcional)</label>
                    <input type="text" name="code" placeholder="Ej. KIT-PRES-01" class="neu-inset w-full px-3 py-2 rounded-xl text-xs font-mono" />
                </div>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Descripción</label>
                <textarea name="description" rows="2" placeholder="Incluye laptop, proyector y cable HDMI para aula..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-xs font-bold text-primary dark:text-surface">Componentes del Kit *</span>
                    <button type="button" onclick="addKitComponentRow()" class="neu-btn-secondary px-2.5 py-1 rounded-lg font-mono text-[10px] font-bold text-secondary cursor-pointer">
                        + Agregar componente
                    </button>
                </div>

                <div id="kitComponentsContainer" class="space-y-3">
                    <div class="neu-inset rounded-xl p-3 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end" data-component-row>
                        <div class="sm:col-span-4 space-y-1">
                            <label class="block font-mono text-[10px] font-bold text-outline">Etiqueta *</label>
                            <input type="text" name="components[0][label]" required placeholder="Ej. Laptop / Cañón / Cable HDMI" class="w-full px-2.5 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary" />
                        </div>
                        <div class="sm:col-span-3 space-y-1">
                            <label class="block font-mono text-[10px] font-bold text-outline">Categoría</label>
                            <select name="components[0][category_id]" class="w-full px-2 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary">
                                <option value="">Cualquiera</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3 space-y-1">
                            <label class="block font-mono text-[10px] font-bold text-outline">Filtro / Palabra clave</label>
                            <input type="text" name="components[0][match_keyword]" placeholder="Ej. HDMI" class="w-full px-2.5 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary" />
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="block font-mono text-[10px] font-bold text-outline">Cant. *</label>
                            <input type="number" name="components[0][quantity]" value="1" min="1" max="50" required class="w-full px-2.5 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeCreateKitModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline">Cancelar</button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs cursor-pointer">Guardar Kit</button>
            </div>
        </form>
    </div>
</div>

<script>
    let kitComponentIndex = 1;
    const kitCategoriesOptions = @js($categories->map(fn ($cat) => '<option value="' . $cat->id . '">' . e($cat->name) . '</option>')->implode(''));

    function openCreateKitModal() {
        document.getElementById('modalCreateKitModalFallback')?.classList.add('hidden');
        document.getElementById('modalCreateKit').classList.remove('hidden');
    }
    function closeCreateKitModal() {
        document.getElementById('modalCreateKit').classList.add('hidden');
    }
    function addKitComponentRow() {
        const container = document.getElementById('kitComponentsContainer');
        const idx = kitComponentIndex++;
        const row = document.createElement('div');
        row.className = 'neu-inset rounded-xl p-3 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end';
        row.innerHTML = `
            <div class="sm:col-span-4 space-y-1">
                <label class="block font-mono text-[10px] font-bold text-outline">Etiqueta *</label>
                <input type="text" name="components[${idx}][label]" required placeholder="Ej. Cable HDMI" class="w-full px-2.5 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary" />
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label class="block font-mono text-[10px] font-bold text-outline">Categoría</label>
                <select name="components[${idx}][category_id]" class="w-full px-2 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary">
                    <option value="">Cualquiera</option>
                    ${kitCategoriesOptions}
                </select>
            </div>
            <div class="sm:col-span-3 space-y-1">
                <label class="block font-mono text-[10px] font-bold text-outline">Filtro / Palabra clave</label>
                <input type="text" name="components[${idx}][match_keyword]" placeholder="Ej. HDMI" class="w-full px-2.5 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary" />
            </div>
            <div class="sm:col-span-2 flex items-end gap-1">
                <div class="flex-1 space-y-1">
                    <label class="block font-mono text-[10px] font-bold text-outline">Cant.</label>
                    <input type="number" name="components[${idx}][quantity]" value="1" min="1" max="50" required class="w-full px-2 py-1.5 rounded-lg text-xs border border-outline-variant/40 bg-surface dark:bg-primary" />
                </div>
                <button type="button" onclick="this.closest('.neu-inset').remove()" class="p-1.5 rounded-lg text-error hover:bg-error-container/40 cursor-pointer" title="Quitar">
                    <span class="material-symbols-outlined text-base">delete</span>
                </button>
            </div>
        `;
        container.appendChild(row);
    }
</script>
@endsection
