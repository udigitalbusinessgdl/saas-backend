@extends('super-admin.layouts.app')

@section('title', 'Resultado del import')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <a href="{{ route('super-admin.tenants.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Tenants</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Resultado del import</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-5">

    <h1 class="page-title">Tenant importado</h1>

    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
        <p>Tenant <strong>{{ $tenant->name }}</strong> ({{ $tenant->slug }}) procesado correctamente.</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="px-5 py-3 border-b border-slate-200">
            <h2 class="text-sm font-semibold text-slate-900">Resumen</h2>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 p-5">
            @foreach($summary as $key => $val)
                <div class="rounded-lg border border-slate-200 p-3 bg-slate-50/60">
                    <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">{{ str_replace('_', ' ', $key) }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ $val }}</div>
                </div>
            @endforeach
        </div>
    </div>

    @if(! empty($warnings))
        <div class="bg-white rounded-xl border border-amber-200 shadow-sm">
            <div class="px-5 py-3 border-b border-amber-200 bg-amber-50/50">
                <h2 class="text-sm font-semibold text-amber-900">Avisos ({{ count($warnings) }})</h2>
                <p class="text-xs text-amber-800 mt-0.5">Léelos antes de salir de esta pantalla — algunos no se mostrarán de nuevo.</p>
            </div>
            <ul class="px-5 py-3 space-y-2 text-sm text-slate-800">
                @foreach($warnings as $w)
                    <li class="flex gap-2">
                        <span class="text-amber-600 shrink-0">⚠</span>
                        <span>{{ $w }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(! empty($missingAssets))
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
            <div class="px-5 py-3 border-b border-slate-200">
                <h2 class="text-sm font-semibold text-slate-900">
                    Assets pendientes de subida manual ({{ count($missingAssets) }})
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Por decisión de diseño, las imágenes adicionales de cada producto NO se descargan
                    automáticamente. Súbelas manualmente desde el admin del tenant cuando puedas.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                        <tr>
                            <th class="px-5 py-2 text-left">Tipo</th>
                            <th class="px-5 py-2 text-left">Producto</th>
                            <th class="px-5 py-2 text-left">Slot</th>
                            <th class="px-5 py-2 text-left">URL original</th>
                            <th class="px-5 py-2 text-left">Motivo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($missingAssets as $asset)
                            <tr>
                                <td class="px-5 py-2 text-slate-700">{{ $asset['kind'] ?? '—' }}</td>
                                <td class="px-5 py-2 font-mono text-xs text-slate-600">{{ $asset['product_slug'] ?? '—' }}</td>
                                <td class="px-5 py-2 text-slate-600">#{{ $asset['image_index'] ?? '—' }}</td>
                                <td class="px-5 py-2 text-xs">
                                    <a href="{{ $asset['url'] }}" target="_blank" rel="noopener"
                                       class="text-violet-600 hover:text-violet-800 break-all">
                                        {{ \Illuminate\Support\Str::limit($asset['url'], 60) }}
                                    </a>
                                </td>
                                <td class="px-5 py-2 text-xs text-slate-500">{{ $asset['reason'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="flex items-center gap-3">
        <a href="{{ route('super-admin.tenants.edit', $tenant) }}" class="btn-primary">Editar tenant</a>
        <a href="{{ route('super-admin.tenants.index') }}" class="btn-secondary">Volver al listado</a>
    </div>
</div>
@endsection
