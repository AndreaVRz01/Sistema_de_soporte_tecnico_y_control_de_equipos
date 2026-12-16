<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\EquipmentKit;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Notifications\DamageReportSubmitted;
use App\Notifications\LoanRejected;
use App\Rules\ValidLoanSchedule;
use App\Services\ActivityLogService;
use App\Services\AuditService;
use App\Services\KitInventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoanController extends Controller
{
    /**
     * Muestra la consola de control detallado de préstamos y devoluciones.
     * Basado en: docs/stitch_asset_loan_maintenance_system/control_detallado_de_pr_stamos_y_devoluciones
     */
    public function index(Request $request, KitInventoryService $kitInventory): View
    {
        $query = Loan::with(['user', 'kit', 'items.equipment', 'authorizedBy', 'dispatchedBy', 'receivedBy']);

        // 1. Filtro por estatus de ciclo de vida
        if ($status = $request->input('status')) {
            if ($status === 'vencido') {
                $query->where('status', 'entregado')
                      ->where('expected_return_date', '<', now());
            } else {
                $query->where('status', $status);
            }
        }

        // 2. Búsqueda por folio o usuario custodio
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('folio', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('institutional_id', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // 3. Filtro por usuario específico
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        // Conteo rápido de estatus
        $counts = [
            'total' => Loan::count(),
            'solicitados' => Loan::where('status', 'solicitado')->count(),
            'activos' => Loan::where('status', 'entregado')->count(),
            'vencidos' => Loan::where('status', 'entregado')->where('expected_return_date', '<', now())->count(),
            'devueltos' => Loan::whereIn('status', ['devuelto', 'devuelto_con_observacion'])->count(),
        ];

        $loans = $query->latest('request_date')->paginate(10)->withQueryString();
        
        // Usuarios que pueden recibir préstamos (sin sanciones activas)
        $eligibleUsers = User::where('role', User::ROLE_USUARIO)
            ->where('status', 'activo')
            ->orderBy('name')
            ->get();

        $selectedBorrowerId = $eligibleUsers->firstWhere('id', $request->input('new_user_id'))?->id;

        // Equipos disponibles para préstamo
        $availableEquipments = Equipment::available()
            ->with('category')
            ->orderBy('name')
            ->get();

        $availableKits = EquipmentKit::where('is_active', true)
            ->with('items')
            ->orderBy('name')
            ->get();
        $kitEvaluations = $kitInventory->evaluateMany($availableKits);

        return view('private.loans.index', compact(
            'loans',
            'counts',
            'eligibleUsers',
            'availableEquipments',
            'availableKits',
            'kitEvaluations',
            'selectedBorrowerId'
        ));
    }

    /**
     * Registra un nuevo contrato o solicitud de préstamo de activos.
     */
    public function store(Request $request, KitInventoryService $kitInventory): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', User::ROLE_USUARIO)->where('status', 'activo'),
            ],
            'equipment_kit_id' => ['nullable', 'integer', 'exists:equipment_kits,id'],
            'equipment_ids' => ['required_without:equipment_kit_id', 'nullable', 'array', 'min:1'],
            'equipment_ids.*' => ['exists:equipment,id'],
            'purpose' => ['required', 'string', 'max:500'],
            'location_of_use' => ['nullable', 'string', 'max:120'],
            'expected_return_date' => ['required', 'date', new ValidLoanSchedule()],
            'accessories_included' => ['nullable', 'string', 'max:255'],
            'condition_on_loan' => ['nullable', 'in:excelente,bueno,regular'],
            'notes_on_loan' => ['nullable', 'string'],
            'immediate_dispatch' => ['nullable', 'boolean'],
        ], [
            'equipment_ids.required_without' => 'Debe seleccionar al menos un activo o un kit para el préstamo.',
            'expected_return_date.required' => 'Debe seleccionar una fecha y hora límite de devolución.',
            'expected_return_date.date' => 'La fecha y hora límite de devolución no es válida.',
        ]);

        $borrower = User::findOrFail($validated['user_id']);

        // Verificación de bloqueo por sanciones (4/4 advertencias o bloqueo directo)
        if (!$borrower->canBorrow()) {
            return back()->withInput()->with('error', "El usuario {$borrower->name} tiene la cuenta bloqueada por sanciones (4/4 advertencias o bloqueo directo). No es posible generar el préstamo.");
        }

        // Generación de Folio Institucional: PR-YYYY-####
        $year = date('Y');
        $nextNumber = Loan::whereYear('created_at', $year)->count() + 1;
        $folio = "PR-{$year}-" . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        DB::beginTransaction();
        try {
            $isImmediate = $request->boolean('immediate_dispatch');
            $operatorId = Auth::id();
            $targetStatus = $isImmediate ? 'prestado' : 'reservado';
            $kitId = $validated['equipment_kit_id'] ?? null;
            $kit = $kitId ? EquipmentKit::with('items')->findOrFail($kitId) : null;

            $loan = Loan::create([
                'folio' => $folio,
                'user_id' => $borrower->id,
                'equipment_kit_id' => $kit?->id,
                'authorized_by_id' => $isImmediate ? $operatorId : null,
                'dispatched_by_id' => $isImmediate ? $operatorId : null,
                'purpose' => $validated['purpose'],
                'location_of_use' => $validated['location_of_use'] ?? 'Campus Central / Aulas',
                'request_date' => now(),
                'loan_date' => $isImmediate ? now() : null,
                'expected_return_date' => $validated['expected_return_date'],
                'status' => $isImmediate ? 'entregado' : 'solicitado',
                'observations' => $validated['notes_on_loan'] ?? ($kit ? "Préstamo de kit: {$kit->name}" : null),
            ]);

            $allocatedItems = [];
            if ($kit) {
                $allocatedItems = $kitInventory->reserveKitUnits($kit, $targetStatus);
            } else {
                foreach ($validated['equipment_ids'] ?? [] as $eqId) {
                    $eq = Equipment::lockForUpdate()->findOrFail($eqId);

                    if (!$eq->isAvailable()) {
                        throw new \Exception("El equipo {$eq->inventory_code} ({$eq->name}) no se encuentra disponible actualmente.");
                    }

                    $eq->reserveUnits(1, $targetStatus);
                    $allocatedItems[] = ['equipment' => $eq->fresh(), 'quantity' => 1];
                }
            }

            foreach ($allocatedItems as $allocation) {
                /** @var Equipment $eq */
                $eq = $allocation['equipment'];
                $qty = (int) $allocation['quantity'];

                LoanItem::create([
                    'loan_id' => $loan->id,
                    'equipment_id' => $eq->id,
                    'quantity' => $qty,
                    'condition_on_loan' => $validated['condition_on_loan'] ?? $eq->physical_condition,
                    'accessories_included' => $validated['accessories_included'] ?? ($kit ? "Kit: {$kit->name}" : 'Cargador original y accesorios básicos'),
                    'notes_on_loan' => $validated['notes_on_loan'] ?? null,
                ]);
            }

            DB::commit();

            AuditService::log(
                'Loan',
                $loan->id,
                $isImmediate ? 'PRESTAMO_ENTREGADO' : 'PRESTAMO_SOLICITADO',
                "Acta {$loan->folio} registrada para {$borrower->name}. Total activos: " . count($allocatedItems),
                ['folio' => $loan->folio, 'custodio' => $borrower->name, 'inmediato' => $isImmediate, 'kit_id' => $kit?->id],
                'normal'
            );
            app(\App\Services\ActivityLogService::class)->record($borrower, 'prestamo.registrado', $loan, [
                'folio' => $loan->folio,
                'operator_id' => $operatorId,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Préstamo {$loan->folio} generado con éxito.",
                    'loan' => $loan->load('items.equipment'),
                ]);
            }

            return redirect()->route('loans.index')->with('success', "Acta de préstamo {$loan->folio} registrada correctamente.");
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->withInput()->with('error', 'Error al procesar el préstamo: ' . $e->getMessage());
        }
    }

    /**
     * Muestra el detalle del acta de préstamo (Acta Digital Folio).
     */
    public function show(Loan $loan): View|JsonResponse
    {
        $loan->load([
            'user',
            'kit.items',
            'items.equipment.category',
            'authorizedBy',
            'dispatchedBy',
            'receivedBy',
            'sanctions'
        ]);

        if (request()->wantsJson()) {
            return response()->json($loan);
        }

        return view('private.loans.show', compact('loan'));
    }

    /**
     * Autoriza formalmente una solicitud de préstamo pendiente.
     */
    public function approve(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'solicitado') {
            return back()->with('error', 'Solo pueden autorizarse préstamos en estado solicitado.');
        }

        $loan->update([
            'status' => 'aprobado',
            'authorized_by_id' => Auth::id(),
        ]);

        AuditService::log('Loan', $loan->id, 'PRESTAMO_AUTORIZADO', "Préstamo {$loan->folio} autorizado por " . Auth::user()->name, null, 'normal');
        app(\App\Services\ActivityLogService::class)->record($loan->user, 'prestamo.aprobado', $loan, [
            'operator_id' => Auth::id(),
        ]);

        return back()->with('success', "Préstamo {$loan->folio} autorizado. Listo para entrega en ventanilla.");
    }

    /**
     * Rechaza una solicitud de préstamo pendiente con motivo justificado.
     */
    public function reject(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'solicitado') {
            return back()->with('error', 'Solo pueden negarse o rechazarse préstamos en estado solicitado.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Debe especificar el motivo por el cual se niega el préstamo.',
        ]);

        DB::transaction(function () use ($loan, $validated): void {
            $loan->load('items');
            $loan->update([
                'status' => 'rechazado',
                'authorized_by_id' => Auth::id(),
                'rejection_reason' => $validated['rejection_reason'],
            ]);

            foreach ($loan->items as $item) {
                $asset = Equipment::query()->lockForUpdate()->find($item->equipment_id);
                if ($asset) {
                    $asset->releaseUnits(max(1, (int) ($item->quantity ?? 1)));
                }
            }
        });

        AuditService::log(
            'Loan',
            $loan->id,
            'PRESTAMO_RECHAZADO',
            "Préstamo {$loan->folio} rechazado: {$validated['rejection_reason']}",
            ['folio' => $loan->folio, 'rejection_reason' => $validated['rejection_reason']],
            'advertencia'
        );

        if ($loan->user) {
            app(\App\Services\ActivityLogService::class)->record($loan->user, 'prestamo.rechazado', $loan, [
                'operator_id' => Auth::id(),
                'rejection_reason' => $validated['rejection_reason'],
            ]);

            if (Schema::hasTable('notifications')) {
                $loan->user->notify(new LoanRejected($loan, Auth::user()?->name));
            }
        }

        return back()->with('success', "Solicitud {$loan->folio} negada. Se notificó al solicitante.");
    }

    /**
     * Realiza la entrega física de los equipos en ventanilla.
     */
    public function dispatch(Request $request, Loan $loan): RedirectResponse
    {
        try {
            $dispatchedLoan = DB::transaction(function () use ($loan): ?Loan {
                $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

                if ($lockedLoan->status !== 'aprobado') {
                    return null;
                }

                $lockedLoan->load('items');
                $lockedLoan->update([
                    'status' => 'entregado',
                    'dispatched_by_id' => Auth::id(),
                    'loan_date' => now(),
                ]);

                foreach ($lockedLoan->items as $item) {
                    $asset = Equipment::query()->lockForUpdate()->findOrFail($item->equipment_id);
                    $asset->dispatchReservedUnits(max(1, (int) ($item->quantity ?? 1)));
                }

                return $lockedLoan;
            });

            if (!$dispatchedLoan) {
                return back()->with('error', 'Solo se pueden entregar préstamos aprobados.');
            }

            AuditService::log('Loan', $dispatchedLoan->id, 'PRESTAMO_DESPACHADO', "Equipos entregados físicamente para el folio {$dispatchedLoan->folio}", null, 'normal');
            app(\App\Services\ActivityLogService::class)->record($dispatchedLoan->user, 'prestamo.entregado', $dispatchedLoan, [
                'operator_id' => Auth::id(),
            ]);

            return back()->with('success', "Activos entregados al custodio. Préstamo {$dispatchedLoan->folio} activo.");
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Error al despachar el equipo: ' . $e->getMessage());
        }
    }

    /**
     * Registra la recepción física y devolución de los equipos prestados.
     * Evalúa condición de retorno y, ante daños o fallas, genera únicamente un reporte de daño
     * dirigido a Supervisor y Administrador para que levanten el ticket y asignen técnico.
     */
    public function receiveReturn(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'entregado') {
            return back()->with('error', 'Solo es posible registrar devolución sobre préstamos actualmente activos y entregados.');
        }

        abort_if(
            $request->hasAny(['assigned_technician_id', 'technician_id']),
            403,
            'La asignación de técnicos se realiza únicamente desde la revisión superior de reportes de daño.'
        );

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.loan_item_id' => [
                'required',
                'distinct',
                Rule::exists('loan_items', 'id')->where('loan_id', $loan->id),
            ],
            'items.*.condition_on_return' => ['required', 'in:excelente,bueno,regular,dañado,incompleto'],
            'items.*.notes_on_return' => ['nullable', 'string', 'max:2000'],
            'items.*.damage_description' => ['nullable', 'string', 'max:5000'],
        ]);

        foreach ($validated['items'] as $index => $itemData) {
            if (
                in_array($itemData['condition_on_return'], ['dañado', 'incompleto'], true)
                && blank($itemData['damage_description'] ?? null)
                && blank($itemData['notes_on_return'] ?? null)
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.damage_description" => 'Describe el daño o la pieza faltante.',
                ]);
            }
        }

        $expectedItemIds = $loan->items()->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $submittedItemIds = collect($validated['items'])
            ->pluck('loan_item_id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
        if ($expectedItemIds !== $submittedItemIds) {
            return back()->withInput()->withErrors([
                'items' => 'Debe registrar la condición de todos los equipos incluidos en este préstamo.',
            ]);
        }

        DB::beginTransaction();
        try {
            $hasDamageReports = false;
            $createdDamageReports = [];
            $operatorId = Auth::id();

            foreach ($validated['items'] as $itemData) {
                $loanItem = LoanItem::with('equipment')
                    ->where('loan_id', $loan->id)
                    ->lockForUpdate()
                    ->findOrFail($itemData['loan_item_id']);
                
                $condition = $itemData['condition_on_return'];
                $notes = trim((string) ($itemData['notes_on_return'] ?? ''));
                if ($notes === '') {
                    $notes = in_array($condition, ['dañado', 'incompleto'], true)
                        ? "Equipo devuelto con condición [{$condition}] en ventanilla."
                        : 'Devolución rutinaria sin observaciones';
                }

                $loanItem->update([
                    'condition_on_return' => $condition,
                    'notes_on_return' => $notes,
                    'damage_description' => $itemData['damage_description'] ?? null,
                    'returned_at' => now(),
                ]);

                // Si viene dañado o incompleto, levantar únicamente un reporte de daño para Supervisor/Admin
                // (sin crear ticket técnico ni asignar técnico desde devoluciones).
                if (in_array($condition, ['dañado', 'incompleto'], true)) {
                    $hasDamageReports = true;

                    // Retener unidades dañadas fuera del stock disponible
                    $loanItem->equipment->markDamagedUnits('en_mantenimiento');
                    $loanItem->equipment->update([
                        'status' => 'en_mantenimiento',
                        'available_stock' => 0,
                        'physical_condition' => ($condition === 'dañado') ? 'malo' : 'regular',
                    ]);

                    $damageReport = DamageReport::create([
                        'report_code' => DamageReport::generateCode(),
                        'loan_id' => $loan->id,
                        'loan_item_id' => $loanItem->id,
                        'equipment_id' => $loanItem->equipment_id,
                        'reported_by_id' => $operatorId,
                        'condition' => $condition,
                        'description' => $itemData['damage_description'] ?? null,
                        'notes' => $notes,
                        'status' => DamageReport::STATUS_PENDING,
                    ]);

                    $createdDamageReports[] = $damageReport;

                    AuditService::log(
                        'DamageReport',
                        $damageReport->id,
                        'REPORTE_DANO_DEVOLUCION',
                        "Reporte de daño {$damageReport->report_code} generado en devolución de {$loan->folio} para {$loanItem->equipment->inventory_code}",
                        [
                            'report_code' => $damageReport->report_code,
                            'loan_folio' => $loan->folio,
                            'condition' => $condition,
                        ],
                        'advertencia'
                    );
                } else {
                    // Equipo devuelto íntegro: reintegrar unidades al stock disponible
                    $loanItem->equipment->releaseUnits(max(1, (int) ($loanItem->quantity ?? 1)));
                    $loanItem->equipment->update([
                        'physical_condition' => $condition,
                    ]);
                }
            }

            // Marcar estado global del préstamo
            $finalStatus = $hasDamageReports ? 'devuelto_con_observacion' : 'devuelto';
            $loan->update([
                'status' => $finalStatus,
                'actual_return_date' => now(),
                'received_by_id' => $operatorId,
            ]);

            DB::commit();

            // Notificar a Supervisores y Administradores para que levanten el ticket y asignen técnico
            if ($createdDamageReports !== []) {
                $reviewers = User::query()
                    ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPERVISOR])
                    ->where('status', 'activo')
                    ->get();

                $activityLog = app(ActivityLogService::class);
                foreach ($createdDamageReports as $damageReport) {
                    $activityLog->record(Auth::user(), 'reporte_dano.creado', $damageReport, [
                        'report_code' => $damageReport->report_code,
                        'loan_folio' => $loan->folio,
                        'equipment_id' => $damageReport->equipment_id,
                        'condition' => $damageReport->condition,
                    ]);

                    foreach ($reviewers as $reviewer) {
                        $reviewer->notify(new DamageReportSubmitted($damageReport));
                    }
                }
            }

            AuditService::log(
                'Loan',
                $loan->id,
                'PRESTAMO_DEVUELTO',
                "Devolución concluida para acta {$loan->folio}. Estatus: {$finalStatus}",
                [
                    'folio' => $loan->folio,
                    'anomalias' => $hasDamageReports,
                    'reportes_dano' => count($createdDamageReports),
                ],
                $hasDamageReports ? 'advertencia' : 'normal'
            );
            app(ActivityLogService::class)->record($loan->user, 'prestamo.devuelto', $loan, [
                'status' => $finalStatus,
                'operator_id' => $operatorId,
            ]);

            $reportsCount = count($createdDamageReports);
            $msg = $hasDamageReports
                ? "Devolución registrada con observaciones. Se envió {$reportsCount} reporte(s) de daño al Supervisor y Administrador para levantar el ticket y asignar técnico."
                : "Devolución de activos completada con éxito. Los equipos están disponibles en inventario.";

            return redirect()->route('loans.index')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->with('error', 'Error al procesar la devolución: ' . $e->getMessage());
        }
    }
}

