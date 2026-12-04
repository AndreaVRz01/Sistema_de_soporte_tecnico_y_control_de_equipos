<?php

namespace App\Http\Controllers;

use App\Models\Sanction;
use App\Models\User;
use App\Notifications\SanctionApplied;
use App\Notifications\SanctionRemoved;
use App\Rules\ValidOperativeDate;
use App\Services\ActivityLogService;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SanctionController extends Controller
{
    /**
     * Muestra el panel de gestión de advertencias acumulables, sanciones y bloqueos.
     */
    public function index(Request $request): View
    {
        $userCountsCallback = [
            'sanctions as active_warnings_count' => fn ($q) => $q->activeWarnings(),
            'sanctions as active_direct_blocks_count' => fn ($q) => $q->activeDirectBlocks(),
        ];

        $eligibleSanctions = Sanction::query()
            ->whereHas('user', fn ($userQuery) => $userQuery->eligibleForSanctions());

        $query = (clone $eligibleSanctions)->with([
            'user' => fn ($uq) => $uq->withCount($userCountsCallback),
            'appliedBy',
            'loan',
            'incident',
        ]);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($type = $request->input('sanction_type')) {
            if ($type === 'advertencias') {
                $query->whereNotIn('sanction_type', Sanction::DIRECT_BLOCK_TYPES);
            } elseif ($type === 'bloqueos') {
                $query->whereIn('sanction_type', Sanction::DIRECT_BLOCK_TYPES);
            } else {
                $query->where('sanction_type', $type);
            }
        }

        if ($search = $request->input('search')) {
            $query->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%")
                   ->orWhere('institutional_id', 'like', "%{$search}%");
            });
        }

        $counts = [
            'total' => (clone $eligibleSanctions)->count(),
            'activas' => (clone $eligibleSanctions)->where('status', 'activa')->count(),
            'advertencias_activas' => (clone $eligibleSanctions)->activeWarnings()->count(),
            'usuarios_bloqueados' => User::eligibleForSanctions()->where('status', 'sancionado')->count(),
            'cumplidas' => (clone $eligibleSanctions)->where('status', 'cumplida')->count(),
        ];

        $sanctions = $query->latest('start_date')->latest('id')->paginate(10)->withQueryString();

        $users = User::eligibleForSanctions()
            ->where('status', '!=', 'inactivo')
            ->where('id', '!=', Auth::id())
            ->withCount($userCountsCallback)
            ->orderBy('name')
            ->get();

        $blockedUsers = User::eligibleForSanctions()
            ->where('status', 'sancionado')
            ->withCount($userCountsCallback)
            ->orderBy('name')
            ->get();

        return view('private.sanctions.index', compact('sanctions', 'counts', 'users', 'blockedUsers'));
    }

    /**
     * Aplica una advertencia acumulable (1/4 a 4/4) o un bloqueo directo inmediato a un usuario.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if ((int) $request->input('user_id') === (int) $request->user()?->id) {
            $message = 'No puedes bloquear o sancionar tu propia cuenta.';

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->withInput()->with('error', $message);
        }

        $validated = $request->validate([
            'user_id' => [
                'bail',
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail): void {
                    if (!User::eligibleForSanctions()->whereKey($value)->exists()) {
                        $fail('Solo los alumnos y docentes pueden recibir sanciones.');
                    }
                },
            ],
            'sanction_type' => [
                'required',
                'in:advertencia,bloqueo_directo,suspension_temporal,cobro_reparacion,amonestacion_escrita,bloqueo_definitivo',
            ],
            'reason' => ['required', 'string', 'max:500'],
            'start_date' => ['required', 'date', new ValidOperativeDate()],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', new ValidOperativeDate()],
            'amount_to_pay' => ['nullable', 'numeric', 'min:0'],
            'loan_id' => ['nullable', 'exists:loans,id'],
            'incident_id' => ['nullable', 'exists:incidents,id'],
        ], [
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ]);

        DB::beginTransaction();
        try {
            $user = User::query()->lockForUpdate()->findOrFail($validated['user_id']);
            if (!$user->canReceiveSanctions()) {
                DB::rollBack();

                $message = 'Solo los alumnos y docentes pueden recibir sanciones.';
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'errors' => ['user_id' => [$message]],
                    ], 422);
                }

                return back()->withInput()->withErrors(['user_id' => $message]);
            }

            $validated['applied_by_id'] = Auth::id();
            $validated['status'] = 'activa';
            $validated['is_paid'] = false;

            $sanction = Sanction::create($validated);

            // Sincronizar estatus: bloquea solo si es bloqueo directo/definitivo o al acumular 4 advertencias activas
            $user->syncSanctionStatus();
            $user->refresh();

            $activeWarningsCount = $user->activeWarningsCount(fresh: true);
            $isBlocked = $user->status === 'sancionado';
            $autoBlockedByWarnings = $sanction->isWarning()
                && $activeWarningsCount >= Sanction::MAX_WARNINGS;

            DB::commit();

            $maxWarnings = Sanction::MAX_WARNINGS;

            if ($sanction->isDirectBlock()) {
                $auditDescription = "Bloqueo directo aplicado a {$user->name} ({$sanction->typeLabel()}). Motivo: {$sanction->reason}";
                $feedbackMessage = "Bloqueo directo aplicado a {$user->name}. Su cuenta quedó bloqueada para solicitudes de préstamo.";
            } elseif ($autoBlockedByWarnings) {
                $auditDescription = "Advertencia {$activeWarningsCount}/{$maxWarnings} aplicada a {$user->name} (bloqueo automático por límite). Motivo: {$sanction->reason}";
                $feedbackMessage = "Advertencia {$activeWarningsCount}/{$maxWarnings} aplicada a {$user->name}. Al acumular {$maxWarnings} advertencias activas, su cuenta fue bloqueada automáticamente.";
            } else {
                $auditDescription = "Advertencia {$activeWarningsCount}/{$maxWarnings} aplicada a {$user->name}. Motivo: {$sanction->reason}";
                $feedbackMessage = "Advertencia {$activeWarningsCount}/{$maxWarnings} registrada para {$user->name}. Su cuenta sigue activa hasta acumular {$maxWarnings} advertencias.";
            }

            AuditService::log(
                'Sanction',
                $sanction->id,
                $sanction->isDirectBlock() || $autoBlockedByWarnings ? 'CUENTA_BLOQUEADA_SANCION' : 'ADVERTENCIA_APLICADA',
                $auditDescription,
                $validated + [
                    'active_warnings_count' => $activeWarningsCount,
                    'account_blocked' => $isBlocked,
                ],
                $isBlocked ? 'critico' : 'advertencia'
            );

            app(ActivityLogService::class)->record($user, 'sancion.aplicada', $sanction, [
                'operator_id' => Auth::id(),
                'sanction_type' => $sanction->sanction_type,
                'reason' => $sanction->reason,
                'start_date' => $sanction->start_date?->format('Y-m-d'),
                'end_date' => $sanction->end_date?->format('Y-m-d'),
                'active_warnings_count' => $activeWarningsCount,
                'account_blocked' => $isBlocked,
            ]);

            if (Schema::hasTable('notifications')) {
                $user->notify(new SanctionApplied(
                    $sanction,
                    Auth::user()?->name,
                    $activeWarningsCount,
                    $isBlocked
                ));
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $feedbackMessage,
                    'sanction' => $sanction,
                    'active_warnings_count' => $activeWarningsCount,
                    'account_blocked' => $isBlocked,
                ]);
            }

            return redirect()->route('sanctions.index')->with('success', $feedbackMessage);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->withInput()->with('error', 'Error al aplicar sanción: ' . $e->getMessage());
        }
    }

    /**
     * Dictamina el cumplimiento, pago o levantamiento de una sanción/advertencia individual.
     * - Administrador y Supervisor: pueden quitar cualquier sanción (incluyendo faltas graves y cuentas bloqueadas).
     * - Otros roles con acceso (ej. Encargado de préstamos): solo advertencias no graves de cuentas NO bloqueadas.
     */
    public function resolve(Request $request, Sanction $sanction): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->canManageSanctions(), 403, 'No tienes permiso para gestionar sanciones.');

        $targetUser = User::query()->findOrFail($sanction->user_id);

        if (!$actor->canUnlockSanctions()) {
            if ($sanction->isDirectBlock()) {
                abort(403, 'Solo el Administrador o Supervisor puede quitar sanciones por falta grave o bloqueo directo.');
            }

            if ($targetUser->isBlockedBySanctions(fresh: true)) {
                abort(403, 'Solo el Administrador o Supervisor puede levantar sanciones de una cuenta bloqueada o desbloquear usuarios.');
            }
        }

        $validated = $request->validate([
            'status' => ['required', 'in:cumplida,cancelada'],
            'resolution_notes' => ['required', 'string', 'max:500'],
            'is_paid' => ['nullable', 'boolean'],
        ]);

        DB::beginTransaction();
        try {
            $user = User::query()->lockForUpdate()->findOrFail($sanction->user_id);
            $wasBlocked = $user->status === 'sancionado';

            if (!$actor->canUnlockSanctions() && ($sanction->isDirectBlock() || $user->isBlockedBySanctions(fresh: true))) {
                DB::rollBack();
                abort(403, 'Solo el Administrador o Supervisor puede desbloquear cuentas o quitar sanciones graves.');
            }

            $sanction->update([
                'status' => $validated['status'],
                'resolution_notes' => $validated['resolution_notes'],
                'is_paid' => $request->boolean('is_paid'),
            ]);

            // Solo Administrador o Supervisor pueden provocar el desbloqueo de una cuenta al levantar una sanción
            if ($actor->canUnlockSanctions()) {
                $user->syncSanctionStatus();
            }

            $user->refresh();
            $remainingWarningsCount = $user->activeWarningsCount(fresh: true);
            $accountUnlocked = $wasBlocked && $user->status === 'activo';

            DB::commit();

            AuditService::log(
                'Sanction',
                $sanction->id,
                'SANCION_LEVANTADA',
                "Sanción levantada para {$user->name}. Estatus: {$validated['status']}",
                $validated,
                'normal'
            );

            app(ActivityLogService::class)->record($user, 'sancion.levantada', $sanction, [
                'operator_id' => Auth::id(),
                'status' => $validated['status'],
                'resolution_notes' => $validated['resolution_notes'],
            ]);

            if (Schema::hasTable('notifications')) {
                $user->notify(new SanctionRemoved(
                    $sanction,
                    Auth::user()?->name,
                    $validated['resolution_notes'],
                    $remainingWarningsCount,
                    $accountUnlocked
                ));
            }

            return redirect()->route('sanctions.index')->with('success', 'Sanción actualizada con éxito.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->with('error', 'Error al resolver la sanción: ' . $e->getMessage());
        }
    }

    /**
     * Desbloquea manualmente a un usuario bloqueado (por 4/4 advertencias o bloqueo directo),
     * marcando sus sanciones activas como cumplidas/resueltas sin borrar el historial en BD.
     * Exclusivo para Administrador y Supervisor.
     */
    public function unlockUser(Request $request, User $user): RedirectResponse|JsonResponse
    {
        abort_unless(
            $request->user() instanceof User && $request->user()->canUnlockSanctions(),
            403,
            'Solo el Administrador o Supervisor puede desbloquear cuentas.'
        );

        $validated = $request->validate([
            'resolution_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $notes = trim((string) ($validated['resolution_notes'] ?? ''));
        if ($notes === '') {
            $operatorName = Auth::user()?->name ?? 'personal autorizado';
            $notes = "Cuenta desbloqueada manualmente por {$operatorName}. Contador de advertencias reiniciado a 0/" . Sanction::MAX_WARNINGS . '.';
        }

        DB::beginTransaction();
        try {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            $resolvedCount = Sanction::query()
                ->where('user_id', $lockedUser->id)
                ->where('status', 'activa')
                ->update([
                    'status' => 'cumplida',
                    'resolution_notes' => $notes,
                ]);

            if ($lockedUser->status !== 'inactivo') {
                $lockedUser->update(['status' => 'activo']);
            }

            DB::commit();

            AuditService::log(
                'User',
                $lockedUser->id,
                'USUARIO_DESBLOQUEADO',
                "Cuenta desbloqueada manualmente para {$lockedUser->name}. Se marcaron {$resolvedCount} sanción(es)/advertencia(s) como resueltas (contador reiniciado a 0/" . Sanction::MAX_WARNINGS . ').',
                [
                    'resolved_sanctions_count' => $resolvedCount,
                    'resolution_notes' => $notes,
                ],
                'normal'
            );

            app(ActivityLogService::class)->record($lockedUser, 'sancion.usuario_desbloqueado', $lockedUser, [
                'operator_id' => Auth::id(),
                'resolved_sanctions_count' => $resolvedCount,
                'resolution_notes' => $notes,
            ]);

            if (Schema::hasTable('notifications')) {
                $lockedUser->notify(new SanctionRemoved(
                    null,
                    Auth::user()?->name,
                    $notes,
                    0,
                    true,
                    $resolvedCount
                ));
            }

            $message = "La cuenta de {$lockedUser->name} fue desbloqueada. Sus advertencias activas se reiniciaron a 0/" . Sanction::MAX_WARNINGS . ' conservando el historial.';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'resolved_sanctions_count' => $resolvedCount,
                ]);
            }

            return back()->with('success', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->with('error', 'Error al desbloquear la cuenta: ' . $e->getMessage());
        }
    }
}
