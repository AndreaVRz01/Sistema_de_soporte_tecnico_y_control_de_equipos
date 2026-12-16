<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Incident;
use App\Models\IncidentLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DamageReportController extends Controller
{
    public function index(): View
    {
        $reports = DamageReport::with([
            'loanItem.loan.user',
            'loanItem.equipment',
            'reportedBy',
            'assignedBy',
            'incident.technician',
        ])->latest('created_at')->paginate(15);

        $counts = [
            'total' => DamageReport::count(),
            'pending' => DamageReport::where('status', DamageReport::STATUS_PENDING)->count(),
            'in_progress' => DamageReport::where('status', DamageReport::STATUS_IN_PROGRESS)->count(),
            'resolved' => DamageReport::where('status', DamageReport::STATUS_RESOLVED)->count(),
        ];

        $technicians = User::where('role', User::ROLE_TECNICO)
            ->where('status', 'activo')
            ->orderBy('name')
            ->get();

        return view('private.damage-reports.index', compact('reports', 'counts', 'technicians'));
    }

    public function assign(Request $request, DamageReport $damageReport): RedirectResponse
    {
        abort_unless(Auth::user()?->canReviewDamageReports(), 403, 'Solo supervisión o administración puede asignar reportes de daño.');

        $validated = $request->validate([
            'assigned_technician_id' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('role', User::ROLE_TECNICO)
                    ->where('status', 'activo'),
            ],
        ]);

        $incident = DB::transaction(function () use ($damageReport, $validated): Incident {
            $report = DamageReport::query()->lockForUpdate()->findOrFail($damageReport->id);

            if ($report->status !== DamageReport::STATUS_PENDING || $report->incident_id !== null) {
                throw ValidationException::withMessages([
                    'damage_report' => 'Este reporte ya fue procesado o no está pendiente de asignación.',
                ]);
            }

            $report->load(['loanItem.loan', 'loanItem.equipment']);
            $loanItem = $report->loanItem;
            $equipment = $loanItem->equipment;
            $technician = User::findOrFail($validated['assigned_technician_id']);
            $ticketNumber = Incident::whereYear('created_at', now()->year)->count() + 1;
            $ticketCode = 'TK-' . now()->format('Y') . '-' . str_pad((string) $ticketNumber, 4, '0', STR_PAD_LEFT);
            $condition = $loanItem->condition_on_return;

            $incident = Incident::create([
                'ticket_code' => $ticketCode,
                'equipment_id' => $equipment->id,
                'loan_item_id' => $loanItem->id,
                'reported_by_id' => $report->reported_by_id,
                'assigned_technician_id' => $technician->id,
                'title' => "Atención por devolución con daño del préstamo {$loanItem->loan->folio}",
                'description' => $report->description ?: $report->notes,
                'type' => $condition === 'incompleto' ? 'perdida_accesorio' : 'daño_fisico',
                'priority' => 'alta',
                'status' => 'asignado',
                'reported_at' => $report->created_at,
            ]);

            $equipment->update([
                'status' => 'en_mantenimiento',
                'available_stock' => 0,
            ]);

            IncidentLog::create([
                'incident_id' => $incident->id,
                'technician_id' => Auth::id(),
                'activity' => "Ticket generado desde reporte de daño y asignado a {$technician->name}",
                'notes' => "Préstamo {$loanItem->loan->folio}. " . $report->notes,
                'status_before' => DamageReport::STATUS_PENDING,
                'status_after' => 'asignado',
            ]);

            $report->update([
                'incident_id' => $incident->id,
                'reviewed_by_id' => Auth::id(),
                'reviewed_at' => now(),
                'assigned_by_id' => Auth::id(),
                'assigned_at' => now(),
                'status' => DamageReport::STATUS_TICKET_GENERATED,
            ]);

            return $incident;
        });

        AuditService::log(
            'DamageReport',
            $damageReport->id,
            'REPORTE_DANO_ASIGNADO',
            "Reporte de daño atendido mediante ticket {$incident->ticket_code}.",
            ['incident_id' => $incident->id, 'assigned_technician_id' => $incident->assigned_technician_id],
            'normal'
        );

        return back()->with('success', "Se generó el ticket {$incident->ticket_code} y se asignó al técnico.");
    }
}
