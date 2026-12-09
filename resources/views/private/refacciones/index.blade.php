@extends('layouts.app')

@section('title', 'Inventario de Refacciones')

@section('header')
    <div>
        <h1 class="font-headline text-xl sm:text-2xl font-bold text-primary dark:text-surface tracking-tight">Inventario de Refacciones</h1>
        <p class="font-body text-xs text-on-surface-variant dark:text-inverse-primary mt-1">Existencias, compatibilidad y movimientos de almacén.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('equipment.index') }}" class="neu-btn-secondary px-3.5 py-2 rounded-xl font-mono text-xs font-bold text-secondary flex items-center gap-1.5">
            <span class="material-symbols-outlined text-base">inventory_2</span>
            <span>Activos</span>
        </a>
        <button type="button" onclick="document.getElementById('registro-refaccion').scrollIntoView({behavior:'smooth', block:'center'})" class="neu-btn-primary px-4 py-2 rounded-xl font-headline font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-base">add_box</span>
            <span>+ Registrar Refacción</span>
        </button>
    </div>
@endsection

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    @if (session('success'))
        <div role="status" class="rounded-xl border border-emerald-500/30 bg-emerald-50 dark:bg-emerald-900/20 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-error/30 bg-error-container/40 px-4 py-3 text-sm text-error dark:text-red-200">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <a href="{{ route('refacciones.index') }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ !request('estado') ? 'border-2 border-secondary' : '' }}">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Total refacciones</span>
            <span class="font-headline text-xl font-bold text-primary dark:text-surface mt-1">{{ $counts['total'] }} <span class="font-mono text-[10px] font-normal text-outline">({{ $counts['stock'] }} u.)</span></span>
        </a>
        <a href="{{ route('refacciones.index', ['estado' => 'activa']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('estado') === 'activa' ? 'border-2 border-emerald-500' : '' }}">
            <span class="font-mono text-[10px] text-emerald-700 dark:text-emerald-400 uppercase font-semibold">Activas</span>
            <span class="font-headline text-xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $counts['activa'] }}</span>
        </a>
        <a href="{{ route('refacciones.index', ['estado' => 'inactiva']) }}" class="neu-raised rounded-xl p-3 flex flex-col justify-between transition-transform active:scale-95 {{ request('estado') === 'inactiva' ? 'border-2 border-outline' : '' }}">
            <span class="font-mono text-[10px] text-outline uppercase font-semibold">Inactivas</span>
            <span class="font-headline text-xl font-bold text-outline mt-1">{{ $counts['inactiva'] }}</span>
        </a>
        <div class="neu-raised rounded-xl p-3 flex flex-col justify-between">
            <span class="font-mono text-[10px] text-error uppercase font-semibold">Agotadas activas</span>
            <span class="font-headline text-xl font-bold text-error mt-1">{{ $counts['sin_stock'] }}</span>
        </div>
        <div class="neu-raised rounded-xl p-3 flex flex-col justify-between">
            <span class="font-mono text-[10px] text-secondary uppercase font-semibold">Existencia total</span>
            <span class="font-headline text-xl font-bold text-secondary mt-1">{{ $counts['stock'] }} <span class="font-mono text-[10px] font-normal text-outline">unidades</span></span>
        </div>
    </div>

    <div class="neu-raised rounded-2xl p-4">
        <form method="GET" action="{{ route('refacciones.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-7 relative neu-inset rounded-xl flex items-center px-3 py-2">
                <span class="material-symbols-outlined text-secondary mr-2 text-lg">search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nombre, código, compatibilidad o descripción..." aria-label="Buscar refacciones" class="w-full bg-transparent border-0 font-body text-xs text-on-surface dark:text-surface focus:outline-none focus:ring-0 p-0" />
            </div>
            <div class="sm:col-span-3">
                <select name="estado" class="neu-inset w-full px-3 py-2 rounded-xl font-body text-xs text-on-surface dark:text-surface border-0 focus:ring-1 focus:ring-secondary">
                    <option value="">Todos los estados</option>
                    <option value="activa" @selected(request('estado') === 'activa')>Activas</option>
                    <option value="inactiva" @selected(request('estado') === 'inactiva')>Inactivas</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="w-full neu-btn-primary py-2 px-3 rounded-xl font-headline text-xs font-semibold">Filtrar</button>
                @if(request()->hasAny(['search','estado']))
                    <a href="{{ route('refacciones.index') }}" class="neu-btn-secondary p-2 rounded-xl text-outline hover:text-error" title="Limpiar filtros"><span class="material-symbols-outlined text-base">filter_alt_off</span></a>
                @endif
            </div>
        </form>
    </div>

    <section id="registro-refaccion" class="neu-raised rounded-2xl p-5 space-y-4">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-secondary">add_box</span>
            <h2 class="font-headline text-base font-bold text-primary dark:text-surface">Registrar refacción</h2>
        </div>
        <form method="POST" action="{{ route('refacciones.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            @csrf
            <label class="md:col-span-3 space-y-1">
                <span class="font-mono text-[10px] font-bold uppercase text-outline">Nombre / pieza</span>
                <input name="nombre" value="{{ old('nombre') }}" required maxlength="150" class="neu-inset w-full rounded-lg px-3 py-2 text-sm" />
            </label>
            <label class="md:col-span-2 space-y-1">
                <span class="font-mono text-[10px] font-bold uppercase text-outline">Código / SKU</span>
                <input name="codigo" value="{{ old('codigo') }}" required maxlength="60" class="neu-inset w-full rounded-lg px-3 py-2 text-sm" />
            </label>
            <label class="md:col-span-3 space-y-1">
                <span class="font-mono text-[10px] font-bold uppercase text-outline">Compatibilidad de equipo</span>
                <input name="compatibilidad" value="{{ old('compatibilidad') }}" maxlength="2000" placeholder="Marca, modelo o familia compatible" class="neu-inset w-full rounded-lg px-3 py-2 text-sm" />
            </label>
            <label class="md:col-span-2 space-y-1">
                <span class="font-mono text-[10px] font-bold uppercase text-outline">Existencia inicial</span>
                <input type="number" name="stock" value="{{ old('stock', 0) }}" required min="0" max="1000000" class="neu-inset w-full rounded-lg px-3 py-2 text-sm" />
            </label>
            <label class="md:col-span-2 space-y-1">
                <span class="font-mono text-[10px] font-bold uppercase text-outline">Descripción</span>
                <input name="descripcion" value="{{ old('descripcion') }}" maxlength="2000" class="neu-inset w-full rounded-lg px-3 py-2 text-sm" />
            </label>
            <div class="md:col-span-12 flex justify-end">
                <button type="submit" class="neu-btn-primary rounded-xl px-4 py-2 font-headline text-xs font-semibold">Registrar refacción</button>
            </div>
        </form>
    </section>

    <section class="neu-raised rounded-2xl overflow-hidden">
        <div class="flex items-center justify-between gap-3 p-5 border-b border-outline-variant/30">
            <div>
                <h2 class="font-headline text-base font-bold text-primary dark:text-surface">Piezas registradas</h2>
                <p class="font-mono text-[10px] text-outline mt-1">El stock solo disminuye al surtir una solicitud de ticket.</p>
            </div>
            <span class="rounded-full neu-inset px-3 py-1 font-mono text-xs font-bold text-secondary">{{ $refacciones->total() }} piezas</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-xs">
                <thead class="bg-surface-container-low dark:bg-primary-container/50">
                    <tr class="font-mono text-[10px] uppercase text-secondary">
                        <th class="p-3">Pieza / SKU</th>
                        <th class="p-3">Compatibilidad</th>
                        <th class="p-3">Existencia</th>
                        <th class="p-3">Estado</th>
                        <th class="p-3">Datos y estado</th>
                        <th class="p-3">Entrada de stock</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse ($refacciones as $refaccion)
                        <tr class="align-top">
                            <td class="p-3">
                                <p class="font-headline font-bold text-primary dark:text-surface">{{ $refaccion->nombre }}</p>
                                <p class="font-mono text-[10px] text-outline">{{ $refaccion->codigo }}</p>
                                @if ($refaccion->descripcion)
                                    <p class="mt-1 text-on-surface-variant dark:text-inverse-primary">{{ $refaccion->descripcion }}</p>
                                @endif
                            </td>
                            <td class="p-3 text-on-surface-variant dark:text-inverse-primary">{{ $refaccion->compatibilidad ?: 'Sin especificar' }}</td>
                            <td class="p-3">
                                <span class="font-headline text-lg font-bold {{ $refaccion->stock > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-error' }}">{{ $refaccion->stock }}</span>
                                <span class="block font-mono text-[10px] text-outline">unidades</span>
                            </td>
                            <td class="p-3">
                                <span class="rounded-full px-2.5 py-1 font-mono text-[10px] font-bold {{ $refaccion->estado === 'activa' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                    {{ $refaccion->estado === 'activa' ? 'Activa' : 'Inactiva' }}
                                </span>
                                @if ($refaccion->estado === 'activa' && $refaccion->stock === 0)
                                    <span class="block mt-1 font-mono text-[10px] text-error">Agotada</span>
                                @endif
                            </td>
                            <td class="p-3">
                                <form method="POST" action="{{ route('refacciones.update', $refaccion) }}" class="space-y-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="nombre" value="{{ $refaccion->nombre }}" required maxlength="150" aria-label="Nombre de {{ $refaccion->codigo }}" class="neu-inset w-full rounded-lg px-2 py-1.5" />
                                    <input name="codigo" value="{{ $refaccion->codigo }}" required maxlength="60" aria-label="Código de {{ $refaccion->nombre }}" class="neu-inset w-full rounded-lg px-2 py-1.5 font-mono" />
                                    <input name="compatibilidad" value="{{ $refaccion->compatibilidad }}" maxlength="2000" aria-label="Compatibilidad de {{ $refaccion->nombre }}" placeholder="Compatibilidad" class="neu-inset w-full rounded-lg px-2 py-1.5" />
                                    <input name="descripcion" value="{{ $refaccion->descripcion }}" maxlength="2000" aria-label="Descripción de {{ $refaccion->nombre }}" placeholder="Descripción" class="neu-inset w-full rounded-lg px-2 py-1.5" />
                                    <select name="estado" aria-label="Estado de {{ $refaccion->nombre }}" class="neu-inset w-full rounded-lg px-2 py-1.5">
                                        <option value="activa" @selected($refaccion->estado === 'activa')>Activa</option>
                                        <option value="inactiva" @selected($refaccion->estado === 'inactiva')>Inactiva</option>
                                    </select>
                                    <button type="submit" class="neu-btn-secondary rounded-lg px-3 py-1.5 font-mono text-[10px] font-bold text-secondary">Guardar cambios</button>
                                </form>
                            </td>
                            <td class="p-3">
                                <form method="POST" action="{{ route('refacciones.stock', $refaccion) }}" class="space-y-2">
                                    @csrf
                                    <label class="block font-mono text-[10px] text-outline">Cantidad a ingresar</label>
                                    <input type="number" name="cantidad" required min="1" max="1000000" class="neu-inset w-full rounded-lg px-2 py-1.5" />
                                    <input name="notas" maxlength="500" placeholder="Nota de recepción" class="neu-inset w-full rounded-lg px-2 py-1.5" />
                                    <button type="submit" class="neu-btn-primary rounded-lg px-3 py-1.5 font-mono text-[10px] font-bold">Registrar entrada</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-outline">Aún no hay refacciones registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $refacciones->links() }}</div>
    </section>

    <section class="neu-raised rounded-2xl overflow-hidden">
        <div class="p-5 border-b border-outline-variant/30">
            <h2 class="font-headline text-base font-bold text-primary dark:text-surface">Movimientos recientes</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] text-left text-xs">
                <thead class="bg-surface-container-low dark:bg-primary-container/50">
                    <tr class="font-mono text-[10px] uppercase text-secondary">
                        <th class="p-3">Fecha</th>
                        <th class="p-3">Refacción</th>
                        <th class="p-3">Movimiento</th>
                        <th class="p-3">Cantidad</th>
                        <th class="p-3">Ticket / Operador</th>
                        <th class="p-3">Nota</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse ($movimientos as $movimiento)
                        <tr>
                            <td class="p-3 font-mono text-[10px] text-outline">{{ $movimiento->created_at->format('d/m/Y H:i') }}</td>
                            <td class="p-3 font-semibold text-primary dark:text-surface">{{ $movimiento->refaccion->nombre }} <span class="font-mono text-[10px] text-outline">{{ $movimiento->refaccion->codigo }}</span></td>
                            <td class="p-3">{{ $movimiento->tipo === 'entrada' ? 'Entrada' : 'Salida' }}</td>
                            <td class="p-3 font-mono font-bold">{{ $movimiento->cantidad }}</td>
                            <td class="p-3">{{ $movimiento->incident?->ticket_code ?? 'Inventario' }}<span class="block text-[10px] text-outline">{{ $movimiento->usuario->name }}</span></td>
                            <td class="p-3 text-on-surface-variant dark:text-inverse-primary">{{ $movimiento->notas }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-outline">No hay movimientos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
