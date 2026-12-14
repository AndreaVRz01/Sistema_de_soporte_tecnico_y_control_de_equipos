@extends('layouts.app')

@section('title', 'Tickets y Servicios de Mantenimiento')

@section('header')
    <div>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface tracking-tight">
            Levantamiento y Seguimiento de Tickets de Mantenimiento
        </h1>
        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mt-1">
            Diagnóstico especializado, órdenes de taller, bitácora de reparación y costos operativos de hardware.
        </p>
    </div>

    <div class="flex items-center gap-2">
        @unless (Auth::user()->isTecnico())
            <button type="button" onclick="openNewTicketModal()" class="neu-btn-primary px-4 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-base">build_circle</span>
                <span>+ Generar Ticket</span>
            </button>
        @endunless
    </div>
@endsection

@section('content')
<div id="filter-results" data-ajax-filter-results class="space-y-6">

    <!-- Tarjetas de Conteo Rápido de Tickets -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('incidents.index') }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ !request('status') ? 'border-2 border-secondary' : '' }}">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Total Tickets</span>
            <span class="font-headline text-xl font-bold text-primary dark:text-surface mt-1">{{ $counts['total'] }}</span>
        </a>
        <a href="{{ route('incidents.index', ['status' => 'taller']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'taller' ? 'border-2 border-error' : '' }}">
            <span class="font-mono text-[10px] text-error uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-error animate-live-dot"></span> En Taller
            </span>
            <span class="font-headline text-xl font-bold text-error mt-1">{{ $counts['taller'] }}</span>
        </a>
        <a href="{{ route('incidents.index', ['priority' => 'critica']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('priority') === 'critica' ? 'border-2 border-amber-500' : '' }}">
            <span class="font-mono text-[10px] text-amber-700 dark:text-amber-400 uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Prioridad Crítica
            </span>
            <span class="font-headline text-xl font-bold text-amber-700 dark:text-amber-400 mt-1">{{ $counts['criticos'] }}</span>
        </a>
        <a href="{{ route('incidents.index', ['status' => 'resuelto']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'resuelto' ? 'border-2 border-emerald-500' : '' }}">
            <span class="font-mono text-[10px] text-emerald-700 dark:text-emerald-400 uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Resueltos
            </span>
            <span class="font-headline text-xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $counts['resueltos'] }}</span>
        </a>
    </div>

    @if (($canReviewDamageReports ?? false) && ($pendingDamageReports ?? collect())->isNotEmpty())
        <!-- Solicitudes de Reporte de Daño recibidas desde Devoluciones (Solo Supervisor y Administrador) -->
        <section aria-label="Reportes de daño pendientes" class="neu-raised rounded-2xl p-5 border border-orange-300/60 dark:border-orange-500/30 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-outline-variant/30">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-orange-600 dark:text-[#F97316] text-2xl">report_problem</span>
                    <div>
                        <h2 class="font-headline text-base font-bold text-primary dark:text-[#F8FAFC]">
                            Solicitudes de Reporte de Daño desde Devoluciones
                        </h2>
                        <p class="font-body text-xs text-on-surface-variant dark:text-[#CBD5E1]">
                            Enviadas por el Encargado de Préstamos. Revise cada reporte para levantar el ticket de mantenimiento y asignar un técnico.
                        </p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-[11px] font-bold uppercase siga-badge-orange">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                    {{ $pendingDamageReports->count() }} {{ $pendingDamageReports->count() === 1 ? 'pendiente' : 'pendientes' }}
                </span>
            </div>

            <div class="space-y-3">
                @foreach ($pendingDamageReports as $report)
                    <div class="neu-inset rounded-xl p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="space-y-1.5 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-primary dark:text-[#F8FAFC]">{{ $report->report_code }}</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase {{ $report->condition === 'dañado' ? 'siga-badge-red' : 'siga-badge-orange' }}">
                                    {{ $report->conditionLabel() }}
                                </span>
                                <span class="font-mono text-[11px] text-outline">
                                    Préstamo {{ $report->loan?->folio ?? 'N/A' }}
                                </span>
                                <span class="font-mono text-[11px] text-outline">
                                    · {{ $report->created_at?->format('d/m/Y H:i') }}
                                </span>
                            </div>

                            <p class="font-headline text-sm font-bold text-primary dark:text-[#F8FAFC]">
                                {{ $report->equipment?->name ?? 'Activo' }}
                                <span class="font-mono text-xs font-normal text-secondary">({{ $report->equipment?->inventory_code ?? 'S/C' }})</span>
                            </p>

                            <p class="font-body text-xs text-on-surface-variant dark:text-[#CBD5E1]">
                                <strong class="text-primary dark:text-[#F8FAFC]">Detalle del daño:</strong> {{ $report->notes }}
                            </p>

                            <p class="font-body text-[11px] text-outline">
                                Reportado por <strong class="text-primary dark:text-[#F8FAFC]">{{ $report->reportedBy?->name ?? 'Encargado de préstamos' }}</strong>
                                @if ($report->loan?->user)
                                    · Solicitante del préstamo: <strong class="text-primary dark:text-[#F8FAFC]">{{ $report->loan->user->name }}</strong>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                type="button"
                                onclick="openTicketFromReportModal(@js([
                                    'id' => $report->id,
                                    'code' => $report->report_code,
                                    'loan_folio' => $report->loan?->folio ?? 'N/A',
                                    'equipment' => ($report->equipment?->inventory_code ? $report->equipment->inventory_code . ' - ' : '') . ($report->equipment?->name ?? 'Activo'),
                                    'condition' => $report->condition,
                                    'condition_label' => $report->conditionLabel(),
                                    'notes' => $report->notes,
                                    'reporter' => $report->reportedBy?->name ?? 'Encargado de préstamos',
                                    'action' => route('incidents.damage-reports.create-ticket', $report),
                                ]))"
                                class="neu-btn-primary px-4 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer"
                            >
                                <span class="material-symbols-outlined text-base">build_circle</span>
                                <span>Levantar Ticket y Asignar Técnico</span>
                            </button>

                            <form method="POST" action="{{ route('incidents.damage-reports.dismiss', $report) }}" onsubmit="return confirm('¿Descartar este reporte de daño y reintegrar el equipo a inventario disponible?');">
                                @csrf
                                <button type="submit" class="neu-btn-secondary px-3 py-2 rounded-xl font-mono text-[11px] font-bold text-outline hover:text-error cursor-pointer">
                                    Descartar
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Barra de Filtros y Búsqueda -->
    <div class="neu-raised rounded-2xl p-4">
        <form method="GET" action="{{ route('incidents.index') }}" data-ajax-filter data-filter-target="#filter-results" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            
            <div class="sm:col-span-4 neu-inset rounded-xl flex items-center px-3 py-1.5">
                <span class="material-symbols-outlined text-secondary mr-2 text-lg">search</span>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Código #TK-..., serie, falla o activo..." 
                    class="w-full bg-transparent border-0 font-body text-xs text-on-surface focus:outline-none focus:ring-0 placeholder:text-outline p-0"
                />
            </div>

            <div class="sm:col-span-3">
                <select name="priority" class="neu-inset w-full px-3 py-1.5 rounded-xl font-body text-xs text-on-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Todas las Prioridades</option>
                    <option value="critica" {{ request('priority') === 'critica' ? 'selected' : '' }}>Crítica (Atención Inmediata)</option>
                    <option value="alta" {{ request('priority') === 'alta' ? 'selected' : '' }}>Alta</option>
                    <option value="media" {{ request('priority') === 'media' ? 'selected' : '' }}>Media</option>
                    <option value="baja" {{ request('priority') === 'baja' ? 'selected' : '' }}>Baja</option>
                </select>
            </div>

            <div class="sm:col-span-3">
                <select name="status" class="neu-inset w-full px-3 py-1.5 rounded-xl font-body text-xs text-on-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Todos los Estados</option>
                    <option value="taller" {{ request('status') === 'taller' ? 'selected' : '' }}>Activos en Taller</option>
                    <option value="reportado" {{ request('status') === 'reportado' ? 'selected' : '' }}>Reportado</option>
                    <option value="asignado" {{ request('status') === 'asignado' ? 'selected' : '' }}>Asignado a Técnico</option>
                    <option value="en_diagnostico" {{ request('status') === 'en_diagnostico' ? 'selected' : '' }}>En Diagnóstico</option>
                    <option value="en_reparacion" {{ request('status') === 'en_reparacion' ? 'selected' : '' }}>En Reparación</option>
                    <option value="resuelto" {{ request('status') === 'resuelto' ? 'selected' : '' }}>Resuelto</option>
                    <option value="baja_definitiva" {{ request('status') === 'baja_definitiva' ? 'selected' : '' }}>Baja Definitiva</option>
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="w-full neu-btn-primary py-1.5 px-3 rounded-xl font-headline text-xs font-semibold">
                    Filtrar
                </button>
                @if (request()->hasAny(['search', 'priority', 'status', 'type', 'technician_id']))
                    <a href="{{ route('incidents.index') }}" class="neu-btn-secondary p-1.5 rounded-xl text-outline hover:text-error" title="Limpiar filtros">
                        <span class="material-symbols-outlined text-base">filter_alt_off</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Lista de Tickets en Taller -->
    <div class="neu-raised rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-body text-xs">
                <thead>
                    <tr class="border-b border-outline-variant/40 bg-surface-container-low dark:bg-primary-container/40">
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Ticket & Fecha</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Activo Afectado</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Falla / Asunto</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Prioridad</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Técnico Asignado</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Estatus</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30">
                    @forelse ($incidents as $ticket)
                        <tr class="hover:bg-surface-container/50 dark:hover:bg-primary/40 transition-colors">
                            <!-- Ticket & Fecha -->
                            <td class="p-3.5">
                                <a href="{{ route('incidents.show', $ticket) }}" class="font-mono font-bold text-primary dark:text-surface hover:text-secondary block">
                                    {{ $ticket->ticket_code }}
                                </a>
                                <span class="font-mono text-[10px] text-outline">
                                    {{ $ticket->reported_at->format('d/m/Y H:i') }}
                                </span>
                            </td>

                            <!-- Activo -->
                            <td class="p-3.5">
                                <span class="font-headline font-semibold text-primary dark:text-surface block">{{ $ticket->equipment->name ?? 'Equipo' }}</span>
                                <span class="font-mono text-[11px] text-secondary">
                                    {{ $ticket->equipment->inventory_code ?? 'ACT-000' }} (SN: {{ $ticket->equipment->serial_number ?? 'N/A' }})
                                </span>
                            </td>

                            <!-- Falla / Asunto -->
                            <td class="p-3.5 max-w-xs">
                                <p class="font-headline font-semibold text-xs text-primary dark:text-surface truncate">{{ $ticket->title }}</p>
                                <p class="font-body text-[11px] text-outline truncate">{{ $ticket->description }}</p>
                                @php
                                    $serviceTypeLabels = [
                                        'hardware' => 'Hardware',
                                        'software' => 'Software',
                                        'daño_fisico' => 'Daño físico',
                                        'desgaste_natural' => 'Desgaste natural',
                                        'perdida_accesorio' => 'Pérdida de accesorio',
                                        'mantenimiento_preventivo' => 'Mantenimiento preventivo',
                                    ];
                                    $rawType = str_replace('_', ' ', mb_strtolower((string) $ticket->type, 'UTF-8'));
                                    $formattedType = $serviceTypeLabels[$ticket->type]
                                        ?? (mb_strtoupper(mb_substr($rawType, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($rawType, 1, null, 'UTF-8'));
                                @endphp
                                <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full font-mono text-[10px] font-semibold siga-badge-gray">
                                    {{ $formattedType }}
                                </span>
                            </td>

                            <!-- Prioridad -->
                            <td class="p-3.5">
                                @if ($ticket->priority === 'critica')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full siga-badge-red font-mono text-[10px] font-bold uppercase animate-pulse">
                                        <span class="w-1.5 h-1.5 rounded-full bg-error"></span> Crítica
                                    </span>
                                @elseif ($ticket->priority === 'alta')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full siga-badge-orange font-mono text-[10px] font-bold uppercase">
                                        Alta
                                    </span>
                                @elseif ($ticket->priority === 'media')
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-yellow font-mono text-[10px] font-bold">
                                        Media
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-gray font-mono text-[10px] font-bold">
                                        Baja
                                    </span>
                                @endif
                            </td>

                            <!-- Técnico -->
                            <td class="p-3.5">
                                @if ($ticket->technician)
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-6 h-6 rounded-full bg-primary-container text-secondary flex items-center justify-center font-bold text-[10px]">
                                            {{ substr($ticket->technician->name, 0, 1) }}
                                        </div>
                                        <span class="font-mono text-xs text-primary dark:text-surface">{{ $ticket->technician->name }}</span>
                                    </div>
                                @else
                                    <span class="font-mono text-[11px] text-outline italic">Sin asignar</span>
                                @endif
                            </td>

                            <!-- Estatus -->
                            <td class="p-3.5">
                                @if (in_array($ticket->status, ['reportado', 'asignado', 'en_diagnostico', 'en_reparacion']))
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-yellow font-mono text-[10px] font-bold">
                                        {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                                    </span>
                                @elseif ($ticket->status === 'resuelto')
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-green font-mono text-[10px] font-bold">
                                        Resuelto
                                    </span>
                                @elseif ($ticket->status === 'baja_definitiva')
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-gray font-mono text-[10px] font-bold">
                                        Baja Definitiva
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-gray font-mono text-[10px] font-bold">
                                        {{ ucfirst($ticket->status) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Acciones -->
                            <td class="p-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('incidents.show', $ticket) }}" class="p-1 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors" title="Inspección de orden">
                                        <span class="material-symbols-outlined text-base">visibility</span>
                                    </a>

                                    @if (!in_array($ticket->status, ['resuelto', 'baja_definitiva', 'cancelado']))
                                        <button type="button" onclick="openResolveModal({{ $ticket->id }}, '{{ $ticket->ticket_code }}', '{{ $ticket->equipment->name ?? 'Equipo' }}')" class="neu-btn-secondary px-2 py-0.5 rounded-lg font-mono text-[10px] font-bold text-emerald-700 hover:text-emerald-900 transition-colors flex items-center gap-1">
                                            <span class="material-symbols-outlined text-xs">done_all</span>
                                            <span>Resolver</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-outline">
                                <span class="material-symbols-outlined text-3xl mb-1 block">build</span>
                                <p class="font-headline font-semibold text-sm">No existen tickets de soporte técnico con estos filtros.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($incidents->hasPages())
            <div class="p-3.5 border-t border-outline-variant/30 flex justify-between items-center">
                {{ $incidents->links() }}
            </div>
        @endif
    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL: LEVANTAR NUEVO TICKET DE MANTENIMIENTO                             -->
<!-- ========================================================================= -->
<div id="newTicketModal" class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="neu-raised rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary text-xl">build_circle</span>
                <h3 class="font-headline text-lg font-bold text-primary dark:text-surface">Levantar Orden de Mantenimiento</h3>
            </div>
            <button type="button" onclick="closeNewTicketModal()" class="text-outline hover:text-primary">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('incidents.store') }}" class="space-y-4">
            @csrf

            <!-- Selección de Activo -->
            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Activo Patrimonial con Avería o Falla *</label>
                <select name="equipment_id" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                    <option value="">Seleccione el activo que ingresará a taller...</option>
                    @foreach ($equipmentList as $eq)
                        <option value="{{ $eq->id }}">
                            {{ $eq->inventory_code }} - {{ $eq->name }} (SN: {{ $eq->serial_number }}) [Ubicación: {{ $eq->location }}]
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Título del Ticket -->
            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Título / Resumen de la Falla *</label>
                <input type="text" name="title" required placeholder="Ej. Falla de display, conector USB-C flojo, sobrecalentamiento..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
            </div>

            <!-- Tipo & Prioridad -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Tipo de Servicio *</label>
                    <select name="type" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="hardware">Hardware / Componente Físico</option>
                        <option value="software">Software / Sistema Operativo</option>
                        <option value="daño_fisico">Daño Físico / Golpe / Rotura</option>
                        <option value="desgaste_natural">Desgaste Natural</option>
                        <option value="perdida_accesorio">Pérdida de Accesorio</option>
                        <option value="mantenimiento_preventivo">Mantenimiento Preventivo Programado</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Nivel de Prioridad / Urgencia *</label>
                    <select name="priority" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="media" selected>Media (Normal)</option>
                        <option value="baja">Baja</option>
                        <option value="alta">Alta</option>
                        <option value="critica">Crítica (Interrupción Operativa)</option>
                    </select>
                </div>
            </div>

            <!-- Técnico Asignado & Costo Estimado -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Técnico Especialista Asignado</label>
                    <select name="assigned_technician_id" class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="">Dejar sin asignar temporalmente...</option>
                        @foreach ($technicians as $tech)
                            <option value="{{ $tech->id }}">{{ $tech->name }} ({{ $tech->career_or_department ?? 'Soporte' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Costo Estimado de Repuestos ($ MXN)</label>
                    <input type="number" step="0.01" name="estimated_cost" placeholder="0.00" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <!-- Descripción Detallada -->
            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Descripción Detallada del Síntoma o Alcance *</label>
                <textarea name="description" rows="3" required placeholder="Detalle las pruebas preliminares realizadas, códigos de error en pantalla o causas de la falla..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeNewTicketModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">check</span>
                    <span>Ingresar Activo a Taller</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: RESOLVER / CERRAR TICKET DE MANTENIMIENTO                          -->
<!-- ========================================================================= -->
<div id="modalResolveTicket" data-dismissible-modal class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="resolveTicketModalTitle" aria-describedby="resolveTicketModalDescription">
    <div class="neu-raised rounded-2xl w-full max-w-lg p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-600 text-xl">done_all</span>
                <h3 id="resolveTicketModalTitle" class="font-headline text-lg font-bold text-primary dark:text-surface">
                    Dictaminar Solución: <span id="resolveModalCode" class="font-mono text-secondary"></span>
                </h3>
            </div>
            <button type="button" data-modal-close onclick="closeResolveModal()" aria-label="Cerrar diálogo" class="text-outline hover:text-primary">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="resolveForm" method="POST" action="" class="space-y-4">
            @csrf

            <p class="font-body text-xs text-on-surface-variant"><span id="resolveModalEquip"></span> Confirma la solución técnica y el destino del activo antes de cerrar la orden.</p>
            <span id="resolveTicketModalDescription" class="sr-only">Confirma la solución técnica y el destino del activo antes de cerrar la orden.</span>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Diagnóstico Técnico Efectuado *</label>
                <textarea name="diagnostic" required rows="2" placeholder="Diagnóstico de causa raíz del fallo..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Solución Aplicada / Piezas Reemplazadas *</label>
                <textarea name="solution_applied" required rows="2" placeholder="Acciones correctivas o mantenimiento ejecutado..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary">Costo Final Real ($ MXN)</label>
                    <input type="number" step="0.01" name="actual_cost" value="0.00" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary">Destino del Activo *</label>
                    <select name="equipment_status" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="disponible">Reintegrar a Disponible</option>
                        <option value="baja">Baja Definitiva (Irreparable)</option>
                    </select>
                </div>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Condición Física Resultante *</label>
                <select name="physical_condition" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                    <option value="excelente">Excelente</option>
                    <option value="bueno" selected>Bueno</option>
                    <option value="regular">Regular</option>
                    <option value="malo">Malo</option>
                </select>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" data-modal-close onclick="closeResolveModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>Cerrar Orden y Liberar</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: LEVANTAR TICKET DESDE REPORTE DE DAÑO (SOLO SUPERVISOR / ADMIN)   -->
<!-- ========================================================================= -->
@if ($canReviewDamageReports ?? false)
<div id="modalTicketFromDamageReport" data-dismissible-modal class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="ticketFromReportTitle">
    <div class="neu-raised rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-orange-600 dark:text-[#F97316] text-xl">assignment_late</span>
                <h3 id="ticketFromReportTitle" class="font-headline text-lg font-bold text-primary dark:text-surface">
                    Levantar Ticket desde Reporte <span id="damageReportModalCode" class="font-mono text-secondary"></span>
                </h3>
            </div>
            <button type="button" data-modal-close onclick="closeTicketFromReportModal()" aria-label="Cerrar diálogo" class="text-outline hover:text-primary cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="mb-4 p-3 rounded-xl neu-inset bg-surface-container-low space-y-1">
            <p class="font-mono text-[10px] uppercase font-bold text-outline">Resumen del reporte recibido</p>
            <p id="damageReportModalEquipment" class="font-headline text-sm font-bold text-primary dark:text-surface"></p>
            <p id="damageReportModalMeta" class="font-body text-xs text-on-surface-variant dark:text-[#CBD5E1]"></p>
        </div>

        <form id="ticketFromReportForm" method="POST" action="" class="space-y-4">
            @csrf

            <div class="space-y-1">
                <label for="damageReportTicketTitle" class="block font-mono text-xs font-bold text-primary dark:text-surface">Título / Resumen de la Falla *</label>
                <input id="damageReportTicketTitle" type="text" name="title" required maxlength="150" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label for="damageReportTicketType" class="block font-mono text-xs font-bold text-primary dark:text-surface">Tipo de Servicio *</label>
                    <select id="damageReportTicketType" name="type" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="daño_fisico">Daño Físico / Golpe / Rotura</option>
                        <option value="perdida_accesorio">Pérdida de Accesorio</option>
                        <option value="hardware">Hardware / Componente Físico</option>
                        <option value="software">Software / Sistema Operativo</option>
                        <option value="desgaste_natural">Desgaste Natural</option>
                        <option value="mantenimiento_preventivo">Mantenimiento Preventivo Programado</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="damageReportTicketPriority" class="block font-mono text-xs font-bold text-primary dark:text-surface">Nivel de Prioridad / Urgencia *</label>
                    <select id="damageReportTicketPriority" name="priority" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="alta" selected>Alta</option>
                        <option value="critica">Crítica (Interrupción Operativa)</option>
                        <option value="media">Media (Normal)</option>
                        <option value="baja">Baja</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label for="damageReportTicketTechnician" class="block font-mono text-xs font-bold text-primary dark:text-surface">Técnico Especialista Asignado</label>
                    <select id="damageReportTicketTechnician" name="assigned_technician_id" class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="">Dejar sin asignar temporalmente...</option>
                        @foreach ($technicians as $tech)
                            <option value="{{ $tech->id }}">{{ $tech->name }} ({{ $tech->career_or_department ?? 'Soporte' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="damageReportTicketCost" class="block font-mono text-xs font-bold text-primary dark:text-surface">Costo Estimado de Repuestos ($ MXN)</label>
                    <input id="damageReportTicketCost" type="number" step="0.01" min="0" name="estimated_cost" placeholder="0.00" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <div class="space-y-1">
                <label for="damageReportTicketDescription" class="block font-mono text-xs font-bold text-primary dark:text-surface">Descripción Detallada del Daño / Alcance *</label>
                <textarea id="damageReportTicketDescription" name="description" rows="3" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" data-modal-close onclick="closeTicketFromReportModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">check</span>
                    <span>Levantar Ticket y Guardar</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function openNewTicketModal() {
        document.getElementById('newTicketModal').classList.remove('hidden');
    }
    function closeNewTicketModal() {
        document.getElementById('newTicketModal').classList.add('hidden');
    }

    function openTicketFromReportModal(report) {
        const modal = document.getElementById('modalTicketFromDamageReport');
        if (!modal) return;
        document.getElementById('damageReportModalCode').textContent = report.code || '';
        document.getElementById('damageReportModalEquipment').textContent = report.equipment || 'Activo';
        document.getElementById('damageReportModalMeta').textContent = `Préstamo ${report.loan_folio} · Condición: ${report.condition_label} · Reportado por: ${report.reporter}`;
        document.getElementById('ticketFromReportForm').action = report.action;
        document.getElementById('damageReportTicketTitle').value = `Falla reportada en devolución (${report.loan_folio})`;
        document.getElementById('damageReportTicketType').value = report.condition === 'incompleto' ? 'perdida_accesorio' : 'daño_fisico';
        document.getElementById('damageReportTicketPriority').value = 'alta';
        document.getElementById('damageReportTicketTechnician').value = '';
        document.getElementById('damageReportTicketCost').value = '';
        document.getElementById('damageReportTicketDescription').value = `Reporte ${report.code} (${report.condition_label}): ${report.notes}`;
        modal.classList.remove('hidden');
    }
    function closeTicketFromReportModal() {
        const modal = document.getElementById('modalTicketFromDamageReport');
        if (modal) modal.classList.add('hidden');
    }

    function openResolveModal(ticketId, ticketCode, equipName) {
        document.getElementById('resolveModalCode').textContent = ticketCode;
        document.getElementById('resolveModalEquip').textContent = `Activo: ${equipName}`;
        document.getElementById('resolveForm').action = `/tickets/${ticketId}/resolver`;
        document.getElementById('modalResolveTicket').classList.remove('hidden');
    }
    function closeResolveModal() {
        document.getElementById('modalResolveTicket').classList.add('hidden');
    }
</script>
@endsection

