<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\EquipmentKit;
use App\Services\AuditService;
use App\Services\KitInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitController extends Controller
{
    public function index(KitInventoryService $kitInventory): View
    {
        $kits = EquipmentKit::with(['items.category', 'items.equipment'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $kitEvaluations = $kitInventory->evaluateMany($kits);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $equipments = Equipment::with('category')->where('status', '!=', 'baja')->orderBy('name')->get();

        return view('private.kits.index', compact('kits', 'kitEvaluations', 'categories', 'equipments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:50', 'unique:equipment_kits,code'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'components' => ['required', 'array', 'min:1'],
            'components.*.label' => ['required', 'string', 'max:120'],
            'components.*.category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'components.*.equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'components.*.match_keyword' => ['nullable', 'string', 'max:100'],
            'components.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ], [
            'components.required' => 'Agrega al menos un equipo componente para el kit.',
            'components.min' => 'El kit debe contener al menos un componente.',
        ]);

        foreach ($validated['components'] as $index => $component) {
            if (empty($component['category_id']) && empty($component['equipment_id']) && empty(trim((string) ($component['match_keyword'] ?? '')))) {
                return back()->withInput()->withErrors([
                    "components.{$index}.label" => 'Cada componente debe asociarse a una categoría, un equipo específico o una palabra clave.',
                ]);
            }
        }

        $code = trim((string) ($validated['code'] ?? ''));
        if ($code === '') {
            $code = 'KIT-' . strtoupper(Str::random(6));
        }

        $kit = DB::transaction(function () use ($validated, $code): EquipmentKit {
            $kit = EquipmentKit::create([
                'code' => $code,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'image_url' => $validated['image_url'] ?? null,
                'is_active' => true,
            ]);

            foreach ($validated['components'] as $component) {
                $kit->items()->create([
                    'label' => trim($component['label']),
                    'category_id' => $component['category_id'] ?: null,
                    'equipment_id' => $component['equipment_id'] ?: null,
                    'match_keyword' => filled($component['match_keyword'] ?? null) ? trim((string) $component['match_keyword']) : null,
                    'quantity' => (int) $component['quantity'],
                ]);
            }

            return $kit;
        });

        AuditService::log(
            'EquipmentKit',
            $kit->id,
            'CREAR_KIT',
            "Creación de kit {$kit->code} ({$kit->name}) con {$kit->items()->count()} componentes.",
            ['code' => $kit->code, 'name' => $kit->name],
            'normal'
        );

        return redirect()->route('kits.index')->with('success', "Kit \"{$kit->name}\" registrado correctamente.");
    }

    public function update(Request $request, EquipmentKit $kit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', Rule::unique('equipment_kits', 'code')->ignore($kit->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $kit->update([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'description' => $validated['description'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('kits.index')->with('success', "Kit \"{$kit->name}\" actualizado.");
    }

    public function toggle(EquipmentKit $kit): RedirectResponse
    {
        $kit->update(['is_active' => !$kit->is_active]);

        $estado = $kit->is_active ? 'activado' : 'desactivado';

        return redirect()->route('kits.index')->with('success', "Kit \"{$kit->name}\" {$estado}.");
    }
}
