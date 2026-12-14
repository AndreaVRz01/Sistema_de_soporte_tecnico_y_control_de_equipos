<?php

namespace App\Notifications;

use App\Models\DamageReport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DamageReportSubmitted extends Notification
{
    use Queueable;

    public function __construct(private readonly DamageReport $damageReport)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $report = $this->damageReport->loadMissing(['loan', 'equipment', 'reportedBy']);
        $folio = $report->loan?->folio ?? 'N/A';
        $equipmentName = $report->equipment?->name ?? 'Activo';
        $equipmentCode = $report->equipment?->inventory_code ?? '';
        $reporterName = $report->reportedBy?->name ?? 'Encargado de préstamos';
        $conditionLabel = $report->conditionLabel();

        return [
            'damage_report_id' => $report->id,
            'report_code' => $report->report_code,
            'loan_id' => $report->loan_id,
            'loan_folio' => $folio,
            'equipment_id' => $report->equipment_id,
            'equipment_name' => $equipmentName,
            'equipment_code' => $equipmentCode,
            'condition' => $report->condition,
            'reported_by' => $reporterName,
            'notes' => $report->notes,
            'message' => "Nuevo reporte de daño {$report->report_code} en devolución ({$folio}): {$equipmentName}" . ($equipmentCode !== '' ? " [{$equipmentCode}]" : '') . " ({$conditionLabel}), enviado por {$reporterName}. Revisa Tickets para levantar el ticket y asignar técnico.",
        ];
    }
}
