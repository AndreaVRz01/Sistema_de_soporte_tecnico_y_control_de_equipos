<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    public function catalogTitle(): string
    {
        $name = mb_strtolower($this->name);
        $model = mb_strtolower((string) $this->model);
        $brand = trim((string) $this->brand);
        $desktop = str_contains($name, 'escritorio')
            || str_contains($name, 'desktop')
            || str_contains($name, 'torre')
            || str_contains($name, 'optiplex')
            || str_contains($name, 'thinkcentre')
            || str_contains($name, 'prodesk')
            || str_contains($name, 'elitedesk')
            || str_contains($model, 'optiplex')
            || str_contains($model, 'thinkcentre')
            || str_contains($model, 'prodesk')
            || str_contains($model, 'elitedesk');

        $type = match ($this->category?->code) {
            'LAP' => $desktop ? 'Computadora' : 'Laptop',
            'PROY' => str_contains($name, 'pantalla') || str_contains($name, 'monitor') ? 'Pantalla' : 'Proyector',
            'AUD' => str_contains($name, 'micrófono') || str_contains($name, 'microfono')
                ? 'Micrófono'
                : (str_contains($name, 'audífono') || str_contains($name, 'audifono') || str_contains($name, 'auricular')
                    ? 'Audífonos'
                    : 'Bocina'),
            'RED' => str_contains($name, 'router')
                ? 'Router'
                : (str_contains($name, 'switch')
                    ? 'Switch de red'
                    : (str_contains($name, 'cable') ? 'Cable de red' : 'Equipo de red')),
            'PER' => str_contains($name, 'teclado')
                ? 'Teclado'
                : (str_contains($name, 'mouse') || str_contains($name, 'ratón') || str_contains($name, 'raton')
                    ? 'Mouse'
                    : (str_contains($name, 'adaptador')
                        ? 'Adaptador'
                        : (str_contains($name, 'cable') ? 'Cable' : 'Accesorio'))),
            default => $this->inferredCatalogType($name),
        };

        return trim($type.' '.$brand);
    }

    private function inferredCatalogType(string $name): string
    {
        foreach ([
            'laptop' => 'Laptop',
            'notebook' => 'Laptop',
            'computadora' => 'Computadora',
            'desktop' => 'Computadora',
            'proyector' => 'Proyector',
            'pantalla' => 'Pantalla',
            'monitor' => 'Pantalla',
            'micrófono' => 'Micrófono',
            'microfono' => 'Micrófono',
            'bocina' => 'Bocina',
            'teclado' => 'Teclado',
            'mouse' => 'Mouse',
            'ratón' => 'Mouse',
            'raton' => 'Mouse',
            'router' => 'Router',
            'switch' => 'Switch de red',
            'adaptador' => 'Adaptador',
            'cable' => 'Cable',
        ] as $keyword => $type) {
            if (str_contains($name, $keyword)) {
                return $type;
            }
        }

        return 'Equipo';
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

        DB::transaction(function () use ($quantity, $statusWhenDepleted): void {
            $locked = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if ((int) $locked->available_stock < $quantity) {
                throw ValidationException::withMessages([
                    'equipment' => "Stock insuficiente para {$locked->inventory_code}.",
                ]);
            }

            $nextAvailable = (int) $locked->available_stock - $quantity;

            $locked->update([
                'available_stock' => $nextAvailable,
                'status' => $nextAvailable === 0 ? $statusWhenDepleted : 'disponible',
            ]);
        });

        $this->refresh();
    }

    public function dispatchReservedUnits(int $quantity = 1): void
    {
        $quantity = max(1, $quantity);

        DB::transaction(function () use ($quantity): void {
            $locked = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($locked->status === 'disponible' && (int) $locked->available_stock > 0) {
                $this->reserveUnits($quantity, 'prestado');

                return;
            }

            if ((int) $locked->available_stock === 0) {
                $locked->update([
                    'status' => 'prestado',
                    'available_stock' => 0,
                ]);
            }
        });

        $this->refresh();
    }

    public function releaseUnits(int $quantity = 1): void
    {
        $quantity = max(1, $quantity);

        DB::transaction(function () use ($quantity): void {
            $locked = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $stock = max(1, (int) ($locked->stock ?? 1));
            $nextAvailable = min($stock, (int) $locked->available_stock + $quantity);

            $locked->update([
                'available_stock' => $nextAvailable,
                'status' => $nextAvailable > 0 ? 'disponible' : $locked->status,
            ]);
        });

        $this->refresh();
    }

    public function markDamagedUnits(string $damagedStatus = 'en_mantenimiento'): void
    {
        DB::transaction(function () use ($damagedStatus): void {
            $locked = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if ((int) $locked->available_stock <= 0) {
                $locked->update([
                    'status' => $damagedStatus,
                    'available_stock' => 0,
                ]);
            }
        });

        $this->refresh();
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
