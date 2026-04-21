@extends('admin.layouts.app')

@section('title', 'Sucursales')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Sucursales</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Sucursales</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ $locations->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\Location::class)
            <a href="{{ route('admin.locations.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                Nueva sucursal
            </a>
        @endcan
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Nombre</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Dirección</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Teléfonos</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Estado</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Orden</th>
                    <th class="relative px-5 py-3.5"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($locations as $location)
                    @php $deleted = $location->trashed(); @endphp
                    <tr class="{{ $deleted ? 'bg-slate-50/60 opacity-60' : 'hover:bg-slate-50/50' }} transition-colors">
                        <td class="px-5 py-4">
                            <div>
                                <p class="text-sm font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">{{ $location->esTranslation?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-400 font-mono">{{ $location->slug }}</p>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-sm text-slate-600">{{ $location->address }}</td>
                        <td class="px-5 py-4 text-sm text-slate-600">{{ implode(', ', $location->phones ?? []) ?: ($location->phone ?? '—') }}</td>
                        <td class="px-5 py-4">@if(!$deleted) @include('admin.partials._status-badge', ['status' => $location->status]) @endif</td>
                        <td class="px-5 py-4 text-sm text-slate-600">{{ $location->sort_order }}</td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($deleted)
                                    @can('restore', $location)
                                        <form method="POST" action="{{ route('admin.locations.restore', $location->id) }}">@csrf
                                            <button type="submit" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    @if($location->isDraft())
                                        @can('publish', $location)
                                            <form method="POST" action="{{ route('admin.locations.publish', $location) }}">@csrf
                                                <button type="submit" class="text-xs font-medium text-green-600 hover:text-green-800">Publicar</button>
                                            </form>
                                        @endcan
                                    @elseif($location->isPublished())
                                        @can('archive', $location)
                                            <form method="POST" action="{{ route('admin.locations.archive', $location) }}">@csrf
                                                <button type="submit" class="text-xs font-medium text-amber-600 hover:text-amber-800">Archivar</button>
                                            </form>
                                        @endcan
                                    @endif

                                    <a href="{{ route('admin.locations.edit', $location) }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Editar</a>

                                    @can('delete', $location)
                                        <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" onsubmit="return confirm('¿Eliminar esta sucursal?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-red-500 hover:text-red-700">Eliminar</button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">No hay sucursales registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($locations->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $locations->links() }}</div>
        @endif
    </div>
</div>
@endsection
