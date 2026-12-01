@extends('layouts.app')

@section('title', 'Mi panel')

@section('header')
    <div>
        <p class="font-mono text-[11px] text-secondary font-bold uppercase">Portal personal</p>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface">Hola, {{ $user->name }}</h1>
        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mt-1">Consulta tus préstamos, reportes y actividad institucional.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('portal.reports.create') }}" class="neu-btn-secondary px-3.5 py-2 rounded-xl font-mono text-xs font-bold text-secondary inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-base">report</span><span>Enviar reporte</span>
        </a>
        <a href="{{ route('portal.catalog') }}" class="neu-btn-primary px-3.5 py-2 rounded-xl font-mono text-xs font-bold inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-base">inventory_2</span><span>Solicitar préstamo</span>
        </a>
    </div>
@endsection

@section('content')
<div class="space-y-6">
    @php
        $rejectedList = $rejectedLoans ?? collect();
        $allSanctions = $mySanctions ?? collect();
        $activeSanctionsList = $activeSanctions ?? collect();
        $activeWarningsList = $activeWarnings ?? $activeSanctionsList->filter(fn ($s) => $s->isWarning())->values();
        $activeDirectBlocksList = $activeDirectBlocks ?? $activeSanctionsList->filter(fn ($s) => $s->isDirectBlock())->values();
        $warningsCount = $activeWarningsCount ?? $activeWarningsList->count();
        $warningsMax = $maxWarnings ?? \App\Models\Sanction::MAX_WARNINGS;
        $directBlockActive = $hasDirectBlock ?? $activeDirectBlocksList->isNotEmpty();
        $borrowAllowed = $canBorrow ?? $user->canBorrow();
        $isBlockedAccount = !$borrowAllowed || $directBlockActive || $warningsCount >= $warningsMax;
    @endphp

    @if ($activeSanctionsList->isNotEmpty() || !$borrowAllowed)
        <section class="rounded-2xl {{ $isBlockedAccount ? 'bg-error-container border border-error/40 text-on-error-container' : 'bg-amber-50 border border-amber-300 text-amber-950' }} p-4 sm:p-5 neu-raised space-y-3" aria-label="Estado de advertencias y sanciones en tu cuenta">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-2.5">
                    <span class="material-symbols-outlined {{ $isBlockedAccount ? 'text-error' : 'text-amber-700' }} text-2xl shrink-0">
                        {{ $isBlockedAccount ? 'gavel' : 'warning' }}
                    </span>
                    <div>
                        <h2 class="font-headline text-sm sm:text-base font-bold">
                            @if ($directBlockActive)
                                Tu cuenta fue bloqueada de forma directa
                            @elseif ($warningsCount >= $warningsMax)
                                Llevas {{ $warningsCount }} de {{ $warningsMax }} advertencias — Tu cuenta fue bloqueada automáticamente
                            @elseif ($warningsCount > 0)
                                Llevas {{ $warningsCount }} de {{ $warningsMax }} advertencias
                            @else
                                Tu cuenta presenta restricciones activas
                            @endif
                        </h2>
                        <p class="font-body text-xs mt-0.5 font-semibold">
                            @if ($isBlockedAccount)
                                Actualmente no puedes solicitar préstamos de equipos hasta que un administrador desbloquee tu cuenta.
                            @else
                                Aún puedes solicitar préstamos normalmente. Recuerda que al llegar a {{ $warningsMax }} advertencias activas tu cuenta se bloqueará automáticamente.
                            @endif
                        </p>
                    </div>
                </div>
                <span class="shrink-0 rounded-full {{ $isBlockedAccount ? 'bg-error text-on-error' : 'bg-amber-600 text-white' }} px-3 py-1 font-mono text-[10px] font-bold uppercase">
                    @if ($directBlockActive)
                        Bloqueo directo · Préstamos bloqueados
                    @elseif ($isBlockedAccount)
                        {{ $warningsCount }}/{{ $warningsMax }} - Bloqueado · Préstamos bloqueados
                    @else
                        {{ $warningsCount }}/{{ $warningsMax }} advertencias
                    @endif
                </span>
            </div>

            <!-- Indicador visual de progreso 1/4 a 4/4 -->
            <div class="pl-0 sm:pl-8 space-y-1.5">
                <div class="flex items-center justify-between font-mono text-[10px] font-bold uppercase">
                    <span>Progreso de advertencias activas</span>
                    <span>{{ min($warningsCount, $warningsMax) }}/{{ $warningsMax }}</span>
                </div>
                <div class="grid grid-cols-4 gap-1.5">
                    @for ($step = 1; $step <= $warningsMax; $step++)
                        @php
                            $filled = $step <= $warningsCount;
                            $barColor = !$filled
                                ? 'bg-black/10'
                                : ($warningsCount >= $warningsMax ? 'bg-error' : ($warningsCount === 3 ? 'bg-orange-500' : 'bg-amber-500'));
                        @endphp
                        <div class="h-2 rounded-full {{ $barColor }}" title="Advertencia {{ $step }} de {{ $warningsMax }}"></div>
                    @endfor
                </div>
            </div>

            @if ($activeSanctionsList->isNotEmpty())
                <div class="space-y-2 pl-0 sm:pl-8">
                    @foreach ($activeSanctionsList as $sanction)
                        <div class="rounded-xl bg-white/85 dark:bg-primary/80 border {{ $sanction->isDirectBlock() || $isBlockedAccount ? 'border-error/30' : 'border-amber-300' }} p-3 text-xs space-y-1 text-[#001a2b] dark:text-surface">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono font-bold uppercase {{ $sanction->isDirectBlock() ? 'text-error dark:text-error-container' : 'text-amber-800 dark:text-amber-300' }}">
                                    {{ $sanction->typeLabel() }}
                                </span>
                                <span class="font-mono text-[11px] text-on-surface-variant dark:text-inverse-primary">
                                    Fecha: {{ $sanction->start_date?->format('d/m/Y') }}
                                    @if ($sanction->end_date)
                                        · Hasta {{ $sanction->end_date->format('d/m/Y') }}
                                    @endif
                                </span>
                            </div>
                            <p class="font-body"><strong>Motivo:</strong> {{ $sanction->reason }}</p>
                            @if ($sanction->amount_to_pay > 0)
                                <p class="font-mono text-[11px]">
                                    <strong>Monto por daño/reposición:</strong> ${{ number_format($sanction->amount_to_pay, 2) }} MXN
                                    ({{ $sanction->is_paid ? 'Pagado' : 'Pendiente de pago' }})
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($rejectedList->isNotEmpty())
        <section class="rounded-2xl bg-error-container border border-error/35 text-on-error-container p-4 neu-raised space-y-2" aria-label="Solicitudes de préstamo no aceptadas">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-error text-xl">cancel</span>
                <h2 class="font-headline text-sm font-bold">Tienes {{ $rejectedList->count() === 1 ? 'una solicitud de préstamo no aceptada' : $rejectedList->count() . ' solicitudes de préstamo no aceptadas' }}</h2>
            </div>
            <ul class="space-y-1.5 pl-7 text-xs font-body">
                @foreach ($rejectedList as $rejected)
                    <li>
                        <strong class="font-mono">{{ $rejected->folio }}</strong>:
                        {{ $rejected->rejection_reason ?: 'Tu solicitud no fue aceptada por el área de préstamos.' }}
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-3" aria-label="Resumen personal">
        <div class="neu-raised rounded-xl p-4"><p class="font-mono text-[10px] text-outline uppercase font-semibold">Mis préstamos</p><p class="font-headline text-2xl font-bold text-primary dark:text-surface mt-1">{{ $loanCounts['total'] }}</p></div>
        <div class="neu-raised rounded-xl p-4"><p class="font-mono text-[10px] text-secondary uppercase font-semibold">En proceso</p><p class="font-headline text-2xl font-bold text-secondary mt-1">{{ $loanCounts['pending'] }}</p></div>
        <div class="neu-raised rounded-xl p-4"><p class="font-mono text-[10px] text-emerald-700 uppercase font-semibold">En mi resguardo</p><p class="font-headline text-2xl font-bold text-emerald-700 mt-1">{{ $loanCounts['active'] }}</p></div>
    </section>

    <section class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="neu-raised rounded-2xl overflow-hidden">
            <div class="flex items-center justify-between p-4 border-b border-outline-variant/30">
                <div><h2 class="font-headline font-bold text-primary dark:text-surface">Mis préstamos</h2><p class="font-body text-xs text-outline mt-0.5">Solicitudes y activos asignados a tu cuenta.</p></div>
                <a href="{{ route('portal.catalog') }}" class="font-mono text-xs font-bold text-secondary">Ver catálogo</a>
            </div>
            <div class="divide-y divide-outline-variant/20">
                @forelse ($myLoans as $loan)
                    @php
                        $badgeClasses = match ($loan->status) {
                            'rechazado' => 'bg-error-container text-on-error-container border border-error/40',
                            'entregado' => 'bg-emerald-50 text-emerald-800 border border-emerald-300',
                            'aprobado' => 'bg-blue-50 text-blue-800 border border-blue-300',
                            'vencido' => 'bg-error-container text-on-error-container border border-error/40',
                            default => 'bg-surface-container text-secondary',
                        };
                        $statusLabel = $loan->status === 'rechazado'
                            ? 'No aceptado'
                            : ucfirst(str_replace('_', ' ', $loan->status));
                    @endphp
                    <div class="p-4 flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-mono text-xs font-bold text-primary dark:text-surface">{{ $loan->folio }}</p>
                            <p class="font-body text-xs text-on-surface-variant mt-1">{{ $loan->purpose }}</p>
                            <p class="font-mono text-[10px] text-outline mt-1">{{ $loan->items->pluck('equipment.name')->filter()->join(', ') ?: 'Equipo por confirmar' }}</p>
                            @if ($loan->status === 'rechazado')
                                <p class="mt-2 rounded-lg bg-error-container/60 border border-error/30 px-2.5 py-1.5 font-body text-xs text-on-error-container">
                                    <strong>Motivo:</strong> {{ $loan->rejection_reason ?: 'No especificado.' }}
                                </p>
                            @endif
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 font-mono text-[10px] font-bold {{ $badgeClasses }}">{{ $statusLabel }}</span>
                    </div>
                @empty
                    <p class="p-5 font-body text-sm text-outline">Todavía no tienes préstamos registrados.</p>
                @endforelse
            </div>
        </div>

        <div class="neu-raised rounded-2xl overflow-hidden">
            <div class="flex items-center justify-between p-4 border-b border-outline-variant/30">
                <div><h2 class="font-headline font-bold text-primary dark:text-surface">Mis reportes</h2><p class="font-body text-xs text-outline mt-0.5">Seguimiento de incidencias que has enviado.</p></div>
                <a href="{{ route('portal.reports.create') }}" class="font-mono text-xs font-bold text-secondary">Nuevo reporte</a>
            </div>
            <div class="divide-y divide-outline-variant/20">
                @forelse ($myReports as $report)
                    <div class="p-4 flex items-start justify-between gap-3">
                        <div><p class="font-mono text-xs font-bold text-primary dark:text-surface">{{ $report->ticket_code }}</p><p class="font-body text-sm font-semibold text-on-surface mt-1">{{ $report->title }}</p><p class="font-mono text-[10px] text-outline mt-1">{{ $report->equipment->name ?? 'Activo eliminado' }} · {{ $report->reported_at->format('d/m/Y') }}</p></div>
                        <span class="shrink-0 rounded-full bg-surface-container px-2.5 py-1 font-mono text-[10px] font-bold text-secondary">{{ ucfirst(str_replace('_', ' ', $report->status)) }}</span>
                    </div>
                @empty
                    <p class="p-5 font-body text-sm text-outline">Aún no has enviado reportes.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="neu-raised rounded-2xl overflow-hidden" aria-label="Historial de advertencias y sanciones">
        <div class="flex flex-wrap items-center justify-between gap-2 p-4 border-b border-outline-variant/30">
            <div>
                <h2 class="font-headline font-bold text-primary dark:text-surface flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg {{ $isBlockedAccount ? 'text-error' : ($warningsCount > 0 ? 'text-amber-600' : 'text-secondary') }}">gavel</span>
                    <span>Mis advertencias y sanciones</span>
                </h2>
                <p class="font-body text-xs text-outline mt-0.5">
                    Llevas <strong>{{ $warningsCount }} de {{ $warningsMax }} advertencias</strong> activas. Al acumular {{ $warningsMax }} tu cuenta se bloqueará automáticamente.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-3 py-1 font-mono text-[10px] font-bold {{ $isBlockedAccount ? 'bg-error-container text-on-error-container border border-error/40' : ($warningsCount > 0 ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-surface-container text-primary') }}">
                    {{ $directBlockActive ? 'Bloqueo directo' : ($warningsCount >= $warningsMax ? "{$warningsCount}/{$warningsMax} - Bloqueado" : "{$warningsCount}/{$warningsMax} advertencias") }}
                </span>
                <span class="rounded-full px-3 py-1 font-mono text-[10px] font-bold {{ $borrowAllowed ? 'bg-emerald-50 text-emerald-800 border border-emerald-300' : 'bg-error-container text-on-error-container border border-error/40' }}">
                    {{ $borrowAllowed ? 'Habilitado para préstamos' : 'Solicitudes de préstamo bloqueadas' }}
                </span>
            </div>
        </div>
        <div class="divide-y divide-outline-variant/20">
            @forelse ($allSanctions as $sanction)
                @php
                    $sanctionBadge = match ($sanction->status) {
                        'activa' => ($sanction->isDirectBlock() || $isBlockedAccount)
                            ? 'bg-error-container text-on-error-container border border-error/40'
                            : 'bg-amber-100 text-amber-900 border border-amber-300',
                        'cumplida' => 'bg-emerald-50 text-emerald-800 border border-emerald-300',
                        default => 'bg-gray-100 text-gray-700 border border-gray-300',
                    };
                    $sanctionStatusLabel = match ($sanction->status) {
                        'activa' => $sanction->isDirectBlock()
                            ? 'Activa (Bloqueo directo)'
                            : ($isBlockedAccount ? 'Activa (Cuenta bloqueada 4/4)' : 'Advertencia activa'),
                        'cumplida' => 'Resuelta / Inactiva',
                        default => ucfirst($sanction->status),
                    };
                @endphp
                <div class="p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div class="space-y-1 min-w-0 flex-1">
                        <p class="font-mono text-xs font-bold text-primary dark:text-surface">
                            {{ $sanction->typeLabel() }}
                        </p>
                        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary">
                            <strong>Motivo:</strong> {{ $sanction->reason }}
                        </p>
                        <p class="font-mono text-[11px] text-outline">
                            Fecha: {{ $sanction->start_date?->format('d/m/Y') }}
                            @if ($sanction->end_date)
                                · Hasta {{ $sanction->end_date->format('d/m/Y') }}
                            @endif
                            @if ($sanction->amount_to_pay > 0)
                                · Monto: ${{ number_format($sanction->amount_to_pay, 2) }} MXN ({{ $sanction->is_paid ? 'Pagado' : 'Pendiente' }})
                            @endif
                        </p>
                        @if ($sanction->resolution_notes)
                            <p class="font-body text-[11px] text-emerald-700 dark:text-emerald-400">
                                <strong>Resolución:</strong> {{ $sanction->resolution_notes }}
                            </p>
                        @endif
                    </div>
                    <span class="shrink-0 self-start rounded-full px-2.5 py-1 font-mono text-[10px] font-bold {{ $sanctionBadge }}">
                        {{ $sanctionStatusLabel }}
                    </span>
                </div>
            @empty
                <p class="p-5 font-body text-sm text-outline">No tienes advertencias ni sanciones registradas en tu cuenta.</p>
            @endforelse
        </div>
    </section>

    <section class="neu-raised rounded-2xl overflow-hidden">
        <div class="flex items-center justify-between p-4 border-b border-outline-variant/30">
            <div><h2 class="font-headline font-bold text-primary dark:text-surface">Actividad reciente</h2><p class="font-body text-xs text-outline mt-0.5">Registro individual de tus solicitudes y acciones.</p></div>
            <a href="{{ route('portal.activity') }}" class="font-mono text-xs font-bold text-secondary">Abrir mi bitácora</a>
        </div>
        <div class="divide-y divide-outline-variant/20">
            @forelse ($recentActivity as $entry)
                <div class="px-4 py-3 flex items-center justify-between gap-3"><span class="font-body text-sm text-on-surface">{{ $entry->displayName() }}</span><time class="font-mono text-[10px] text-outline">{{ $entry->created_at->format('d/m/Y H:i') }}</time></div>
            @empty
                <p class="p-4 font-body text-sm text-outline">Tu actividad aparecerá aquí.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection