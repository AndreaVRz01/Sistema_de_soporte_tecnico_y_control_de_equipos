@extends('layouts.app')

@section('title', 'Administración de Usuarios y Privilegios')

@section('header')
    <div>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface tracking-tight">
            Administración de Usuarios y Privilegios
        </h1>
        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mt-1">
            Control de identidades universitarias, roles RBAC, estatus de suspensión y matriz de acceso.
        </p>
    </div>

    <div class="flex items-center gap-2">
        <button type="button" aria-haspopup="dialog" aria-controls="permissionsMatrixModal" aria-expanded="false" onclick="openPermissionsMatrixModal()" class="neu-btn-secondary px-3.5 py-2 rounded-xl font-mono text-xs font-bold text-secondary flex items-center gap-1.5 hover:text-primary transition-all cursor-pointer">
            <span class="material-symbols-outlined text-base">vpn_key</span>
            <span>Matriz de Privilegios RBAC</span>
        </button>
        <button type="button" onclick="openCreateUserModal()" class="neu-btn-primary px-4 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-base">person_add</span>
            <span>+ Registrar Personal Operativo</span>
        </button>
    </div>
@endsection

@section('content')
<div id="filter-results" data-ajax-filter-results class="space-y-6">

    <!-- Tarjetas de Conteo de Usuarios -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('users.index') }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ !request('role') && !request('status') ? 'border-2 border-secondary' : '' }}">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Total Comunidad</span>
            <span class="font-headline text-xl font-bold text-primary dark:text-surface mt-1">{{ $counts['total'] }}</span>
        </a>
        <a href="{{ route('users.index', ['status' => 'activo']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'activo' ? 'border-2 border-emerald-500' : '' }}">
            <span class="font-mono text-[10px] text-emerald-700 dark:text-emerald-400 uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-live-dot"></span> Cuentas Activas
            </span>
            <span class="font-headline text-xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $counts['activos'] }}</span>
        </a>
        <a href="{{ route('users.index', ['role' => 'tecnico']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('role') === 'tecnico' ? 'border-2 border-secondary' : '' }}">
            <span class="font-mono text-[10px] text-secondary uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> Técnicos Taller
            </span>
            <span class="font-headline text-xl font-bold text-secondary mt-1">{{ $counts['tecnicos'] }}</span>
        </a>
        <a href="{{ route('users.index', ['status' => 'sancionado']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('status') === 'sancionado' ? 'border-2 border-error' : '' }}">
            <span class="font-mono text-[10px] text-error uppercase font-semibold flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-error"></span> Sancionados
            </span>
            <span class="font-headline text-xl font-bold text-error mt-1">{{ $counts['sancionados'] }}</span>
        </a>
    </div>

    <!-- Filtros de Búsqueda de Usuarios -->
    <div class="neu-raised rounded-2xl p-4">
        <form method="GET" action="{{ route('users.index') }}" data-ajax-filter data-filter-target="#filter-results" class="grid grid-cols-1 gap-3 items-center sm:grid-cols-2 xl:grid-cols-12">
            
            <div class="sm:col-span-2 xl:col-span-4 neu-inset rounded-xl flex items-center px-3 py-1.5">
                <span class="material-symbols-outlined text-secondary mr-2 text-lg">search</span>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}" 
                    placeholder="Nombre, correo, matrícula/empleado..." 
                    aria-label="Buscar usuarios"
                    class="w-full bg-transparent border-0 font-body text-xs text-on-surface focus:outline-none focus:ring-0 placeholder:text-outline p-0"
                />
            </div>

            <div class="sm:col-span-1 xl:col-span-2">
                <select name="role" aria-label="Filtrar por rol" class="neu-inset w-full px-3 py-1.5 rounded-xl font-body text-xs text-on-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Todos los Roles</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrador</option>
                    <option value="supervisor" {{ request('role') === 'supervisor' ? 'selected' : '' }}>Supervisor</option>
                    <option value="encargado_activos" {{ request('role') === 'encargado_activos' ? 'selected' : '' }}>Encargado de Activos</option>
                    <option value="encargado_prestamos" {{ request('role') === 'encargado_prestamos' ? 'selected' : '' }}>Encargado de Préstamos</option>
                    <option value="tecnico" {{ request('role') === 'tecnico' ? 'selected' : '' }}>Técnico de Taller</option>
                    <option value="usuario" {{ request('role') === 'usuario' ? 'selected' : '' }}>Usuario General (Alumno/Docente)</option>
                </select>
            </div>

            <div class="sm:col-span-1 xl:col-span-2">
                <select name="user_type" aria-label="Filtrar por tipo de usuario" class="neu-inset w-full px-3 py-1.5 rounded-xl font-body text-xs text-on-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Todos los tipos</option>
                    <option value="alumno" {{ request('user_type') === 'alumno' ? 'selected' : '' }}>Alumnos</option>
                    <option value="docente" {{ request('user_type') === 'docente' ? 'selected' : '' }}>Docentes</option>
                    <option value="administrativo" {{ request('user_type') === 'administrativo' ? 'selected' : '' }}>Personal administrativo</option>
                </select>
            </div>

            <div class="sm:col-span-1 xl:col-span-2">
                <select name="status" aria-label="Filtrar por estado" class="neu-inset w-full px-3 py-1.5 rounded-xl font-body text-xs text-on-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Cualquier Estado</option>
                    <option value="activo" {{ request('status') === 'activo' ? 'selected' : '' }}>Activo</option>
                    <option value="inactivo" {{ request('status') === 'inactivo' ? 'selected' : '' }}>Inactivo</option>
                    <option value="sancionado" {{ request('status') === 'sancionado' ? 'selected' : '' }}>Sancionado</option>
                </select>
            </div>

            <div class="sm:col-span-1 xl:col-span-2 flex items-center gap-2">
                <button type="submit" class="w-full neu-btn-primary py-1.5 px-3 rounded-xl font-headline text-xs font-semibold">
                    Filtrar
                </button>
                @if (request()->hasAny(['search', 'role', 'status', 'user_type']))
                    <a href="{{ route('users.index') }}" class="neu-btn-secondary p-1.5 rounded-xl text-outline hover:text-error" title="Limpiar filtros">
                        <span class="material-symbols-outlined text-base">filter_alt_off</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabla de Usuarios y Privilegios -->
    <div class="neu-raised rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-body text-xs">
                <thead>
                    <tr class="border-b border-outline-variant/40 bg-surface-container-low dark:bg-primary-container/40">
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Usuario / Correo Institucional</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">No. Identificación</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Rol Asignado</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Carrera / Área</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Advertencias · Comunidad</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase">Estado Operativo</th>
                        <th class="p-3.5 font-mono text-[11px] font-bold text-secondary uppercase text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30">
                    @forelse ($users as $user)
                        @php
                            $isCurrentUser = (int) $user->id === (int) Auth::id();
                            $isSanctionEligible = $user->canReceiveSanctions();
                            $warningBadge = $isSanctionEligible ? $user->warningStatusBadge() : null;
                            $userTypeLabel = match ($user->user_type) {
                                \App\Models\User::TYPE_ALUMNO => 'Alumno',
                                \App\Models\User::TYPE_DOCENTE => 'Docente',
                                \App\Models\User::TYPE_ADMINISTRATIVO => 'Administrativo',
                                default => ucfirst((string) $user->user_type),
                            };
                            $userTypeBadgeClasses = match ($user->user_type) {
                                \App\Models\User::TYPE_ALUMNO => 'siga-badge-yellow',
                                \App\Models\User::TYPE_DOCENTE => 'siga-badge-green',
                                default => 'siga-badge-gray',
                            };
                            if ($warningBadge && ($warningBadge['blocked'] || $warningBadge['count'] >= 4)) {
                                $warningBadgeClasses = 'siga-badge-red';
                            } elseif ($warningBadge && $warningBadge['count'] >= 2) {
                                $warningBadgeClasses = 'siga-badge-orange';
                            } elseif ($warningBadge && $warningBadge['count'] === 1) {
                                $warningBadgeClasses = 'siga-badge-yellow';
                            } else {
                                $warningBadgeClasses = 'siga-badge-gray';
                            }
                            $roleBadgeClasses = match ($user->role) {
                                'admin' => 'siga-badge-red',
                                'supervisor' => 'siga-badge-orange',
                                'encargado_prestamos' => 'siga-badge-yellow',
                                'encargado_activos' => 'siga-badge-green',
                                default => 'siga-badge-gray',
                            };
                        @endphp
                        <tr class="hover:bg-surface-container/50 dark:hover:bg-primary/40 transition-colors">
                            <!-- Usuario / Correo -->
                            <td class="p-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-primary-container text-secondary flex items-center justify-center font-bold font-mono text-xs">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-headline font-semibold text-primary dark:text-surface flex items-center gap-1.5 flex-wrap">
                                            <span>{{ $user->name }}</span>
                                            @if ($isCurrentUser)
                                                <span class="px-2 py-0.5 rounded-full siga-badge-gray font-mono text-[9px] font-bold uppercase">Tu cuenta</span>
                                            @endif
                                        </p>
                                        <p class="font-mono text-[11px] text-outline">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Identificación -->
                            <td class="p-3.5">
                                <span class="font-mono font-bold text-primary dark:text-surface block">{{ $user->institutional_id }}</span>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 font-mono text-[9px] font-bold uppercase {{ $userTypeBadgeClasses }}">{{ $userTypeLabel }}</span>
                            </td>

                            <!-- Rol -->
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase {{ $roleBadgeClasses }}">
                                    {{ str_replace('_', ' ', $user->role) }}
                                </span>
                            </td>

                            <!-- Departamento -->
                            <td class="p-3.5 font-body text-xs text-on-surface-variant">
                                {{ $user->career_or_department ?? 'Sin Asignar' }}
                            </td>

                            <!-- Advertencias -->
                            <td class="p-3.5">
                                @if ($warningBadge)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-mono text-[10px] font-bold {{ $warningBadgeClasses }}">
                                        @if ($warningBadge['blocked'])
                                            <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                                        @elseif ($warningBadge['count'] >= 2)
                                            <span class="w-1.5 h-1.5 rounded-full bg-orange-600"></span>
                                        @elseif ($warningBadge['count'] === 1)
                                            <span class="w-1.5 h-1.5 rounded-full bg-yellow-600"></span>
                                        @endif
                                        {{ $warningBadge['label'] }}
                                    </span>
                                @else
                                    <span class="text-outline" title="No aplica al personal administrativo" aria-label="No aplica">—</span>
                                @endif
                            </td>

                            <!-- Estado -->
                            <td class="p-3.5">
                                @if ($user->status === 'activo')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full siga-badge-green font-mono text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-live-dot"></span> Activo
                                    </span>
                                @elseif ($user->status === 'sancionado')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full siga-badge-red font-mono text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-error"></span> Bloqueado
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full siga-badge-gray font-mono text-[10px] font-bold">
                                        Inactivo
                                    </span>
                                @endif
                            </td>

                            <!-- Acciones -->
                            <td class="p-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($isCurrentUser)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg siga-badge-gray font-mono text-[10px] font-semibold" title="No puedes bloquear, desactivar o sancionar tu propia cuenta">
                                            <span class="material-symbols-outlined text-xs">verified_user</span>
                                            <span>Tu cuenta</span>
                                        </span>
                                    @else
                                        @if ($isSanctionEligible && $warningBadge['blocked'])
                                            <button type="button"
                                                onclick="openUnlockUserFromUsersModal({{ $user->id }}, @js($user->name), @js($warningBadge['label']))"
                                                class="neu-btn-secondary px-2 py-1 rounded-lg font-mono text-[10px] font-bold text-emerald-700 hover:text-emerald-900 inline-flex items-center gap-1 cursor-pointer"
                                                title="Desbloquear cuenta y reiniciar advertencias activas a 0/4">
                                                <span class="material-symbols-outlined text-sm">lock_open</span>
                                                <span>Desbloquear</span>
                                            </button>
                                        @endif

                                        <!-- Alternar Estatus -->
                                        <form method="POST" action="{{ route('users.toggle-status', $user) }}" class="inline" data-confirm-title="{{ $user->status === 'activo' ? 'Suspender acceso' : 'Reactivar acceso' }}" data-confirm-message="{{ $user->status === 'activo' ? 'La persona perderá temporalmente el acceso al sistema.' : 'La persona podrá volver a iniciar sesión en el sistema.' }}" data-confirm-label="{{ $user->status === 'activo' ? 'Suspender' : 'Reactivar' }}" data-confirm-variant="{{ $user->status === 'activo' ? 'danger' : 'primary' }}">
                                            @csrf
                                            <button type="submit" class="p-1 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors cursor-pointer" title="{{ $user->status === 'activo' ? 'Suspender acceso' : 'Reactivar acceso' }}">
                                                <span class="material-symbols-outlined text-base">{{ $user->status === 'activo' ? 'toggle_on' : 'toggle_off' }}</span>
                                            </button>
                                        </form>

                                        <!-- Reset provisional -->
                                        <form method="POST" action="{{ route('users.reset-credentials', $user) }}" class="inline" data-confirm-title="Emitir credencial provisional" data-confirm-message="Se generará una contraseña temporal para esta cuenta." data-confirm-label="Emitir credencial" data-confirm-variant="danger">
                                            @csrf
                                            <button type="submit" class="p-1 rounded-lg hover:bg-amber-50 text-on-surface-variant hover:text-secondary transition-colors cursor-pointer" title="Generar clave temporal">
                                                <span class="material-symbols-outlined text-base">password</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-outline">
                                <span class="material-symbols-outlined text-3xl mb-1 block">manage_accounts</span>
                                <p class="font-headline font-semibold text-sm">No se encontraron usuarios coincidentes.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-3.5 border-t border-outline-variant/30 flex justify-between items-center">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>

