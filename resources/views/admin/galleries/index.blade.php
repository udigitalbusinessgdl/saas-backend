@extends('admin.layouts.app')

@section('title', 'Galerías')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Galerías</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    @if(session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Galerías</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ $galleries->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\Gallery::class)
            <a href="{{ route('admin.galleries.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva galería
            </a>
        @endcan
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Nombre</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Slug</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Orden</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Estado</th>
                    <th class="relative px-5 py-3.5"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($galleries as $gallery)
                    @php $deleted = $gallery->trashed(); @endphp
                    <tr class="{{ $deleted ? 'bg-slate-50/60 opacity-60' : 'hover:bg-slate-50/50' }} transition-colors">
                        <td class="px-5 py-4">
                            <span class="font-medium text-slate-900">{{ $gallery->esTranslation?->name ?? '—' }}</span>
                            @if($deleted)
                                <span class="ml-2 inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">Eliminado</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-sm text-slate-500 font-mono">{{ $gallery->slug }}</td>
                        <td class="px-5 py-4 text-sm text-slate-500">{{ $gallery->sort_order }}</td>
                        <td class="px-5 py-4">
                            @php
                                $colors = ['draft' => 'bg-slate-100 text-slate-600', 'published' => 'bg-green-100 text-green-700', 'archived' => 'bg-amber-100 text-amber-700'];
                                $statusVal = is_object($gallery->status) ? $gallery->status->value : $gallery->status;
                                $color = $colors[$statusVal] ?? 'bg-slate-100 text-slate-600';
                                $label = is_object($gallery->status) ? $gallery->status->label() : ucfirst($statusVal);
                            @endphp
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $color }}">{{ $label }}</span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($deleted)
                                    @can('restore', $gallery)
                                        <form method="POST" action="{{ route('admin.galleries.restore', $gallery->id) }}">
                                            @csrf
                                            <button class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('admin.galleries.show', $gallery) }}"
                                       class="text-xs font-medium text-slate-600 hover:text-slate-900">Ver</a>
                                    @can('update', $gallery)
                                        <a href="{{ route('admin.galleries.edit', $gallery) }}"
                                           class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Editar</a>
                                    @endcan
                                    @if($gallery->isDraft() || $gallery->isArchived())
                                        @can('publish', $gallery)
                                            <form method="POST" action="{{ route('admin.galleries.publish', $gallery) }}">
                                                @csrf
                                                <button class="text-xs font-medium text-green-600 hover:text-green-800">Publicar</button>
                                            </form>
                                        @endcan
                                    @endif
                                    @if($gallery->isPublished())
                                        @can('archive', $gallery)
                                            <form method="POST" action="{{ route('admin.galleries.archive', $gallery) }}">
                                                @csrf
                                                <button class="text-xs font-medium text-amber-600 hover:text-amber-800">Archivar</button>
                                            </form>
                                        @endcan
                                    @endif
                                    @can('delete', $gallery)
                                        <form method="POST" action="{{ route('admin.galleries.destroy', $gallery) }}"
                                              onsubmit="return confirm('¿Eliminar esta galería?')">
                                            @csrf @method('DELETE')
                                            <button class="text-xs font-medium text-red-500 hover:text-red-700">Eliminar</button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">No hay galerías registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $galleries->links() }}
</div>
@endsection
