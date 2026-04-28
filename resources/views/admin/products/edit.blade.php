@extends('admin.layouts.app')

@section('title', 'Editar producto')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.products.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Productos</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">{{ $product->esTranslation?->name ?? 'Editar' }}</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">

    {{-- Cabecera con estado --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-semibold text-slate-900">
                {{ $product->esTranslation?->name ?? 'Editar producto' }}
            </h1>
            @include('admin.partials._status-badge', ['status' => $product->status])
        </div>

        <div class="flex items-center gap-2">
            @if($product->isDraft())
                @can('publish', $product)
                    <form method="POST" action="{{ route('admin.products.publish', $product) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center rounded-lg bg-green-600 px-3.5 py-2
                                       text-xs font-medium text-white hover:bg-green-700 transition-colors">
                            Publicar
                        </button>
                    </form>
                @endcan
            @elseif($product->isPublished())
                @can('archive', $product)
                    <form method="POST" action="{{ route('admin.products.archive', $product) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center rounded-lg bg-amber-500 px-3.5 py-2
                                       text-xs font-medium text-white hover:bg-amber-600 transition-colors">
                            Archivar
                        </button>
                    </form>
                @endcan
            @endif

            @can('delete', $product)
                <form method="POST"
                      action="{{ route('admin.products.destroy', $product) }}"
                      data-confirm="¿Eliminar este producto? Podrás restaurarlo desde la papelera."
                      data-confirm-title="Eliminar producto"
                      data-confirm-action="Eliminar"
                      data-confirm-variant="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center rounded-lg border border-slate-200 px-3.5 py-2
                                   text-xs font-medium text-red-600 hover:border-red-300 hover:bg-red-50
                                   transition-colors">
                        Eliminar
                    </button>
                </form>
            @endcan
        </div>
    </div>

    {{-- Callout: Gestionar precio --}}
    <a href="{{ route('admin.products.prices.index', $product) }}"
       class="flex items-center justify-between rounded-xl border border-indigo-200 bg-indigo-50
              px-5 py-4 hover:bg-indigo-100 transition-colors group">
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-indigo-900">Gestionar precio</p>
                @if($product->price)
                    <p class="text-xs text-indigo-600 mt-0.5">
                        Precio actual: ${{ number_format((float) $product->price, 2) }} MXN
                    </p>
                @else
                    <p class="text-xs text-indigo-500 mt-0.5">Sin precio establecido</p>
                @endif
            </div>
        </div>
        <svg class="w-4 h-4 text-indigo-400 group-hover:text-indigo-600 transition-colors"
             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </a>

    {{-- Callout: Gestionar media --}}
    <a href="{{ route('admin.products.media.index', $product) }}"
       class="flex items-center justify-between rounded-xl border border-violet-200 bg-violet-50
              px-5 py-4 hover:bg-violet-100 transition-colors group">
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-600 text-white shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-violet-900">Gestionar media</p>
                <p class="text-xs text-violet-600 mt-0.5">Imágenes y archivos adjuntos</p>
            </div>
        </div>
        <svg class="w-4 h-4 text-violet-400 group-hover:text-violet-600 transition-colors"
             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </a>

    {{-- Formulario --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST"
              action="{{ route('admin.products.update', $product) }}"
              novalidate>
            @csrf
            @method('PUT')

            <div class="space-y-5">

                @include('admin.partials._form-group', [
                    'name'     => 'name',
                    'label'    => 'Nombre',
                    'value'    => old('name', $product->esTranslation?->name),
                    'required' => true,
                ])

                {{-- Categoría --}}
                <div>
                    <label for="product_category_id"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Categoría
                    </label>
                    <select id="product_category_id" name="product_category_id"
                            class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                   text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                   focus:ring-indigo-500 focus:border-indigo-500 transition">
                        <option value="">Sin categoría</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}"
                                    {{ old('product_category_id', $product->product_category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->esTranslation?->name ?? $cat->slug }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_category_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @include('admin.partials._form-group', [
                    'name'  => 'description',
                    'label' => 'Descripción',
                    'type'  => 'textarea',
                    'value' => old('description', $product->esTranslation?->description),
                    'rows'  => 4,
                ])

                {{-- Tipo del producto (read-only) + atributos dinámicos --}}
                @if($type)
                    <div class="rounded-lg border border-slate-200 bg-slate-50/40 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold text-slate-700">
                                Atributos de {{ $type->singular_label ?: $type->label }}
                            </h3>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-slate-200 text-xs text-slate-500">
                                Tipo: {{ $type->label }} <span class="text-slate-300 ml-1">·</span> <span class="font-mono ml-1">{{ $type->slug }}</span>
                            </span>
                        </div>
                        <x-admin.product-attribute-fields :type="$type" :values="$product->attributes ?? []" />
                    </div>
                @endif

                @include('admin.partials._form-group', [
                    'name'  => 'sku',
                    'label' => 'SKU',
                    'value' => old('sku', $product->sku),
                ])

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'slug',
                        'label' => 'Slug',
                        'value' => old('slug', $product->slug),
                    ])

                    @include('admin.partials._form-group', [
                        'name'  => 'sort_order',
                        'label' => 'Orden',
                        'type'  => 'number',
                        'value' => old('sort_order', $product->sort_order),
                    ])
                </div>

            </div>

            {{-- Metadata --}}
            <div class="mt-5 pt-4 border-t border-slate-100 flex gap-6 text-xs text-slate-400">
                <span>Creado: {{ $product->created_at->format('d/m/Y H:i') }}</span>
                @if($product->published_at)
                    <span>Publicado: {{ $product->published_at->format('d/m/Y H:i') }}</span>
                @endif
                @if($product->sku)
                    <span>SKU: {{ $product->sku }}</span>
                @endif
            </div>

            <div class="mt-5 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.products.index') }}"
                   class="text-sm text-slate-500 hover:text-slate-700 transition-colors">
                    Volver al listado
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                               text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
