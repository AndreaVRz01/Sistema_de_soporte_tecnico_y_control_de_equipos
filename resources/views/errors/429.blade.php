@extends('errors.layout')

@php
    $rawRetryAfter = $retryAfter ?? request()->header('Retry-After') ?? session('retryAfter');
    $retryAfterIsSeconds = is_int($rawRetryAfter) || (is_string($rawRetryAfter) && ctype_digit($rawRetryAfter));
    $parsedRetryAfter = $retryAfterIsSeconds
        ? (int) $rawRetryAfter
        : (is_string($rawRetryAfter) ? strtotime($rawRetryAfter) : false);
    $retryAfterSeconds = $parsedRetryAfter === false || $parsedRetryAfter === null
        ? 60
        : max(0, $retryAfterIsSeconds ? $parsedRetryAfter : $parsedRetryAfter - now()->timestamp);
    $retryAfterLabel = sprintf('%02d:%02d', intdiv($retryAfterSeconds, 60), $retryAfterSeconds % 60);
@endphp

@section('title', $title ?? 'Demasiadas solicitudes | SIGA-UPTEX')
@section('status-code', '429')
@section('heading', $title ?? 'Demasiadas solicitudes')
@section('message', $message ?? 'Se alcanzó el límite de solicitudes. Espera antes de volver a intentarlo.')

@section('details')
    <p>Podrás reintentar en <strong id="retry-countdown" data-retry-after="{{ $retryAfterSeconds }}" aria-live="polite">{{ $retryAfterLabel }}</strong>.</p>
@endsection

@section('actions')
    <button
        id="retry-again"
        type="button"
        data-url="{{ route('login') }}"
        @disabled($retryAfterSeconds > 0)
        aria-disabled="{{ $retryAfterSeconds > 0 ? 'true' : 'false' }}"
    >Reintentar</button>
    <a class="secondary" href="{{ route('public.home') }}">Ir al inicio</a>
@endsection

@section('scripts')
    <script>
        (() => {
            const countdown = document.getElementById('retry-countdown');
            const retryButton = document.getElementById('retry-again');

            if (!countdown || !retryButton) return;

            const parsedSeconds = Number(countdown.dataset.retryAfter);
            const initialSeconds = Number.isFinite(parsedSeconds) ? Math.max(0, parsedSeconds) : 60;
            const deadline = Date.now() + initialSeconds * 1000;
            const renderCountdown = () => {
                const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
                countdown.textContent = `${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`;

                if (remaining === 0) {
                    retryButton.disabled = false;
                    retryButton.setAttribute('aria-disabled', 'false');
                    clearInterval(timer);
                }
            };
            const timer = setInterval(renderCountdown, 250);

            retryButton.addEventListener('click', () => {
                if (!retryButton.disabled) window.location.assign(retryButton.dataset.url);
            });

            renderCountdown();
        })();
    </script>
@endsection
