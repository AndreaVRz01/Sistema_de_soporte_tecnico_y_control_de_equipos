@extends('layouts.public')

@section('title', 'Límite de solicitudes alcanzado')

@section('content')
<section class="w-full max-w-xl mx-auto py-10 sm:py-14">
    <div class="neu-raised rounded-2xl p-6 sm:p-8 space-y-5">
        <div class="flex items-start gap-4 border-b border-outline-variant/30 pb-4">
            <div class="neu-inset w-12 h-12 rounded-xl flex items-center justify-center text-error shrink-0">
                <span class="material-symbols-outlined text-2xl">hourglass_top</span>
            </div>
            <div>
                <p class="font-mono text-[11px] font-bold uppercase text-secondary dark:text-secondary-fixed">
                    Protección de envío (HTTP 429)
                </p>
                <h1 class="mt-1 font-headline text-2xl font-bold text-primary dark:text-surface">
                    Límite de notificaciones alcanzado
                </h1>
            </div>
        </div>

        <p class="font-body text-sm text-on-surface-variant dark:text-inverse-primary leading-relaxed">
            {{ $message ?? 'Se alcanzó el límite máximo de notificaciones permitidas para esta dirección de correo. Inténtalo nuevamente más tarde.' }}
        </p>

        <div class="pt-2 flex flex-wrap gap-3">
            <a href="{{ route('login') }}" class="neu-btn-primary inline-flex items-center gap-2 rounded-xl px-5 py-2.5 font-headline text-sm font-semibold">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Volver a iniciar sesión</span>
            </a>
            <a href="{{ route('public.catalog') }}" class="neu-btn-secondary inline-flex items-center gap-2 rounded-xl px-5 py-2.5 font-mono text-xs font-semibold">
                <span>Ir al catálogo</span>
            </a>
        </div>
    </div>
</section>
@endsection
