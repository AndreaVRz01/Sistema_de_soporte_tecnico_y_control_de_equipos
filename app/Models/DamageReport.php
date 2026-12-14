<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DamageReport extends Model
{
    public const STATUS_PENDING = 'pendiente';
    public const STATUS_TICKET_CREATED = 'ticket_creado';
    public const STATUS_DISMISSED = 'descartado';

    protected $fillable = [
        'report_code',
        'loan_id',
        'loan_item_id',
        'equipment_id',
        'reported_by_id',
        'condition',
        'notes',
        'status',
        'incident_id',
        'reviewed_by_id',
        'reviewed_at',
        'review_notes',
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
            'reviewed_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function conditionLabel(): string
    {
        return match ($this->condition) {
            'incompleto' => 'Incompleto / Faltan piezas',
            default => 'Dañado / Con avería',
        };
    }

    public static function generateCode(): string
    {
        $year = date('Y');
        $nextNumber = self::whereYear('created_at', $year)->count() + 1;
        $code = 'RD-' . $year . '-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        while (self::where('report_code', $code)->exists()) {
            $code = 'RD-' . $year . '-' . Str::upper(Str::random(6));
        }

        return $code;
    }
}
