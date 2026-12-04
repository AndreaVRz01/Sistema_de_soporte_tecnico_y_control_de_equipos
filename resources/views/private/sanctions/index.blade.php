@extends('layouts.app')

@section('title', 'Control de Advertencias y Sanciones')

@section('header')
    <div>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface tracking-tight">
            Control de Advertencias, Sanciones y Bloqueos
        </h1>
        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mt-1">
            Sistema acumulable de advertencias (1/4 a 4/4 con bloqueo automático al llegar a 4), bloqueos directos por faltas graves y desbloqueo manual.
        </p>
    </div>

    <div class="flex items-center gap-2">
        <button type="button" onclick="openCreateSanctionModal()" class="neu-btn-primary px-4 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-base">gavel</span>
            <span>+ Imponer Sanción</span>
        </button>
    </div>
@endsection

@section('content')
<div id="filter-results" data-ajax-filter-results class="space-y-6">

    <!-- Tarjetas de Conteo -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('sanctions.index') }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ !request('status') && !request('sanction_type') ? 'border-2 border-secondary' : '' }}">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Total Historial</span>
            <span class="font-headline text-xl font-bold text-primary dark:text-surface mt-1">{{ $counts['total'] }}</span>
        </a>
        <a href="{{ route('sanctions.index', ['status' => 'activa', 'sanction_type' => 'advertencias']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('sanction_type') === 'advertencias' ? 'border-2 border-[#FACC15]' : '' }}">
            <span class="font-mono text-[10px] text-amber-700 siga-text-yellow uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FACC15]"></span> Advertencias Activas
            </span>
            <span class="font-headline text-xl font-bold text-amber-700 siga-text-yellow mt-1">{{ $counts['advertencias_activas'] }}</span>
        </a>
        <a href="{{ route('sanctions.index', ['status' => 'activa']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'activa' && !request('sanction_type') ? 'border-2 border-[#F87171]' : '' }}">
            <span class="font-mono text-[10px] text-error siga-text-red uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-[#F87171] animate-live-dot"></span> Usuarios Bloqueados
            </span>
            <span class="font-headline text-xl font-bold text-error siga-text-red mt-1">{{ $counts['usuarios_bloqueados'] }}</span>
        </a>
        <a href="{{ route('sanctions.index', ['status' => 'cumplida']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'cumplida' ? 'border-2 border-[#4ADE80]' : '' }}">
            <span class="font-mono text-[10px] text-emerald-700 siga-text-green uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-[#4ADE80]"></span> Resueltas / Levantadas
            </span>
            <span class="font-headline text-xl font-bold text-emerald-700 siga-text-green mt-1">{{ $counts['cumplidas'] }}</span>
        </a>
    </div>

    <!-- Panel de Usuarios Bloqueados (Desbloqueo Manual) -->
    @if (Auth::user()->canUnlockSanctions() && $blockedUsers->isNotEmpty())
        <section id="usuarios-bloqueados" class="neu-raised rounded-2xl p-4 sm:p-5 border border-error/35 siga-alert-red space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-outline-variant/30">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-error siga-alert-icon text-xl">lock</span>
                    <div>
                        <h2 class="font-headline text-sm sm:text-base font-bold text-primary dark:text-[#F8FAFC] siga-alert-title">
                            Usuarios bloqueados ({{ $blockedUsers->count() }})
                        </h2>
                        <p class="font-body text-xs text-on-surface-variant dark:text-[#CBD5E1] siga-alert-body">
                            Al desbloquear a un usuario se reinicia su contador de advertencias activas a 0/4 conservando el historial en base de datos.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($blockedUsers as $blockedUser)
                    @php
                        $badge = $blockedUser->warningStatusBadge();
                    @endphp
                    <div class="rounded-xl neu-inset p-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-headline font-bold text-xs text-primary dark:text-[#F8FAFC] truncate">{{ $blockedUser->name }}</p>
                            <p class="font-mono text-[10px] text-outline dark:text-[#CBD5E1]">{{ $blockedUser->institutional_id }} • {{ $blockedUser->email }}</p>
                            <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full siga-badge-red font-mono text-[10px] font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-error"></span> {{ $badge['label'] }}
                            </span>
                        </div>
                        <button type="button"
                            onclick="openUnlockUserModal({{ $blockedUser->id }}, @js($blockedUser->name), @js($badge['label']))"
                            class="neu-btn-secondary px-3 py-1.5 rounded-xl font-mono text-[11px] font-bold text-emerald-700 siga-text-green hover:opacity-90 inline-flex items-center gap-1 cursor-pointer">
                            <span class="material-symbols-outlined text-base">lock_open</span>
                            <span>Desbloquear (0/4)</span>
                        </button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Tabla de Sanciones y Advertencias -->
    <div class="neu-raised rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-body text-xs">
                <thead>
                    <tr class="border-b border-outline-variant/40 bg-surface-container-low dark:bg-primary-container/40">
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Usuario / Contador</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Tipo de Medida</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Motivo / Causa</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Fecha / Vigencia</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Monto</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Estatus</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30">
                    @forelse ($sanctions as $sanc)
                        @php
                            $isCurrentUser = $sanc->user && (int) $sanc->user->id === (int) Auth::id();
                            $userBadge = $sanc->user ? $sanc->user->warningStatusBadge() : null;
                            $badgeStyle = 'siga-badge-gray';
                            if ($userBadge) {
                                if ($userBadge['blocked'] || $userBadge['count'] >= 4) {
                                    $badgeStyle = 'siga-badge-red';
                                } elseif ($userBadge['count'] >= 2) {
                                    $badgeStyle = 'siga-badge-orange';
                                } elseif ($userBadge['count'] === 1) {
                                    $badgeStyle = 'siga-badge-yellow';
                                }
                            }
                            $typeBadgeStyle = $sanc->isDirectBlock()
                                ? 'siga-badge-red'
                                : ($sanc->sanction_type === 'cobro_reparacion' ? 'siga-badge-orange' : 'siga-badge-yellow');
                        @endphp
                        <tr class="hover:bg-surface-container/50 dark:hover:bg-primary/40 transition-colors">
                            <!-- Usuario y contador -->
                            <td class="p-3.5">
                                <span class="font-headline font-bold text-primary dark:text-surface flex items-center gap-1.5 flex-wrap">
                                    <span>{{ $sanc->user->name ?? 'Usuario' }}</span>
                                    @if ($isCurrentUser)
                                        <span class="px-2 py-0.5 rounded-full siga-badge-gray font-mono text-[9px] font-bold uppercase">Tu cuenta</span>
                                    @endif
                                </span>
                                <span class="font-mono text-[11px] text-outline block">{{ $sanc->user->institutional_id ?? 'N/A' }} • {{ ucfirst($sanc->user->user_type ?? 'Usuario') }}</span>
                                @if ($userBadge)
                                    <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-mono text-[10px] font-bold {{ $badgeStyle }}">
                                        {{ $userBadge['label'] }}
                                    </span>
                                @endif
                            </td>

                            <!-- Tipo de Medida -->
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase {{ $typeBadgeStyle }}">
                                    {{ $sanc->typeLabel() }}
                                </span>
                            </td>

                            <!-- Motivo -->
                            <td class="p-3.5 max-w-xs">
                                <p class="text-on-surface line-clamp-2">{{ $sanc->reason }}</p>
                                @if ($sanc->resolution_notes)
                                    <p class="mt-1 text-[11px] text-emerald-700 siga-text-green line-clamp-1">
                                        <strong>Resolución:</strong> {{ $sanc->resolution_notes }}
                                    </p>
                                @endif
                            </td>

                            <!-- Periodo -->
                            <td class="p-3.5 font-mono text-[11px] text-on-surface-variant">
                                <span>Fecha: {{ $sanc->start_date->format('d/m/Y') }}</span>
                                @if ($sanc->end_date)
                                    <span class="block text-outline">Al: {{ $sanc->end_date->format('d/m/Y') }}</span>
                                @endif
                            </td>

                            <!-- Monto -->
                            <td class="p-3.5 font-mono text-xs">
                                @if ($sanc->amount_to_pay > 0)
                                    <span class="font-bold text-primary">${{ number_format($sanc->amount_to_pay, 2) }}</span>
                                    <span class="block text-[10px] {{ $sanc->is_paid ? 'text-emerald-700 siga-text-green font-bold' : 'text-error siga-text-red' }}">
                                        {{ $sanc->is_paid ? 'Pagado' : 'Pendiente de Pago' }}
                                    </span>
                                @else
                                    <span class="text-outline">N/A</span>
                                @endif
                            </td>

                            <!-- Estatus -->
                            <td class="p-3.5">
                                @if ($sanc->status === 'activa')
                                    @php
                                        $activeStatusClass = ($sanc->isDirectBlock() || ($userBadge && $userBadge['blocked']))
                                            ? 'siga-badge-red'
                                            : (($userBadge && $userBadge['count'] >= 2) ? 'siga-badge-orange' : 'siga-badge-yellow');
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full {{ $activeStatusClass }} font-mono text-[10px] font-bold uppercase">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $sanc->isDirectBlock() ? 'bg-error' : 'bg-amber-600' }}"></span> Activa
                                    </span>
                                @elseif ($sanc->status === 'cumplida')
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-green font-mono text-[10px] font-bold">
                                        Resuelta / Inactiva
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-gray font-mono text-[10px] font-bold">
                                        Cancelada
                                    </span>
                                @endif
                            </td>

                            <!-- Acciones -->
                            <td class="p-3.5 text-right">
                                <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                    @if ($sanc->status === 'activa')
                                        @if (Auth::user()->canResolveSanction($sanc))
                                            <button type="button" onclick="openResolveSanctionModal({{ $sanc->id }}, @js($sanc->user->name ?? 'Usuario'), {{ $sanc->amount_to_pay ?? 0 }})" class="neu-btn-secondary px-2.5 py-1 rounded-lg font-mono text-[10px] font-bold text-emerald-700 siga-text-green hover:opacity-90 transition-colors cursor-pointer">
                                                Resolver
                                            </button>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg siga-badge-gray font-mono text-[10px] font-semibold cursor-not-allowed" title="Solo el Administrador o Supervisor puede quitar sanciones graves o de cuentas bloqueadas">
                                                <span class="material-symbols-outlined text-xs">lock</span>
                                                <span>Solo Admin / Supervisor</span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="font-mono text-[10px] text-outline">Finalizado</span>
                                    @endif

                                    @if (Auth::user()->canUnlockSanctions() && $sanc->user && $sanc->user->isBlockedBySanctions())
                                        <button type="button" onclick="openUnlockUserModal({{ $sanc->user->id }}, @js($sanc->user->name), @js($userBadge['label'] ?? 'Bloqueado'))" class="neu-btn-secondary px-2.5 py-1 rounded-lg font-mono text-[10px] font-bold text-primary dark:text-[#4ADE80] hover:opacity-90 transition-colors cursor-pointer" title="Desbloquear cuenta y reiniciar advertencias a 0/4">
                                            Desbloquear
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-outline">
                                <span class="material-symbols-outlined text-3xl mb-1 block">gavel</span>
                                <p class="font-headline font-semibold text-sm">No existen advertencias ni sanciones registradas en este momento.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sanctions->hasPages())
            <div class="p-3.5 border-t border-outline-variant/30 flex justify-between items-center">
                {{ $sanctions->links() }}
            </div>
        @endif
    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL: REGISTRAR NUEVA ADVERTENCIA O BLOQUEO DIRECTO                      -->
