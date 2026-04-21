@extends('admin.layouts.app')

@section('title', 'Editar galería')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.galleries.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Galerías</a>
        <span class="text-slate-300">/</span>
        <a href="{{ route('admin.galleries.show', $gallery) }}" class="text-slate-400 hover:text-slate-700 transition-colors">{{ $gallery->esTranslation?->name ?? 'Galería' }}</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Editar</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl">
    <h1 class="text-xl font-semibold text-slate-900 mb-6">Editar galería</h1>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ route('admin.galleries.update', $gallery) }}" novalidate>
            @csrf
            @method('PUT')

            <div class="space-y-5">
                @include('admin.partials._form-group', [
                    'name'     => 'name',
                    'label'    => 'Nombre (ES)',
                    'value'    => old('name', $gallery->esTranslation?->name),
                    'required' => true,
                ])

                @include('admin.partials._form-group', [
                    'name'  => 'description',
                    'label' => 'Descripción (ES)',
                    'type'  => 'textarea',
                    'value' => old('description', $gallery->esTranslation?->description),
                    'rows'  => 3,
                ])

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'slug',
                        'label' => 'Slug',
                        'value' => old('slug', $gallery->slug),
                    ])
                    @include('admin.partials._form-group', [
                        'name'  => 'sort_order',
                        'label' => 'Orden',
                        'type'  => 'number',
                        'value' => old('sort_order', $gallery->sort_order),
                    ])
                </div>
            </div>

            <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.galleries.show', $gallery) }}"
                   class="text-sm text-slate-500 hover:text-slate-700 transition-colors">Cancelar</a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
