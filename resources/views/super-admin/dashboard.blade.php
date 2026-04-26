@extends('super-admin.layouts.app')

@section('title', 'Dashboard')

@section('breadcrumb')
    <span class="text-slate-700 text-sm font-medium">Dashboard</span>
@endsection

@section('content')
<div class="space-y-6">

    <h1 class="text-xl font-semibold text-slate-900">
        Hola, {{ auth()->user()->name }}
        <span class="ml-2 text-sm font-normal text-slate-400">Super-admin Udigital</span>
    </h1>

    {{-- ── Métricas principales ─────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('super-admin.tenants.index') }}"
           class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:shadow-md transition-shadow group">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Tenants</p>
            <p class="text-3xl font-bold text-slate-900">{{ $stats['tenants_total'] }}</p>
            <p class="text-xs text-violet-600 mt-2 group-hover:underline">Ver todos →</p>
        </a>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Activos</p>
            <p class="text-3xl font-bold text-green-600">{{ $stats['tenants_active'] }}</p>
            @if($stats['tenants_suspended'] > 0)
                <p class="text-xs text-amber-600 mt-2">{{ $stats['tenants_suspended'] }} suspendido(s)</p>
            @else
                <p class="text-xs text-slate-400 mt-2">Sin suspendidos</p>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Archivados</p>
            <p class="text-3xl font-bold text-slate-700">{{ $stats['tenants_archived'] }}</p>
            <p class="text-xs text-slate-400 mt-2">Soft delete (recuperables)</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-1">Usuarios</p>
            <p class="text-3xl font-bold text-slate-900">{{ $stats['users_total'] }}</p>
            <p class="text-xs text-slate-500 mt-2">
                {{ $stats['users_super_admin'] }} super-admin · {{ $stats['users_tenant'] }} en tenants
            </p>
        </div>
    </div>

    {{-- ── Acciones rápidas ─────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Acciones rápidas</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('super-admin.tenants.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-violet-600 px-4 py-2 text-sm font-medium
                      text-white hover:bg-violet-700 transition-colors">
                + Nuevo tenant
            </a>
            <a href="{{ route('super-admin.tenants.index') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2.5
                      text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                Gestionar tenants
            </a>
        </div>
    </div>

    {{-- ── Tenants recientes ────────────────────────────────────────────────── --}}
    @if($recentTenants->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-700">Últimos tenants creados</h2>
                <a href="{{ route('super-admin.tenants.index') }}"
                   class="text-xs text-violet-600 hover:text-violet-800 font-medium">Ver todos →</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach($recentTenants as $tenant)
                    <li class="px-6 py-3 flex items-center justify-between hover:bg-slate-50/50">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="inline-block w-3 h-3 rounded-full shrink-0"
                                  style="background-color: {{ $tenant->primary_color }}"></span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-900 truncate">
                                    {{ $tenant->name }}
                                    @if($tenant->trashed())
                                        <span class="text-xs text-slate-400 ml-1">(archivado)</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500 font-mono">{{ $tenant->slug }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            @php
                                $statusColors = [
                                    'active'    => 'bg-green-100 text-green-700',
                                    'suspended' => 'bg-amber-100 text-amber-700',
                                    'cancelled' => 'bg-slate-100 text-slate-700',
                                ];
                            @endphp
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-medium {{ $statusColors[$tenant->status] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $tenant->status }}
                            </span>
                            @if(! $tenant->trashed())
                                <a href="{{ route('super-admin.tenants.edit', $tenant) }}"
                                   class="text-xs text-violet-600 hover:text-violet-800">Editar</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

</div>
@endsection