<!-- ========================================================================= -->
<div id="modalCreateSanction" data-dismissible-modal class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="createSanctionTitle">
    <div class="neu-raised rounded-2xl w-full max-w-lg p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-error text-xl">gavel</span>
                <h3 id="createSanctionTitle" class="font-headline text-lg font-bold text-primary dark:text-surface">Imponer Advertencia o Bloqueo</h3>
            </div>
            <button type="button" onclick="closeCreateSanctionModal()" class="text-outline hover:text-primary cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('sanctions.store') }}" class="space-y-4">
            @csrf

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Usuario *</label>
                <select name="user_id" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                    <option value="">Seleccione al alumno o docente...</option>
                    @foreach ($users as $u)
                        @continue((int) $u->id === (int) Auth::id())
                        <option value="{{ $u->id }}">
                            {{ $u->name }} ({{ $u->institutional_id }}) — {{ $u->warningStatusBadge()['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary">Tipo de Sanción *</label>
                    <select name="sanction_type" id="sanctionTypeSelect" required onchange="updateSanctionTypeHint()" class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="advertencia" selected>Advertencia (+1/4, sin bloqueo inmediato)</option>
                        <option value="bloqueo_directo">Bloqueo directo (falta grave)</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary">Monto a Pagar ($ MXN, opcional)</label>
                    <input type="number" step="0.01" min="0" name="amount_to_pay" placeholder="0.00" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <div id="sanctionTypeHint" class="rounded-xl px-3 py-2.5 text-xs font-body bg-yellow-50 border border-yellow-300 text-yellow-950 siga-alert-yellow">
                <strong>Modo Advertencia:</strong> Suma +1 al contador de advertencias activas del usuario. No bloquea la cuenta hasta que acumule <strong>4/4 advertencias</strong>.
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary">Fecha *</label>
                    <x-schedule-picker
                        name="start_date"
                        mode="date"
                        :required="true"
                        :value="old('start_date', \App\Support\OperatingSchedule::nextValidDate()->format('Y-m-d'))"
                    />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary">Fecha Fin (opcional)</label>
                    <x-schedule-picker
                        name="end_date"
                        mode="date"
                        :required="false"
                        min-date-field="start_date"
                        :value="old('end_date', '')"
                    />
                </div>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Motivo Detallado *</label>
                <textarea name="reason" required rows="3" placeholder="Ej. Retraso en devolución de proyector, entrega sin cargador, daño físico por negligencia..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" data-modal-close onclick="closeCreateSanctionModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">check</span>
                    <span>Registrar Sanción</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: RESOLVER / LEVANTAR SANCIÓN INDIVIDUAL                             -->
<!-- ========================================================================= -->
<div id="modalResolveSanction" data-dismissible-modal class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="resolveSanctionTitle" aria-describedby="resolveSanctionDescription">
    <div class="neu-raised rounded-2xl w-full max-w-md p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <h3 id="resolveSanctionTitle" class="font-headline text-lg font-bold text-primary dark:text-surface">
                Resolver Sanción / Advertencia
            </h3>
            <button type="button" data-modal-close onclick="closeResolveSanctionModal()" aria-label="Cerrar diálogo" class="text-outline hover:text-primary cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="resolveSanctionForm" method="POST" action="" class="space-y-4">
            @csrf

            <p id="resolveSanctionDescription" class="font-body text-xs text-on-surface-variant">
                Usuario: <strong id="resolveSanctionUserName" class="text-primary"></strong>
                <span>Confirma la resolución seleccionada para actualizar el estado de esta sanción.</span>
            </p>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Resolución *</label>
                <select name="status" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                    <option value="cumplida">Resuelta / Cumplida (Marcar como inactiva)</option>
                    <option value="cancelada">Cancelada / Indulto Justificado</option>
                </select>
            </div>

            <div class="p-3 rounded-xl neu-inset bg-surface-container-low flex items-center gap-2" id="paidCheckboxGroup">
                <input type="checkbox" name="is_paid" value="1" id="is_paid_cb" class="w-4 h-4 rounded text-primary-container focus:ring-secondary" />
                <label for="is_paid_cb" class="font-body text-xs text-on-surface">
                    Marcar monto por reposición/daño como <strong>Liquidado / Pagado</strong>
                </label>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Notas de Resolución *</label>
                <textarea name="resolution_notes" required rows="2" placeholder="Justificación del levantamiento o cumplimiento..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" data-modal-close onclick="closeResolveSanctionModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>Confirmar Resolución</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: DESBLOQUEO MANUAL DE USUARIO (REINICIO 0/4 SIN BORRAR HISTORIAL)   -->
<!-- ========================================================================= -->
@if (Auth::user()->canUnlockSanctions())
<div id="modalUnlockUser" data-dismissible-modal class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="unlockSanctionUserTitle" aria-describedby="unlockSanctionUserDescription">
    <div class="neu-raised rounded-2xl w-full max-w-md p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700 text-xl">lock_open</span>
                <h3 id="unlockSanctionUserTitle" class="font-headline text-lg font-bold text-primary dark:text-surface">
                    Desbloquear Cuenta de Usuario
                </h3>
            </div>
            <button type="button" data-modal-close onclick="closeUnlockUserModal()" aria-label="Cerrar diálogo" class="text-outline hover:text-primary cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="unlockUserForm" method="POST" action="" class="space-y-4">
            @csrf

            <div id="unlockSanctionUserDescription" class="rounded-xl bg-emerald-50 border border-emerald-300 siga-alert-green p-3 text-xs text-emerald-950 space-y-1">
                <p><strong>Usuario:</strong> <span id="unlockUserName"></span></p>
                <p><strong>Estado actual:</strong> <span id="unlockUserStatus" class="font-mono font-bold"></span></p>
                <p class="pt-1">Al desbloquear, todas sus advertencias y bloqueos activos pasarán a <strong>Resueltas / Inactivas</strong>, su contador volverá a <strong>0/4</strong> y conservará el historial en base de datos.</p>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary">Motivo / Nota del Desbloqueo (opcional)</label>
                <textarea name="resolution_notes" rows="2" placeholder="Ej. El usuario regularizó su situación ante administración..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" data-modal-close onclick="closeUnlockUserModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">lock_open</span>
                    <span>Desbloquear y Reiniciar 0/4</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function openCreateSanctionModal() {
        document.getElementById('modalCreateSanction').classList.remove('hidden');
        updateSanctionTypeHint();
        if (window.sigaInitSchedulePickers) window.sigaInitSchedulePickers();
    }
    function closeCreateSanctionModal() {
        document.getElementById('modalCreateSanction').classList.add('hidden');
    }

    function updateSanctionTypeHint() {
        const select = document.getElementById('sanctionTypeSelect');
        const hint = document.getElementById('sanctionTypeHint');
        if (!select || !hint) return;

        if (select.value === 'bloqueo_directo') {
            hint.className = 'rounded-xl px-3 py-2.5 text-xs font-body bg-error-container border border-error/40 text-on-error-container siga-alert-red';
            hint.innerHTML = '<strong>Modo Bloqueo Directo:</strong> Para faltas graves. Bloquea la cuenta del usuario de inmediato e impide solicitar préstamos hasta que un administrador o supervisor la desbloquee.';
        } else {
            hint.className = 'rounded-xl px-3 py-2.5 text-xs font-body bg-yellow-50 border border-yellow-300 text-yellow-950 siga-alert-yellow';
            hint.innerHTML = '<strong>Modo Advertencia:</strong> Suma +1 al contador de advertencias activas del usuario. No bloquea la cuenta hasta que acumule <strong>4/4 advertencias</strong>.';
        }
    }

    function openResolveSanctionModal(sanctionId, userName, amount) {
        document.getElementById('resolveSanctionUserName').textContent = userName;
        document.getElementById('resolveSanctionForm').action = `/sanciones/${sanctionId}/resolver`;
        document.getElementById('modalResolveSanction').classList.remove('hidden');
    }
    function closeResolveSanctionModal() {
        document.getElementById('modalResolveSanction').classList.add('hidden');
    }

    function openUnlockUserModal(userId, userName, statusLabel) {
        const modal = document.getElementById('modalUnlockUser');
        if (!modal) return;
        document.getElementById('unlockUserName').textContent = userName;
        document.getElementById('unlockUserStatus').textContent = statusLabel;
        document.getElementById('unlockUserForm').action = `/sanciones/usuarios/${userId}/desbloquear`;
        modal.classList.remove('hidden');
    }
    function closeUnlockUserModal() {
        const modal = document.getElementById('modalUnlockUser');
        if (modal) modal.classList.add('hidden');
    }
</script>
@endsection
