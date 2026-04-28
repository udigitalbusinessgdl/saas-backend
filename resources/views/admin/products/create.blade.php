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

    {{-- Caso 0: tenant sin tipos asignados ─────────────────────────────────── --}}
    @if($tenantTypes->isEmpty())
        <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-4 rounded-xl">
            <p class="font-medium mb-1">No tienes tipos de producto asignados.</p>
            <p>Antes de crear productos, contacta a tu super-admin para que te asigne al menos un tipo
               de producto (ej. Pastel, Casa, Zapato).</p>
        </div>

    {{-- Caso 1: tenant tiene >1 tipos y aún no eligió ──────────────────────── --}}
    @elseif(! $type)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <p class="text-sm text-slate-600 mb-4">
                Tienes varios tipos de producto disponibles. Elige primero qué tipo de producto vas a crear:
            </p>
            <form method="GET" action="{{ route('admin.products.create') }}">
                <div class="space-y-2">
                    @foreach($tenantTypes as $pt)
                        <label class="flex items-start gap-3 px-3 py-3 rounded-md border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="radio" name="product_type_id" value="{{ $pt->id }}"
                                   class="mt-0.5 border-slate-300">
                            <span class="flex-1">
                                <span class="text-sm font-medium text-slate-800">{{ $pt->label }}</span>
                                <span class="text-xs text-slate-500 font-mono ml-2">{{ $pt->slug }}</span>
                                @if($pt->description)
                                    <p class="text-xs text-slate-500 mt-0.5">{{ Str::limit($pt->description, 100) }}</p>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
                <div class="mt-5 flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.products.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Cancelar</a>
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                                   text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                        Continuar
                    </button>
                </div>
            </form>
        </div>

    {{-- Caso 2: tipo resuelto, render del form completo ────────────────────── --}}
    @else
        <div class="mb-4 flex items-center gap-2 text-sm text-slate-600">
            <span>Tipo:</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-medium">
                {{ $type->label }}
            </span>
            @if($tenantTypes->count() > 1)
                <a href="{{ route('admin.products.create') }}" class="text-xs text-slate-400 hover:text-slate-600 underline">cambiar</a>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="hidden" name="product_type_id" value="{{ $type->id }}">

                <div class="space-y-5">

                    {{-- Nombre --}}
                    @include('admin.partials._form-group', [
                        'name'     => 'name',
                        'label'    => 'Nombre',
                        'value'    => old('name'),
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

                    {{-- Atributos específicos del tipo (renderizado dinámico) --}}
                    @if(! empty($type->attributes_schema))
                        <div class="rounded-lg border border-slate-200 bg-slate-50/40 p-4">
                            <h3 class="text-sm font-semibold text-slate-700 mb-3">
                                Atributos de {{ $type->singular_label ?: $type->label }}
                            </h3>
                            <x-admin.product-attribute-fields :type="$type" :values="[]" />
                        </div>
                    @endif

                    {{-- Precio + Moneda + SKU --}}
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-5">
                            @include('admin.partials._form-group', [
                                'name'  => 'price',
                                'label' => 'Precio',
                                'type'  => 'number',
                                'value' => old('price'),
                                'placeholder' => '0.00',
                            ])
                        </div>
                        <div class="col-span-3">
                            <label for="currency_code" class="block text-sm font-medium text-slate-700 mb-1.5">Moneda</label>
                            <select id="currency_code" name="currency_code"
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                           text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                           focus:ring-indigo-500 focus:border-indigo-500 transition">
                                @foreach(config('currencies.supported', ['MXN']) as $code)
                                    <option value="{{ $code }}"
                                            {{ old('currency_code', tenant()?->default_currency ?? 'MXN') === $code ? 'selected' : '' }}>
                                        {{ $code }}
                                    </option>
                                @endforeach
                            </select>
                            @error('currency_code')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="col-span-4">
                            @include('admin.partials._form-group', [
                                'name'  => 'sku',
                                'label' => 'SKU',
                                'value' => old('sku'),
                            ])
                        </div>
                    </div>

                    {{-- Imágenes --}}
                    <div>
                        <label for="media_files"
                               class="block text-sm font-medium text-slate-700 mb-1.5">
                            Imágenes relacionadas
                        </label>
                        <input id="media_files" type="file" name="media_files[]" multiple
                               accept="image/jpeg,image/png,image/webp,image/gif"
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                      text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                      focus:ring-indigo-500 focus:border-indigo-500 transition file:mr-3
                                      file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5
                                      file:text-xs file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                        <p class="mt-1 text-xs text-slate-500">
                            Hasta 10 imágenes (JPG, PNG, WebP o GIF, máximo 10MB c/u).
                        </p>
                        @error('media_files') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('media_files.*') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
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

                <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-100">
                    <a href="{{ route('admin.products.index') }}"
                       class="text-sm text-slate-500 hover:text-slate-700 transition-colors">Cancelar</a>
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                                   text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                        Guardar producto
                    </button>
                </div>
            </form>
        </div>
    @endif

</div>
@endsection
