@extends('admin.layouts.app')

@section('title', 'Editar promoción')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.promotions.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Promociones</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Editar</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl">

    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Editar promoción</h1>
        <div class="flex items-center gap-3">
            @include('admin.partials._status-badge', ['status' => $promotion->status])
            @if($promotion->published_at)
                <span class="text-xs text-slate-400">Publicada el {{ $promotion->published_at->format('d/m/Y') }}</span>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('admin.promotions.update', $promotion) }}" novalidate>
        @csrf
        @method('PUT')

        <div class="space-y-6">

            {{-- Contenido (es) --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
                <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Contenido</h2>

                @include('admin.partials._form-group', [
                    'name'     => 'title',
                    'label'    => 'Título',
                    'value'    => old('title', $promotion->esTranslation?->title),
                    'required' => true,
                ])

                @include('admin.partials._form-group', [
                    'name'  => 'subtitle',
                    'label' => 'Subtítulo',
                    'value' => old('subtitle', $promotion->esTranslation?->subtitle),
                ])

                @include('admin.partials._form-group', [
                    'name'  => 'description',
                    'label' => 'Descripción',
                    'type'  => 'textarea',
                    'value' => old('description', $promotion->esTranslation?->description),
                    'rows'  => 3,
                ])
            </div>

            {{-- Configuración --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
                <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Configuración</h2>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'priority',
                        'label' => 'Prioridad',
                        'type'  => 'number',
                        'value' => old('priority', $promotion->priority),
                        'help'  => 'Mayor número = aparece primero (0–255).',
                    ])

                    @include('admin.partials._form-group', [
                        'name'  => 'kind',
                        'label' => 'Tipo',
                        'value' => old('kind', $promotion->kind),
                        'help'  => 'Ej. banner, popup, sidebar.',
                    ])
                </div>

                @include('admin.partials._form-group', [
                    'name'  => 'slug',
                    'label' => 'Slug',
                    'value' => old('slug', $promotion->slug),
                    'help'  => 'Identificador único en la URL.',
                ])
            </div>

            {{-- Enlace --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
                <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Enlace (CTA)</h2>

                @include('admin.partials._form-group', [
                    'name'        => 'cta_url',
                    'label'       => 'URL del enlace',
                    'type'        => 'url',
                    'value'       => old('cta_url', $promotion->cta_url),
                    'placeholder' => 'https://...',
                ])

                @include('admin.partials._form-group', [
                    'name'        => 'button_label',
                    'label'       => 'Texto del botón',
                    'value'       => old('button_label', $promotion->button_label),
                    'placeholder' => 'Ej. Ver oferta',
                ])
            </div>

            {{-- Ventana activa --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
                <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Ventana de vigencia</h2>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'start_at',
                        'label' => 'Inicio',
                        'type'  => 'datetime-local',
                        'value' => old('start_at', $promotion->start_at?->format('Y-m-d\TH:i')),
                        'help'  => 'Opcional.',
                    ])

                    @include('admin.partials._form-group', [
                        'name'  => 'end_at',
                        'label' => 'Fin',
                        'type'  => 'datetime-local',
                        'value' => old('end_at', $promotion->end_at?->format('Y-m-d\TH:i')),
                        'help'  => 'Debe ser posterior al inicio.',
                    ])
                </div>
            </div>

            {{-- Media --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
                <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Banner / Imagen</h2>

                @if($promotion->media)
                    <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-lg border border-slate-200">
                        <div class="text-xs text-slate-500">
                            <p class="font-medium text-slate-700">{{ $promotion->media->filename }}</p>
                            <p>{{ $promotion->media->humanSize() }}</p>
                        </div>
                    </div>
                @endif

                <div>
                    <label for="media_id" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Cambiar imagen
                    </label>
                    <select id="media_id" name="media_id"
                            class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                   text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                   focus:ring-indigo-500 focus:border-indigo-500 transition">
                        <option value="">Sin imagen</option>
                        @foreach($mediaAssets as $asset)
                            <option value="{{ $asset->id }}"
                                    {{ old('media_id', $promotion->media_id) == $asset->id ? 'selected' : '' }}>
                                {{ $asset->filename }}
                                @if($asset->alt_text) — {{ $asset->alt_text }} @endif
                            </option>
                        @endforeach
                    </select>
                    @error('media_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Productos vinculados --}}
            @if($products->isNotEmpty())
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-4">
                <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Productos vinculados</h2>

                <div class="max-h-48 overflow-y-auto space-y-2 pr-1">
                    @foreach($products as $product)
                        <label class="flex items-center gap-3 cursor-pointer group">
                            <input type="checkbox"
                                   name="product_ids[]"
                                   value="{{ $product->id }}"
                                   {{ in_array($product->id, old('product_ids', $linkedProductIds)) ? 'checked' : '' }}
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm text-slate-700 group-hover:text-slate-900">
                                {{ $product->esTranslation?->name ?? $product->slug }}
                            </span>
                        </label>
                    @endforeach
                </div>

                @error('product_ids')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            @endif

        </div>

        <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-200">
            <a href="{{ route('admin.promotions.index') }}"
               class="text-sm text-slate-500 hover:text-slate-700 transition-colors">
                Cancelar
            </a>
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                           text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                Guardar cambios
            </button>
        </div>
    </form>

</div>
@endsection
