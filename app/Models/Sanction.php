<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sanction extends Model
{
    use HasFactory;

    public const MAX_WARNINGS = 4;

    public const TYPE_WARNING = 'advertencia';
    public const TYPE_DIRECT_BLOCK = 'bloqueo_directo';
    public const TYPE_PERMANENT_BLOCK = 'bloqueo_definitivo';
    public const TYPE_TEMPORARY_SUSPENSION = 'suspension_temporal';
    public const TYPE_REPAIR_CHARGE = 'cobro_reparacion';
    public const TYPE_WRITTEN_WARNING = 'amonestacion_escrita';

    /**
     * Tipos que bloquean la cuenta de manera inmediata.
     *
     * @var list<string>
     */
    public const DIRECT_BLOCK_TYPES = [
        self::TYPE_DIRECT_BLOCK,
        self::TYPE_PERMANENT_BLOCK,
    ];

    /**
     * Tipos que cuentan como advertencias acumulables (1/4 a 4/4).
     *
     * @var list<string>
     */
    public const WARNING_TYPES = [
        self::TYPE_WARNING,
        self::TYPE_WRITTEN_WARNING,
        self::TYPE_TEMPORARY_SUSPENSION,
        self::TYPE_REPAIR_CHARGE,
    ];

    protected $fillable = [
        'user_id',
        'loan_id',
        'loan_item_id',
        'incident_id',
        'applied_by_id',
        'is_automatic',
        'sanction_type',
        'reason',
        'start_date',
        'end_date',
        'amount_to_pay',
        'is_paid',
        'status',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'amount_to_pay' => 'decimal:2',
            'is_paid' => 'boolean',
            'is_automatic' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by_id');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'activa');
    }

    public function scopeActiveWarnings(Builder $query): Builder
    {
        return $query->where('status', 'activa')
            ->whereNotIn('sanction_type', self::DIRECT_BLOCK_TYPES);
    }

    public function scopeActiveDirectBlocks(Builder $query): Builder
    {
        return $query->where('status', 'activa')
            ->whereIn('sanction_type', self::DIRECT_BLOCK_TYPES);
    }

    public function isDirectBlock(): bool
    {
        return in_array($this->sanction_type, self::DIRECT_BLOCK_TYPES, true);
    }

    public function isWarning(): bool
    {
        return !$this->isDirectBlock();
    }

    public function typeLabel(): string
    {
        return match ($this->sanction_type) {
            self::TYPE_WARNING => 'Advertencia',
            self::TYPE_DIRECT_BLOCK => 'Bloqueo directo',
            self::TYPE_PERMANENT_BLOCK => 'Bloqueo definitivo',
            self::TYPE_TEMPORARY_SUSPENSION => 'Suspensión temporal',
            self::TYPE_REPAIR_CHARGE => 'Cobro por daño o pérdida',
            self::TYPE_WRITTEN_WARNING => 'Amonestación escrita',
            default => ucfirst(str_replace('_', ' ', (string) $this->sanction_type)),
        };
    }
}
