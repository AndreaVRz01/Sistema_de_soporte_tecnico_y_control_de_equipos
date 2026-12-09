<?php

namespace App\Http\Controllers;

use App\Models\MovimientoRefaccion;
use App\Models\Refaccion;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RefaccionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Refaccion::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($matches) use ($search) {
                $matches->where('nombre', 'like', "%{$search}%")
                    ->orWhere('codigo', 'like', "%{$search}%")
                    ->orWhere('compatibilidad', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $refacciones = $query->orderBy('nombre')->paginate(15)->withQueryString();
        $movimientos = MovimientoRefaccion::with(['refaccion', 'incident', 'usuario'])
            ->latest()
            ->take(20)
            ->get();

        $counts = [
            'total' => Refaccion::count(),
            'activa' => Refaccion::where('estado', 'activa')->count(),
            'inactiva' => Refaccion::where('estado', 'inactiva')->count(),
            'sin_stock' => Refaccion::where('estado', 'activa')->where('stock', 0)->count(),
            'stock' => Refaccion::sum('stock'),
        ];

        return view('private.refacciones.index', compact('refacciones', 'movimientos', 'counts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'codigo' => ['required', 'string', 'max:60', 'unique:refacciones,codigo'],
            'compatibilidad' => ['nullable', 'string', 'max:2000'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $refaccion = DB::transaction(function () use ($validated, $request): Refaccion {
            $refaccion = Refaccion::create($validated + ['estado' => 'activa']);

            if ($refaccion->stock > 0) {
                MovimientoRefaccion::create([
                    'refaccion_id' => $refaccion->id,
                    'user_id' => $request->user()->id,
                    'tipo' => 'entrada',
                    'cantidad' => $refaccion->stock,
                    'notas' => 'Existencia inicial',
                ]);
            }

            return $refaccion;
        });

        AuditService::log('Refaccion', $refaccion->id, 'CREAR', "Alta de refacción {$refaccion->codigo} - {$refaccion->nombre}", $validated);

        return redirect()->route('refacciones.index')->with('success', 'Refacción registrada correctamente.');
    }

    public function update(Request $request, Refaccion $refaccion): RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'codigo' => ['required', 'string', 'max:60', Rule::unique('refacciones', 'codigo')->ignore($refaccion->id)],
            'compatibilidad' => ['nullable', 'string', 'max:2000'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'estado' => ['required', 'in:activa,inactiva'],
        ]);

        $previousState = $refaccion->only(array_keys($validated));
        $refaccion->update($validated);

        AuditService::log('Refaccion', $refaccion->id, 'ACTUALIZAR', "Actualización de refacción {$refaccion->codigo}", [
            'antes' => $previousState,
            'despues' => $validated,
        ]);

        return redirect()->route('refacciones.index')->with('success', 'Datos de refacción actualizados.');
    }

    public function addStock(Request $request, Refaccion $refaccion): RedirectResponse
    {
        $validated = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notas' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request, $refaccion): void {
            $lockedRefaccion = Refaccion::query()->lockForUpdate()->findOrFail($refaccion->id);
            $lockedRefaccion->increment('stock', $validated['cantidad']);

            MovimientoRefaccion::create([
                'refaccion_id' => $lockedRefaccion->id,
                'user_id' => $request->user()->id,
                'tipo' => 'entrada',
                'cantidad' => $validated['cantidad'],
                'notas' => $validated['notas'] ?? 'Reposición de inventario',
            ]);
        });

        AuditService::log('Refaccion', $refaccion->id, 'ENTRADA_STOCK', "Entrada de {$validated['cantidad']} unidades a {$refaccion->codigo}", $validated);

        return redirect()->route('refacciones.index')->with('success', 'Existencia incrementada y movimiento registrado.');
    }
}
