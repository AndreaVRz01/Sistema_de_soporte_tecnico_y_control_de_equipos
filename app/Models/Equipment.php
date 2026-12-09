<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';

    protected $fillable = [
        'category_id',
        'inventory_code',
        'serial_number',
        'name',
        'brand',
        'model',
        'specifications',
        'image_url',
        'stock',
        'available_stock',
        'status',
        'functional_status',
        'physical_condition',
        'location',
        'acquisition_date',
        'warranty_until',
        'warranty_details',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'available_stock' => 'integer',
            'acquisition_date' => 'date',
            'warranty_until' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Equipment $equipment): void {
            $stock = max(1, (int) ($equipment->stock ?? 1));
            $equipment->stock = $stock;
            $status = $equipment->status ?? 'disponible';

            if (!array_key_exists('available_stock', $equipment->getAttributes())) {
                $equipment->available_stock = $status === 'disponible' ? $stock : 0;
            } else {
                $equipment->available_stock = max(0, min($stock, (int) $equipment->available_stock));
            }
        });

        static::updating(function (Equipment $equipment): void {
            $stock = max(1, (int) ($equipment->stock ?? 1));
            $equipment->stock = $stock;

            if ($equipment->isDirty('status') && !$equipment->isDirty('available_stock')) {
                if (in_array($equipment->status, ['baja', 'en_mantenimiento', 'en_reparacion', 'prestado', 'reservado'], true)) {
                    $equipment->available_stock = 0;
                } elseif ($equipment->status === 'disponible' && (int) $equipment->available_stock === 0) {
                    $equipment->available_stock = $stock;
                }
            }

            $equipment->available_stock = max(0, min($stock, (int) ($equipment->available_stock ?? 0)));
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function kitItems(): HasMany
    {
        return $this->hasMany(EquipmentKitItem::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function openIncidents(): HasMany
    {
        return $this->hasMany(Incident::class)->whereNotIn('status', ['resuelto', 'cancelado']);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'disponible'
            && (int) $this->available_stock > 0
            && $this->functional_status !== 'sin_funcionar';
    }

    public function isOutOfStock(): bool
    {
        return !$this->isAvailable();
    }

    public function reserveUnits(int $quantity = 1, string $statusWhenDepleted = 'reservado'): void
    {
        $quantity = max(1, $quantity);
        $nextAvailable = max(0, (int) $this->available_stock - $quantity);

        $this->update([
            'available_stock' => $nextAvailable,
            'status' => $nextAvailable === 0 ? $statusWhenDepleted : 'disponible',
        ]);
    }

    public function dispatchReservedUnits(int $quantity = 1): void
    {
        $quantity = max(1, $quantity);

        if ($this->status === 'disponible' && (int) $this->available_stock > 0) {
            $this->reserveUnits($quantity, 'prestado');

            return;
        }

        if ((int) $this->available_stock === 0) {
            $this->update([
                'status' => 'prestado',
                'available_stock' => 0,
            ]);
        }
    }

    public function releaseUnits(int $quantity = 1): void
    {
        $quantity = max(1, $quantity);
        $stock = max(1, (int) ($this->stock ?? 1));
        $nextAvailable = min($stock, (int) $this->available_stock + $quantity);

        $this->update([
            'available_stock' => $nextAvailable,
            'status' => $nextAvailable > 0 ? 'disponible' : $this->status,
        ]);
    }

    public function markDamagedUnits(string $damagedStatus = 'en_mantenimiento'): void
    {
        if ((int) $this->available_stock <= 0) {
            $this->update([
                'status' => $damagedStatus,
                'available_stock' => 0,
            ]);
        }
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'disponible')->where('available_stock', '>', 0);
    }

    public function scopeLoaned(Builder $query): Builder
    {
        return $query->where('status', 'prestado');
    }

    public function scopeInMaintenance(Builder $query): Builder
    {
        return $query->whereIn('status', ['mantenimiento', 'en_mantenimiento']);
    }
}