<!-- Modal: Matriz Institucional de Privilegios por Rol -->
<div id="permissionsMatrixModal" data-dismissible-modal class="fixed inset-0 z-[70] hidden flex items-center justify-center bg-primary/60 p-3 backdrop-blur-xs sm:p-6" role="dialog" aria-modal="true" aria-labelledby="permissionsMatrixTitle" aria-describedby="permissionsMatrixDescription">
    <div class="neu-raised flex max-h-[90vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-outline-variant/40 shadow-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-outline-variant/30 p-4 sm:p-6">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined mt-0.5 text-secondary text-2xl" aria-hidden="true">security</span>
                <div>
                    <h2 id="permissionsMatrixTitle" class="font-headline text-base font-bold text-primary dark:text-surface sm:text-lg">
                        Matriz Institucional de Privilegios por Rol (RBAC)
                    </h2>
                    <p id="permissionsMatrixDescription" class="mt-1 font-body text-xs text-on-surface-variant dark:text-inverse-primary">
                        Permisos de acceso por rol operativo. Desliza horizontalmente para consultar todas las capacidades.
                    </p>
                </div>
            </div>
            <button type="button" data-modal-close onclick="closePermissionsMatrixModal()" aria-label="Cerrar matriz de privilegios" class="neu-btn-secondary flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-outline hover:text-primary">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
            <div class="overflow-x-auto rounded-xl border border-outline-variant/30">
                <table class="w-full min-w-[760px] border-collapse text-center font-mono text-xs">
                    <thead>
                        <tr class="border-b border-outline-variant/30 bg-surface-container-low dark:bg-primary/60">
                            <th scope="col" class="p-3 text-left font-bold text-secondary dark:text-secondary-fixed">Rol Operativo</th>
                            <th scope="col" class="p-3 font-bold text-secondary dark:text-secondary-fixed">Dashboard</th>
                            <th scope="col" class="p-3 font-bold text-secondary dark:text-secondary-fixed">Activos CRUD</th>
                            <th scope="col" class="p-3 font-bold text-secondary dark:text-secondary-fixed">Préstamos</th>
                            <th scope="col" class="p-3 font-bold text-secondary dark:text-secondary-fixed">Tickets</th>
                            <th scope="col" class="p-3 font-bold text-secondary dark:text-secondary-fixed">Baja Lógica</th>
                            <th scope="col" class="p-3 font-bold text-secondary dark:text-secondary-fixed">Bitácora Forense</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/20">
                        @foreach ($permissionsMatrix as $rKey => $pms)
                            <tr class="hover:bg-surface-container-low/70 dark:hover:bg-primary/50">
                                <th scope="row" class="whitespace-nowrap p-3 text-left font-bold text-primary dark:text-surface capitalize">{{ str_replace('_', ' ', $rKey) }}</th>
                                <td class="p-3">{!! $pms['dashboard'] ? '<span role="img" class="font-bold text-emerald-700 dark:text-emerald-400" aria-label="Con acceso">✓</span>' : '<span role="img" class="text-outline" aria-label="Sin acceso">—</span>' !!}</td>
                                <td class="p-3">{!! $pms['activos'] ? '<span role="img" class="font-bold text-emerald-700 dark:text-emerald-400" aria-label="Con acceso">✓</span>' : '<span role="img" class="text-outline" aria-label="Sin acceso">—</span>' !!}</td>
                                <td class="p-3">{!! $pms['prestamos'] ? '<span role="img" class="font-bold text-emerald-700 dark:text-emerald-400" aria-label="Con acceso">✓</span>' : '<span role="img" class="text-outline" aria-label="Sin acceso">—</span>' !!}</td>
                                <td class="p-3">{!! $pms['tickets'] ? '<span role="img" class="font-bold text-emerald-700 dark:text-emerald-400" aria-label="Con acceso">✓</span>' : '<span role="img" class="text-outline" aria-label="Sin acceso">—</span>' !!}</td>
                                <td class="p-3">{!! $pms['baja'] ? '<span role="img" class="font-bold text-emerald-700 dark:text-emerald-400" aria-label="Con acceso">✓</span>' : '<span role="img" class="text-outline" aria-label="Sin acceso">—</span>' !!}</td>
                                <td class="p-3">{!! $pms['bitacora'] ? '<span role="img" class="font-bold text-emerald-700 dark:text-emerald-400" aria-label="Con acceso">✓</span>' : '<span role="img" class="text-outline" aria-label="Sin acceso">—</span>' !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex justify-end border-t border-outline-variant/30 p-4 sm:px-6">
            <button type="button" data-modal-close onclick="closePermissionsMatrixModal()" class="neu-btn-secondary rounded-xl px-4 py-2 font-mono text-xs font-bold text-outline">
                Cerrar
            </button>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: REGISTRAR NUEVO USUARIO INSTITUCIONAL                             -->
<!-- ========================================================================= -->
<div id="modalCreateUser" class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="neu-raised rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary text-xl">person_add</span>
                <h3 class="font-headline text-lg font-bold text-primary dark:text-surface">Registrar Usuario Institucional</h3>
            </div>
            <button type="button" onclick="closeCreateUserModal()" class="text-outline hover:text-primary">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
            @csrf

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Nombre Completo *</label>
                <input type="text" name="name" required placeholder="Ej. Dra. Carmen Salgado / Juan Pérez López" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Matrícula o No. Empleado *</label>
                    <input type="text" name="institutional_id" required placeholder="Ej. ALU-20240999 o EMP-00109" class="neu-inset w-full px-3 py-2 rounded-xl text-xs font-mono" />
                </div>
                <div class="space-y-1">
                        <input type="hidden" name="user_type" value="administrativo" />
                        <span class="block font-mono text-xs font-bold text-primary dark:text-surface">Personal administrativo</span>
                        <span class="block font-body text-[11px] text-outline">Las cuentas creadas aquí tendrán acceso de operación.</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Correo Electrónico *</label>
                    <input type="email" name="email" required placeholder="ejemplo@universidad.edu.mx" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Teléfono de Contacto</label>
                    <input type="text" name="phone" placeholder="555-000-0000" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Rol en el Sistema *</label>
                    <select name="role" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="supervisor">Supervisor de Operaciones</option>
                        <option value="encargado_activos">Encargado de Activos</option>
                        <option value="encargado_prestamos">Encargado de Préstamos</option>
                        <option value="tecnico">Técnico de Taller y Soporte</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Estado Inicial *</label>
                    <select name="status" required class="neu-inset w-full px-3 py-2 rounded-xl text-xs">
                        <option value="activo" selected>Activo (Habilitado)</option>
                        <option value="inactivo">Inactivo</option>
                        <option value="sancionado">Sancionado</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Carrera o Departamento</label>
                    <input type="text" name="career_or_department" placeholder="Ej. Ingeniería en Software" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
                <div class="space-y-1">
                    <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Contraseña de Acceso *</label>
                    <input type="password" name="password" required placeholder="Mínimo 8 caracteres" class="neu-inset w-full px-3 py-2 rounded-xl text-xs" />
                </div>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeCreateUserModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">check</span>
                    <span>Guardar Usuario</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: DESBLOQUEAR USUARIO (REINICIO 0/4 SIN BORRAR HISTORIAL)            -->
<!-- ========================================================================= -->
<div id="modalUnlockUserFromUsers" data-dismissible-modal class="fixed inset-0 z-50 bg-primary/60 backdrop-blur-xs hidden flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="unlockUserFromUsersTitle" aria-describedby="unlockUserFromUsersDescription">
    <div class="neu-raised rounded-2xl w-full max-w-md p-6 border border-outline-variant/40 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-700 text-xl">lock_open</span>
                <h3 id="unlockUserFromUsersTitle" class="font-headline text-lg font-bold text-primary dark:text-surface">Desbloquear Cuenta</h3>
            </div>
            <button type="button" data-modal-close onclick="closeUnlockUserFromUsersModal()" aria-label="Cerrar diálogo" class="text-outline hover:text-primary cursor-pointer">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="unlockUserFromUsersForm" method="POST" action="" class="space-y-4">
            @csrf

            <div id="unlockUserFromUsersDescription" class="rounded-xl bg-emerald-50 border border-emerald-300 siga-alert-green p-3 text-xs text-emerald-950 space-y-1">
                <p><strong>Usuario:</strong> <span id="unlockUserFromUsersName"></span></p>
                <p><strong>Situación actual:</strong> <span id="unlockUserFromUsersBadge" class="font-mono font-bold"></span></p>
                <p class="pt-1">Sus advertencias y bloqueos activos se marcarán como <strong>Resueltas / Inactivas</strong> (reiniciando a <strong>0/4</strong>) sin borrar el historial en base de datos.</p>
            </div>

            <div class="space-y-1">
                <label class="block font-mono text-xs font-bold text-primary dark:text-surface">Nota del desbloqueo (opcional)</label>
                <textarea name="resolution_notes" rows="2" placeholder="Ej. Desbloqueo autorizado tras aclaración administrativa..." class="neu-inset w-full px-3 py-2 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" data-modal-close onclick="closeUnlockUserFromUsersModal()" class="neu-btn-secondary px-4 py-2 rounded-xl font-mono text-xs font-bold text-outline cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" class="neu-btn-primary px-5 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-base">lock_open</span>
                    <span>Desbloquear (0/4)</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let permissionsMatrixTrigger = null;
    let permissionsMatrixScrollPosition = 0;
    let permissionsMatrixMainScrollPosition = 0;
    let permissionsMatrixBodyStyles = null;
    let permissionsMatrixMainStyles = null;

    function openPermissionsMatrixModal() {
        const modal = document.getElementById('permissionsMatrixModal');
        if (!modal || !modal.classList.contains('hidden')) return;

        const body = document.body;
        const main = document.getElementById('private-main');
        permissionsMatrixTrigger = document.activeElement;
        permissionsMatrixScrollPosition = window.scrollY;
        permissionsMatrixMainScrollPosition = main?.scrollTop || 0;
        permissionsMatrixBodyStyles = {
            position: body.style.position,
            top: body.style.top,
            width: body.style.width,
            overflow: body.style.overflow,
        };
        if (main) {
            permissionsMatrixMainStyles = {
                overflow: main.style.overflow,
                overflowX: main.style.overflowX,
                overflowY: main.style.overflowY,
            };
            main.style.overflow = 'hidden';
        }
        body.style.position = 'fixed';
        body.style.top = `-${permissionsMatrixScrollPosition}px`;
        body.style.width = '100%';
        body.style.overflow = 'hidden';
        modal.classList.remove('hidden');
        permissionsMatrixTrigger?.setAttribute('aria-expanded', 'true');
        modal.querySelector('[data-modal-close]')?.focus();
    }

    function closePermissionsMatrixModal() {
        const modal = document.getElementById('permissionsMatrixModal');
        if (!modal || modal.classList.contains('hidden')) return;

        modal.classList.add('hidden');
        if (permissionsMatrixBodyStyles) {
            document.body.style.position = permissionsMatrixBodyStyles.position;
            document.body.style.top = permissionsMatrixBodyStyles.top;
            document.body.style.width = permissionsMatrixBodyStyles.width;
            document.body.style.overflow = permissionsMatrixBodyStyles.overflow;
        }
        const main = document.getElementById('private-main');
        if (main && permissionsMatrixMainStyles) {
            main.style.overflow = permissionsMatrixMainStyles.overflow;
            main.style.overflowX = permissionsMatrixMainStyles.overflowX;
            main.style.overflowY = permissionsMatrixMainStyles.overflowY;
            main.scrollTop = permissionsMatrixMainScrollPosition;
        }
        window.scrollTo(0, permissionsMatrixScrollPosition);
        permissionsMatrixTrigger?.setAttribute('aria-expanded', 'false');
        permissionsMatrixTrigger?.focus();
        permissionsMatrixTrigger = null;
        permissionsMatrixBodyStyles = null;
        permissionsMatrixMainStyles = null;
    }

    function openCreateUserModal() {
        document.getElementById('modalCreateUser').classList.remove('hidden');
    }
    function closeCreateUserModal() {
        document.getElementById('modalCreateUser').classList.add('hidden');
    }
    function openUnlockUserFromUsersModal(userId, userName, badgeLabel) {
        document.getElementById('unlockUserFromUsersName').textContent = userName;
        document.getElementById('unlockUserFromUsersBadge').textContent = badgeLabel;
        document.getElementById('unlockUserFromUsersForm').action = `/sanciones/usuarios/${userId}/desbloquear`;
        document.getElementById('modalUnlockUserFromUsers').classList.remove('hidden');
    }
    function closeUnlockUserFromUsersModal() {
        document.getElementById('modalUnlockUserFromUsers').classList.add('hidden');
    }
</script>
@endsection

