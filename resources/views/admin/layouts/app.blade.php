<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans antialiased">

<div class="flex h-screen overflow-hidden">

    {{-- ── Sidebar ──────────────────────────────────────────────────────── --}}
    <aside class="w-64 shrink-0 bg-slate-900 flex flex-col">

        {{-- Logo --}}
        <div class="h-16 flex items-center px-6 border-b border-slate-700/60">
            <a href="{{ route('admin.dashboard') }}"
               class="text-white font-semibold text-base tracking-tight leading-tight">
                {{ config('app.name') }}
            </a>
        </div>

        {{-- Navegación --}}
        <nav class="flex-1 py-5 px-3 space-y-0.5 overflow-y-auto">

            @php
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
                [
                    'label'  => 'Galería',
                    'href'   => route('admin.galleries.index'),
                    'active' => request()->routeIs('admin.galleries.*'),
                    'icon'   => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label'  => 'Configuración',
                    'href'   => route('admin.settings.edit'),
                    'active' => request()->routeIs('admin.settings.*'),
                    'icon'   => 'M10.325 4.317a1.724 1.724 0 013.35 0 1.724 1.724 0 002.573 1.066 1.724 1.724 0 012.484 2.484 1.724 1.724 0 001.065 2.573 1.724 1.724 0 010 3.35 1.724 1.724 0 00-1.065 2.573 1.724 1.724 0 01-2.484 2.484 1.724 1.724 0 00-2.573 1.065 1.724 1.724 0 01-3.35 0 1.724 1.724 0 00-2.573-1.065 1.724 1.724 0 01-2.484-2.484 1.724 1.724 0 00-1.066-2.573 1.724 1.724 0 010-3.35 1.724 1.724 0 001.066-2.573 1.724 1.724 0 012.484-2.484 1.724 1.724 0 002.573-1.066zM12 15.5A3.5 3.5 0 1012 8a3.5 3.5 0 000 7.5z',
                ],
            ];
            @endphp

            @foreach($items as $item)
                <a href="{{ $item['href'] }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                          {{ $item['active']
                              ? 'bg-slate-700 text-white'
                              : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                         viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Usuario --}}
        <div class="p-4 border-t border-slate-700/60">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center shrink-0">
                    <span class="text-white text-xs font-bold">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-white text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-slate-400 text-xs">{{ auth()->user()->role->label() }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit"
                        class="w-full text-left text-slate-400 hover:text-white text-xs transition-colors">
                    Cerrar sesión →
                </button>
            </form>
        </div>
    </aside>

    {{-- ── Contenido principal ──────────────────────────────────────────── --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        {{-- Header / Breadcrumb --}}
        <header class="bg-white border-b border-slate-200 h-14 flex items-center px-6 shrink-0">
            @yield('breadcrumb',
                '<span class="text-slate-500 text-sm">Panel de administración</span>'
            )
        </header>

        {{-- Scrollable content --}}
        <main class="flex-1 overflow-y-auto p-6">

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
