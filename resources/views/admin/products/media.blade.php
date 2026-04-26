@extends('admin.layouts.app')

@section('title', 'Media — ' . ($product->esTranslation?->name ?? $product->slug))

@php
    use App\Services\Media\MediaConstraints;
    $atCap = $remainingSlots === 0;
@endphp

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
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">
                Media de
                <span class="text-indigo-600">{{ $product->esTranslation?->name ?? $product->slug }}</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                <span class="font-mono font-medium {{ $atCap ? 'text-red-600' : 'text-slate-700' }}">
                    {{ $currentCount }} / {{ $imageCap }}
                </span>
                imágenes adjuntas
                @if($atCap)
                    <span class="text-red-600 font-medium ml-1">— límite alcanzado</span>
                @endif
            </p>
        </div>
        <a href="{{ route('admin.products.edit', $product) }}"
           class="text-sm text-slate-500 hover:text-slate-700 transition-colors whitespace-nowrap">
            ← Volver al producto
        </a>
    </div>

    @if($atCap)
        <div class="bg-amber-50 border border-amber-200 text-amber-900 text-sm px-4 py-3 rounded-lg flex items-start gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            <div>
                <strong>Este producto ya tiene el máximo de {{ $imageCap }} imágenes.</strong>
                Desvincula alguna primero (botón × en la esquina de cada imagen) si quieres agregar otra.
            </div>
        </div>
    @endif

    {{-- ── Media adjunta ────────────────────────────────────────────────────── --}}
    <div>
        <h2 class="text-sm font-semibold text-slate-700 mb-3">
            Imágenes adjuntas
            <span class="ml-1 text-slate-400 font-normal">({{ $product->media->count() }})</span>
        </h2>

        @if($product->media->isEmpty())
            <div class="bg-white border-2 border-dashed border-slate-300 rounded-xl py-12 text-center">
                <p class="text-slate-500 text-sm">Este producto no tiene imágenes adjuntas todavía.</p>
                <p class="text-slate-400 text-xs mt-1">Usa la sección de abajo para vincular imágenes de tu librería.</p>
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

                        {{-- Info --}}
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
                    @php
                        $isVideo = ! $asset->isImage();
                        // Para gallery solo admite imágenes; videos quedan disabled.
                        $disabled = $atCap || $isVideo;
                        $disabledReason = $atCap
                            ? "Producto con $imageCap imágenes (límite)"
                            : ($isVideo ? 'Solo se permiten imágenes en gallery del producto' : '');
                    @endphp
                    <div class="relative bg-white rounded-xl border border-slate-200 shadow-sm
                                overflow-hidden group {{ $disabled ? 'opacity-60' : 'hover:border-indigo-300' }} transition-colors">

                        {{-- Thumbnail --}}
                        <div class="aspect-square bg-slate-100 flex items-center justify-center overflow-hidden">
                            @if($asset->isImage())
                                <img src="{{ $asset->publicUrl() }}"
                                     alt="{{ $asset->alt_text ?? $asset->filename }}"
                                     class="w-full h-full object-cover {{ ! $disabled ? 'group-hover:scale-105' : '' }} transition-transform duration-300"
                                     loading="lazy">
                            @else
                                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor"
                                     stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                </svg>
                            @endif
                        </div>

                        {{-- Info --}}
                        <div class="px-2.5 py-2">
                            <p class="text-xs text-slate-600 truncate" title="{{ $asset->filename }}">
                                {{ $asset->filename }}
                            </p>
                            <p class="text-xs text-slate-400">
                                {{ $asset->humanSize() }}
                                @if($isVideo)
                                    <span class="text-amber-600">· video</span>
                                @endif
                            </p>
                        </div>

                        {{-- Adjuntar overlay --}}
                        @if(! $disabled)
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
                        @else
                            <div class="absolute inset-0 flex items-center justify-center bg-slate-900/0 group-hover:bg-slate-900/30 transition-colors"
                                 title="{{ $disabledReason }}">
                                <span class="opacity-0 group-hover:opacity-100 transition-opacity
                                             text-xs font-medium text-white bg-slate-800/90 px-3 py-1.5 rounded-lg shadow-md text-center max-w-[90%]">
                                    {{ $disabledReason }}
                                </span>
                            </div>
                        @endif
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
