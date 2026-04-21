@extends('admin.layouts.app')

@section('title', 'Nuevo producto')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.products.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Productos</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Nuevo</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl">

    <h1 class="text-xl font-semibold text-slate-900 mb-6">Nuevo producto</h1>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" novalidate>
            @csrf

            <div class="space-y-5">

                {{-- Nombre (es) --}}
                @include('admin.partials._form-group', [
                    'name'     => 'name',
                    'label'    => 'Nombre',
                    'value'    => old('name'),
                    'required' => true,
                    'placeholder' => 'Ej. Pastel de chocolate',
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
                                    {{ old('product_category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->esTranslation?->name ?? $cat->slug }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_category_id')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Descripción --}}
                @include('admin.partials._form-group', [
                    'name'  => 'description',
                    'label' => 'Descripción',
                    'type'  => 'textarea',
                    'value' => old('description'),
                    'rows'  => 4,
                ])

                {{-- Ingredientes --}}
                @include('admin.partials._form-group', [
                    'name'  => 'ingredients',
                    'label' => 'Ingredientes',
                    'type'  => 'textarea',
                    'value' => old('ingredients'),
                    'rows'  => 2,
                    'help'  => 'Opcional. Texto libre con los ingredientes principales.',
                ])

                {{-- Precio + SKU --}}
                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'price',
                        'label' => 'Precio (MXN)',
                        'type'  => 'number',
                        'value' => old('price'),
                        'placeholder' => '0.00',
                    ])

                    @include('admin.partials._form-group', [
                        'name'  => 'sku',
                        'label' => 'SKU',
                        'value' => old('sku'),
                        'help'  => 'Código único de inventario (opcional).',
                    ])
                </div>

                {{-- Imágenes relacionadas --}}
                <div>
                    <label for="media_files"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Imágenes relacionadas
                    </label>
                    <input id="media_files"
                           type="file"
                           name="media_files[]"
                           multiple
                           accept="image/jpeg,image/png,image/webp,image/gif"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                  text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                  focus:ring-indigo-500 focus:border-indigo-500 transition file:mr-3
                                  file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5
                                  file:text-xs file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="mt-1 text-xs text-slate-500">
                        Puedes subir hasta 10 imágenes (JPG, PNG, WebP o GIF, máximo 10MB por archivo).
                    </p>
                    @error('media_files')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @error('media_files.*')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Slug + Orden --}}
                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'slug',
                        'label' => 'Slug',
                        'value' => old('slug'),
                        'help'  => 'Se genera automáticamente si se deja vacío.',
                    ])

                    @include('admin.partials._form-group', [
                        'name'  => 'sort_order',
                        'label' => 'Orden',
                        'type'  => 'number',
                        'value' => old('sort_order', '0'),
                    ])
                </div>

            </div>

            <p class="mt-5 text-xs text-slate-400 flex items-center gap-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                     stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/>
                </svg>
                Guardado en español (es). Más idiomas disponibles en el futuro.
            </p>

            <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.products.index') }}"
                   class="text-sm text-slate-500 hover:text-slate-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                               text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                    Guardar producto
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
