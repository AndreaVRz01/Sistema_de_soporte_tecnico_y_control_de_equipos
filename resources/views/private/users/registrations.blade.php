@extends('layouts.app')

@section('title', 'Solicitudes de registro')

@section('header')
    <div>
        <h1 class="font-headline text-xl font-bold text-primary dark:text-surface sm:text-2xl">Solicitudes de registro</h1>
        <p class="mt-1 font-body text-xs text-on-surface-variant dark:text-inverse-primary">
            Revisa y aprueba las cuentas de alumnos y profesores antes de permitirles iniciar sesión.
        </p>
    </div>
@endsection

@section('content')
@php
    $hasFilters = filled(request('search')) || filled(request('user_type'));
    $filterDescription = collect([
        request('user_type') ? (request('user_type') === \App\Models\User::TYPE_ALUMNO ? 'Alumnos' : 'Docentes') : null,
        filled(request('search')) ? 'búsqueda: ' . request('search') : null,
    ])->filter()->implode(' · ');
@endphp

<div class="space-y-4">
    <section class="rounded-2xl bg-surface-container-low p-4 dark:bg-primary-container" aria-label="Resumen de solicitudes pendientes">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <p class="font-mono text-[10px] font-bold uppercase tracking-widest text-secondary">Pendientes de revisión</p>
                <p class="mt-1 font-headline text-lg font-bold text-primary dark:text-surface">
                    {{ $filteredCount }} {{ $filteredCount === 1 ? 'solicitud' : 'solicitudes' }}
                    @if ($hasFilters)
                        <span class="font-body text-xs font-medium text-on-surface-variant dark:text-inverse-primary">coinciden con los filtros</span>
                    @endif
                </p>
            </div>
            <span class="material-symbols-outlined self-end text-3xl text-secondary sm:self-auto" aria-hidden="true">person_check</span>
        </div>
    </section>

    <section class="rounded-2xl border border-outline-variant/40 bg-white p-4 shadow-sm dark:bg-primary-container" aria-label="Filtros de solicitudes">
        <form method="GET" action="{{ route('users.registrations.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12">
            <label class="flex items-center rounded-xl border border-outline-variant/40 bg-surface-container-low px-3 py-2 focus-within:ring-2 focus-within:ring-secondary dark:border-outline-variant/30 dark:bg-primary dark:focus-within:ring-secondary-container xl:col-span-6">
                <span class="material-symbols-outlined mr-2 text-lg text-secondary dark:text-secondary-container" aria-hidden="true">search</span>
                <input type="search" name="search" value="{{ request('search') }}" maxlength="100"
                    placeholder="Buscar por nombre, correo o matrícula"
                    aria-label="Buscar solicitudes por nombre, correo o matrícula"
                    class="w-full border-0 bg-transparent p-0 text-xs text-on-surface placeholder:text-outline focus:ring-0 dark:text-surface dark:placeholder:text-inverse-primary" />
            </label>
            <label class="xl:col-span-3">
                <span class="sr-only">Filtrar por tipo de usuario</span>
                <select name="user_type" aria-label="Filtrar por tipo de usuario"
                    class="registration-type-filter w-full rounded-xl border border-outline-variant/40 bg-surface-container-low px-3 py-2 text-xs text-on-surface focus:ring-1 focus:ring-secondary dark:border-outline-variant/30 dark:bg-primary dark:text-surface dark:focus:ring-secondary-container">
                    <option value="" class="bg-white text-on-surface dark:bg-primary dark:text-surface">Alumnos y docentes</option>
                    <option value="alumno" @selected(request('user_type') === 'alumno') class="bg-white text-on-surface dark:bg-primary dark:text-surface">Alumnos</option>
                    <option value="docente" @selected(request('user_type') === 'docente') class="bg-white text-on-surface dark:bg-primary dark:text-surface">Docentes</option>
                </select>
            </label>
            <div class="flex gap-2 xl:col-span-3">
                <button type="submit" class="neu-btn-primary inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3 py-2 font-mono text-xs font-bold">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">filter_alt</span>Buscar
                </button>
                @if ($hasFilters)
                    <a href="{{ route('users.registrations.index') }}" class="neu-btn-secondary inline-flex items-center justify-center rounded-xl px-3 py-2 text-outline hover:text-primary dark:text-inverse-primary dark:hover:text-surface" aria-label="Limpiar filtros" title="Limpiar filtros">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">filter_alt_off</span>
                    </a>
                @endif
                <button type="button" onclick="window.location.reload()" class="neu-btn-secondary inline-flex items-center justify-center rounded-xl px-3 py-2 text-outline hover:text-primary dark:text-inverse-primary dark:hover:text-surface" aria-label="Actualizar lista" title="Actualizar lista">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">refresh</span>
                </button>
            </div>
        </form>
    </section>

    <section class="space-y-3 rounded-2xl border border-outline-variant/40 bg-surface-container-low p-3 dark:bg-primary/60 sm:p-4" aria-label="Acciones masivas">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="font-headline text-sm font-bold text-primary dark:text-surface">Acciones de revisión</h2>
                <p class="mt-1 text-[11px] text-on-surface-variant dark:text-inverse-primary">
                    @if ($hasFilters)
                        Las acciones incluyen todos los resultados que coincidan con los filtros ({{ $filterDescription }}), incluso los de otras páginas.
                    @else
                        Aprobar o rechazar todas las solicitudes pendientes, incluso las que estén en otras páginas.
                    @endif
                </p>
                <p id="selected-registrations-count" class="mt-1 text-[11px] font-semibold text-secondary" aria-live="polite">0 seleccionadas en esta página</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <form method="POST" action="{{ route('users.registrations.approve-all') }}"
                    data-confirm-title="Aprobar todas las solicitudes"
                    data-confirm-message="Se aprobarán {{ $filteredCount }} solicitudes pendientes{{ $hasFilters ? ' que coincidan con los filtros (' . $filterDescription . ')' : '' }}, incluidas las de otras páginas. Sus cuentas quedarán habilitadas para iniciar sesión."
                    data-confirm-label="Aprobar todas">
                    @csrf
                    <input type="hidden" name="expected_count" value="{{ $filteredCount }}">
                    @if (request('user_type'))<input type="hidden" name="user_type" value="{{ request('user_type') }}">@endif
                    @if (request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
                    <button type="submit" @disabled($filteredCount === 0)
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">done_all</span>
                        Aprobar todas ({{ $filteredCount }})
                    </button>
                </form>

                <button type="button" onclick="openRegistrationRejectionDialog('rejectSelectedRegistrationsForm')"
                    id="reject-selected-registrations-button" disabled
                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl siga-badge-red px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide transition hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">playlist_remove</span>Rechazar seleccionadas
                </button>

                <button type="button" onclick="openRegistrationRejectionDialog('rejectAllRegistrationsForm')" @disabled($filteredCount === 0)
                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-error/40 px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide text-error transition hover:bg-error-container disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">block</span>Rechazar todas ({{ $filteredCount }})
                </button>
            </div>
        </div>

        <form id="rejectSelectedRegistrationsForm" method="POST" action="{{ route('users.registrations.reject-selected') }}" class="hidden">
            @csrf
            <input type="hidden" name="rejection_reason" value="">
            @if (request('user_type'))<input type="hidden" name="user_type" value="{{ request('user_type') }}">@endif
            @if (request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
        </form>
        <form id="rejectAllRegistrationsForm" method="POST" action="{{ route('users.registrations.reject-all') }}" class="hidden">
            @csrf
            <input type="hidden" name="rejection_reason" value="">
            <input type="hidden" name="expected_count" value="{{ $filteredCount }}">
            @if (request('user_type'))<input type="hidden" name="user_type" value="{{ request('user_type') }}">@endif
            @if (request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
        </form>
    </section>

    <div class="flex items-center justify-between gap-3 px-1">
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-on-surface-variant dark:text-inverse-primary">
            <input id="select-visible-registrations" type="checkbox" class="rounded border-outline-variant text-secondary focus:ring-secondary">
            Seleccionar las solicitudes de esta página
        </label>
        <span class="text-right font-mono text-[10px] text-outline">Página {{ $pendingRegistrations->currentPage() }} de {{ max($pendingRegistrations->lastPage(), 1) }}</span>
    </div>

    @forelse ($pendingRegistrations as $registration)
        @php
            $typeLabel = $registration->user_type === \App\Models\User::TYPE_ALUMNO ? 'Alumno' : 'Docente';
            $rejectFormId = 'reject-registration-' . $registration->id;
        @endphp
        <article class="rounded-2xl border border-outline-variant/50 bg-white p-4 shadow-sm dark:bg-primary-container sm:p-6">
            <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-start">
                <div class="flex min-w-0 gap-3">
                    <input type="checkbox" name="registration_ids[]" value="{{ $registration->id }}" form="rejectSelectedRegistrationsForm"
                        class="registration-selection mt-1 h-4 w-4 shrink-0 rounded border-outline-variant text-secondary focus:ring-secondary"
                        aria-label="Seleccionar solicitud de {{ $registration->name }}">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-headline text-lg font-bold text-primary dark:text-surface">{{ $registration->name }}</h2>
                            <span class="rounded-full siga-badge-yellow px-2.5 py-1 font-mono text-[10px] font-bold uppercase">{{ $typeLabel }}</span>
                        </div>
                        <p class="mt-1 break-all font-body text-sm text-on-surface-variant dark:text-inverse-primary">{{ $registration->email }}</p>
                        <dl class="mt-3 grid grid-cols-1 gap-x-8 gap-y-2 text-xs sm:grid-cols-2 xl:grid-cols-3">
                            <div>
                                <dt class="font-mono text-[10px] uppercase text-outline">{{ $registration->user_type === \App\Models\User::TYPE_ALUMNO ? 'Matrícula' : 'Matrícula / clave institucional' }}</dt>
                                <dd class="mt-0.5 font-semibold text-primary dark:text-surface">{{ $registration->institutional_id ?: 'No proporcionada' }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono text-[10px] uppercase text-outline">Carrera / departamento</dt>
                                <dd class="mt-0.5 text-on-surface-variant dark:text-inverse-primary">{{ $registration->career_or_department ?: 'No especificado' }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono text-[10px] uppercase text-outline">Teléfono</dt>
                                <dd class="mt-0.5 text-on-surface-variant dark:text-inverse-primary">{{ $registration->phone ?: 'No especificado' }}</dd>
                            </div>
                            <div>
                                <dt class="font-mono text-[10px] uppercase text-outline">Solicitud recibida</dt>
                                <dd class="mt-0.5 text-on-surface-variant dark:text-inverse-primary">{{ $registration->created_at->format('d/m/Y H:i') }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="flex shrink-0 flex-col gap-2 sm:flex-row sm:flex-wrap lg:justify-end">
                    <button type="button"
                        data-registration-name="{{ $registration->name }}"
                        data-registration-type="{{ $typeLabel }}"
                        data-registration-id="{{ $registration->institutional_id ?: 'No proporcionada' }}"
                        data-registration-email="{{ $registration->email }}"
                        data-registration-career="{{ $registration->career_or_department ?: 'No especificado' }}"
                        data-registration-phone="{{ $registration->phone ?: 'No especificado' }}"
                        data-registration-created="{{ $registration->created_at->format('d/m/Y H:i') }}"
                        onclick="openRegistrationDetails(this)"
                        class="neu-btn-secondary inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 font-mono text-xs font-bold text-outline hover:text-primary">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">description</span>Ver expediente
                    </button>

                    <form method="POST" action="{{ route('users.registrations.resend-link', $registration) }}"
                        data-confirm-title="Reenviar instrucciones"
                        data-confirm-message="Se enviará a {{ $registration->email }} un correo con el estado de la solicitud y el enlace para acceder a SIGA."
                        data-confirm-label="Reenviar correo">
                        @csrf
                        <button type="submit" class="neu-btn-secondary inline-flex w-full items-center justify-center gap-1.5 rounded-xl px-3 py-2 font-mono text-xs font-bold text-secondary hover:text-primary sm:w-auto">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">forward_to_inbox</span>Reenviar enlace
                        </button>
                    </form>

                    <form method="POST" action="{{ route('users.registrations.approve', $registration) }}"
                        data-confirm-title="Aprobar solicitud"
                        data-confirm-message="La cuenta de {{ $registration->name }} quedará habilitada para iniciar sesión."
                        data-confirm-label="Aprobar">
                        @csrf
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide text-white transition hover:bg-emerald-800 sm:w-auto">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">check</span>Aprobar
                        </button>
                    </form>

                    <form id="{{ $rejectFormId }}" method="POST" action="{{ route('users.registrations.reject', $registration) }}" class="hidden">
                        @csrf
                        <input type="hidden" name="rejection_reason" value="">
                    </form>
                    <button type="button" onclick="openRegistrationRejectionDialog('{{ $rejectFormId }}')"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl siga-badge-red px-4 py-2.5 font-mono text-xs font-bold uppercase tracking-wide transition hover:brightness-95 sm:w-auto">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>Rechazar
                    </button>
                </div>
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-outline-variant/50 bg-white px-6 py-14 text-center shadow-sm dark:bg-primary-container">
            <span class="material-symbols-outlined text-5xl text-outline" aria-hidden="true">task_alt</span>
            <h2 class="mt-3 font-headline text-lg font-bold text-primary dark:text-surface">No hay registros pendientes</h2>
            <p class="mt-1 text-sm text-on-surface-variant dark:text-inverse-primary">Las nuevas solicitudes aparecerán aquí para su revisión.</p>
        </div>
    @endforelse

    @if ($pendingRegistrations->hasPages())
        <div>{{ $pendingRegistrations->links() }}</div>
    @endif
</div>

<dialog id="registration-rejection-dialog" aria-labelledby="registration-rejection-title" aria-describedby="registration-rejection-description" class="fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-outline-variant/50 bg-surface p-0 text-on-surface shadow-2xl backdrop:bg-primary/60 dark:border-primary dark:bg-primary-container dark:text-surface">
    <div class="p-5 sm:p-6">
        <div class="mb-4 flex items-start gap-3">
            <span class="material-symbols-outlined mt-0.5 text-2xl text-error" aria-hidden="true">report</span>
            <div>
                <h2 id="registration-rejection-title" class="font-headline text-lg font-bold text-primary dark:text-surface">Rechazar solicitudes</h2>
                <p id="registration-rejection-description" class="mt-2 text-sm text-on-surface-variant dark:text-inverse-primary"></p>
            </div>
        </div>
        <label for="registration-rejection-reason" class="mb-1 block font-mono text-xs font-bold text-primary dark:text-surface">Motivo para el solicitante *</label>
        <textarea id="registration-rejection-reason" rows="4" maxlength="1000" required
            placeholder="Explica brevemente qué dato debe corregirse o por qué no se aprobó."
            class="w-full rounded-xl border border-outline-variant bg-white px-3 py-2 text-sm text-on-surface focus:border-secondary focus:ring-secondary dark:bg-primary"></textarea>
        <p class="mt-1 text-[11px] text-outline">El motivo se guardará en el expediente y se enviará por correo.</p>
        <div class="mt-5 flex justify-end gap-2 border-t border-outline-variant/30 pt-4">
            <button type="button" onclick="document.getElementById('registration-rejection-dialog').close()" class="neu-btn-secondary rounded-xl px-4 py-2 font-mono text-xs font-bold text-outline">Cancelar</button>
            <button type="button" id="confirm-registration-rejection" class="rounded-xl bg-error px-4 py-2 font-mono text-xs font-bold text-white hover:brightness-110">Confirmar rechazo</button>
        </div>
    </div>
</dialog>

<dialog id="registration-details-dialog" class="fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl border border-outline-variant/50 bg-surface p-0 text-on-surface shadow-2xl backdrop:bg-primary/60 dark:border-primary dark:bg-primary-container dark:text-surface" aria-labelledby="registration-details-title">
    <div class="p-5 sm:p-6">
        <div class="mb-5 flex items-start justify-between gap-4 border-b border-outline-variant/30 pb-4">
            <div>
                <h2 id="registration-details-title" class="font-headline text-lg font-bold text-primary dark:text-surface">Expediente de registro</h2>
                <p class="mt-1 text-xs text-on-surface-variant dark:text-inverse-primary">Revisa los datos antes de aprobar o rechazar.</p>
            </div>
            <button type="button" onclick="document.getElementById('registration-details-dialog').close()" aria-label="Cerrar expediente" class="neu-btn-secondary flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-outline hover:text-primary">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div><dt class="font-mono text-[10px] uppercase text-outline">Nombre completo</dt><dd id="detail-registration-name" class="mt-1 font-semibold text-primary dark:text-surface"></dd></div>
            <div><dt class="font-mono text-[10px] uppercase text-outline">Tipo</dt><dd id="detail-registration-type" class="mt-1 text-on-surface-variant dark:text-inverse-primary"></dd></div>
            <div><dt class="font-mono text-[10px] uppercase text-outline">Matrícula / clave institucional</dt><dd id="detail-registration-id" class="mt-1 font-mono text-on-surface-variant dark:text-inverse-primary"></dd></div>
            <div><dt class="font-mono text-[10px] uppercase text-outline">Correo electrónico registrado</dt><dd id="detail-registration-email" class="mt-1 break-all text-on-surface-variant dark:text-inverse-primary"></dd></div>
            <div><dt class="font-mono text-[10px] uppercase text-outline">Carrera / facultad / departamento</dt><dd id="detail-registration-career" class="mt-1 text-on-surface-variant dark:text-inverse-primary"></dd></div>
            <div><dt class="font-mono text-[10px] uppercase text-outline">Teléfono</dt><dd id="detail-registration-phone" class="mt-1 text-on-surface-variant dark:text-inverse-primary"></dd></div>
            <div><dt class="font-mono text-[10px] uppercase text-outline">Fecha de solicitud</dt><dd id="detail-registration-created" class="mt-1 text-on-surface-variant dark:text-inverse-primary"></dd></div>
            <div class="sm:col-span-2">
                <dt class="font-mono text-[10px] uppercase text-outline">Validación de formato</dt>
                <dd id="detail-registration-validation" class="mt-1 rounded-xl bg-surface-container-low p-3 text-xs leading-relaxed text-on-surface-variant dark:bg-primary dark:text-inverse-primary"></dd>
            </div>
        </dl>
        <div class="mt-5 flex justify-end border-t border-outline-variant/30 pt-4">
            <button type="button" onclick="document.getElementById('registration-details-dialog').close()" class="neu-btn-secondary rounded-xl px-4 py-2 font-mono text-xs font-bold text-outline">Cerrar</button>
        </div>
    </div>
</dialog>

<script>
    const rejectionDialog = document.getElementById('registration-rejection-dialog');
    const rejectionReasonInput = document.getElementById('registration-rejection-reason');
    const rejectionDescription = document.getElementById('registration-rejection-description');
    const confirmRejectionButton = document.getElementById('confirm-registration-rejection');
    let activeRejectionFormId = null;
    let rejectionDialogTrigger = null;
    let detailsDialogTrigger = null;

    function openRegistrationRejectionDialog(formId) {
        const form = document.getElementById(formId);
        if (!form) return;

        activeRejectionFormId = formId;
        rejectionDialogTrigger = document.activeElement;
        const selectedCount = document.querySelectorAll('.registration-selection:checked').length;
        const isBulk = formId === 'rejectSelectedRegistrationsForm' || formId === 'rejectAllRegistrationsForm';
        rejectionDescription.textContent = formId === 'rejectSelectedRegistrationsForm'
            ? `Se rechazarán ${selectedCount} solicitudes seleccionadas de esta página.`
            : formId === 'rejectAllRegistrationsForm'
                ? `Se rechazarán las {{ $filteredCount }} solicitudes pendientes{{ $hasFilters ? ' que coinciden con los filtros actuales' : '' }}, incluidas las de otras páginas.`
                : 'La cuenta no podrá iniciar sesión después de rechazar la solicitud.';
        document.getElementById('registration-rejection-title').textContent = isBulk
            ? 'Rechazar solicitudes'
            : 'Rechazar solicitud';
        rejectionReasonInput.value = '';
        rejectionDialog.showModal();
        rejectionReasonInput.focus();
    }

    function openRegistrationDetails(button) {
        detailsDialogTrigger = button;
        const fields = {
            'detail-registration-name': button.dataset.registrationName,
            'detail-registration-type': button.dataset.registrationType,
            'detail-registration-id': button.dataset.registrationId,
            'detail-registration-email': button.dataset.registrationEmail,
            'detail-registration-career': button.dataset.registrationCareer,
            'detail-registration-phone': button.dataset.registrationPhone,
            'detail-registration-created': button.dataset.registrationCreated,
        };
        Object.entries(fields).forEach(([id, value]) => {
            document.getElementById(id).textContent = value || 'No especificado';
        });
        const isStudent = button.dataset.registrationType === 'Alumno';
        document.getElementById('detail-registration-validation').textContent = isStudent
            ? 'El correo se validó con formato de email al enviar el registro, pero no se verificó la titularidad del buzón. La matrícula es obligatoria para alumnos; revisa que coincida con los datos institucionales.'
            : 'El correo se validó con formato de email al enviar el registro, pero no se verificó la titularidad del buzón. La matrícula o clave institucional es opcional para docentes.';

        const dialog = document.getElementById('registration-details-dialog');
        dialog.showModal();
        dialog.querySelector('button[aria-label="Cerrar expediente"]').focus();
    }

    confirmRejectionButton.addEventListener('click', () => {
        const reason = rejectionReasonInput.value.trim();
        if (!reason) {
            rejectionReasonInput.setCustomValidity('Escribe un motivo breve para continuar.');
            rejectionReasonInput.reportValidity();
            return;
        }
        rejectionReasonInput.setCustomValidity('');

        const form = document.getElementById(activeRejectionFormId);
        const hiddenReason = form?.querySelector('input[name="rejection_reason"]');
        if (!form || !hiddenReason) return;

        hiddenReason.value = reason;
        rejectionDialog.close();
        form.requestSubmit();
    });

    rejectionReasonInput.addEventListener('input', () => rejectionReasonInput.setCustomValidity(''));
    rejectionDialog.addEventListener('click', (event) => {
        if (event.target === rejectionDialog) rejectionDialog.close();
    });
    rejectionDialog.addEventListener('close', () => {
        rejectionDialogTrigger?.focus();
        rejectionDialogTrigger = null;
        activeRejectionFormId = null;
    });

    const detailsDialog = document.getElementById('registration-details-dialog');
    detailsDialog.addEventListener('click', (event) => {
        if (event.target === detailsDialog) detailsDialog.close();
    });
    detailsDialog.addEventListener('close', () => {
        detailsDialogTrigger?.focus();
        detailsDialogTrigger = null;
    });

    const registrationCheckboxes = Array.from(document.querySelectorAll('.registration-selection'));
    const selectVisibleCheckbox = document.getElementById('select-visible-registrations');
    const rejectSelectedButton = document.getElementById('reject-selected-registrations-button');
    const selectedCountLabel = document.getElementById('selected-registrations-count');

    function updateRegistrationSelection() {
        const selectedCount = registrationCheckboxes.filter((checkbox) => checkbox.checked).length;
        const allSelected = registrationCheckboxes.length > 0 && selectedCount === registrationCheckboxes.length;
        const noneSelected = selectedCount === 0;
        selectVisibleCheckbox.checked = allSelected;
        selectVisibleCheckbox.indeterminate = !noneSelected && !allSelected;
        rejectSelectedButton.disabled = noneSelected;
        selectedCountLabel.textContent = `${selectedCount} seleccionadas en esta página`;
    }

    registrationCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateRegistrationSelection));
    selectVisibleCheckbox.addEventListener('change', () => {
        registrationCheckboxes.forEach((checkbox) => {
            checkbox.checked = selectVisibleCheckbox.checked;
        });
        updateRegistrationSelection();
    });
    updateRegistrationSelection();
</script>
@endsection
