@extends('admin.layouts.app')

@section('title', $gallery->esTranslation?->name ?? 'Galería')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.galleries.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Galerías</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">{{ $gallery->esTranslation?->name ?? 'Galería' }}</span>
    </nav>
@endsection

@section('content')
<div class="space-y-6">

    {{-- ── Header ──────────────────────────────────────────────────────────── --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">{{ $gallery->esTranslation?->name ?? '—' }}</h1>
            @if($gallery->esTranslation?->description)
                <p class="text-sm text-slate-500 mt-0.5">{{ $gallery->esTranslation->description }}</p>
            @endif
            <p class="text-xs text-slate-400 mt-1 font-mono">{{ $gallery->slug }}</p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @php
                $colors = ['draft' => 'bg-slate-100 text-slate-600', 'published' => 'bg-green-100 text-green-700', 'archived' => 'bg-amber-100 text-amber-700'];
                $statusVal = is_object($gallery->status) ? $gallery->status->value : $gallery->status;
                $color = $colors[$statusVal] ?? 'bg-slate-100 text-slate-600';
                $label = is_object($gallery->status) ? $gallery->status->label() : ucfirst($statusVal);
            @endphp
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $color }}">{{ $label }}</span>

            @can('update', $gallery)
                <a href="{{ route('admin.galleries.edit', $gallery) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 transition-colors">
                    Editar
                </a>
            @endcan

            @if($gallery->isDraft() || $gallery->isArchived())
                @can('publish', $gallery)
                    <form method="POST" action="{{ route('admin.galleries.publish', $gallery) }}">
                        @csrf
                        <button class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm hover:bg-green-700 transition-colors">
                            Publicar
                        </button>
                    </form>
                @endcan
            @endif

            @if($gallery->isPublished())
                @can('archive', $gallery)
                    <form method="POST" action="{{ route('admin.galleries.archive', $gallery) }}">
                        @csrf
                        <button class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-700 shadow-sm hover:bg-amber-100 transition-colors">
                            Archivar
                        </button>
                    </form>
                @endcan
            @endif

            @can('delete', $gallery)
                <form method="POST" action="{{ route('admin.galleries.destroy', $gallery) }}"
                      data-confirm="¿Eliminar esta galería? Las imágenes asociadas se desvincularán."
                      data-confirm-title="Eliminar galería"
                      data-confirm-action="Eliminar"
                      data-confirm-variant="danger">
                    @csrf @method('DELETE')
                    <button class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-sm font-medium text-red-600 shadow-sm hover:bg-red-100 transition-colors">
                        Eliminar
                    </button>
                </form>
            @endcan
        </div>
    </div>

    {{-- ── Gallery items ────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-700">
                Imágenes
                <span class="ml-1.5 inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">
                    {{ $gallery->items->count() }}
                </span>
            </h2>
        </div>

        @if($gallery->items->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach($gallery->items as $item)
                    <div class="flex items-center gap-4 px-5 py-3">
                        {{-- Thumbnail --}}
                        <div class="w-14 h-14 rounded-lg bg-slate-100 shrink-0 overflow-hidden">
                            @if($item->media?->isImage())
                                <img src="{{ $item->media->publicUrl() }}"
                                     alt="{{ $item->media->alt_text }}"
                                     class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                                    </svg>
                                </div>
                            @endif
                        </div>

                        {{-- Info + caption edit --}}
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-800 truncate">{{ $item->media?->filename ?? '—' }}</p>
                            <p class="text-xs text-slate-400 font-mono">{{ $item->media?->humanSize() }}</p>
                        </div>

                        {{-- Caption inline edit --}}
                        @can('manageItems', $gallery)
                            <form method="POST" action="{{ route('admin.galleries.items.update', [$gallery, $item]) }}"
                                  class="flex items-center gap-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="sort_order" value="{{ $item->sort_order }}">
                                <input type="text"
                                       name="caption"
                                       value="{{ $item->caption }}"
                                       placeholder="Pie de foto…"
                                       class="block w-48 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-700 placeholder-slate-400 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                <button type="submit"
                                        class="text-xs font-medium text-indigo-600 hover:text-indigo-800 whitespace-nowrap">
                                    Guardar
                                </button>
                            </form>
                        @endcan

                        {{-- Sort order --}}
                        <span class="text-xs text-slate-400 w-6 text-center">{{ $item->sort_order }}</span>

                        {{-- Remove --}}
                        @can('manageItems', $gallery)
                            <form method="POST" action="{{ route('admin.galleries.items.remove', [$gallery, $item]) }}"
                                  data-confirm="¿Quitar esta imagen de la galería?"
                                  data-confirm-title="Quitar imagen"
                                  data-confirm-action="Quitar"
                                  data-confirm-variant="warn">
                                @csrf @method('DELETE')
                                <button class="text-xs font-medium text-red-500 hover:text-red-700 whitespace-nowrap">
                                    Quitar
                                </button>
                            </form>
                        @endcan
                    </div>
                @endforeach
            </div>
        @else
            <p class="px-5 py-10 text-center text-sm text-slate-400">
                No hay imágenes en esta galería. Agrega una desde la biblioteca de media.
            </p>
        @endif
    </div>

    {{-- ── Add item from media library ─────────────────────────────────────── --}}
    @can('manageItems', $gallery)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-semibold text-slate-700">Agregar imagen desde la biblioteca</h2>
            </div>

            <div class="p-5">
                <form method="POST" action="{{ route('admin.galleries.items.add', $gallery) }}" class="flex items-end gap-4">
                    @csrf

                    <div class="flex-1">
                        <label for="media_asset_id" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Imagen <span class="text-red-500">*</span>
                        </label>
                        <select id="media_asset_id"
                                name="media_asset_id"
                                required
                                class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                            <option value="">— Selecciona un archivo —</option>
                            @foreach($availableMedia as $asset)
                                <option value="{{ $asset->id }}">
                                    {{ $asset->filename }}
                                    ({{ $asset->humanSize() }})
                                    @if(!$asset->isImage()) [no imagen] @endif
                                </option>
                            @endforeach
                        </select>
                        @error('media_asset_id')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="w-56">
                        <label for="caption" class="block text-sm font-medium text-slate-700 mb-1.5">Pie de foto</label>
                        <input type="text"
                               id="caption"
                               name="caption"
                               value="{{ old('caption') }}"
                               placeholder="Opcional…"
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                    </div>

                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        Agregar
                    </button>
                </form>

                @if($availableMedia->isEmpty())
                    <p class="mt-3 text-xs text-slate-400">
                        No hay archivos en la biblioteca.
                        <a href="{{ route('admin.media.create') }}" class="text-indigo-600 hover:underline">Subir uno ahora →</a>
                    </p>
                @endif
            </div>
        </div>

        {{-- Media thumbnail grid for visual selection --}}
        @if($availableMedia->isNotEmpty())
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-semibold text-slate-700">Vista previa de la biblioteca</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Selecciona el ID del archivo en el desplegable de arriba para agregarlo.</p>
                </div>
                <div class="p-5 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                    @foreach($availableMedia as $asset)
                        @if($asset->isImage())
                            <div class="group relative rounded-lg overflow-hidden bg-slate-100 aspect-square cursor-default"
                                 title="{{ $asset->filename }} (ID: {{ $asset->id }})">
                                <img src="{{ $asset->publicUrl() }}"
                                     alt="{{ $asset->alt_text }}"
                                     class="w-full h-full object-cover transition group-hover:opacity-80">
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition flex items-end p-1.5">
                                    <span class="hidden group-hover:block text-white text-xs font-mono bg-black/60 rounded px-1 py-0.5 leading-tight truncate w-full">
                                        #{{ $asset->id }}
                                    </span>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    @endcan

</div>
@endsection
