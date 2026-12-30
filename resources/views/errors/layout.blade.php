<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', 'SIGA-UPTEX')</title>
    <style>
        :root {
            color-scheme: light dark;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #fff8f7;
            color: #001a2b;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; }
        main { display: grid; min-height: 100vh; place-items: center; padding: 1.5rem; }
        .error-panel {
            width: min(100%, 38rem);
            padding: clamp(1.5rem, 5vw, 3rem);
            border: 1px solid #c2c7cd;
            border-radius: 1.25rem;
            background: #fff;
        }
        .error-icon {
            display: grid;
            width: 3rem;
            height: 3rem;
            place-items: center;
            border-radius: 1rem;
            background: #fff0ef;
            color: #835500;
        }
        .error-icon svg { width: 1.75rem; height: 1.75rem; }
        .error-code { margin: 1.5rem 0 .25rem; color: #835500; font-size: .75rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        h1 { margin: 0; font-size: clamp(1.5rem, 4vw, 2rem); }
        .error-message { margin: 1rem 0; line-height: 1.6; }
        .error-details { margin-top: 1rem; }
        .error-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.5rem; }
        .error-actions a, .error-actions button {
            display: inline-flex;
            min-height: 2.75rem;
            align-items: center;
            justify-content: center;
            padding: .65rem 1rem;
            border: 1px solid #003049;
            border-radius: .75rem;
            background: #003049;
            color: #fff;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .error-actions .secondary { background: transparent; color: #003049; }
        .error-actions button:disabled { cursor: not-allowed; opacity: .55; }
        .error-actions a:focus-visible, .error-actions button:focus-visible { outline: 3px solid #feb956; outline-offset: 3px; }
        @media (prefers-color-scheme: dark) {
            :root { background: #001a2b; color: #fff8f7; }
            .error-panel { border-color: #365064; background: #082338; }
            .error-icon { background: #003049; color: #ffddb4; }
            .error-actions .secondary { color: #fff8f7; }
        }
    </style>
</head>
<body>
<main>
    <section class="error-panel" aria-labelledby="error-heading">
        <div class="error-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 8v5m0 3h.01"></path>
            </svg>
        </div>
        <p class="error-code">HTTP @yield('status-code')</p>
        <h1 id="error-heading">@yield('heading')</h1>
        <p class="error-message">@yield('message')</p>
        <div class="error-details">@yield('details')</div>
        <nav class="error-actions" aria-label="Acciones disponibles">
            @yield('actions')
        </nav>
    </section>
</main>
@yield('scripts')
</body>
</html>
