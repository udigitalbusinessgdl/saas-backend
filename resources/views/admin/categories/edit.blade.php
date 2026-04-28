@extends('admin.layouts.app')

@section('title', 'Editar categoría')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.categories.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Categorías</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">{{ $category->esTranslation?->name ?? 'Editar' }}</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">

    {{-- Cabecera con estado --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-semibold text-slate-900">
                {{ $category->esTranslation?->name ?? 'Editar categoría' }}
            </h1>
            @include('admin.partials._status-badge', ['status' => $category->status])
        </div>

        {{-- Transiciones de estado --}}
        <div class="flex items-center gap-2">
            @if($category->isDraft())
                @can('publish', $category)
                    <form method="POST" action="{{ route('admin.categories.publish', $category) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-3.5 py-2
                                       text-xs font-medium text-white hover:bg-green-700 transition-colors">
                            Publicar
                        </button>
                    </form>
                @endcan
            @elseif($category->isPublished())
                @can('archive', $category)
                    <form method="POST" action="{{ route('admin.categories.archive', $category) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3.5 py-2
                                       text-xs font-medium text-white hover:bg-amber-600 transition-colors">
                            Archivar
                        </button>
                    </form>
                @endcan
            @endif

            @can('delete', $category)
                <form method="POST"
                      action="{{ route('admin.categories.destroy', $category) }}"
                      data-confirm="¿Eliminar esta categoría? Podrás restaurarla desde la papelera."
                      data-confirm-title="Eliminar categoría"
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

    {{-- Formulario --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST"
              action="{{ route('admin.categories.update', $category) }}"
              novalidate>
            @csrf
            @method('PUT')

            <div class="space-y-5">

                @include('admin.partials._form-group', [
                    'name'     => 'name',
                    'label'    => 'Nombre',
                    'value'    => old('name', $category->esTranslation?->name),
                    'required' => true,
                ])

                @include('admin.partials._form-group', [
                    'name'  => 'description',
                    'label' => 'Descripción',
                    'type'  => 'textarea',
                    'value' => old('description', $category->esTranslation?->description),
                    'rows'  => 3,
                ])

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', [
                        'name'  => 'slug',
                        'label' => 'Slug',
                        'value' => old('slug', $category->slug),
                        'help'  => 'Solo letras, números y guiones.',
                    ])

                    @include('admin.partials._form-group', [
                        'name'  => 'sort_order',
                        'label' => 'Orden',
                        'type'  => 'number',
                        'value' => old('sort_order', $category->sort_order),
                    ])
                </div>

            </div>

            {{-- Metadata --}}
            <div class="mt-5 pt-4 border-t border-slate-100 flex gap-6 text-xs text-slate-400">
                <span>Creada: {{ $category->created_at->format('d/m/Y H:i') }}</span>
                @if($category->published_at)
                    <span>Publicada: {{ $category->published_at->format('d/m/Y H:i') }}</span>
                @endif
            </div>

            {{-- Botones --}}
            <div class="mt-5 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.categories.index') }}"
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
