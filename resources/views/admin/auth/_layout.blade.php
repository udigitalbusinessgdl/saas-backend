{{--
    Layout compartido para vistas de autenticación del SaaS (login, forgot, reset).
    Branding fijo del SaaS (Udigital) — el login admin es central, no por tenant,
    así que no se puede mostrar el nombre del tenant aquí. El nombre del tenant
    aparece después del login (chrome del panel ya autenticado).
--}}
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') — Udigital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full antialiased text-slate-900 bg-white">

    <div class="min-h-full lg:flex">

        {{-- ── Panel izquierdo (marketing/branding) ─────────────────────────
             Oculto en < lg porque en pantallas pequeñas roba espacio al form
             sin aportar utilidad. En lg+ ocupa ~40% y refuerza la marca.    --}}
        <aside class="hidden lg:flex lg:w-2/5 xl:w-1/2
                      relative overflow-hidden
                      bg-slate-900 text-white
                      flex-col justify-between
                      p-12 xl:p-16">

            {{-- Gradient blobs decorativos (puramente visuales) --}}
            <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
                <div class="absolute -top-32 -left-32 w-96 h-96 rounded-full
                            bg-violet-600/30 blur-3xl"></div>
                <div class="absolute -bottom-32 -right-20 w-[28rem] h-[28rem] rounded-full
                            bg-indigo-500/20 blur-3xl"></div>
                <div class="absolute top-1/3 right-1/4 w-72 h-72 rounded-full
                            bg-fuchsia-500/10 blur-3xl"></div>
            </div>

            {{-- Logo (top-left) --}}
            <div class="relative flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 ring-1 ring-white/20
                            backdrop-blur flex items-center justify-center
                            text-white font-bold text-lg">U</div>
                <span class="text-lg font-semibold tracking-tight">Udigital</span>
            </div>

            {{-- Mensaje principal (centro-bajo) --}}
            <div class="relative space-y-6 max-w-md">
                <h2 class="text-3xl xl:text-4xl font-semibold leading-tight tracking-tight">
                    El back-office para tu pastelería.
                </h2>
                <p class="text-slate-300 text-base leading-relaxed">
                    Administra tu catálogo, recibe pedidos online y cobra con Stripe
                    desde un solo lugar.
                </p>

                <ul class="space-y-3 pt-2">
                    @foreach ([
                        'Catálogo y galería con tu marca',
                        'Pedidos online con código de recogida',
                        'Cobros con Stripe directo a tu cuenta',
                    ] as $feature)
                        <li class="flex items-start gap-3 text-sm text-slate-200">
                            <span class="mt-0.5 flex-shrink-0 w-5 h-5 rounded-full
                                         bg-violet-500/20 text-violet-300
                                         flex items-center justify-center">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                     stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Footer (bottom-left) --}}
            <div class="relative text-xs text-slate-400">
                © {{ date('Y') }} Udigital. Hecho en México.
            </div>
        </aside>

        {{-- ── Panel derecho (form) ─────────────────────────────────────── --}}
        <main class="flex-1 flex items-center justify-center
                     px-6 py-12 sm:px-10
                     bg-slate-50 lg:bg-white">

            <div class="w-full max-w-sm">

                {{-- Logo compacto solo en mobile (< lg) — el panel izquierdo
                     ya muestra la marca en desktop. --}}
                <div class="lg:hidden mb-10 flex items-center justify-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-violet-600 text-white
                                font-bold text-base flex items-center justify-center
                                shadow-sm">U</div>
                    <span class="text-lg font-semibold tracking-tight text-slate-900">
                        Udigital
                    </span>
                </div>

                {{-- Encabezado del form --}}
                <div class="mb-8">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">
                        @yield('heading')
                    </h1>
                    @hasSection('subheading')
                        <p class="mt-2 text-sm text-slate-500">
                            @yield('subheading')
                        </p>
                    @endif
                </div>

                @yield('content')

                {{-- Enlaces legales (visibles siempre, debajo del form) --}}
                <nav class="mt-10 flex flex-wrap items-center justify-center
                            gap-x-4 gap-y-1 text-xs text-slate-500"
                     aria-label="Enlaces legales">
                    <a href="{{ route('legal.terms') }}"
                       class="hover:text-slate-700 hover:underline transition-colors">
                        Términos
                    </a>
                    <span class="text-slate-300" aria-hidden="true">·</span>
                    <a href="{{ route('legal.privacy') }}"
                       class="hover:text-slate-700 hover:underline transition-colors">
                        Privacidad
                    </a>
                    <span class="text-slate-300" aria-hidden="true">·</span>
                    <a href="{{ route('legal.cookies') }}"
                       class="hover:text-slate-700 hover:underline transition-colors">
                        Cookies
                    </a>
                </nav>

                {{-- Footer mobile (en desktop ya está en el aside) --}}
                <p class="lg:hidden mt-4 text-center text-xs text-slate-400">
                    © {{ date('Y') }} Udigital
                </p>
            </div>
        </main>

    </div>

</body>
</html>
