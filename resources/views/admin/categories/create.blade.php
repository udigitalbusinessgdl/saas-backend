@extends('admin.layouts.app')

@section('title', 'Nueva categoría')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.categories.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Categorías</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Nueva</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl">

    <h1 class="text-xl font-semibold text-slate-900 mb-6">Nueva categoría</h1>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ route('admin.categories.store') }}" novalidate>
            @csrf

            <div class="space-y-5">

                @include('admin.partials._form-group', [
                    'name'     => 'name',
                    'label'    => 'Nombre',
                    'value'    => old('name'),
                    'required' => true,
                    'placeholder' => 'Ej. Pasteles personalizados',
                ])

                @include('admin.partials._form-group', [
                    'name'  => 'description',
                    'label' => 'Descripción',
                    'type'  => 'textarea',
                    'value' => old('description'),
                    'rows'  => 3,
                ])

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'slug',
                        'label' => 'Slug',
                        'value' => old('slug'),
                        'help'  => 'Se genera automáticamente si se deja vacío. Solo letras, números y guiones.',
                    ])

                    @include('admin.partials._form-group', [
                        'name'  => 'sort_order',
                        'label' => 'Orden',
                        'type'  => 'number',
                        'value' => old('sort_order', '0'),
                        'help'  => 'Número menor = aparece primero.',
                    ])
                </div>

            </div>

            {{-- Nota de idioma --}}
            <p class="mt-5 text-xs text-slate-400 flex items-center gap-1">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                     stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/>
                </svg>
                Los datos se guardan en español (es). Se pueden añadir más idiomas en el futuro.
            </p>

            {{-- Botones --}}
            <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.categories.index') }}"
                   class="text-sm text-slate-500 hover:text-slate-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                               text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                    Guardar categoría
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
