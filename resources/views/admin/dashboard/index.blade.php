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

    {{-- ── Métricas de contenido ────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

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
