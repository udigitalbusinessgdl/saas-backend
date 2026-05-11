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

                {{-- Contenido editorial (traducible) --}}
                <x-admin.translatable-tabs :fields="[
                    ['name' => 'name',        'label' => 'Nombre',      'required' => true, 'maxlength' => 160, 'placeholder' => 'Ej. Pasteles personalizados'],
                    ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 2000],
                ]" />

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
