<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\MovimientoRefaccion;
use App\Models\Refaccion;
use App\Models\SolicitudRefaccion;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncidentSparePartController extends Controller
{
    public function storeRequest(Request $request, Incident $incident): RedirectResponse
    {
        abort_unless($request->user()->isTecnico(), 403);
        $this->ensureTechnicianAssignment($request, $incident);
        abort_if(in_array($incident->status, ['resuelto', 'baja_definitiva', 'cancelado'], true), 409, 'El ticket ya está cerrado.');

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.refaccion_id' => ['required', 'integer', 'distinct', 'exists:refacciones,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'justificacion' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request, $incident): void {
            $quantities = collect($validated['items'])
                ->mapWithKeys(fn (array $item): array => [(int) $item['refaccion_id'] => (int) $item['cantidad']]);
            $refacciones = Refaccion::query()
                ->whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantities as $refaccionId => $cantidad) {
                $refaccion = $refacciones->get($refaccionId);
                if (! $refaccion || $refaccion->estado !== 'activa' || $refaccion->stock < $cantidad) {
                    throw ValidationException::withMessages([
                        'items' => 'Una o más refacciones están inactivas o no tienen existencia suficiente.',
                    ]);
                }

                SolicitudRefaccion::create([
                    'incident_id' => $incident->id,
                    'refaccion_id' => $refaccion->id,
                    'solicitada_por_id' => $request->user()->id,
                    'cantidad' => $cantidad,
                    'justificacion' => $validated['justificacion'],
                    'estado' => 'pendiente',
                ]);
            }
        });

        AuditService::log('Incident', $incident->id, 'REFACCIONES_SOLICITADAS', "Solicitud de refacciones para el ticket {$incident->ticket_code}", $validated);

        return back()->with('success', 'Solicitud de refacciones registrada y pendiente de revisión.');
    }

    public function review(Request $request, Incident $incident, SolicitudRefaccion $solicitudRefaccion): RedirectResponse
    {
        abort_unless(
            $request->user()->isAdmin() || $request->user()->isSupervisor() || $request->user()->isEncargadoActivos(),
            403
        );
        abort_unless($solicitudRefaccion->incident_id === $incident->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'in:surtir,rechazar'],
            'nota_revision' => ['nullable', 'string', 'max:500'],
        ]);

        $reviewed = DB::transaction(function () use ($validated, $request, $incident, $solicitudRefaccion): bool {
            $solicitud = SolicitudRefaccion::query()
                ->where('incident_id', $incident->id)
                ->lockForUpdate()
                ->findOrFail($solicitudRefaccion->id);

            if ($solicitud->estado !== 'pendiente') {
                return false;
            }

            if ($validated['decision'] === 'surtir') {
                $refaccion = Refaccion::query()->lockForUpdate()->findOrFail($solicitud->refaccion_id);
                if ($refaccion->estado !== 'activa' || $refaccion->stock < $solicitud->cantidad) {
                    throw ValidationException::withMessages([
                        'decision' => 'No hay existencia suficiente para surtir esta solicitud.',
                    ]);
                }

                $refaccion->decrement('stock', $solicitud->cantidad);
                MovimientoRefaccion::create([
                    'refaccion_id' => $refaccion->id,
                    'incident_id' => $incident->id,
                    'solicitud_refaccion_id' => $solicitud->id,
                    'user_id' => $request->user()->id,
                    'tipo' => 'salida',
                    'cantidad' => $solicitud->cantidad,
                    'notas' => $validated['nota_revision'] ?? "Surtido para {$incident->ticket_code}",
                ]);
            }

            $solicitud->update([
                'estado' => $validated['decision'] === 'surtir' ? 'surtida' : 'rechazada',
                'atendida_por_id' => $request->user()->id,
                'atendida_at' => now(),
                'nota_revision' => $validated['nota_revision'] ?? null,
            ]);

            return true;
        });

        if (! $reviewed) {
            return back()->with('error', 'Esta solicitud ya fue atendida.');
        }

        AuditService::log(
            'SolicitudRefaccion',
            $solicitudRefaccion->id,
            strtoupper($validated['decision']),
            "Solicitud de refacción {$validated['decision']} para {$incident->ticket_code}",
            $validated
        );

        return back()->with('success', $validated['decision'] === 'surtir'
            ? 'Solicitud surtida; la existencia fue descontada del inventario.'
            : 'Solicitud de refacción rechazada.');
    }

    private function ensureTechnicianAssignment(Request $request, Incident $incident): void
    {
        if ($incident->assigned_technician_id !== $request->user()->id) {
            abort(403, 'Solo puedes solicitar refacciones para tickets asignados a tu cuenta.');
        }
    }
}
