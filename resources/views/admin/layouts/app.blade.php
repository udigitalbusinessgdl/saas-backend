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

    {{-- Aplica el estado del sidebar ANTES del primer paint para evitar
         flash de "expandido → colapsado" en cada navegación. --}}
    <script>
        (function () {
            try {
                if (localStorage.getItem('admin-sidebar:collapsed') === '1') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="h-full bg-slate-50 font-sans antialiased">

<div class="flex h-screen overflow-hidden">

    {{-- ── Sidebar (con primary_color del tenant) ──────────────────────────── --}}
    {{-- Nota: el ancho se controla via [data-sidebar] en app.css (no usar w-64
         de Tailwind aquí, las utilities de Tailwind v4 viven en @layer utilities
         y ganan a las reglas de @layer components — el toggle no funcionaría). --}}
    <aside data-sidebar
           class="shrink-0 flex flex-col"
           style="background-color: var(--tenant-primary)">

        {{-- Logo / Marca --}}
        <div class="sidebar-brand-wrap h-16 flex items-center px-6 border-b border-white/10">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 text-white font-semibold text-base tracking-tight leading-tight min-w-0">
                @if(tenant()?->logo_url)
                    <img src="{{ tenant()->logo_url }}"
                         alt="{{ tenant()->name }}"
                         class="h-8 w-8 rounded object-contain bg-white/10 shrink-0">
                @endif
                <span class="sidebar-label truncate">{{ tenant()?->name ?? config('app.name') }}</span>
            </a>
        </div>

        {{-- Navegación --}}
        <nav class="sidebar-nav flex-1 py-5 px-3 space-y-0.5 overflow-y-auto">

            @php
            // Orden pedido por founder: Dashboard, Pedidos, Usuarios, Categorías,
            // Productos, Sucursales, Promociones, Media, Integraciones, Portal.
            // Cada item respeta el módulo correspondiente del tenant
            // (`tenant()->hasModule('slug')`). Usuarios e Integraciones también
            // requieren permiso del usuario (canManageUsers).

            $canManageUsers = auth()->user()->isSuperAdmin()
                || auth()->user()->currentTenantUser()?->canManageUsers();

            $hasModule = fn (string $slug): bool => tenant()?->hasModule($slug) ?? false;

            // Construye la lista de items inline (más explícito que arrays
            // condicionales separados — el orden importa y va leídose top-down).
            $items = collect([
                [
                    'label'   => 'Dashboard',
                    'href'    => route('admin.dashboard'),
                    'active'  => request()->routeIs('admin.dashboard'),
                    'icon'    => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    'visible' => true,
                ],
                [
                    'label'   => 'Pedidos',
                    'href'    => $hasModule('orders') ? route('admin.orders.index') : '#',
                    'active'  => request()->routeIs('admin.orders.*'),
                    'icon'    => 'M15.75 17.25L18 19.5l4.5-4.5M3 8.25c0-1.243 1.007-2.25 2.25-2.25h13.5C19.993 6 21 7.007 21 8.25v3a2.25 2.25 0 01-1.5 2.122m-15-5.122v.225M3 11.25v.255M3 14.25v.255M3 17.25c0 1.243 1.007 2.25 2.25 2.25h7.5',
                    'visible' => $hasModule('orders'),
                ],
                [
                    'label'   => 'Leads',
                    'href'    => $hasModule('leads') ? route('admin.leads.index') : '#',
                    'active'  => request()->routeIs('admin.leads.*'),
                    // user-plus (prospecto): silueta + signo "+", semántica CRM estándar.
                    'icon'    => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
                    'visible' => $canManageUsers && $hasModule('leads'),
                ],
                [
                    'label'   => 'Citas',
                    'href'    => $hasModule('appointments') ? route('admin.appointments.index') : '#',
                    'active'  => request()->routeIs('admin.appointments.*'),
                    'icon'    => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'visible' => $canManageUsers && $hasModule('appointments'),
                ],
                [
                    'label'   => 'Usuarios',
                    'href'    => $hasModule('users') ? route('admin.users.index') : '#',
                    'active'  => request()->routeIs('admin.users.*'),
                    'icon'    => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-5.13a4 4 0 100-8 4 4 0 000 8zm6 1a3 3 0 100-6 3 3 0 000 6zm-12 0a3 3 0 100-6 3 3 0 000 6z',
                    'visible' => $canManageUsers && $hasModule('users'),
                ],
                [
                    'label'   => 'Categorías',
                    'href'    => $hasModule('categories') ? route('admin.categories.index') : '#',
                    'active'  => request()->routeIs('admin.categories.*'),
                    'icon'    => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                    'visible' => $hasModule('categories'),
                ],
                [
                    'label'   => 'Productos',
                    'href'    => $hasModule('products') ? route('admin.products.index') : '#',
                    'active'  => request()->routeIs('admin.products.*'),
                    'icon'    => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    'visible' => $hasModule('products'),
                ],
                [
                    'label'   => 'Sucursales',
                    'href'    => $hasModule('locations') ? route('admin.locations.index') : '#',
                    'active'  => request()->routeIs('admin.locations.*'),
                    'icon'    => 'M12 2a7 7 0 00-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 00-7-7zm0 9.5A2.5 2.5 0 1112 6a2.5 2.5 0 010 5.5z',
                    'visible' => $hasModule('locations'),
                ],
                [
                    'label'   => 'Promociones',
                    'href'    => $hasModule('promotions') ? route('admin.promotions.index') : '#',
                    'active'  => request()->routeIs('admin.promotions.*'),
                    'icon'    => 'M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7',
                    'visible' => $hasModule('promotions'),
                ],
                [
                    'label'   => 'Media',
                    'href'    => $hasModule('media') ? route('admin.media.index') : '#',
                    'active'  => request()->routeIs('admin.media.*'),
                    'icon'    => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'visible' => $hasModule('media'),
                ],
                [
                    'label'   => 'Integraciones',
                    'href'    => $hasModule('integrations') ? route('admin.integrations.index') : '#',
                    'active'  => request()->routeIs('admin.integrations.*'),
                    'icon'    => 'M14.25 6.087c0-.355.186-.676.401-.959.221-.29.349-.634.349-1.003 0-1.036-1.007-1.875-2.25-1.875s-2.25.84-2.25 1.875c0 .369.128.713.349 1.003.215.283.401.604.401.959v0a.64.64 0 01-.657.643 48.39 48.39 0 01-4.163-.3c.186 1.613.293 3.25.315 4.907a.656.656 0 01-.658.663v0c-.355 0-.676-.186-.959-.401a1.647 1.647 0 00-1.003-.349c-1.036 0-1.875 1.007-1.875 2.25s.84 2.25 1.875 2.25c.369 0 .713-.128 1.003-.349.283-.215.604-.401.959-.401v0c.31 0 .555.26.532.57a48.039 48.039 0 01-.642 5.056c1.518.19 3.058.309 4.616.354a.64.64 0 00.657-.643v0c0-.355-.186-.676-.401-.959a1.647 1.647 0 01-.349-1.003c0-1.035 1.008-1.875 2.25-1.875 1.243 0 2.25.84 2.25 1.875 0 .369-.128.713-.349 1.003-.215.283-.4.604-.4.959v0c0 .333.277.599.61.58a48.1 48.1 0 005.427-.63 48.05 48.05 0 00.582-4.717.532.532 0 00-.533-.57v0c-.355 0-.676.186-.959.401-.29.221-.634.349-1.003.349-1.035 0-1.875-1.007-1.875-2.25s.84-2.25 1.875-2.25c.37 0 .713.128 1.003.349.283.215.604.401.96.401v0a.656.656 0 00.658-.663 48.422 48.422 0 00-.37-5.36c-1.886.342-3.81.574-5.766.689a.578.578 0 01-.61-.58v0z',
                    'visible' => $canManageUsers && $hasModule('integrations'),
                ],
            ])->filter(fn ($i) => $i['visible']);

            // Grupo "Portal" — concentra todo lo del sitio público editable.
            // Cada sub-item respeta su módulo. Si TODO el grupo está
            // deshabilitado, el grupo en sí no se renderiza.
            $portalChildren = collect([
                [
                    'label'  => 'Configuración general',
                    'href'   => $hasModule('portal_settings') ? route('admin.settings.edit') : '#',
                    'active' => request()->routeIs('admin.settings.*'),
                    'visible'=> $hasModule('portal_settings'),
                ],
                [
                    'label'  => 'Galería',
                    'href'   => $hasModule('galleries') ? route('admin.galleries.index') : '#',
                    'active' => request()->routeIs('admin.galleries.*'),
                    'visible'=> $hasModule('galleries'),
                ],
                [
                    'label'  => 'Blogs',
                    'href'   => $hasModule('blog_posts') ? route('admin.blog-posts.index') : '#',
                    'active' => request()->routeIs('admin.blog-posts.*'),
                    'visible'=> $hasModule('blog_posts'),
                ],
                [
                    'label'  => 'Testimonios',
                    'href'   => $hasModule('testimonials') ? route('admin.testimonials.index') : '#',
                    'active' => request()->routeIs('admin.testimonials.*'),
                    'visible'=> $hasModule('testimonials'),
                ],
                [
                    'label'  => 'Colaboradores',
                    'href'   => $hasModule('collaborators') ? route('admin.collaborators.index') : '#',
                    'active' => request()->routeIs('admin.collaborators.*'),
                    'visible'=> $hasModule('collaborators'),
                ],
            ])->filter(fn ($child) => $child['visible'])->values();

            // Si la ruta actual está adentro del Portal, mantener el grupo abierto.
            $portalOpen = $portalChildren->contains(fn ($child) => $child['active']);
            @endphp

            @foreach($items as $item)
                <a href="{{ $item['href'] }}"
                   title="{{ $item['label'] }}"
                   class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors text-white/70 hover:bg-white/10 hover:text-white"
                   @if($item['active']) style="background-color: var(--tenant-accent); color: white;" @endif>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="sidebar-label">{{ $item['label'] }}</span>
                </a>
            @endforeach

            {{-- ── Grupo Portal (colapsable, siempre al final) ─────────── --}}
            {{-- Solo se renderiza si al menos un sub-item está habilitado. --}}
            @if($portalChildren->isNotEmpty())
            <details class="group/portal" @if($portalOpen) open @endif>
                <summary title="Portal"
                         class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium
                                cursor-pointer list-none select-none transition-colors
                                text-white/70 hover:bg-white/10 hover:text-white">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3.75 5.25h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5"/>
                    </svg>
                    <span class="sidebar-label flex-1">Portal</span>
                    <svg class="sidebar-label w-3.5 h-3.5 shrink-0 transition-transform group-open/portal:rotate-90"
                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </summary>

                <div class="sidebar-portal-children mt-1 ml-4 pl-3 border-l border-white/10 space-y-0.5">
                    @foreach($portalChildren as $child)
                        <a href="{{ $child['href'] }}"
                           class="block px-3 py-2 rounded-md text-sm transition-colors text-white/60 hover:bg-white/10 hover:text-white"
                           @if($child['active']) style="background-color: var(--tenant-accent); color: white;" @endif>
                            {{ $child['label'] }}
                        </a>
                    @endforeach
                </div>
            </details>
            @endif
        </nav>

        {{-- Usuario (con link a "Mi perfil" embebido) --}}
        <div class="p-3 border-t border-white/10">
            <a href="{{ route('admin.profile.edit') }}"
               class="sidebar-item flex items-center gap-3 px-2 py-2 rounded-lg transition-colors hover:bg-white/5 group"
               title="Ver mi perfil">
                <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 ring-2 ring-white/10"
                     style="background-color: var(--tenant-accent)">
                    <span class="text-white text-sm font-bold">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                </div>
                <div class="sidebar-label flex-1 min-w-0">
                    <p class="text-white text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-white/60 text-xs truncate">
                        @if(auth()->user()->isSuperAdmin())
                            Super-admin
                        @else
                            {{ auth()->user()->currentTenantUser()?->role->label() ?? '—' }}
                        @endif
                    </p>
                </div>
                <svg class="sidebar-label w-4 h-4 text-white/40 group-hover:text-white/80 shrink-0 transition-colors"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
            <form method="POST" action="{{ route('admin.logout') }}" class="sidebar-label mt-1">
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
        <header class="bg-white border-b border-slate-200 h-14 flex items-center gap-3 px-6 shrink-0">
            <button type="button"
                    data-sidebar-toggle
                    class="inline-flex items-center justify-center w-8 h-8 -ml-1 rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition-colors shrink-0"
                    aria-label="Alternar menú lateral"
                    title="Alternar menú lateral">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button>
            <div class="flex-1 min-w-0">
                @yield('breadcrumb',
                    '<span class="text-slate-500 text-sm">Panel de administración</span>'
                )
            </div>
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

{{-- Modal global de confirmación. Sustituye al confirm() del navegador en
     formularios destructivos (data-confirm). Handler en resources/js/app.js. --}}
<x-confirm-modal />

{{-- Toggle del sidebar: alterna `.sidebar-collapsed` en <html> y persiste
     en localStorage. El estado inicial se aplica pre-paint en <head>. --}}
<script>
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-sidebar-toggle]');
        if (!btn) return;
        var collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
        try {
            localStorage.setItem('admin-sidebar:collapsed', collapsed ? '1' : '0');
        } catch (err) {}
    });
</script>

</body>
</html>
