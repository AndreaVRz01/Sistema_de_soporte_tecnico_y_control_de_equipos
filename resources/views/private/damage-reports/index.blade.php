@extends('layouts.app')

@section('title', 'Reportes de daño en devoluciones')

@section('header')
    <div>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface tracking-tight">
            Reportes de daño en devoluciones
        </h1>
        <p class="font-body text-xs text-on-surface-variant mt-1">
            Revisión y asignación exclusiva por supervisión o administración.
        </p>
    </div>
@endsection

@section('content')
<div class="space-y-5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="neu-raised rounded-xl p-4">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Reportes totales</span>
            <p class="font-headline text-2xl font-bold text-primary dark:text-surface mt-1">{{ $counts['total'] }}</p>
        </div>
        <div class="neu-raised rounded-xl p-4">
            <span class="font-mono text-[10px] text-amber-700 dark:text-amber-400 uppercase font-semibold">Pendientes</span>
            <p class="font-headline text-2xl font-bold text-amber-700 dark:text-amber-400 mt-1">{{ $counts['pending'] }}</p>
        </div>
        <div class="neu-raised rounded-xl p-4">
            <span class="font-mono text-[10px] text-secondary uppercase font-semibold">En atención</span>
            <p class="font-headline text-2xl font-bold text-secondary mt-1">{{ $counts['in_progress'] }}</p>
        </div>
        <div class="neu-raised rounded-xl p-4">
            <span class="font-mono text-[10px] text-emerald-700 dark:text-emerald-400 uppercase font-semibold">Resueltos</span>
            <p class="font-headline text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $counts['resolved'] }}</p>
        </div>
    </div>

    <div class="space-y-4">
        @forelse ($reports as $report)
            @php
                $loanItem = $report->loanItem;
                $statusLabels = [
                    \App\Models\DamageReport::STATUS_PENDING => 'Pendiente de asignación',
                    \App\Models\DamageReport::STATUS_TICKET_GENERATED => 'Ticket generado',
                    \App\Models\DamageReport::STATUS_IN_PROGRESS => 'En atención',
                    \App\Models\DamageReport::STATUS_RESOLVED => 'Resuelto',
                    \App\Models\DamageReport::STATUS_DISMISSED => 'Descartado',
                ];
                $statusStyles = [
                    \App\Models\DamageReport::STATUS_PENDING => 'siga-badge-yellow',
                    \App\Models\DamageReport::STATUS_TICKET_GENERATED => 'siga-badge-gray',
                    \App\Models\DamageReport::STATUS_IN_PROGRESS => 'siga-badge-orange',
                    \App\Models\DamageReport::STATUS_RESOLVED => 'siga-badge-green',
                    \App\Models\DamageReport::STATUS_DISMISSED => 'siga-badge-gray',
                ];
            @endphp
            <article class="neu-raised rounded-2xl p-4 sm:p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-primary dark:text-surface">
                                {{ $loanItem?->loan?->folio ?? 'Préstamo no disponible' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-bold {{ $statusStyles[$report->status] ?? 'siga-badge-gray' }}">
                                {{ $statusLabels[$report->status] ?? ucfirst($report->status) }}
                            </span>
                        </div>
                        <h2 class="font-headline text-base font-bold text-primary dark:text-surface">
                            {{ $loanItem?->equipment?->name ?? 'Equipo' }}
                        </h2>
                        <p class="font-mono text-[11px] text-secondary">
                            {{ $loanItem?->equipment?->inventory_code ?? 'Sin código' }}
                            · {{ ucfirst((string) $loanItem?->condition_on_return) }}
                            · {{ $report->created_at->format('d/m/Y H:i') }}
                        </p>
                        <p class="font-body text-xs text-on-surface-variant">
                            Custodio: {{ $loanItem?->loan?->user?->name ?? 'No disponible' }}
                            · Recibió: {{ $report->reportedBy?->name ?? 'No disponible' }}
                        </p>
                    </div>
                    @if ($report->incident)
                        <a href="{{ route('incidents.show', $report->incident) }}" class="neu-btn-secondary inline-flex items-center gap-1.5 px-3 py-2 rounded-xl font-mono text-xs font-bold text-secondary">
                            <span class="material-symbols-outlined text-base">confirmation_number</span>
                            Ticket {{ $report->incident->ticket_code }}
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="neu-inset rounded-xl p-3">
                        <span class="font-mono text-[10px] text-outline uppercase font-bold">Descripción del daño</span>
                        <p class="font-body text-xs text-on-surface mt-1 whitespace-pre-line">{{ $report->description }}</p>
                    </div>
                    <div class="neu-inset rounded-xl p-3">
                        <span class="font-mono text-[10px] text-outline uppercase font-bold">Notas de recepción</span>
                        <p class="font-body text-xs text-on-surface mt-1 whitespace-pre-line">{{ $report->notes ?: 'Sin notas adicionales.' }}</p>
                    </div>
                </div>

                @if ($report->status === \App\Models\DamageReport::STATUS_PENDING)
                    <form method="POST" action="{{ route('damage-reports.assign', $report) }}" class="flex flex-col sm:flex-row gap-2 pt-1">
                        @csrf
                        <label class="sr-only" for="technician-{{ $report->id }}">Técnico responsable</label>
                        <select id="technician-{{ $report->id }}" name="assigned_technician_id" required class="neu-inset flex-1 px-3 py-2 rounded-xl text-xs">
                            <option value="">Selecciona un técnico activo...</option>
                            @foreach ($technicians as $technician)
                                <option value="{{ $technician->id }}">{{ $technician->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="neu-btn-primary inline-flex justify-center items-center gap-1.5 px-4 py-2 rounded-xl font-headline text-xs font-semibold">
                            <span class="material-symbols-outlined text-base">assignment_ind</span>
                            Asignar y generar ticket
                        </button>
                    </form>
                @elseif ($report->assignedBy)
                    <p class="font-mono text-[10px] text-outline">
                        Asignado por {{ $report->assignedBy->name }}
                        @if ($report->assigned_at) · {{ $report->assigned_at->format('d/m/Y H:i') }} @endif
                        @if ($report->incident?->technician) · Técnico: {{ $report->incident->technician->name }} @endif
                    </p>
                @endif
            </article>
        @empty
            <div class="neu-raised rounded-2xl p-10 text-center">
                <span class="material-symbols-outlined text-4xl text-outline">fact_check</span>
                <p class="font-headline font-bold text-primary dark:text-surface mt-2">No hay reportes de daño</p>
                <p class="font-body text-xs text-on-surface-variant mt-1">Los daños registrados durante una devolución aparecerán aquí.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $reports->links() }}</div>
</div>
@endsection
