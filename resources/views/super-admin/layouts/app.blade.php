<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super-Admin') — Udigital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans antialiased">

<div class="flex h-screen overflow-hidden">

    {{-- ── Sidebar super-admin (color distinto al admin de tenant) ───────── --}}
    <aside class="w-64 shrink-0 bg-violet-950 flex flex-col">

        <div class="h-16 flex items-center px-6 border-b border-violet-800/60">
            <a href="{{ route('super-admin.dashboard') }}"
               class="text-white font-semibold text-base tracking-tight leading-tight">
                Udigital · Super-Admin
            </a>
        </div>

        <nav class="flex-1 py-5 px-3 space-y-0.5 overflow-y-auto">
            @php
            $items = [
                [
                    'label'  => 'Dashboard',
                    'href'   => route('super-admin.dashboard'),
                    'active' => request()->routeIs('super-admin.dashboard'),
                    'icon'   => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                ],
                [
                    'label'  => 'Tenants',
                    'href'   => route('super-admin.tenants.index'),
                    'active' => request()->routeIs('super-admin.tenants.*'),
                    'icon'   => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                ],
                [
                    'label'  => 'Tipos de producto',
                    'href'   => route('super-admin.product-types.index'),
                    'active' => request()->routeIs('super-admin.product-types.*'),
                    'icon'   => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                ],
                [
                    'label'  => 'Tipos de lead',
                    'href'   => route('super-admin.lead-types.index'),
                    'active' => request()->routeIs('super-admin.lead-types.*'),
                    'icon'   => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                ],
                [
                    'label'  => 'Tipos de cita',
                    'href'   => route('super-admin.appointment-types.index'),
                    'active' => request()->routeIs('super-admin.appointment-types.*'),
                    'icon'   => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label'  => 'Super-admins',
                    'href'   => route('super-admin.users.index'),
                    'active' => request()->routeIs('super-admin.users.*'),
                    'icon'   => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-5.13a4 4 0 100-8 4 4 0 000 8zm6 1a3 3 0 100-6 3 3 0 000 6zm-12 0a3 3 0 100-6 3 3 0 000 6z',
                ],
            ];
            @endphp

            @foreach($items as $item)
                <a href="{{ $item['href'] }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                          {{ $item['active']
                              ? 'bg-violet-800 text-white'
                              : 'text-violet-300 hover:bg-violet-900 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Usuario super-admin (con link a "Mi perfil" embebido) --}}
        <div class="p-3 border-t border-violet-800/60">
            <a href="{{ route('super-admin.profile.edit') }}"
               class="flex items-center gap-3 px-2 py-2 rounded-lg transition-colors hover:bg-violet-900/60 group"
               title="Ver mi perfil">
                <div class="w-9 h-9 rounded-full bg-amber-500 flex items-center justify-center shrink-0 ring-2 ring-violet-800/50">
                    <span class="text-white text-sm font-bold">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-white text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-violet-300 text-xs truncate">Super-admin</p>
                </div>
                <svg class="w-4 h-4 text-violet-400 group-hover:text-white shrink-0 transition-colors"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
            <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
                @csrf
                <button type="submit"
                        class="w-full text-left px-2 py-1.5 rounded-md text-violet-300/80 hover:text-white hover:bg-violet-900/60 text-xs transition-colors">
                    Cerrar sesión →
                </button>
            </form>
        </div>
    </aside>

    {{-- ── Contenido principal ──────────────────────────────────────────── --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        <header class="bg-white border-b border-slate-200 h-14 flex items-center justify-between px-6 shrink-0 gap-4">
            <div class="min-w-0 flex-1">
                @yield('breadcrumb',
                    '<span class="text-slate-500 text-sm">Super-Admin</span>'
                )
            </div>

            {{-- Quick impersonation switcher --}}
            @php
            $activeTenants = \App\Models\Tenant::where('status', 'active')
                ->orderBy('name')
                ->limit(50)
                ->get(['id', 'slug', 'name']);
            @endphp

            @if($activeTenants->isNotEmpty())
                <details class="relative inline-block shrink-0">
                    <summary class="cursor-pointer list-none inline-flex items-center gap-2 rounded-lg border border-violet-200 bg-violet-50 px-3 py-1.5 text-sm font-medium text-violet-700 hover:bg-violet-100">
                        Impersonar tenant
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </summary>
                    <div class="absolute right-0 mt-2 w-80 bg-white border border-slate-200 rounded-lg shadow-lg z-20 overflow-hidden">
                        <div class="px-3 py-2 border-b border-slate-100 text-xs font-semibold text-slate-500 uppercase tracking-wide">
                            Operar como tenant
                        </div>
                        <div class="max-h-96 overflow-y-auto">
                            @foreach($activeTenants as $t)
                                <form method="POST" action="{{ route('super-admin.impersonation.enter', $t->id) }}">
                                    @csrf
                                    <button type="submit"
                                            class="block w-full text-left px-3 py-2 hover:bg-slate-50 transition-colors">
                                        <div class="text-sm font-medium text-slate-900">{{ $t->name }}</div>
                                        <div class="text-xs text-slate-500 font-mono">{{ $t->slug }}</div>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </details>
            @endif
        </header>

        <main class="flex-1 overflow-y-auto p-6">

            @if(session('success'))
                <div class="mb-5 flex items-center gap-2 bg-green-50 border border-green-200
                            text-green-800 text-sm px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 flex items-center gap-2 bg-red-50 border border-red-200
                            text-red-800 text-sm px-4 py-3 rounded-lg">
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

</body>
</html>
