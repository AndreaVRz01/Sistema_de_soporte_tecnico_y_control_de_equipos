<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Services\AuditService;
use App\Services\ServiceTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserPortalController extends Controller
{
    public function activity(Request $request): View
    {
        $filter = (string) $request->input('tipo', '');

        $query = ActivityLog::with('subject')
            ->where('user_id', $request->user()->id);

        if ($filter === 'notificaciones') {
            $query->where('event', 'notificacion.recibida');
        }

        $activityLogs = $query->latest()->paginate(15)->withQueryString();
        $notificationsCount = ActivityLog::query()
            ->where('user_id', $request->user()->id)
            ->where('event', 'notificacion.recibida')
            ->count();

        return view('private.user-activity', compact('activityLogs', 'filter', 'notificationsCount'));
    }

    public function createReport(): View
    {
        $equipment = Equipment::where('status', '!=', 'baja')->orderBy('name')->get();

        return view('private.reports.create', compact('equipment'));
    }

    public function storeReport(Request $request, ServiceTicketService $tickets): RedirectResponse
    {
        $validated = $request->validate([
            'equipment_id' => ['required', 'exists:equipment,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:10000'],
            'type' => ['required', 'in:hardware,software,daño_fisico,desgaste_natural,perdida_accesorio,mantenimiento_preventivo'],
            'occurred_at' => ['nullable', 'date'],
            'affected_area' => ['nullable', 'string', 'max:150'],
            'reproducible' => ['nullable', 'in:si,no,no_aplica'],
            'impact' => ['nullable', 'string', 'max:2000'],
            'evidence_photos' => ['nullable', 'array', 'max:5'],
            'evidence_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $ticket = $tickets->createTicket($user, $validated);

        $evidencePaths = [];
        if ($request->hasFile('evidence_photos')) {
            foreach ($request->file('evidence_photos') as $photo) {
                $evidencePaths[] = $photo->store('evidence/tickets', 'public');
            }
        }

        $ticket->update([
            'occurred_at' => $validated['occurred_at'] ?? null,
            'affected_area' => $validated['affected_area'] ?? null,
            'reproducible' => $validated['reproducible'] ?? 'no_aplica',
            'impact' => $validated['impact'] ?? null,
            'evidence_paths' => $evidencePaths,
        ]);

        AuditService::log(
            'Incident',
            $ticket->id,
            'REPORTE_USUARIO',
            "Reporte {$ticket->ticket_code} enviado por {$user->name}: {$ticket->title}",
            ['equipment_id' => $ticket->equipment_id, 'type' => $ticket->type],
            'normal',
            $user->id
        );

        return redirect()->route('portal.activity')
            ->with('success', "Tu reporte {$ticket->ticket_code} quedó registrado.");
    }
}