<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\EquipmentKit;
use App\Models\EquipmentKitItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KitInventoryService
{
    /**
     * Evalúa el estado completo de un kit según el stock disponible real de sus componentes.
     *
     * @return array{
     *     is_available: bool,
     *     available_kits: int,
     *     missing_components: list<string>,
     *     components: list<array{id: int, label: string, required: int, available: int, is_sufficient: bool}>
     * }
     */
    public function evaluateKit(EquipmentKit $kit, ?Collection $availablePool = null): array
    {
        $kit->loadMissing('items');

        if (!$kit->is_active || $kit->items->isEmpty()) {
            return [
                'is_available' => false,
                'available_kits' => 0,
                'missing_components' => $kit->items->isEmpty() ? ['Componentes sin configurar'] : ['Kit inactivo'],
                'components' => [],
            ];
        }

        $pool = $availablePool ?? Equipment::available()
            ->where(function (Builder $query): void {
                $query->whereNull('functional_status')
                    ->orWhere('functional_status', '!=', 'sin_funcionar');
            })
            ->get(['id', 'category_id', 'name', 'brand', 'model', 'specifications', 'available_stock', 'status', 'functional_status']);

        $minKits = PHP_INT_MAX;
        $missing = [];
        $components = [];

        foreach ($kit->items as $item) {
            $required = max(1, (int) $item->quantity);
            $availableUnits = (int) $pool
                ->filter(fn (Equipment $asset): bool => $this->matchesComponent($asset, $item))
                ->sum('available_stock');

            $possible = intdiv($availableUnits, $required);
            $isSufficient = $possible > 0;

            if (!$isSufficient) {
                $missing[] = $item->label;
            }

            $minKits = min($minKits, $possible);

            $components[] = [
                'id' => $item->id,
                'label' => $item->label,
                'required' => $required,
                'available' => $availableUnits,
                'is_sufficient' => $isSufficient,
            ];
        }

        $availableKits = $minKits === PHP_INT_MAX ? 0 : $minKits;

        return [
            'is_available' => $availableKits > 0 && $missing === [],
            'available_kits' => $availableKits,
            'missing_components' => $missing,
            'components' => $components,
        ];
    }

    /**
     * Evalúa una colección de kits reutilizando una única consulta de equipos disponibles.
     *
     * @param  Collection<int, EquipmentKit>  $kits
     * @return Collection<int, array>
     */
    public function evaluateMany(Collection $kits): Collection
    {
        $pool = Equipment::available()
            ->where(function (Builder $query): void {
                $query->whereNull('functional_status')
                    ->orWhere('functional_status', '!=', 'sin_funcionar');
            })
            ->get(['id', 'category_id', 'name', 'brand', 'model', 'specifications', 'available_stock', 'status', 'functional_status']);

        return $kits->mapWithKeys(fn (EquipmentKit $kit): array => [
            $kit->id => $this->evaluateKit($kit, $pool),
        ]);
    }

    /**
     * Reserva de forma atómica las unidades necesarias para armar el kit solicitado.
     * Debe invocarse dentro de una transacción de base de datos.
     *
     * @return list<array{equipment: Equipment, quantity: int}>
     */
    public function reserveKitUnits(EquipmentKit $kit, string $statusWhenDepleted = 'reservado'): array
    {
        $kit->loadMissing('items');

        if (!$kit->is_active || $kit->items->isEmpty()) {
            throw ValidationException::withMessages([
                'kit_id' => "El kit \"{$kit->name}\" no está disponible para préstamo.",
            ]);
        }

        $allocations = [];

        foreach ($kit->items as $item) {
            $needed = max(1, (int) $item->quantity);
            $candidates = $this->matchingEquipmentQuery($item)
                ->orderByDesc('available_stock')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $availableTotal = (int) $candidates->sum('available_stock');
            if ($availableTotal < $needed) {
                throw ValidationException::withMessages([
                    'kit_id' => "El kit \"{$kit->name}\" está agotado por falta de: {$item->label}.",
                ]);
            }

            $remaining = $needed;
            foreach ($candidates as $asset) {
                if ($remaining <= 0) {
                    break;
                }

                $canTake = min($remaining, (int) $asset->available_stock);
                if ($canTake <= 0) {
                    continue;
                }

                $asset->reserveUnits($canTake, $statusWhenDepleted);
                $remaining -= $canTake;

                if (isset($allocations[$asset->id])) {
                    $allocations[$asset->id]['quantity'] += $canTake;
                } else {
                    $allocations[$asset->id] = [
                        'equipment' => $asset->fresh(),
                        'quantity' => $canTake,
                    ];
                }
            }
        }

        return array_values($allocations);
    }

    public function matchingEquipmentQuery(EquipmentKitItem $item): Builder
    {
        $query = Equipment::available()->where(function (Builder $q): void {
            $q->whereNull('functional_status')
                ->orWhere('functional_status', '!=', 'sin_funcionar');
        });

        if ($item->equipment_id !== null) {
            return $query->whereKey($item->equipment_id);
        }

        if ($item->category_id !== null) {
            $query->where('category_id', $item->category_id);
        }

        $keyword = trim((string) ($item->match_keyword ?? ''));
        if ($keyword !== '') {
            $pattern = '%' . $keyword . '%';
            $query->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(brand) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(model) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(specifications) LIKE LOWER(?)', [$pattern]);
            });
        }

        return $query;
    }

    private function matchesComponent(Equipment $asset, EquipmentKitItem $item): bool
    {
        if (!$asset->isAvailable()) {
            return false;
        }

        if ($item->equipment_id !== null) {
            return (int) $asset->id === (int) $item->equipment_id;
        }

        if ($item->category_id !== null && (int) $asset->category_id !== (int) $item->category_id) {
            return false;
        }

        $keyword = trim((string) ($item->match_keyword ?? ''));
        if ($keyword === '') {
            return true;
        }

        $haystack = Str::ascii(mb_strtolower(implode(' ', array_filter([
            $asset->name,
            $asset->brand,
            $asset->model,
            $asset->specifications,
        ]))));

        return str_contains($haystack, Str::ascii(mb_strtolower($keyword)));
    }
}
