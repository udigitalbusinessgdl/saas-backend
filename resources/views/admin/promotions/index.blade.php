@extends('admin.layouts.app')

@section('title', 'Promociones')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Promociones</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    {{-- Flash --}}
    @if(session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Cabecera --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Promociones</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ $promotions->total() }} registros en total</p>
        </div>
        @can('create', \App\Models\Promotion::class)
            <a href="{{ route('admin.promotions.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm
                      font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva promoción
            </a>
        @endcan
    </div>

    {{-- Tabla --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Título</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Prioridad</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Vigencia</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Estado</th>
                    <th class="px-5 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Tipo</th>
                    <th class="relative px-5 py-3.5"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($promotions as $promotion)
                    @php $deleted = $promotion->trashed(); @endphp
                    <tr class="{{ $deleted ? 'bg-slate-50/60 opacity-60' : 'hover:bg-slate-50/50' }} transition-colors">

                        {{-- Título + slug --}}
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                @if($deleted)
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                                                 bg-red-100 text-red-700 ring-1 ring-red-200">Eliminado</span>
                                @endif
                                <div>
                                    <p class="text-sm font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">
                                        {{ $promotion->esTranslation?->title ?? '—' }}
                                    </p>
                                    <p class="text-xs text-slate-400 font-mono">{{ $promotion->slug }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- Prioridad --}}
                        <td class="px-5 py-4">
                            @php
                                $p = $promotion->priority;
                                $pClass = match(true) {
                                    $p >= 100 => 'bg-red-100 text-red-700 ring-red-200',
                                    $p >= 50  => 'bg-orange-100 text-orange-700 ring-orange-200',
                                    $p >= 10  => 'bg-blue-100 text-blue-700 ring-blue-200',
                                    default   => 'bg-slate-100 text-slate-600 ring-slate-200',
                                };
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $pClass }}">
                                {{ $p }}
                            </span>
                        </td>

                        {{-- Vigencia --}}
                        <td class="px-5 py-4 text-xs text-slate-500">
                            @if($promotion->start_at || $promotion->end_at)
                                <div class="space-y-0.5">
                                    @if($promotion->start_at)
                                        <p>Desde: {{ $promotion->start_at->format('d/m/Y') }}</p>
                                    @endif
                                    @if($promotion->end_at)
                                        @php $expired = $promotion->end_at->isPast(); @endphp
                                        <p class="{{ $expired ? 'text-red-500' : '' }}">
                                            Hasta: {{ $promotion->end_at->format('d/m/Y') }}
                                            @if($expired) (expirada) @endif
                                        </p>
                                    @endif
                                </div>
                            @else
                                <span class="text-slate-400">Sin restricción</span>
                            @endif
                        </td>

                        {{-- Estado --}}
                        <td class="px-5 py-4">
                            @if(!$deleted)
                                @include('admin.partials._status-badge', ['status' => $promotion->status])
                            @endif
                        </td>

                        {{-- Tipo --}}
                        <td class="px-5 py-4 text-sm text-slate-500">
                            {{ $promotion->kind ?? '—' }}
                        </td>

                        {{-- Acciones --}}
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($deleted)
                                    @can('restore', $promotion)
                                        <form method="POST"
                                              action="{{ route('admin.promotions.restore', $promotion->id) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="text-xs font-medium text-indigo-600 hover:text-indigo-800 transition-colors">
                                                Restaurar
                                            </button>
                                        </form>
                                    @endcan
                                @else
                                    @if($promotion->isDraft())
                                        @can('publish', $promotion)
                                            <form method="POST"
                                                  action="{{ route('admin.promotions.publish', $promotion) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="text-xs font-medium text-green-600 hover:text-green-800 transition-colors">
                                                    Publicar
                                                </button>
                                            </form>
                                        @endcan
                                    @elseif($promotion->isPublished())
                                        @can('archive', $promotion)
                                            <form method="POST"
                                                  action="{{ route('admin.promotions.archive', $promotion) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="text-xs font-medium text-amber-600 hover:text-amber-800 transition-colors">
                                                    Archivar
                                                </button>
                                            </form>
                                        @endcan
                                    @endif

                                    <a href="{{ route('admin.promotions.show', $promotion) }}"
                                       class="text-xs font-medium text-slate-400 hover:text-slate-700 transition-colors">
                                        Ver
                                    </a>

                                    <a href="{{ route('admin.promotions.edit', $promotion) }}"
                                       class="text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors">
                                        Editar
                                    </a>

                                    @can('delete', $promotion)
                                        <form method="POST"
                                              action="{{ route('admin.promotions.destroy', $promotion) }}"
                                              onsubmit="return confirm('¿Eliminar esta promoción?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="text-xs font-medium text-red-500 hover:text-red-700 transition-colors">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center">
                            <p class="text-sm text-slate-400">No hay promociones registradas.</p>
                            @can('create', \App\Models\Promotion::class)
                                <a href="{{ route('admin.promotions.create') }}"
                                   class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-indigo-600 hover:text-indigo-800 transition-colors">
                                    Crear primera promoción →
                                </a>
                            @endcan
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($promotions->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $promotions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
