<!DOCTYPE html>
<html class="light" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Crear cuenta | SIGA Enterprise</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:ital,wght@0,300..800;1,300..800&family=JetBrains+Mono:ital,wght@0,300..800;1,300..800&family=Space+Grotesk:wght@400..700&display=swap" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = { darkMode: 'class', theme: { extend: { colors: { primary:'#001a2b', 'primary-container':'#003049', secondary:'#835500', 'secondary-container':'#feb956', surface:'#fff8f7', 'surface-container':'#ffe9e7', 'surface-container-low':'#fff0ef', 'on-surface':'#410004', 'on-surface-variant':'#42474d', outline:'#72787e', 'outline-variant':'#c2c7cd', error:'#ba1a1a', 'error-container':'#ffdad6', 'on-error-container':'#93000a' }, fontFamily: { headline:['Space Grotesk','sans-serif'], body:['Hanken Grotesk','sans-serif'], mono:['JetBrains Mono','monospace'] } } } };
    </script>
    <style>
        .material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;line-height:1}
        .neu-raised{background:#fff8f7;box-shadow:-6px -6px 14px rgba(255,255,255,.95),6px 6px 16px rgba(0,48,73,.08);border:1px solid rgba(255,255,255,.8)}
        .neu-inset{background:#fff0ef;box-shadow:inset 3px 3px 6px rgba(0,48,73,.08),inset -3px -3px 6px rgba(255,255,255,.9);border:1px solid rgba(0,48,73,.06)}
        .dark .neu-raised{background:#001a2b;box-shadow:-4px -4px 12px rgba(255,243,176,.04),6px 6px 18px rgba(0,10,18,.7);border-color:rgba(224,159,62,.12)}
        .dark .neu-inset{background:#001422;box-shadow:inset 3px 3px 6px rgba(0,10,18,.8),inset -2px -2px 5px rgba(255,243,176,.03);border-color:rgba(0,0,0,.6)}
        .dark body{color:#eef4f7}.dark input,.dark textarea,.dark select{color-scheme:dark}
    </style>
</head>
<body class="min-h-screen bg-surface font-body text-on-surface antialiased dark:bg-primary dark:text-surface">
    <main class="mx-auto flex min-h-screen w-full max-w-3xl items-start justify-center px-4 py-8 sm:items-center sm:py-10">
        <div class="w-full space-y-5">
            <a href="{{ route('public.catalog') }}" class="mx-auto flex w-fit items-center gap-3 rounded-2xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-secondary" aria-label="Ir al catálogo público de SIGA">
                <span class="neu-raised flex h-14 w-14 items-center justify-center rounded-2xl text-primary-container dark:text-secondary-container">
                    <span class="material-symbols-outlined text-3xl" style="font-variation-settings:'FILL' 1">terminal</span>
                </span>
                <span class="font-headline text-xl font-bold text-primary dark:text-surface sm:text-2xl">SIGA Enterprise</span>
            </a>

            @if ($errors->any())
                <div class="neu-raised rounded-2xl border border-error/30 bg-error-container/40 px-5 py-4 text-sm text-on-error-container dark:text-red-200">
                    <p class="font-headline text-xs font-bold uppercase">Revisa los siguientes datos:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <section class="neu-raised overflow-hidden rounded-3xl">
                <div class="bg-primary-container px-6 py-6 text-white sm:px-8">
                    <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-secondary-container">Comunidad universitaria</span>
                    <h1 class="mt-2 font-headline text-2xl font-bold sm:text-3xl">Crea tu cuenta SIGA</h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/75">Completa tus datos. Un administrador, supervisor o encargado revisará la solicitud antes de habilitar el acceso.</p>
                </div>

                <form method="POST" action="{{ route('register.store') }}" class="space-y-5 p-6 sm:p-8">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1 sm:col-span-2">
                            <label for="register-name" class="font-mono text-xs font-bold text-primary dark:text-surface">Nombre completo *</label>
                            <input id="register-name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm dark:text-surface" />
                            @error('name')<p class="text-xs text-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1">
                            <label for="register-type" class="font-mono text-xs font-bold text-primary dark:text-surface">Tipo de usuario *</label>
                            <select id="register-type" name="user_type" required class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm dark:text-surface">
                                <option value="alumno" @selected(old('user_type', 'alumno') === 'alumno')>Alumno(a)</option>
                                <option value="docente" @selected(old('user_type') === 'docente')>Profesor(a)</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label id="register-id-label" for="register-id" class="font-mono text-xs font-bold text-primary dark:text-surface">Matrícula *</label>
                            <input id="register-id" name="institutional_id" value="{{ old('institutional_id') }}" maxlength="50" autocomplete="off" class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm font-mono dark:text-surface" />
                            <p id="register-id-help" class="text-[11px] text-outline">Requerida para validar el registro de estudiante.</p>
                            @error('institutional_id')<p class="text-xs text-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1">
                            <label for="register-email" class="font-mono text-xs font-bold text-primary dark:text-surface">Correo electrónico *</label>
                            <input id="register-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm dark:text-surface" />
                            @error('email')<p class="text-xs text-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1">
                            <label for="register-career" class="font-mono text-xs font-bold text-primary dark:text-surface">Carrera / departamento</label>
                            <input id="register-career" name="career_or_department" value="{{ old('career_or_department') }}" maxlength="255" class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm dark:text-surface" />
                        </div>
                        <div class="space-y-1">
                            <label for="register-phone" class="font-mono text-xs font-bold text-primary dark:text-surface">Teléfono</label>
                            <input id="register-phone" name="phone" value="{{ old('phone') }}" maxlength="25" autocomplete="tel" class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm dark:text-surface" />
                        </div>
                        <div class="space-y-1">
                            <label for="register-password" class="font-mono text-xs font-bold text-primary dark:text-surface">Contraseña (mínimo 8 caracteres) *</label>
                            <input id="register-password" type="password" name="password" required minlength="8" autocomplete="new-password" class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm dark:text-surface" />
                            @error('password')<p class="text-xs text-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1">
                            <label for="register-password-confirmation" class="font-mono text-xs font-bold text-primary dark:text-surface">Confirmar contraseña *</label>
                            <input id="register-password-confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="neu-inset w-full rounded-xl px-3 py-2.5 text-sm dark:text-surface" />
                        </div>
                    </div>

                    <div class="rounded-xl bg-surface-container-low p-3 text-xs leading-relaxed text-on-surface-variant dark:bg-primary-container dark:text-inverse-primary">
                        El registro no inicia una sesión automáticamente. Podrás ingresar una vez que tu solicitud sea aprobada.
                    </div>
                    <div class="flex flex-col-reverse justify-between gap-3 border-t border-outline-variant/40 pt-5 sm:flex-row sm:items-center">
                        <a href="{{ route('login') }}" class="text-center text-sm font-bold text-primary hover:underline dark:text-secondary-container">Ya tengo cuenta</a>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary-container px-6 py-3 font-mono text-xs font-bold uppercase tracking-wider text-white transition hover:bg-primary">
                            <span class="material-symbols-outlined text-base">person_add</span> Enviar para aprobación
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </main>
    <script>
        const registrationType=document.getElementById('register-type'),registrationId=document.getElementById('register-id'),registrationIdLabel=document.getElementById('register-id-label'),registrationIdHelp=document.getElementById('register-id-help');
        function updateRegistrationIdRequirement(){const isStudent=registrationType.value==='alumno';registrationId.required=isStudent;registrationIdLabel.textContent=isStudent?'Matrícula *':'Matrícula / clave institucional (opcional)';registrationIdHelp.textContent=isStudent?'Requerida para validar el registro de estudiante.':'No es necesaria para profesores; puedes dejarla vacía.'}
        registrationType.addEventListener('change',updateRegistrationIdRequirement);updateRegistrationIdRequirement();
        const savedTheme=localStorage.getItem('siga_theme')||localStorage.getItem('theme');if(savedTheme==='dark')document.documentElement.classList.add('dark');
    </script>
</body>
</html>
