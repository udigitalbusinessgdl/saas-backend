@extends('admin.layouts.app')

@section('title', 'Media — ' . ($product->esTranslation?->name ?? $product->slug))

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.products.index') }}"
           class="text-slate-400 hover:text-slate-700 transition-colors">Productos</a>
        <span class="text-slate-300">/</span>
        <a href="{{ route('admin.products.edit', $product) }}"
           class="text-slate-400 hover:text-slate-700 transition-colors">
            {{ $product->esTranslation?->name ?? $product->slug }}
        </a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Media</span>
    </nav>
@endsection

@section('content')
<div class="space-y-8">

    {{-- ── Cabecera ─────────────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold text-slate-900">
            Media de
            <span class="text-indigo-600">{{ $product->esTranslation?->name ?? $product->slug }}</span>
        </h1>
        <a href="{{ route('admin.products.edit', $product) }}"
           class="text-sm text-slate-500 hover:text-slate-700 transition-colors">
            ← Volver al producto
        </a>
    </div>

    {{-- ── Media adjunta ────────────────────────────────────────────────────── --}}
    <div>
        <h2 class="text-sm font-semibold text-slate-700 mb-3">
            Archivos adjuntos
            <span class="ml-1 text-slate-400 font-normal">({{ $product->media->count() }})</span>
        </h2>

        @if($product->media->isEmpty())
            <div class="bg-white border-2 border-dashed border-slate-300 rounded-xl py-12 text-center">
                <p class="text-slate-500 text-sm">Este producto no tiene media adjunta todavía.</p>
                <p class="text-slate-400 text-xs mt-1">Usa la sección de abajo para vincular archivos.</p>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach($product->media as $asset)
                    <div class="relative bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden group">

                        {{-- Thumbnail --}}
                        <div class="aspect-square bg-slate-100 flex items-center justify-center overflow-hidden">
                            @if($asset->isImage())
                                <img src="{{ $asset->publicUrl() }}"
                                     alt="{{ $asset->alt_text ?? $asset->filename }}"
                                     class="w-full h-full object-cover"
                                     loading="lazy">
                            @else
                                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor"
                                     stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25"/>
                                </svg>
                            @endif
                        </div>

                        {{-- Info + Desvincular --}}
                        <div class="px-2.5 py-2">
                            <p class="text-xs text-slate-600 truncate" title="{{ $asset->filename }}">
                                {{ $asset->filename }}
                            </p>
                            <p class="text-xs text-slate-400">{{ $asset->pivot->collection }}</p>
                        </div>

                        {{-- Desvincular overlay --}}
                        <form method="POST"
                              action="{{ route('admin.products.media.detach', [$product, $asset]) }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="collection" value="{{ $asset->pivot->collection }}">
                            <button type="submit"
                                    title="Desvincular"
                                    class="absolute top-1.5 right-1.5 w-6 h-6 flex items-center justify-center
                                           rounded-full bg-white/90 text-red-500 shadow-sm border border-red-200
                                           opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                     stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ── Disponibles para adjuntar ────────────────────────────────────────── --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-semibold text-slate-700">Agregar desde librería</h2>
            <a href="{{ route('admin.media.create') }}"
               class="text-xs text-indigo-600 hover:underline">
                + Subir nuevo archivo
            </a>
        </div>

        @if($available->isEmpty())
            <div class="bg-slate-50 rounded-xl border border-slate-200 py-10 text-center">
                <p class="text-slate-500 text-sm">No hay más archivos disponibles en la librería.</p>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach($available as $asset)
                    <div class="relative bg-white rounded-xl border border-slate-200 shadow-sm
                                overflow-hidden hover:border-indigo-300 transition-colors group">

                        {{-- Thumbnail --}}
                        <div class="aspect-square bg-slate-100 flex items-center justify-center overflow-hidden">
                            @if($asset->isImage())
                                <img src="{{ $asset->publicUrl() }}"
                                     alt="{{ $asset->alt_text ?? $asset->filename }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                     loading="lazy">
                            @else
                                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor"
                                     stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25"/>
                                </svg>
                            @endif
                        </div>

                        {{-- Info --}}
                        <div class="px-2.5 py-2">
                            <p class="text-xs text-slate-600 truncate" title="{{ $asset->filename }}">
                                {{ $asset->filename }}
                            </p>
                            <p class="text-xs text-slate-400">{{ $asset->humanSize() }}</p>
                        </div>

                        {{-- Adjuntar overlay --}}
                        <form method="POST"
                              action="{{ route('admin.products.media.attach', [$product, $asset]) }}"
                              class="absolute inset-0 flex items-center justify-center
                                     bg-indigo-900/0 group-hover:bg-indigo-900/40 transition-colors">
                            @csrf
                            <input type="hidden" name="collection" value="gallery">
                            <button type="submit"
                                    class="opacity-0 group-hover:opacity-100 transition-opacity
                                           inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5
                                           text-xs font-medium text-white shadow-md hover:bg-indigo-700">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                     stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                                Adjuntar
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            {{-- Paginación --}}
            @if($available->hasPages())
                <div class="flex justify-center mt-4">
                    {{ $available->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
