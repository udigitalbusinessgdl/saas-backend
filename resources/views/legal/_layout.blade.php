{{--
    Layout para documentos legales públicos (/legal/*).
    Tipografía limpia, navegación entre los 3 documentos, y header fijo
    con marca + versión/vigencia. No requiere auth.
--}}
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="index,follow">
    <title>@yield('title') — {{ config('legal.brand_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Tipografía de prosa para los documentos legales. Evita depender
           de @tailwindcss/typography para no agregar deps por una sola vista. */
        .legal-prose { color: rgb(51 65 85); line-height: 1.7; }
        .legal-prose h2 {
            color: rgb(15 23 42); font-size: 1.25rem; font-weight: 600;
            margin-top: 2.5rem; margin-bottom: 0.75rem;
            letter-spacing: -0.01em; scroll-margin-top: 5rem;
        }
        .legal-prose h3 {
            color: rgb(15 23 42); font-size: 1rem; font-weight: 600;
            margin-top: 1.75rem; margin-bottom: 0.5rem; scroll-margin-top: 5rem;
        }
        .legal-prose p { margin: 0.75rem 0; }
        .legal-prose ul { list-style: disc; padding-left: 1.25rem; margin: 0.75rem 0; }
        .legal-prose ol { list-style: decimal; padding-left: 1.5rem; margin: 0.75rem 0; }
        .legal-prose li { margin: 0.35rem 0; }
        .legal-prose strong { color: rgb(15 23 42); font-weight: 600; }
        .legal-prose a { color: rgb(124 58 237); text-decoration: underline;
                         text-underline-offset: 2px; }
        .legal-prose a:hover { color: rgb(109 40 217); }
        .legal-prose code {
            background: rgb(241 245 249); padding: 0.1rem 0.35rem;
            border-radius: 0.25rem; font-size: 0.85em;
        }
        .legal-prose hr { border-color: rgb(226 232 240); margin: 2rem 0; }
        /* Bloque de cita (advertencias / notas) */
        .legal-prose .legal-note {
            border-left: 3px solid rgb(167 139 250);
            background: rgb(245 243 255);
            padding: 0.75rem 1rem;
            border-radius: 0 0.5rem 0.5rem 0;
            margin: 1rem 0;
            font-size: 0.9em;
        }
    </style>
</head>
<body class="h-full antialiased text-slate-900 bg-slate-50">

    {{-- Header con marca y nav entre documentos --}}
    <header class="sticky top-0 z-10 bg-white/85 backdrop-blur border-b border-slate-200">
        <div class="max-w-3xl mx-auto px-6 py-3 flex items-center justify-between gap-6">
            <a href="{{ config('legal.app_url') }}"
               class="flex items-center gap-2 text-slate-900 font-semibold tracking-tight">
                <span class="w-7 h-7 rounded-lg bg-violet-600 text-white text-sm
                             font-bold flex items-center justify-center">U</span>
                {{ config('legal.brand_name') }}
            </a>
            <nav class="flex items-center gap-1 text-sm">
                @php
                    $tabs = [
                        'legal.terms'    => 'Términos',
                        'legal.privacy'  => 'Privacidad',
                        'legal.cookies'  => 'Cookies',
                    ];
                @endphp
                @foreach ($tabs as $route => $label)
                    @php $active = request()->routeIs($route); @endphp
                    <a href="{{ route($route) }}"
                       class="px-3 py-1.5 rounded-md transition-colors
                              {{ $active
                                  ? 'bg-violet-50 text-violet-700 font-medium'
                                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-6 py-10 sm:py-14">

        {{-- Título + meta de vigencia --}}
        <div class="mb-8">
            <h1 class="text-3xl font-semibold tracking-tight text-slate-900">
                @yield('title')
            </h1>
            <p class="mt-2 text-sm text-slate-500">
                Versión <strong class="text-slate-700">{{ config('legal.version') }}</strong>
                · Vigente desde
                <time datetime="{{ config('legal.effective_date') }}">
                    {{ \Carbon\Carbon::parse(config('legal.effective_date'))->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}
                </time>
            </p>
        </div>

        <article class="legal-prose">
            @yield('content')
        </article>

        <hr class="my-12 border-slate-200">

        <footer class="text-xs text-slate-500 space-y-2">
            <p>
                ¿Dudas sobre este documento? Escribe a
                <a href="mailto:{{ config('legal.contact_email') }}"
                   class="text-violet-600 hover:text-violet-700 underline">
                    {{ config('legal.contact_email') }}
                </a>.
            </p>
            <p>
                © {{ date('Y') }} {{ config('legal.entity_name') }}.
                Operador del servicio <strong>{{ config('legal.brand_name') }}</strong>.
            </p>
        </footer>
    </main>

</body>
</html>
