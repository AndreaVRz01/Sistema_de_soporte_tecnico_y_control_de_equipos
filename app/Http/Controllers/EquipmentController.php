<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use App\Rules\ValidOperativeDate;
use App\Services\AuditService;
use App\Services\EquipmentSearchService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentController extends Controller
{
    public function availability(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:disponible,prestado,en_mantenimiento,baja,reservado'],
        ]);
        $search = trim($validated['search'] ?? '');
        $pendingLoans = ['solicitado', 'aprobado'];

        $query = Equipment::with([
            'category',
            'loanItems' => fn ($items) => $items->whereHas(
                'loan',
                fn (Builder $loans) => $loans->whereIn('status', $pendingLoans)
            ),
        ]);

        if ($search !== '') {
            $query->where(function (Builder $matches) use ($search): void {
                $pattern = "%{$search}%";
                $matches->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(inventory_code) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(serial_number) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(location) LIKE LOWER(?)', [$pattern])
                    ->orWhereHas('category', fn (Builder $category) => $category
                        ->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern]));
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $equipment = $query->orderBy('name')->paginate(15)->withQueryString();
        $counts = [
            'total' => Equipment::count(),
            'total_units' => (int) Equipment::sum('stock'),
            'available' => Equipment::available()
                ->whereDoesntHave('loanItems.loan', fn (Builder $loans) => $loans->whereIn('status', $pendingLoans))
                ->count(),
            'available_units' => (int) Equipment::available()->sum('available_stock'),
            'pending' => Equipment::whereHas('loanItems.loan', fn (Builder $loans) => $loans->whereIn('status', $pendingLoans))
                ->count(),
            'loaned' => Equipment::where('status', 'prestado')->count(),
            'maintenance' => Equipment::whereIn('status', ['mantenimiento', 'en_mantenimiento'])->count(),
        ];

        return view('private.equipment.availability', compact('equipment', 'counts'));
    }

    /**
     * Listado maestro de activos con filtros multifactoriales.
     * Basado en: docs/stitch_asset_loan_maintenance_system/control_de_activos_y_pr_stamos_crud
     */
    public function index(Request $request, EquipmentSearchService $searchService): View
    {
        $query = Equipment::with(['category', 'openIncidents']);
        $isFuzzySearch = false;

        // 1. Búsqueda por datos del activo y su categoría.
        $search = trim($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '');

        // 2. Filtro por Categoría
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        // 3. Filtro por Estatus Operativo
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // 4. Filtro por Condición Física
        if ($condition = $request->input('physical_condition')) {
            $query->where('physical_condition', $condition);
        }

        // 5. Filtro por Ubicación
        if ($location = $request->input('location')) {
            $query->where('location', $location);
        }

        if ($search !== '') {
            $exactQuery = clone $query;
            $this->applySearch($exactQuery, $search);

            if ($exactQuery->exists()) {
                $query = $exactQuery;
            } else {
                $categoryId = is_numeric($request->input('category_id'))
                    ? (int) $request->input('category_id')
                    : null;
                $similar = $searchService->similar($search, categoryId: $categoryId);
                $query->whereIn('id', $similar->pluck('id'));
                $isFuzzySearch = $similar->isNotEmpty() && $query->exists();
            }
        }

        // Conteo rápido para insignias de estado
        $counts = [
            'total' => Equipment::count(),
            'total_units' => (int) Equipment::sum('stock'),
            'disponible' => Equipment::where('status', 'disponible')->count(),
            'available_units' => (int) Equipment::available()->sum('available_stock'),
            'prestado' => Equipment::where('status', 'prestado')->count(),
            'en_mantenimiento' => Equipment::where('status', 'en_mantenimiento')->count(),
            'baja' => Equipment::where('status', 'baja')->count(),
        ];

        $equipment = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::query()
            ->where('is_active', true)
            ->orWhereHas('equipment')
            ->orderBy('name')
            ->get();
        $locations = Equipment::select('location')->distinct()->pluck('location');

        return view('private.equipment.index', compact('equipment', 'categories', 'locations', 'counts', 'isFuzzySearch'));
    }

    public function suggestions(Request $request, EquipmentSearchService $searchService): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $search = trim($validated['q'] ?? '');

        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        $categoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;
        $exactQuery = Equipment::with('category')->when(
            $categoryId,
            fn (Builder $query) => $query->where('category_id', $categoryId)
        );
        $this->applySearch($exactQuery, $search);
        $exact = $exactQuery->orderBy('name')->limit(8)->get();
        $similar = $exact->isEmpty()
            ? $searchService->similar($search, categoryId: $categoryId)
            : collect();

        return response()->json($exact->concat($similar)->take(8)->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'brand' => $item->brand,
            'model' => $item->model,
            'inventory_code' => $item->inventory_code,
            'category_name' => $item->category?->name ?? 'General',
            'category_code' => $item->category?->code ?? '',
            'is_similar' => !$exact->contains('id', $item->id),
        ])->values());
    }

    /**
     * Muestra el formulario / modal de alta de nuevo activo institucional.
     */
    public function create(): View
    {
        $categories = Category::where('is_active', true)->get();
        return view('private.equipment.create', compact('categories'));
    }

    /**
     * Registra un nuevo activo en el inventario patrimonial.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'serial_number' => ['required', 'string', 'max:80', 'unique:equipment,serial_number'],
            'inventory_code' => ['nullable', 'string', 'max:50', 'unique:equipment,inventory_code'],
            'specifications' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'stock' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'status' => ['nullable', 'in:disponible,prestado,en_mantenimiento,baja,reservado'],
            'physical_condition' => ['required', 'in:excelente,bueno,regular,malo'],
            'location' => ['required', 'string', 'max:100'],
            'acquisition_date' => ['nullable', 'date', new ValidOperativeDate()],
            'notes' => ['nullable', 'string'],
        ], [
            'serial_number.unique' => 'El número de serie de fabricante ya se encuentra registrado en el sistema.',
            'inventory_code.unique' => 'El código de inventario o patrimonio ya está asignado a otro equipo.',
        ]);

        // Auto-generación de código de activo institucional si se omite
        if (empty($validated['inventory_code'])) {
            $cat = Category::find($validated['category_id']);
            $prefix = $cat ? $cat->code : 'ACT';
            $validated['inventory_code'] = "ACT-{$prefix}-" . strtoupper(Str::random(5));
        }

        $validated['status'] = $validated['status'] ?? 'disponible';
        $validated['stock'] = (int) ($validated['stock'] ?? 1);
        $validated['available_stock'] = $validated['status'] === 'disponible' ? $validated['stock'] : 0;

        $item = Equipment::create($validated);

        AuditService::log(
            'Equipment',
            $item->id,
            'CREAR',
            "Alta de activo {$item->inventory_code} - {$item->name} (SN: {$item->serial_number})",
            $validated,
            'normal'
        );
        app(\App\Services\ActivityLogService::class)->record($request->user(), 'inventario.activo_creado', $item, [
            'inventory_code' => $item->inventory_code,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Activo registrado exitosamente.',
                'equipment' => $item,
            ]);
        }

        return redirect()->route('equipment.index')->with('success', "Activo {$item->inventory_code} registrado correctamente.");
    }

    /**
     * Muestra la ficha técnica detallada y el historial operativo de un activo.
     */
    public function show(Equipment $equipment): View|JsonResponse
    {
        $equipment->load([
            'category',
            'incidents.technician',
            'incidents.logs',
            'loanItems.loan.user'
        ]);

        if (request()->wantsJson()) {
            return response()->json($equipment);
        }

        return view('private.equipment.show', compact('equipment'));
    }

    /**
     * Actualiza las especificaciones, ubicación o condición de un activo.
     */
    public function update(Request $request, Equipment $equipment): RedirectResponse|JsonResponse
    {
        $acquisitionRules = ['nullable', 'date'];
        if ($request->filled('acquisition_date') && $request->input('acquisition_date') !== $equipment->acquisition_date?->format('Y-m-d')) {
            $acquisitionRules[] = new ValidOperativeDate();
        }

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'serial_number' => ['required', 'string', 'max:80', Rule::unique('equipment')->ignore($equipment->id)],
            'inventory_code' => ['required', 'string', 'max:50', Rule::unique('equipment')->ignore($equipment->id)],
            'specifications' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'stock' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'available_stock' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', 'in:disponible,prestado,en_mantenimiento,baja,reservado'],
            'physical_condition' => ['required', 'in:excelente,bueno,regular,malo'],
            'location' => ['required', 'string', 'max:100'],
            'acquisition_date' => $acquisitionRules,
            'notes' => ['nullable', 'string'],
        ]);

        $stock = (int) ($validated['stock'] ?? $equipment->stock ?? 1);
        $validated['stock'] = max(1, $stock);

        if (in_array($validated['status'], ['baja', 'en_mantenimiento', 'en_reparacion'], true)) {
            $validated['available_stock'] = 0;
        } elseif (array_key_exists('available_stock', $validated) && $validated['available_stock'] !== null) {
            $availableStock = max(0, min($validated['stock'], (int) $validated['available_stock']));
            $validated['available_stock'] = $availableStock;

            if ($availableStock === 0 && $validated['status'] === 'disponible') {
                $validated['status'] = 'prestado';
            } elseif ($availableStock > 0 && in_array($validated['status'], ['prestado', 'reservado'], true)) {
                $validated['status'] = 'disponible';
            }
        } else {
            $validated['available_stock'] = $validated['status'] === 'disponible'
                ? max(1, min($validated['stock'], (int) ($equipment->available_stock ?: $validated['stock'])))
                : 0;
        }

        $oldState = $equipment->only(array_keys($validated));
        $equipment->update($validated);

        AuditService::log(
            'Equipment',
            $equipment->id,
            'ACTUALIZAR',
            "Actualización técnica de {$equipment->inventory_code} ({$equipment->name})",
            ['antes' => $oldState, 'despues' => $validated],
            'normal'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Activo actualizado con éxito.',
                'equipment' => $equipment,
            ]);
        }

        return redirect()->route('equipment.index')->with('success', "Activo {$equipment->inventory_code} actualizado.");
    }

    public function deactivate(Request $request, Equipment $equipment): RedirectResponse
    {
        if ($equipment->status === 'baja') {
            return back()->with('error', 'El activo ya se encuentra dado de baja.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $reason = $validated['reason'] ?? 'Baja por obsolescencia o daño irreparable';

        $oldStatus = $equipment->status;
        $equipment->update([
            'status' => 'baja',
            'available_stock' => 0,
            'notes' => trim($equipment->notes . "\n[BAJA LÓGICA " . now()->toDateTimeString() . "]: " . $reason),
        ]);

        AuditService::log(
            'Equipment',
            $equipment->id,
            'BAJA',
            "Baja lógica de activo {$equipment->inventory_code} (SN: {$equipment->serial_number}). Motivo: {$reason}",
            ['estado_anterior' => $oldStatus, 'motivo' => $reason],
            'advertencia'
        );

        return redirect()->route('equipment.index')->with('success', "El activo {$equipment->inventory_code} fue desactivado sin eliminarse del inventario.");
    }

    public function reactivate(Equipment $equipment): RedirectResponse
    {
        if ($equipment->status !== 'baja') {
            return back()->with('error', 'Solo pueden reactivarse activos dados de baja.');
        }

        $equipment->update([
            'status' => 'disponible',
            'available_stock' => max(1, (int) ($equipment->stock ?? 1)),
        ]);
        AuditService::log(
            'Equipment',
            $equipment->id,
            'REACTIVAR',
            "Reactivación de activo {$equipment->inventory_code} ({$equipment->name})",
            ['estado_anterior' => 'baja', 'estado_nuevo' => 'disponible'],
            'normal'
        );

        return redirect()->route('equipment.index')->with('success', "El activo {$equipment->inventory_code} fue reactivado y está disponible.");
    }

    /**
     * Exporta el catálogo filtrado en formato CSV para reportes de auditoría.
     */
    public function export(Request $request): StreamedResponse
    {
        $query = Equipment::with('category');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $items = $query->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="catalogo_activos_siga_' . date('Ymd_His') . '.csv"',
        ];

        return response()->stream(function () use ($items) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, ['ID Activo', 'Número de Serie', 'Nombre', 'Marca', 'Modelo', 'Categoría', 'Stock Disponible', 'Stock Total', 'Estatus', 'Condición Física', 'Ubicación', 'Fecha Adquisición']);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item->inventory_code,
                    $item->serial_number,
                    $item->name,
                    $item->brand,
                    $item->model,
                    $item->category->name ?? 'N/A',
                    $item->available_stock,
                    $item->stock,
                    strtoupper($item->status),
                    ucfirst($item->physical_condition),
                    $item->location,
                    $item->acquisition_date?->format('Y-m-d') ?? 'N/D',
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    private function applySearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $matches) use ($search) {
            $pattern = "%{$search}%";
            $matches->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(inventory_code) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(serial_number) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(brand) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(model) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(specifications) LIKE LOWER(?)', [$pattern])
                ->orWhereHas('category', fn (Builder $category) => $category
                    ->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(code) LIKE LOWER(?)', [$pattern]));
        });
    }
}

