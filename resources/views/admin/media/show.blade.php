@extends('admin.layouts.app')

@section('title', $asset->filename)

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.media.index') }}"
           class="text-slate-400 hover:text-slate-700 transition-colors">Media</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium truncate max-w-xs">{{ $asset->filename }}</span>
    </nav>
@endsection

@section('content')
<div class="max-w-3xl space-y-6">

    {{-- ── Cabecera ─────────────────────────────────────────────────────────── --}}
    <div class="flex items-start justify-between gap-4">
        <h1 class="text-xl font-semibold text-slate-900 break-all">{{ $asset->filename }}</h1>
        <a href="{{ route('admin.media.index') }}"
           class="shrink-0 text-sm text-slate-500 hover:text-slate-700 transition-colors">
            ← Volver
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        {{-- ── Preview ──────────────────────────────────────────────────────── --}}
        <div class="lg:col-span-3">
            <div class="bg-slate-100 rounded-xl overflow-hidden flex items-center justify-center min-h-64">
                @if($asset->isImage())
                    <img src="{{ $asset->publicUrl() }}"
                         alt="{{ $asset->alt_text ?? $asset->filename }}"
                         class="max-w-full max-h-96 object-contain">
                @else
                    <div class="flex flex-col items-center gap-3 py-16 text-slate-400">
                        <svg class="w-16 h-16" fill="none" stroke="currentColor"
                             stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                        </svg>
                        <span class="text-sm">{{ $asset->mime_type }}</span>
                    </div>
                @endif
            </div>

            {{-- URL pública --}}
            <div class="mt-3 flex items-center gap-2">
                <input type="text"
                       value="{{ $asset->publicUrl() }}"
                       readonly
                       onclick="this.select()"
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-500
                              bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                <a href="{{ $asset->publicUrl() }}"
                   target="_blank"
                   class="shrink-0 rounded-lg border border-slate-300 p-2 text-slate-500
                          hover:border-indigo-400 hover:text-indigo-600 transition-colors"
                   title="Abrir en nueva pestaña">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                    </svg>
                </a>
            </div>
        </div>

        {{-- ── Metadata + acciones ──────────────────────────────────────────── --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Metadata --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm divide-y divide-slate-100">
                <div class="px-4 py-3">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest mb-0.5">
                        Tipo
                    </p>
                    <p class="text-sm text-slate-800 font-mono">{{ $asset->mime_type }}</p>
                </div>
                <div class="px-4 py-3">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest mb-0.5">
                        Tamaño
                    </p>
                    <p class="text-sm text-slate-800">{{ $asset->humanSize() }}</p>
                </div>
                <div class="px-4 py-3">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest mb-0.5">
                        Disco
                    </p>
                    <p class="text-sm text-slate-800 font-mono">{{ $asset->disk }}</p>
                </div>
                @if($asset->alt_text)
                    <div class="px-4 py-3">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest mb-0.5">
                            Alt text
                        </p>
                        <p class="text-sm text-slate-800 italic">{{ $asset->alt_text }}</p>
                    </div>
                @endif
                <div class="px-4 py-3">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest mb-0.5">
                        Subido
                    </p>
                    <p class="text-sm text-slate-800"
                       title="{{ $asset->created_at->format('d/m/Y H:i:s') }}">
                        {{ $asset->created_at->diffForHumans() }}
                    </p>
                </div>
                @if($asset->uploadedBy)
                    <div class="px-4 py-3">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-widest mb-0.5">
                            Por
                        </p>
                        <p class="text-sm text-slate-800">{{ $asset->uploadedBy->name }}</p>
                    </div>
                @endif
            </div>

            {{-- Acciones --}}
            @can('delete', $asset)
                @php $linked = $asset->usageCount() @endphp
                @if($linked > 0)
                    <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                        <p class="font-medium">No se puede eliminar</p>
                        <p class="text-xs mt-0.5 text-amber-700">
                            Vinculado a {{ $linked }} {{ $linked === 1 ? 'recurso' : 'recursos' }}.
                            Desvincula primero para poder eliminarlo.
                        </p>
                    </div>
                @else
                    <form method="POST"
                          action="{{ route('admin.media.destroy', $asset) }}"
                          data-confirm="¿Eliminar este archivo permanentemente? Esta acción no se puede deshacer."
                          data-confirm-title="Eliminar archivo"
                          data-confirm-action="Eliminar"
                          data-confirm-variant="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-lg
                                       border border-red-200 px-4 py-2.5 text-sm font-medium text-red-600
                                       hover:bg-red-50 hover:border-red-300 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Eliminar archivo
                        </button>
                    </form>
                @endif
            @endcan

        </div>
    </div>

    {{-- ── Productos vinculados ─────────────────────────────────────────────── --}}
    @if($asset->products->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-semibold text-slate-700">
                    Productos vinculados
                    <span class="ml-1 text-slate-400 font-normal">({{ $asset->products->count() }})</span>
                </h2>
            </div>
            <ul class="divide-y divide-slate-50">
                @foreach($asset->products as $product)
                    <li class="flex items-center justify-between px-5 py-3">
                        <div>
                            <p class="text-sm font-medium text-slate-800">
                                {{ $product->esTranslation?->name ?? $product->slug }}
                            </p>
                            <p class="text-xs text-slate-400">
                                Colección: {{ $product->pivot->collection }}
                            </p>
                        </div>
                        <a href="{{ route('admin.products.edit', $product) }}"
                           class="text-xs text-indigo-600 hover:underline">
                            Ver producto →
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

</div>
@endsection
