@extends('layouts.app')

@section('title', 'Consulta de Inventario')

@section('header')
    <div>
        <p class="font-mono text-[11px] font-bold uppercase text-secondary">Consulta de solo lectura</p>
        <h1 class="font-headline text-xl font-bold tracking-tight text-primary dark:text-surface sm:text-2xl">Disponibilidad de equipos</h1>
        <p class="mt-1 font-body text-xs text-on-surface-variant dark:text-inverse-primary">
            Estado actual y disponibilidad efectiva, incluidas las solicitudes en revisión.
        </p>
    </div>
    <a href="{{ route('loans.index') }}" class="neu-btn-secondary inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 font-mono text-xs font-bold text-secondary">
        <span class="material-symbols-outlined text-base">arrow_back</span>
        <span>Volver a préstamos</span>
    </a>
@endsection

@section('content')
    <div class="space-y-5">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div class="neu-raised rounded-xl p-3">
                <p class="font-mono text-[10px] font-semibold uppercase text-outline">Total de equipos</p>
                <p class="mt-1 font-headline text-xl font-bold text-primary dark:text-surface">{{ $counts['total'] }}</p>
            </div>
            <div class="neu-raised rounded-xl p-3">
                <p class="font-mono text-[10px] font-semibold uppercase text-emerald-700 dark:text-emerald-400">Disponibles</p>
                <p class="mt-1 font-headline text-xl font-bold text-emerald-700 dark:text-emerald-400">{{ $counts['available'] }}</p>
            </div>
            <div class="neu-raised rounded-xl p-3">
                <p class="font-mono text-[10px] font-semibold uppercase text-amber-700 dark:text-amber-400">En revisión</p>
                <p class="mt-1 font-headline text-xl font-bold text-amber-700 dark:text-amber-400">{{ $counts['pending'] }}</p>
            </div>
            <div class="neu-raised rounded-xl p-3">
                <p class="font-mono text-[10px] font-semibold uppercase text-secondary">Prestados</p>
                <p class="mt-1 font-headline text-xl font-bold text-secondary">{{ $counts['loaned'] }}</p>
            </div>
            <div class="neu-raised col-span-2 rounded-xl p-3 sm:col-span-1">
                <p class="font-mono text-[10px] font-semibold uppercase text-error">En mantenimiento</p>
                <p class="mt-1 font-headline text-xl font-bold text-error">{{ $counts['maintenance'] }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('equipment.availability') }}" class="neu-raised grid grid-cols-1 gap-3 rounded-2xl p-4 sm:grid-cols-12 sm:items-center">
            <label class="neu-inset flex min-w-0 items-center gap-2 rounded-xl px-3 py-2 sm:col-span-7">
                <span class="material-symbols-outlined text-secondary">search</span>
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Buscar por equipo, código, serie o ubicación"
                    aria-label="Buscar inventario"
                    class="w-full border-0 bg-transparent p-0 text-sm text-on-surface focus:ring-0 dark:text-surface"
                >
            </label>
            <select name="status" aria-label="Filtrar por estado" class="neu-inset rounded-xl border-0 px-3 py-2 text-sm text-on-surface focus:ring-1 focus:ring-secondary dark:text-surface sm:col-span-3">
                <option value="">Todos los estados</option>
                @foreach (['disponible' => 'Disponible', 'prestado' => 'Prestado', 'reservado' => 'Reservado', 'en_mantenimiento' => 'En mantenimiento', 'baja' => 'Baja'] as $status => $label)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex gap-2 sm:col-span-2">
                <button type="submit" class="neu-btn-primary flex-1 rounded-xl px-3 py-2 font-mono text-xs font-bold">Filtrar</button>
                @if (request()->hasAny(['search', 'status']))
                    <a href="{{ route('equipment.availability') }}" class="neu-btn-secondary rounded-xl p-2 text-outline" aria-label="Limpiar filtros" title="Limpiar filtros">
                        <span class="material-symbols-outlined text-base">filter_alt_off</span>
                    </a>
                @endif
            </div>
        </form>

        <div class="neu-raised overflow-hidden rounded-2xl">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-left font-body text-xs">
                    <thead class="bg-surface-container-low dark:bg-primary-container/50">
                        <tr class="border-b border-outline-variant/40">
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Código / Serie</th>
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Equipo</th>
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Categoría</th>
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Ubicación</th>
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Stock</th>
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Estado actual</th>
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Disponibilidad real</th>
                            <th class="p-3.5 font-mono text-[10px] font-bold uppercase text-secondary">Condición</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/30">
                        @forelse ($equipment as $item)
                            @php
                                $hasPendingLoan = $item->loanItems->isNotEmpty();
                                $isActuallyAvailable = $item->status === 'disponible' && !$hasPendingLoan;
                                $statusLabels = [
                                    'disponible' => 'Disponible',
                                    'prestado' => 'Prestado',
                                    'reservado' => 'Reservado',
                                    'en_mantenimiento' => 'En mantenimiento',
                                    'baja' => 'Baja',
                                ];
                            @endphp
                            <tr class="hover:bg-surface-container/50 dark:hover:bg-primary/40">
                                <td class="p-3.5">
                                    <span class="block break-all font-mono font-bold text-primary dark:text-surface">{{ $item->inventory_code }}</span>
                                    <span class="mt-1 block break-all font-mono text-[10px] text-outline">SN: {{ $item->serial_number }}</span>
                                </td>
                                <td class="p-3.5">
                                    <span class="block font-headline font-semibold text-primary dark:text-surface">{{ $item->name }}</span>
                                    <span class="mt-1 block font-mono text-[10px] text-outline">{{ $item->brand }} · {{ $item->model }}</span>
                                </td>
                                <td class="p-3.5 text-on-surface-variant dark:text-inverse-primary">{{ $item->category?->name ?? 'General' }}</td>
                                <td class="p-3.5 text-on-surface-variant dark:text-inverse-primary">{{ $item->location }}</td>
                                <td class="p-3.5">
                                    <span class="inline-flex rounded-full {{ (int) $item->available_stock > 0 ? 'siga-badge-green' : 'siga-badge-red' }} px-2.5 py-1 font-mono text-[10px] font-bold">
                                        {{ $item->available_stock }} / {{ $item->stock }}
                                    </span>
                                </td>
                                <td class="p-3.5">
                                    @php
                                        $equipStatusBadge = match ($item->status) {
                                            'disponible' => 'siga-badge-green',
                                            'en_mantenimiento', 'prestado', 'reservado' => 'siga-badge-yellow',
                                            'baja' => 'siga-badge-gray',
                                            default => 'siga-badge-gray',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full {{ $equipStatusBadge }} px-2.5 py-1 font-mono text-[10px] font-semibold">
                                        {{ $statusLabels[$item->status] ?? ucfirst(str_replace('_', ' ', $item->status)) }}
                                    </span>
                                </td>
                                <td class="p-3.5">
                                    @if ($isActuallyAvailable)
                                        <span class="inline-flex items-center gap-1.5 rounded-full siga-badge-green px-2.5 py-1 font-mono text-[10px] font-bold">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Disponible
                                        </span>
                                    @elseif ($hasPendingLoan)
                                        <span class="inline-flex rounded-full siga-badge-yellow px-2.5 py-1 font-mono text-[10px] font-bold">Solicitud en curso</span>
                                    @else
                                        <span class="inline-flex rounded-full siga-badge-gray px-2.5 py-1 font-mono text-[10px] font-bold">No disponible</span>
                                    @endif
                                </td>
                                <td class="p-3.5 capitalize text-on-surface-variant dark:text-inverse-primary">{{ $item->physical_condition }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-sm text-on-surface-variant dark:text-inverse-primary">
                                    No hay equipos que coincidan con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($equipment->hasPages())
                <div class="border-t border-outline-variant/30 p-3.5">{{ $equipment->links() }}</div>
            @endif
        </div>
    </div>
@endsection
