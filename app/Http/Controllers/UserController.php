<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\RegistrationStatusNotification;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UserController extends Controller
{
    /**
     * Muestra la consola de administración de usuarios, roles y matriz de privilegios.
     * Basado en: docs/stitch_asset_loan_maintenance_system/administraci_n_de_usuarios_roles_y_permisos
     */
    public function index(Request $request): View
    {
        $query = User::withCount([
            'loans',
            'reportedIncidents',
            'sanctions',
            'sanctions as active_warnings_count' => fn ($q) => $q->activeWarnings(),
            'sanctions as active_direct_blocks_count' => fn ($q) => $q->activeDirectBlocks(),
        ]);

        // 1. Filtro por Rol Operativo
        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        // 2. Filtro por Tipo Institucional
        if ($userType = $request->input('user_type')) {
            $query->where('user_type', $userType);
        }

        // 3. Filtro por Estado Operativo
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // 4. Búsqueda por Nombre, Correo, No. Empleado/Matrícula o Carrera/Depto
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('institutional_id', 'like', "%{$search}%")
                  ->orWhere('career_or_department', 'like', "%{$search}%");
            });
        }

        // Contadores de cabecera
        $counts = [
            'total' => User::count(),
            'activos' => User::where('status', 'activo')->count(),
            'tecnicos' => User::where('role', User::ROLE_TECNICO)->count(),
            'sancionados' => User::where('status', 'sancionado')->count(),
        ];

        $users = $query->latest()->paginate(10)->withQueryString();

        // Matriz de permisos de la memoria de diseño institucional
        $permissionsMatrix = [
            'admin' => ['dashboard' => true, 'activos' => true, 'prestamos' => true, 'tickets' => true, 'baja' => true, 'bitacora' => true],
            'supervisor' => ['dashboard' => true, 'activos' => true, 'prestamos' => true, 'tickets' => true, 'baja' => false, 'bitacora' => true],
            'encargado_activos' => ['dashboard' => true, 'activos' => true, 'prestamos' => false, 'tickets' => true, 'baja' => true, 'bitacora' => false],
            'encargado_prestamos' => ['dashboard' => true, 'activos' => false, 'prestamos' => true, 'tickets' => false, 'baja' => false, 'bitacora' => false],
            'tecnico' => ['dashboard' => false, 'activos' => false, 'prestamos' => false, 'tickets' => true, 'baja' => false, 'bitacora' => false],
            'usuario' => ['dashboard' => false, 'activos' => false, 'prestamos' => false, 'tickets' => false, 'baja' => false, 'bitacora' => false],
        ];

        return view('private.users.index', compact('users', 'counts', 'permissionsMatrix'));
    }

    public function registrations(Request $request): View
    {
        $filters = $this->validateRegistrationFilters($request);
        $query = $this->pendingRegistrationsQuery($filters);
        $filteredCount = (clone $query)->count();
        $pendingRegistrations = $query
            ->oldest('created_at')
            ->paginate(15);

        return view('private.users.registrations', compact('pendingRegistrations', 'filteredCount'));
    }

    public function approveAllRegistrations(Request $request): RedirectResponse
    {
        $filters = $this->validateRegistrationFilters($request);
        $validated = $request->validate([
            'expected_count' => ['required', 'integer', 'min:0'],
        ]);
        $registrations = DB::transaction(function () use ($request, $filters, $validated) {
            $registrations = $this->pendingRegistrationsQuery($filters)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($registrations->count() !== (int) $validated['expected_count']) {
                return null;
            }

            foreach ($registrations as $registration) {
                $this->applyRegistrationDecision($request->user(), $registration, User::REGISTRATION_APPROVED);
            }

            return $registrations;
        });

        if ($registrations === null) {
            return back()->with('error', 'La cantidad de solicitudes cambió. Actualiza la lista y confirma nuevamente.');
        }

        if ($registrations->isEmpty()) {
            return back()->with('error', 'No hay solicitudes pendientes que coincidan con los filtros actuales.');
        }

        $failedEmails = $this->notifyRegistrationChanges($registrations, User::REGISTRATION_APPROVED);

        return $this->registrationReviewRedirectResponse(
            $registrations->count(),
            User::REGISTRATION_APPROVED,
            $failedEmails
        );
    }

    public function rejectSelectedRegistrations(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1', 'max:100'],
            'registration_ids.*' => ['required', 'integer', 'distinct'],
            'rejection_reason' => ['required', 'string', 'max:1000'],
            'user_type' => ['nullable', Rule::in([User::TYPE_ALUMNO, User::TYPE_DOCENTE])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $filters = $this->registrationFilters($validated);
        $registrationIds = array_map('intval', $validated['registration_ids']);
        $reason = trim($validated['rejection_reason']);

        $registrations = DB::transaction(function () use ($request, $filters, $registrationIds, $reason) {
            $registrations = $this->pendingRegistrationsQuery($filters)
                ->whereIn('id', $registrationIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($registrations->count() !== count($registrationIds)) {
                return null;
            }

            foreach ($registrations as $registration) {
                $this->applyRegistrationDecision(
                    $request->user(),
                    $registration,
                    User::REGISTRATION_REJECTED,
                    $reason
                );
            }

            return $registrations;
        });

        if ($registrations === null) {
            return back()->with('error', 'Una o más solicitudes seleccionadas ya no están pendientes o no coinciden con los filtros.');
        }

        $failedEmails = $this->notifyRegistrationChanges($registrations, User::REGISTRATION_REJECTED, $reason);

        return $this->registrationReviewRedirectResponse(
            $registrations->count(),
            User::REGISTRATION_REJECTED,
            $failedEmails
        );
    }

    public function rejectAllRegistrations(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
            'expected_count' => ['required', 'integer', 'min:0'],
            'user_type' => ['nullable', Rule::in([User::TYPE_ALUMNO, User::TYPE_DOCENTE])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $filters = $this->registrationFilters($validated);
        $reason = trim($validated['rejection_reason']);

        $registrations = DB::transaction(function () use ($request, $filters, $reason, $validated) {
            $registrations = $this->pendingRegistrationsQuery($filters)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($registrations->count() !== (int) $validated['expected_count']) {
                return null;
            }

            foreach ($registrations as $registration) {
                $this->applyRegistrationDecision(
                    $request->user(),
                    $registration,
                    User::REGISTRATION_REJECTED,
                    $reason
                );
            }

            return $registrations;
        });

        if ($registrations === null) {
            return back()->with('error', 'La cantidad de solicitudes cambió. Actualiza la lista y confirma nuevamente.');
        }

        if ($registrations->isEmpty()) {
            return back()->with('error', 'No hay solicitudes pendientes que coincidan con los filtros actuales.');
        }

        $failedEmails = $this->notifyRegistrationChanges($registrations, User::REGISTRATION_REJECTED, $reason);

        return $this->registrationReviewRedirectResponse(
            $registrations->count(),
            User::REGISTRATION_REJECTED,
            $failedEmails
        );
    }

    public function resendRegistrationLink(Request $request, User $user): RedirectResponse
    {
        if (!$this->isReviewableRegistration($user) || $user->registration_status !== User::REGISTRATION_PENDING) {
            return back()->with('error', 'Solo se pueden reenviar instrucciones a solicitudes pendientes de alumnos o docentes.');
        }

        if (!$this->sendRegistrationStatusNotification($user, User::REGISTRATION_PENDING)) {
            return back()->with('error', 'No se pudo enviar el correo. Verifica la configuración de correo e inténtalo de nuevo.');
        }

        app(\App\Services\ActivityLogService::class)->record(
            $request->user(),
            'usuario.registro_correo_reenviado',
            $user
        );
        AuditService::log(
            'User',
            $user->id,
            'REGISTRO_CORREO_REENVIADO',
            "Se reenviaron instrucciones de registro a {$user->email}",
            ['reviewer_id' => $request->user()->id]
        );

        return back()->with('success', "Se reenviaron las instrucciones a {$user->email}.");
    }

    public function approveRegistration(Request $request, User $user): RedirectResponse
    {
        return $this->reviewRegistration($request, $user, User::REGISTRATION_APPROVED);
    }

    public function rejectRegistration(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        return $this->reviewRegistration(
            $request,
            $user,
            User::REGISTRATION_REJECTED,
            trim($validated['rejection_reason'])
        );
    }

    private function reviewRegistration(
        Request $request,
        User $user,
        string $decision,
        ?string $reason = null
    ): RedirectResponse
    {
        $registration = DB::transaction(function () use ($request, $user, $decision, $reason): ?User {
            $registration = User::query()->lockForUpdate()->findOrFail($user->id);

            if (!$this->isReviewableRegistration($registration)
                || $registration->registration_status !== User::REGISTRATION_PENDING) {
                return null;
            }

            $this->applyRegistrationDecision($request->user(), $registration, $decision, $reason);

            return $registration;
        });

        if ($registration === null) {
            return back()->with('error', 'Esta solicitud ya fue atendida o no corresponde a una cuenta solicitante.');
        }

        $failedEmails = $this->notifyRegistrationChanges(collect([$registration]), $decision, $reason);

        return $this->registrationReviewRedirectResponse(1, $decision, $failedEmails);
    }

    private function validateRegistrationFilters(Request $request): array
    {
        return $this->registrationFilters($request->validate([
            'user_type' => ['nullable', Rule::in([User::TYPE_ALUMNO, User::TYPE_DOCENTE])],
            'search' => ['nullable', 'string', 'max:100'],
        ]));
    }

    private function registrationFilters(array $values): array
    {
        return [
            'user_type' => $values['user_type'] ?? null,
            'search' => trim((string) ($values['search'] ?? '')),
        ];
    }

    private function pendingRegistrationsQuery(array $filters): Builder
    {
        $query = User::query()
            ->where('registration_status', User::REGISTRATION_PENDING)
            ->where('role', User::ROLE_USUARIO)
            ->whereIn('user_type', [User::TYPE_ALUMNO, User::TYPE_DOCENTE]);

        if ($filters['user_type']) {
            $query->where('user_type', $filters['user_type']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('institutional_id', 'like', "%{$search}%")
                    ->orWhere('career_or_department', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function isReviewableRegistration(User $user): bool
    {
        return $user->role === User::ROLE_USUARIO
            && in_array($user->user_type, [User::TYPE_ALUMNO, User::TYPE_DOCENTE], true);
    }

    private function applyRegistrationDecision(
        User $reviewer,
        User $registration,
        string $decision,
        ?string $reason = null
    ): void {
        $registration->update([
            'registration_status' => $decision,
            'status' => $decision === User::REGISTRATION_APPROVED ? 'activo' : 'inactivo',
            'registration_reviewed_by_id' => $reviewer->id,
            'registration_reviewed_at' => now(),
            'registration_rejection_reason' => $decision === User::REGISTRATION_REJECTED ? $reason : null,
        ]);

        $event = $decision === User::REGISTRATION_APPROVED
            ? 'usuario.registro_aprobado'
            : 'usuario.registro_rechazado';
        $action = $decision === User::REGISTRATION_APPROVED
            ? 'REGISTRO_APROBADO'
            : 'REGISTRO_RECHAZADO';
        $metadata = array_filter([
            'decision' => $decision,
            'reviewer_id' => $reviewer->id,
            'rejection_reason' => $decision === User::REGISTRATION_REJECTED ? $reason : null,
        ], fn ($value) => $value !== null);

        app(\App\Services\ActivityLogService::class)->record(
            $reviewer,
            $event,
            $registration,
            $metadata
        );
        AuditService::log(
            'User',
            $registration->id,
            $action,
            "Registro {$decision} para {$registration->name} por {$reviewer->name}",
            $metadata
        );
    }

    private function notifyRegistrationChanges(iterable $registrations, string $decision, ?string $reason = null): int
    {
        $failedEmails = 0;
        foreach ($registrations as $registration) {
            if (!$this->sendRegistrationStatusNotification($registration, $decision, $reason)) {
                $failedEmails++;
            }
        }

        return $failedEmails;
    }

    private function sendRegistrationStatusNotification(
        User $registration,
        string $decision,
        ?string $reason = null
    ): bool {
        try {
            $registration->notify(new RegistrationStatusNotification($decision, $reason));
        } catch (TransportExceptionInterface $exception) {
            Log::error('No se pudo enviar una notificación de registro.', [
                'registration_id' => $registration->id,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }

        return true;
    }

    private function registrationReviewRedirectResponse(int $count, string $decision, int $failedEmails): RedirectResponse
    {
        $statusLabel = $decision === User::REGISTRATION_APPROVED
            ? ($count === 1 ? 'aprobada' : 'aprobadas')
            : ($count === 1 ? 'rechazada' : 'rechazadas');
        $message = "{$count} " . ($count === 1 ? 'solicitud' : 'solicitudes') . " {$statusLabel}.";

        if ($failedEmails > 0) {
            $message .= " No se pudo enviar el correo de notificación a {$failedEmails} " .
                ($failedEmails === 1 ? 'persona' : 'personas') . '. La decisión quedó guardada; revisa el registro de correo.';
        } else {
            $message .= ' Se envió la notificación por correo.';
        }

        return back()->with($failedEmails > 0 ? 'error' : 'success', $message);
    }

    /**
     * Registra un nuevo usuario institucional con rol y privilegios.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'institutional_id' => ['required', 'string', 'max:50', 'unique:users,institutional_id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:supervisor,encargado_activos,encargado_prestamos,tecnico'],
            'user_type' => ['required', 'in:administrativo'],
            'career_or_department' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
            'status' => ['required', 'in:activo,inactivo,sancionado'],
        ], [
            'institutional_id.unique' => 'El número de empleado o matrícula ya se encuentra registrado.',
            'email.unique' => 'El correo electrónico institucional ya está en uso.',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);
        app(\App\Services\ActivityLogService::class)->record($request->user(), 'usuario.personal_creado', $user, ['role' => $user->role]);
        app(\App\Services\ActivityLogService::class)->record($user, 'usuario.cuenta_creada', $user);

        AuditService::log(
            'User',
            $user->id,
            'USUARIO_CREADO',
            "Alta de operador/usuario: {$user->name} ({$user->role}) - ID: {$user->institutional_id}",
            ['nombre' => $user->name, 'rol' => $user->role, 'email' => $user->email],
            'normal'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Usuario registrado con éxito.',
                'user' => $user,
            ]);
        }

        return redirect()->route('users.index')->with('success', "Usuario {$user->name} registrado exitosamente.");
    }

    public function createBorrower(): View
    {
        return view('private.users.borrower-create');
    }

    public function storeBorrower(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'institutional_id' => ['required', 'string', 'max:50', 'unique:users,institutional_id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'user_type' => ['required', 'in:alumno,docente,administrativo'],
            'career_or_department' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
        ], [
            'institutional_id.unique' => 'La matrícula o número de empleado ya se encuentra registrado.',
            'email.unique' => 'El correo institucional ya está registrado.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['role'] = User::ROLE_USUARIO;
        $validated['status'] = 'activo';

        $user = User::create($validated);
        app(\App\Services\ActivityLogService::class)->record($request->user(), 'usuario.solicitante_registrado', $user, ['user_type' => $user->user_type]);
        app(\App\Services\ActivityLogService::class)->record($user, 'usuario.cuenta_creada', $user);

        AuditService::log(
            'User',
            $user->id,
            'SOLICITANTE_CREADO',
            "Alta de solicitante para préstamo: {$user->name} - ID: {$user->institutional_id}",
            ['nombre' => $user->name, 'user_type' => $user->user_type, 'email' => $user->email],
            'normal'
        );

        return redirect()->route('loans.index', ['new_user_id' => $user->id])
            ->with('success', "El solicitante {$user->name} fue registrado y ya está disponible para el préstamo.");
    }

    /**
     * Muestra la ficha de usuario y su historial de préstamos, sanciones y tickets.
     */
    public function show(User $user): View|JsonResponse
    {
        $user->load([
            'loans.items.equipment',
            'sanctions',
            'reportedIncidents.equipment',
        ]);

        if (request()->wantsJson()) {
            return response()->json($user);
        }

        return view('private.users.show', compact('user'));
    }

    /**
     * Actualiza el perfil, rol, departamento o datos de un usuario.
     */
    public function update(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'institutional_id' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'in:admin,supervisor,encargado_activos,encargado_prestamos,tecnico,usuario'],
            'user_type' => ['required', 'in:alumno,docente,administrativo'],
            'career_or_department' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
            'status' => ['required', 'in:activo,inactivo,sancionado'],
        ]);

        if ((int) $user->id === (int) $request->user()?->id && $validated['status'] !== 'activo') {
            $message = 'No puedes bloquear, sancionar o desactivar tu propia cuenta.';

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->withInput()->with('error', $message);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $old = $user->only(['name', 'role', 'status', 'career_or_department']);
        $user->update($validated);

        AuditService::log(
            'User',
            $user->id,
            'USUARIO_ACTUALIZADO',
            "Modificación de cuenta institucional para: {$user->name}",
            ['antes' => $old, 'despues' => $user->only(['name', 'role', 'status', 'career_or_department'])],
            'normal'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Usuario actualizado correctamente.',
                'user' => $user,
            ]);
        }

        return redirect()->route('users.index')->with('success', "Datos de {$user->name} actualizados.");
    }

    /**
     * Alterna rápidamente el estado operativo del usuario (Activo / Inactivo).
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse|JsonResponse
    {
        if ((int) $user->id === (int) $request->user()?->id) {
            $message = 'No puedes bloquear o desactivar tu propia cuenta.';

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }

        $wasSanctioned = $user->status === 'sancionado';
        $newStatus = ($user->status === 'activo') ? 'inactivo' : 'activo';

        DB::transaction(function () use ($user, $wasSanctioned, $newStatus): void {
            if ($wasSanctioned && $newStatus === 'activo') {
                $user->sanctions()
                    ->where('status', 'activa')
                    ->update([
                        'status' => 'cumplida',
                        'resolution_notes' => 'Cuenta reactivada por el administrador. Contador de advertencias reiniciado a 0/' . \App\Models\Sanction::MAX_WARNINGS . '.',
                    ]);
            }

            $user->update(['status' => $newStatus]);
        });

        AuditService::log(
            'User',
            $user->id,
            $wasSanctioned && $newStatus === 'activo' ? 'USUARIO_DESBLOQUEADO' : 'USUARIO_STATUS_CAMBIO',
            "Cambio de estatus para {$user->name}: {$newStatus}",
            ['nuevo_estatus' => $newStatus, 'desde_sancionado' => $wasSanctioned],
            ($newStatus === 'inactivo') ? 'advertencia' : 'normal'
        );

        return back()->with('success', "El estatus de {$user->name} fue cambiado a: " . strtoupper($newStatus));
    }

    /**
     * Restablece la contraseña institucional del usuario y emite clave temporal.
     */
    public function resetCredentials(Request $request, User $user): RedirectResponse
    {
        $tempPass = 'Siga' . rand(1000, 9999) . '!';
        $user->update(['password' => Hash::make($tempPass)]);

        AuditService::log(
            'User',
            $user->id,
            'PASSWORD_RESET_ADMIN',
            "Contraseña temporal generada para {$user->email} por administrador",
            null,
            'advertencia'
        );

        return back()->with('success', "Credencial provisional emitida para {$user->name}. Clave temporal: {$tempPass}");
    }
}

