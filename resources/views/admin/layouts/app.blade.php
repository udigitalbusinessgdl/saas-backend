<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') — {{ tenant()?->name ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Branding por tenant: colores aplicados via CSS vars + inline style.
         Fallback a slate-900 / amber-500 si no hay tenant en contexto. --}}
    <style>
        :root {
            --tenant-primary: {{ tenant()?->primary_color ?? '#0f172a' }};
            --tenant-accent:  {{ tenant()?->accent_color  ?? '#f59e0b' }};
        }
    </style>
</head>
<body class="h-full bg-slate-50 font-sans antialiased">

<div class="flex h-screen overflow-hidden">

    {{-- ── Sidebar (con primary_color del tenant) ──────────────────────────── --}}
    <aside class="w-64 shrink-0 flex flex-col" style="background-color: var(--tenant-primary)">

        {{-- Logo / Marca --}}
        <div class="h-16 flex items-center px-6 border-b border-white/10">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 text-white font-semibold text-base tracking-tight leading-tight min-w-0">
                @if(tenant()?->logo_url)
                    <img src="{{ tenant()->logo_url }}"
                         alt="{{ tenant()->name }}"
                         class="h-8 w-8 rounded object-contain bg-white/10 shrink-0">
                @endif
                <span class="truncate">{{ tenant()?->name ?? config('app.name') }}</span>
            </a>
        </div>

        {{-- Navegación --}}
        <nav class="flex-1 py-5 px-3 space-y-0.5 overflow-y-auto">

            @php
            // Items principales (fuera de cualquier grupo).
            $items = [
                [
                    'label'  => 'Dashboard',
                    'href'   => route('admin.dashboard'),
                    'active' => request()->routeIs('admin.dashboard'),
                    'icon'   => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                ],
                [
                    'label'  => 'Categorías',
                    'href'   => route('admin.categories.index'),
                    'active' => request()->routeIs('admin.categories.*'),
                    'icon'   => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                ],
                [
                    'label'  => 'Productos',
                    'href'   => route('admin.products.index'),
                    'active' => request()->routeIs('admin.products.*'),
                    'icon'   => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                ],
                [
                    'label'  => 'Promociones',
                    'href'   => route('admin.promotions.index'),
                    'active' => request()->routeIs('admin.promotions.*'),
                    'icon'   => 'M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7',
                ],
                [
                    'label'  => 'Media',
                    'href'   => route('admin.media.index'),
                    'active' => request()->routeIs('admin.media.*'),
                    'icon'   => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label'  => 'Sucursales',
                    'href'   => route('admin.locations.index'),
                    'active' => request()->routeIs('admin.locations.*'),
                    'icon'   => 'M12 2a7 7 0 00-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 00-7-7zm0 9.5A2.5 2.5 0 1112 6a2.5 2.5 0 010 5.5z',
                ],
            ];

            // Grupo "Portal" — concentra todo lo del sitio público editable.
            $portalChildren = [
                [
                    'label'  => 'Configuración general',
                    'href'   => route('admin.settings.edit'),
                    'active' => request()->routeIs('admin.settings.*'),
                ],
                [
                    'label'  => 'Galería',
                    'href'   => route('admin.galleries.index'),
                    'active' => request()->routeIs('admin.galleries.*'),
                ],
                [
                    'label'  => 'Blogs',
                    'href'   => route('admin.blog-posts.index'),
                    'active' => request()->routeIs('admin.blog-posts.*'),
                ],
                [
                    'label'  => 'Testimonios',
                    'href'   => route('admin.testimonials.index'),
                    'active' => request()->routeIs('admin.testimonials.*'),
                ],
                [
                    'label'  => 'Colaboradores',
                    'href'   => route('admin.collaborators.index'),
                    'active' => request()->routeIs('admin.collaborators.*'),
                ],
            ];

            // Si la ruta actual está adentro del Portal, mantener el grupo abierto.
            $portalOpen = collect($portalChildren)->contains(fn ($child) => $child['active']);

            // "Usuarios" solo visible para owner/admin (o super-admin durante impersonación).
            $canManageUsers = auth()->user()->isSuperAdmin()
                || auth()->user()->currentTenantUser()?->canManageUsers();
            @endphp

            @foreach($items as $item)
                <a href="{{ $item['href'] }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors text-white/70 hover:bg-white/10 hover:text-white"
                   @if($item['active']) style="background-color: var(--tenant-accent); color: white;" @endif>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach

            {{-- ── Grupo Portal (colapsable) ─────────────────────────────── --}}
            <details class="group/portal" @if($portalOpen) open @endif>
                <summary class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium
                                cursor-pointer list-none select-none transition-colors
                                text-white/70 hover:bg-white/10 hover:text-white">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3.75 5.25h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5"/>
                    </svg>
                    <span class="flex-1">Portal</span>
                    <svg class="w-3.5 h-3.5 shrink-0 transition-transform group-open/portal:rotate-90"
                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </summary>

                <div class="mt-1 ml-4 pl-3 border-l border-white/10 space-y-0.5">
                    @foreach($portalChildren as $child)
                        <a href="{{ $child['href'] }}"
                           class="block px-3 py-2 rounded-md text-sm transition-colors text-white/60 hover:bg-white/10 hover:text-white"
                           @if($child['active']) style="background-color: var(--tenant-accent); color: white;" @endif>
                            {{ $child['label'] }}
                        </a>
                    @endforeach
                </div>
            </details>

            @if($canManageUsers)
                <a href="{{ route('admin.users.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors text-white/70 hover:bg-white/10 hover:text-white"
                   @if(request()->routeIs('admin.users.*')) style="background-color: var(--tenant-accent); color: white;" @endif>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-5.13a4 4 0 100-8 4 4 0 000 8zm6 1a3 3 0 100-6 3 3 0 000 6zm-12 0a3 3 0 100-6 3 3 0 000 6z"/>
                    </svg>
                    Usuarios
                </a>
            @endif
        </nav>

        {{-- Usuario (con link a "Mi perfil" embebido) --}}
        <div class="p-3 border-t border-white/10">
            <a href="{{ route('admin.profile.edit') }}"
               class="flex items-center gap-3 px-2 py-2 rounded-lg transition-colors hover:bg-white/5 group"
               title="Ver mi perfil">
                <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 ring-2 ring-white/10"
                     style="background-color: var(--tenant-accent)">
                    <span class="text-white text-sm font-bold">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-white text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-white/60 text-xs truncate">
                        @if(auth()->user()->isSuperAdmin())
                            Super-admin
                        @else
                            {{ auth()->user()->currentTenantUser()?->role->label() ?? '—' }}
                        @endif
                    </p>
                </div>
                <svg class="w-4 h-4 text-white/40 group-hover:text-white/80 shrink-0 transition-colors"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
            <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
                @csrf
                <button type="submit"
                        class="w-full text-left px-2 py-1.5 rounded-md text-white/50 hover:text-white hover:bg-white/5 text-xs transition-colors">
                    Cerrar sesión →
                </button>
            </form>
        </div>
    </aside>

    {{-- ── Contenido principal ──────────────────────────────────────────── --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        {{-- Banner de impersonación (super-admin operando como tenant) --}}
        @if(auth()->user()->isSuperAdmin() && session('impersonating_tenant_id') && tenant())
            @php
            $otherTenants = \App\Models\Tenant::where('status', 'active')
                ->where('id', '!=', tenant()->id)
                ->orderBy('name')
                ->limit(50)
                ->get(['id', 'slug', 'name']);
            @endphp
            <div class="bg-gradient-to-r from-amber-50 via-amber-100 to-amber-50 border-b-2 border-amber-400/50 px-6 py-2.5 flex items-center justify-between gap-4 shadow-sm">

                <div class="flex items-center gap-3 min-w-0">
                    {{-- Badge de "alerta visual" --}}
                    <div class="flex items-center justify-center w-7 h-7 rounded-full bg-amber-500/20 ring-2 ring-amber-500/30 shrink-0">
                        <svg class="w-3.5 h-3.5 text-amber-700" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/>
                        </svg>
                    </div>

                    <div class="flex items-center gap-2 min-w-0 text-sm">
                        <span class="text-amber-900 font-semibold whitespace-nowrap">Modo impersonación —</span>
                        <span class="inline-flex items-center gap-1.5 min-w-0">
                            <span class="inline-block w-2.5 h-2.5 rounded-full ring-1 ring-amber-700/20 shrink-0"
                                  style="background-color: {{ tenant()->primary_color }}"></span>
                            <span class="text-amber-900 font-medium truncate">{{ tenant()->name }}</span>
                            <span class="text-amber-700/80 font-mono text-xs">({{ tenant()->slug }})</span>
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if($otherTenants->isNotEmpty())
                        <details class="relative inline-block">
                            <summary class="cursor-pointer list-none inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-amber-900 bg-amber-200/40 hover:bg-amber-200/70 transition-colors">
                                Cambiar tenant
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </summary>
                            <div class="absolute right-0 mt-2 w-72 bg-white border border-slate-200 rounded-lg shadow-xl z-30 overflow-hidden">
                                <div class="px-3 py-2 border-b border-slate-100 text-xs font-semibold text-slate-500 uppercase tracking-wide bg-slate-50">
                                    Cambiar a otro tenant
                                </div>
                                <div class="max-h-80 overflow-y-auto">
                                    @foreach($otherTenants as $t)
                                        <form method="POST" action="{{ route('super-admin.impersonation.enter', $t->id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="flex w-full items-center gap-2 text-left px-3 py-2 hover:bg-slate-50 transition-colors">
                                                <span class="inline-block w-2.5 h-2.5 rounded-full ring-1 ring-slate-200 shrink-0"
                                                      style="background-color: {{ $t->primary_color ?? '#94a3b8' }}"></span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-sm font-medium text-slate-900 truncate">{{ $t->name }}</div>
                                                    <div class="text-xs text-slate-500 font-mono truncate">{{ $t->slug }}</div>
                                                </div>
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </div>
                        </details>
                    @endif

                    <form method="POST" action="{{ route('super-admin.impersonation.exit') }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-amber-900 hover:bg-amber-200/40 transition-colors">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Salir
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Header / Breadcrumb --}}
        <header class="bg-white border-b border-slate-200 h-14 flex items-center px-6 shrink-0">
            @yield('breadcrumb',
                '<span class="text-slate-500 text-sm">Panel de administración</span>'
            )
        </header>

        {{-- Scrollable content --}}
        <main class="flex-1 overflow-y-auto p-6">

            {{-- Sugerencia: cambia tu password inicial (solo post-first-login y antes de cambio) --}}
            @if(! auth()->user()->isSuperAdmin() && auth()->user()->shouldSuggestInitialPasswordChange())
                <div class="mb-5 flex items-center justify-between gap-3 bg-amber-50 border border-amber-200 text-amber-900 text-sm px-4 py-3 rounded-lg">
                    <span>
                        <strong>Te sugerimos cambiar tu password inicial.</strong>
                        Es una buena práctica de seguridad: usa una contraseña que solo tú conozcas.
                    </span>
                    <a href="{{ route('admin.profile.edit') }}"
                       class="text-amber-900 font-medium underline whitespace-nowrap">
                        Cambiar ahora →
                    </a>
                </div>
            @endif

            {{-- Alertas flash --}}
            @if(session('success'))
                <div class="mb-5 flex items-center gap-2 bg-green-50 border border-green-200
                            text-green-800 text-sm px-4 py-3 rounded-lg">
                    <svg class="w-4 h-4 text-green-500 shrink-0" fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 flex items-center gap-2 bg-red-50 border border-red-200
                            text-red-800 text-sm px-4 py-3 rounded-lg">
                    <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" stroke="currentColor"
                         stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>

</div>

</body>
</html>
