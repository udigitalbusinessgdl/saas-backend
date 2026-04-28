@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('breadcrumb')
    <span class="text-slate-700 text-sm font-medium">Dashboard</span>
@endsection

@section('content')
<div class="space-y-6">

    <h1 class="text-xl font-semibold text-slate-900">
        Bienvenido, {{ auth()->user()->name }}
        <span class="ml-2 text-sm font-normal text-slate-400">
            @if(auth()->user()->isSuperAdmin())
                Super-admin
            @else
                {{ auth()->user()->currentTenantUser()?->role->label() ?? '—' }}
            @endif
        </span>
    </h1>

    {{-- ── CRM: Leads y citas pendientes (solo si módulo activo) ───────────── --}}
    @php
        $hasLeads = tenant()?->hasModule('leads') ?? false;
        $hasAppointments = tenant()?->hasModule('appointments') ?? false;
    @endphp

    @if($hasLeads || $hasAppointments)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @if($hasLeads)
                <a href="{{ route('admin.leads.index', ['status' => 'new']) }}"
                   class="block bg-white border border-slate-200 rounded-xl p-5 hover:shadow-md transition-shadow group">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Leads sin contactar</p>
                            <p class="text-3xl font-bold {{ ($stats['leads_new'] ?? 0) > 0 ? 'text-indigo-600' : 'text-slate-900' }}">
                                {{ $stats['leads_new'] ?? 0 }}
                            </p>
                            <p class="text-xs text-indigo-500 mt-2 group-hover:underline">Ver listado →</p>
                        </div>
                        <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                    </div>
                </a>
            @endif

            @if($hasAppointments)
                <a href="{{ route('admin.appointments.index', ['status' => 'pending']) }}"
                   class="block bg-white border border-slate-200 rounded-xl p-5 hover:shadow-md transition-shadow group">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Citas pendientes</p>
                            <p class="text-3xl font-bold {{ ($stats['appointments_pending'] ?? 0) > 0 ? 'text-indigo-600' : 'text-slate-900' }}">
                                {{ $stats['appointments_pending'] ?? 0 }}
                            </p>
                            <p class="text-xs text-indigo-500 mt-2 group-hover:underline">Ver listado →</p>
                        </div>
                        <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </a>
            @endif
        </div>
    @endif

    {{-- ── Citas de hoy (card recordatorio) ─────────────────────────────────
         Solo aparece si el módulo está activo y hay al menos 1 cita pendiente
         para hoy. Patrón visual: gradiente violet (acento "agendado"). --}}
    @if($hasAppointments && $appointmentsToday->isNotEmpty())
        <a href="{{ route('admin.appointments.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]) }}"
           class="block bg-gradient-to-br from-violet-50 to-violet-100 border-2 border-violet-300 rounded-xl p-5 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-violet-700 uppercase tracking-wider mb-1">Citas de hoy</p>
                    <p class="text-3xl font-bold text-violet-900">{{ $appointmentsToday->count() }}</p>
                    <p class="text-xs text-violet-700 mt-1">Pendientes para hoy. Confírmalas o cancélalas tras la reunión.</p>
                </div>
                <svg class="w-12 h-12 text-violet-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                </svg>
            </div>
            <div class="mt-4 pt-4 border-t border-violet-200/60 space-y-1.5">
                @foreach($appointmentsToday->take(5) as $apt)
                    <div class="flex items-center justify-between text-xs gap-3">
                        <span class="font-mono font-semibold text-violet-900 shrink-0">{{ $apt->requested_at->format('H:i') }}</span>
                        <span class="text-violet-700 truncate flex-1">{{ $apt->name }}</span>
                        <span class="text-violet-600 truncate hidden sm:inline">{{ \Illuminate\Support\Str::limit($apt->topic ?? '—', 40) }}</span>
                    </div>
                @endforeach
                @if($appointmentsToday->count() > 5)
                    <div class="text-xs text-violet-700/80 pt-1">+ {{ $appointmentsToday->count() - 5 }} más</div>
                @endif
            </div>
        </a>
    @endif

    {{-- ── Pedidos sin atender (card prominente) ───────────────────────────── --}}
    @if(($stats['orders_unattended'] ?? 0) > 0)
        <a href="{{ route('admin.orders.index', ['status' => 'paid']) }}"
           class="block bg-gradient-to-br from-amber-50 to-amber-100 border-2 border-amber-300 rounded-xl p-5 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-amber-700 uppercase tracking-wider mb-1">Pedidos sin atender</p>
                    <p class="text-3xl font-bold text-amber-900">{{ $stats['orders_unattended'] }}</p>
                    <p class="text-xs text-amber-700 mt-1">Pagados o en preparación. Atiéndelos pronto.</p>
                </div>
                <svg class="w-12 h-12 text-amber-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25L18 19.5l4.5-4.5M3 8.25c0-1.243 1.007-2.25 2.25-2.25h13.5C19.993 6 21 7.007 21 8.25v3a2.25 2.25 0 01-1.5 2.122m-15-5.122v.225M3 11.25v.255M3 14.25v.255M3 17.25c0 1.243 1.007 2.25 2.25 2.25h7.5"/>
                </svg>
            </div>
            @if($recentUnattendedOrders->isNotEmpty())
                <div class="mt-4 pt-4 border-t border-amber-200/60 space-y-1.5">
                    @foreach($recentUnattendedOrders as $o)
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-mono text-amber-900">{{ $o->order_number }}</span>
                            <span class="text-amber-700">{{ $o->customer_name }} · {{ $o->location->esTranslation?->name ?? '—' }} · {{ $o->pickup_at->format('d/m H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </a>
    @endif

    {{-- ── Métricas ─────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">

        <a href="{{ route('admin.orders.index') }}"
           class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:shadow-md
                  transition-shadow group">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Pedidos</p>
            <p class="text-3xl font-bold text-slate-900">{{ $stats['orders_total'] }}</p>
            @if(($stats['orders_today'] ?? 0) > 0)
                <p class="text-xs text-violet-600 mt-2">
                    {{ $stats['orders_today'] }} para hoy
                </p>
            @else
                <p class="text-xs text-indigo-500 mt-2 group-hover:underline">Ver todos →</p>
            @endif
        </a>

        <a href="{{ route('admin.categories.index') }}"
           class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:shadow-md
                  transition-shadow group">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Categorías</p>
            <p class="text-3xl font-bold text-slate-900">{{ $stats['categories'] }}</p>
            <p class="text-xs text-indigo-500 mt-2 group-hover:underline">Ver todas →</p>
        </a>

        <a href="{{ route('admin.products.index') }}"
           class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:shadow-md
                  transition-shadow group">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Productos</p>
            <p class="text-3xl font-bold text-slate-900">{{ $stats['products'] }}</p>
            <p class="text-xs text-indigo-500 mt-2 group-hover:underline">Ver todos →</p>
        </a>

        <a href="{{ route('admin.promotions.index') }}"
           class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:shadow-md
                  transition-shadow group">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Promociones</p>
            <p class="text-3xl font-bold text-slate-900">{{ $stats['promotions'] }}</p>
            @if($stats['promotions_active'] > 0)
                <p class="text-xs text-green-600 mt-2">
                    {{ $stats['promotions_active'] }} activa{{ $stats['promotions_active'] !== 1 ? 's' : '' }} ahora
                </p>
            @else
                <p class="text-xs text-slate-400 mt-2 group-hover:underline">Ver todas →</p>
            @endif
        </a>

        <a href="{{ route('admin.media.index') }}"
           class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:shadow-md
                  transition-shadow group">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Archivos</p>
            <p class="text-3xl font-bold text-slate-900">{{ $stats['media'] }}</p>
            <p class="text-xs text-indigo-500 mt-2 group-hover:underline">Librería de media →</p>
        </a>

    </div>

    {{-- ── Estado de productos ──────────────────────────────────────────────── --}}
    @if($stats['products'] > 0)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-sm font-semibold text-slate-700">Estado del catálogo</p>
                @php $pct = $stats['products'] > 0 ? round(($stats['published'] / $stats['products']) * 100) : 0; @endphp
                <p class="text-xs text-slate-400">{{ $pct }}% publicado</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="flex items-center gap-1.5">
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-green-400"></span>
                    <span class="text-slate-600">{{ $stats['published'] }} publicados</span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                    <span class="text-slate-600">{{ $stats['drafts'] }} borradores</span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                    <span class="text-slate-600">{{ $stats['products'] - $stats['published'] - $stats['drafts'] }} archivados</span>
                </span>
            </div>
            <div class="mt-3 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-1.5 rounded-full bg-green-400 transition-all" style="width: {{ $pct }}%"></div>
            </div>
        </div>
    @endif

    {{-- ── Acciones rápidas ─────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Acciones rápidas</h2>
        <div class="flex flex-wrap gap-3">
            @can('create', \App\Models\ProductCategory::class)
                <a href="{{ route('admin.categories.create') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2.5
                          text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                    + Nueva categoría
                </a>
            @endcan
            @can('create', \App\Models\Product::class)
                <a href="{{ route('admin.products.create') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2.5
                          text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                    + Nuevo producto
                </a>
            @endcan
            @can('create', \App\Models\Promotion::class)
                <a href="{{ route('admin.promotions.create') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2.5
                          text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                    + Nueva promoción
                </a>
            @endcan
            @can('create', \App\Models\MediaAsset::class)
                <a href="{{ route('admin.media.create') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2.5
                          text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                    ↑ Subir media
                </a>
            @endcan
        </div>
    </div>

</div>
@endsection
