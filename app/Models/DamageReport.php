<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamageReport extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pendiente_asignacion';
    public const STATUS_TICKET_GENERATED = 'ticket_generado';
    public const STATUS_IN_PROGRESS = 'en_atencion';
    public const STATUS_RESOLVED = 'resuelto';

    protected $fillable = [
        'loan_item_id',
        'incident_id',
        'reported_by_id',
        'assigned_by_id',
        'description',
        'reception_notes',
        'status',
        'reported_at',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'assigned_at' => 'datetime',
        ];
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_id');
    }
}
