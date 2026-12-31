<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\EquipmentKit;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Rules\ValidLoanSchedule;
use App\Services\AuditService;
use App\Services\EquipmentSearchService;
use App\Services\KitInventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    /**
     * Nombres amigables para las categorías (sin tecnicismos).
     * Se usan en sugerencias y en la vista del catálogo.
     */
    public static array $friendlyCategoryNames = [
        'LAP'  => 'Laptops y Computadoras',
        'PROY' => 'Proyectores y Pantallas',
        'AUD'  => 'Bocinas y Micrófonos',
        'RED'  => 'Redes y Conectividad',
        'PER'  => 'Accesorios y Periféricos',
    ];

    /**
     * Muestra el portal público de consulta de activos y catálogo institucional.
     */
    public function index(Request $request, EquipmentSearchService $searchService, KitInventoryService $kitInventory): View|JsonResponse
    {
        $isInternalCatalog = $request->routeIs('portal.catalog');
        $showInventoryCounts = $isInternalCatalog && Auth::check();
        $catalogRoute = $isInternalCatalog ? 'portal.catalog' : 'public.catalog';
        $includeUnavailable = $request->boolean('include_unavailable');
        $catCode = $request->input('category');
        $isKitsFilter = $catCode === 'KITS';

        $query = ($includeUnavailable
            ? Equipment::query()->where('status', '!=', 'baja')
            : Equipment::available()
        )->with('category');
        $isFuzzySearch = false;

        // 1. Filtro por Categoría
        if (is_string($catCode) && $catCode !== '' && !$isKitsFilter) {
            $query->whereHas('category', function ($cq) use ($catCode) {
                $cq->where('code', $catCode);

                if (ctype_digit($catCode)) {
                    $cq->orWhere('id', (int) $catCode);
                }
            });
        }

        // 2. Filtro de búsqueda por datos del activo y su categoría.
        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        if ($search !== '' && !$isKitsFilter) {
            $exactQuery = clone $query;
            $this->applySearch($exactQuery, $search);

            if ($exactQuery->exists()) {
                $query = $exactQuery;
            } else {
                $similar = $searchService->similar($search, availableOnly: !$includeUnavailable);
                $query->whereIn('id', $similar->pluck('id'));
                $isFuzzySearch = $similar->isNotEmpty() && $query->exists();
            }
        }

        if ($isKitsFilter) {
            $query->whereRaw('1 = 0');
        }

        $perPage = in_array((int) $request->input('per_page', 12), [6, 12], true)
            ? (int) $request->input('per_page', 12)
            : 12;

        $equipment = $query->latest()
            ->paginate($perPage)
            ->withQueryString();

        $categories = Category::where('is_active', true)
            ->withCount(['equipment', 'availableEquipment'])
            ->withSum('availableEquipment as available_stock_sum', 'available_stock')
            ->get();
        $availableEquipmentCount = (int) Equipment::available()->sum('available_stock');
        $friendlyNames = self::$friendlyCategoryNames;

        $allKits = EquipmentKit::where('is_active', true)
            ->with(['items.equipment', 'items.category'])
            ->orderBy('name')
            ->get();
        $kitEvaluations = $kitInventory->evaluateMany($allKits);
        $availableKitsCount = $kitEvaluations->filter(fn (array $eval): bool => $eval['is_available'])->count();
        $totalKitsCount = $allKits->count();

        $showKitsSection = $isKitsFilter || !is_string($catCode) || $catCode === '';
        $kits = $showKitsSection
            ? $allKits->filter(function (EquipmentKit $kit) use ($search): bool {
                if ($search === '') {
                    return true;
                }
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $kit->name,
                    $kit->code,
                    $kit->description ?? '',
                    $kit->items->pluck('label')->implode(' '),
                ]));

                return str_contains($haystack, $needle);
            })->values()
            : collect();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('public.partials.catalog-equipment', compact(
                    'equipment',
                    'friendlyNames',
                    'isInternalCatalog',
                    'showInventoryCounts',
                    'catalogRoute'
                ))->render(),
            ]);
        }

        return view('public.catalog', compact(
            'equipment',
            'categories',
            'availableEquipmentCount',
            'friendlyNames',
            'isFuzzySearch',
            'isInternalCatalog',
            'showInventoryCounts',
            'catalogRoute',
            'kits',
            'kitEvaluations',
            'availableKitsCount',
            'totalKitsCount',
            'isKitsFilter',
            'includeUnavailable'
        ));
    }

    /**
     * Endpoint AJAX: devuelve sugerencias de búsqueda en tiempo real.
     * GET /catalogo/sugerencias?q=laptop
     */
    public function suggestions(Request $request, EquipmentSearchService $searchService): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);
        $q = trim($validated['q'] ?? '');

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $category = trim($validated['category'] ?? '');
        $categoryId = $category === ''
            ? null
            : (is_numeric($category)
                ? (int) $category
                : (Category::where('code', $category)->value('id') ?? -1));
        $exactQuery = Equipment::available()->with('category');
        if ($category !== '') {
            $exactQuery->whereHas('category', function (Builder $query) use ($category) {
                $query->where('code', $category);

                if (ctype_digit($category)) {
                    $query->orWhere('id', (int) $category);
                }
            });
        }
        $this->applySearch($exactQuery, $q);
        $exact = $exactQuery->orderBy('name')->limit(8)->get();
        $similar = $exact->isEmpty()
            ? $searchService->similar(
                $q,
                availableOnly: true,
                categoryId: $categoryId
            )
            : collect();

        $results = $exact->concat($similar)->take(8)
            ->map(fn ($item) => [
                'id'             => $item->id,
                'name'           => $item->name,
                'brand'          => $item->brand,
                'model'          => $item->model,
                'inventory_code' => $item->inventory_code,
                'category_name'  => self::$friendlyCategoryNames[$item->category?->code ?? ''] ?? ($item->category?->name ?? 'Equipo'),
                'category_code'  => $item->category?->code ?? '',
                'is_similar'     => !$exact->contains('id', $item->id),
            ]);

        return response()->json($results);
    }

    private function applySearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $matches) use ($search) {
            $pattern = "%{$search}%";
            $matches->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(brand) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(model) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(inventory_code) LIKE LOWER(?)', [$pattern])
                ->orWhereRaw('LOWER(specifications) LIKE LOWER(?)', [$pattern])
                ->orWhereHas('category', fn (Builder $category) => $category
                    ->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(code) LIKE LOWER(?)', [$pattern]));
        });
    }

    /**
     * Ficha técnica pública de un activo.
     */
    public function show(Equipment $equipment): JsonResponse
    {
        $equipment->load('category');

        $payload = [
            'id' => $equipment->id,
            'name' => $equipment->name,
            'inventory_code' => $equipment->inventory_code,
            'brand' => $equipment->brand,
            'model' => $equipment->model,
            'specifications' => $equipment->specifications,
            'status' => $equipment->status,
            'physical_condition' => $equipment->physical_condition,
            'location' => $equipment->location,
            'category_name' => $equipment->category->name ?? 'General',
        ];

        if (Auth::check()) {
            $payload['stock'] = $equipment->stock;
            $payload['available_stock'] = $equipment->available_stock;
        }

        return response()->json($payload);
    }

    /**
     * Permite a un miembro de la comunidad universitaria solicitar un préstamo desde el catálogo público.
     */
    public function requestLoan(Request $request, KitInventoryService $kitInventory): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof User
                && $user->isUsuario()
                && $user->status === 'activo'
                && $user->registration_status === User::REGISTRATION_APPROVED,
            403
        );

        $validated = $request->validate([
            'kit_id' => ['nullable', 'integer', 'exists:equipment_kits,id'],
            'equipment_id' => ['required_without:kit_id', 'nullable', 'exists:equipment,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'purpose' => ['required', 'string', 'max:500'],
            'expected_return_date' => ['required', 'date', new ValidLoanSchedule()],
            'location_of_use' => ['nullable', 'string', 'max:120'],
        ], [
            'equipment_id.required_without' => 'Seleccione el activo o kit deseado.',
            'expected_return_date.required' => 'Debe seleccionar una fecha y hora de devolución.',
            'expected_return_date.date' => 'La fecha y hora de devolución no tiene un formato válido.',
        ]);

        if (!$user->canBorrow()) {
            return back()->withInput()->with('error', "Tu cuenta está bloqueada por sanciones (4/4 advertencias o bloqueo directo). Solicitud denegada.");
        }

        // Generar folio de solicitud
        $year = date('Y');
        $nextNumber = Loan::whereYear('created_at', $year)->count() + 1;
        $folio = "PR-{$year}-" . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
        $quantity = (int) ($validated['quantity'] ?? 1);
        $kitId = $validated['kit_id'] ?? null;

        DB::beginTransaction();
        try {
            $kit = $kitId ? EquipmentKit::with('items')->lockForUpdate()->findOrFail($kitId) : null;
            $allocatedItems = [];

            if ($kit) {
                $allocatedItems = $kitInventory->reserveKitUnits($kit, 'reservado');
            } else {
                $equipment = Equipment::available()->lockForUpdate()->find($validated['equipment_id']);
                if (!$equipment || (int) $equipment->available_stock < $quantity) {
                    DB::rollBack();
                    return back()->withInput()->with('error', 'El equipo seleccionado ya no tiene stock disponible para préstamo.');
                }

                $equipment->reserveUnits($quantity, 'reservado');
                $allocatedItems[] = [
                    'equipment' => $equipment->fresh(),
                    'quantity' => $quantity,
                ];
            }

            $loan = Loan::create([
                'folio' => $folio,
                'user_id' => $user->id,
                'equipment_kit_id' => $kit?->id,
                'purpose' => $validated['purpose'],
                'location_of_use' => $validated['location_of_use'] ?? 'Campus Universitario',
                'request_date' => now(),
                'expected_return_date' => $validated['expected_return_date'],
                'status' => 'solicitado',
                'observations' => $kit
                    ? "Solicitud de kit ({$kit->name}) generada desde el catálogo institucional."
                    : 'Solicitud generada a través del portal público institucional.',
            ]);

            foreach ($allocatedItems as $allocation) {
                /** @var Equipment $itemEquipment */
                $itemEquipment = $allocation['equipment'];
                $itemQuantity = (int) $allocation['quantity'];

                LoanItem::create([
                    'loan_id' => $loan->id,
                    'equipment_id' => $itemEquipment->id,
                    'quantity' => $itemQuantity,
                    'condition_on_loan' => $itemEquipment->physical_condition,
                    'accessories_included' => $kit ? "Kit: {$kit->name}" : 'Equipamiento estándar del activo',
                    'notes_on_loan' => $kit ? "Componente de {$kit->name}" : 'Solicitud web',
                ]);
            }

            DB::commit();

            $codesList = collect($allocatedItems)->map(fn (array $a) => $a['equipment']->inventory_code)->implode(', ');
            AuditService::log(
                'Loan',
                $loan->id,
                'PRESTAMO_WEB_SOLICITADO',
                $kit
                    ? "Solicitud de préstamo de kit {$kit->name} ({$loan->folio}) registrada por {$user->name} [{$codesList}]"
                    : "Solicitud de préstamo web {$loan->folio} registrada por {$user->name} para activo {$codesList}",
                ['folio' => $loan->folio, 'solicitante' => $user->name, 'equipos' => $codesList, 'kit_id' => $kit?->id],
                'normal',
                $user->id
            );
            app(\App\Services\ActivityLogService::class)->record($user, 'prestamo.solicitado', $loan, [
                'folio' => $loan->folio,
                'equipment_kit_id' => $kit?->id,
                'equipment_id' => $allocatedItems[0]['equipment']->id ?? null,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'folio' => $loan->folio,
                    'message' => "Su solicitud con folio {$loan->folio} fue registrada. Presente su credencial en ventanilla una vez autorizada.",
                ]);
            }

            $catalogRoute = $request->routeIs('portal.catalog.request') ? 'portal.catalog' : 'public.catalog';

            return redirect()->route($catalogRoute)->with('success', "¡Solicitud recibida! Folio asignado: {$loan->folio}. Acuda a ventanilla una vez aprobada.");
        } catch (ValidationException $e) {
            DB::rollBack();
            $message = collect($e->errors())->flatten()->first() ?? 'El kit seleccionado no está completo en este momento.';
            return back()->withInput()->with('error', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->withInput()->with('error', 'Error al procesar la solicitud: ' . $e->getMessage());
        }
    }
}

