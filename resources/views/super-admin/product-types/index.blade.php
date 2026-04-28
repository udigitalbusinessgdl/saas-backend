@extends('super-admin.layouts.app')

@section('title', 'Tipos de producto')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Tipos de producto</span>
@endsection

@section('content')
<div class="max-w-5xl space-y-5">

    <div class="flex items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Tipos de producto</h1>
            <p class="page-subtitle">Catálogo global. Cada tipo define qué atributos extra tienen sus productos.</p>
        </div>
        <a href="{{ route('super-admin.product-types.create') }}" class="btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Nuevo tipo
        </a>
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Tipo</th>
                    <th class="data-table-th">Slug</th>
                    <th class="data-table-th text-right">Atributos</th>
                    <th class="data-table-th text-right">Tenants</th>
                    <th class="data-table-th text-right">Productos</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($types as $t)
                    @php $inUse = $t->tenants_count > 0 || $t->products_count > 0; @endphp
                    <tr>
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-900">{{ $t->label }}</span>
                                @if($inUse)
                                    <span class="chip chip--info">En uso</span>
                                @endif
                            </div>
                            @if($t->singular_label || $t->plural_label)
                                <div class="text-xs text-slate-500">
                                    {{ $t->singular_label }} / {{ $t->plural_label }}
                                </div>
                            @endif
                        </td>
                        <td class="data-table-td font-mono text-xs text-slate-600">{{ $t->slug }}</td>
                        <td class="data-table-td text-right text-slate-700">{{ count($t->attributes_schema ?? []) }}</td>
                        <td class="data-table-td text-right text-slate-700">{{ $t->tenants_count }}</td>
                        <td class="data-table-td text-right text-slate-700">{{ $t->products_count }}</td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @include('admin.partials._row-action', [
                                    'icon'    => 'edit',
                                    'label'   => 'Editar',
                                    'href'    => route('super-admin.product-types.edit', $t),
                                    'variant' => 'info',
                                ])

                                @if($inUse)
                                    {{-- No se puede borrar: mostrar disabled con tooltip --}}
                                    <span class="row-action opacity-40 cursor-not-allowed"
                                          title="No se puede borrar: hay {{ $t->tenants_count }} tenant(s) y {{ $t->products_count }} producto(s) usándolo.">
                                        <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                        </svg>
                                    </span>
                                @else
                                    @include('admin.partials._row-action', [
                                        'icon'    => 'delete',
                                        'label'   => 'Borrar',
                                        'action'  => route('super-admin.product-types.destroy', $t),
                                        'method'  => 'DELETE',
                                        'variant' => 'danger',
                                        'confirm' => '¿Borrar el tipo "'.$t->label.'"? No es reversible.',
                                    ])
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="data-table-empty">
                            Aún no hay tipos definidos.
                            <a href="{{ route('super-admin.product-types.create') }}" class="text-violet-600 hover:text-violet-800">Crea el primero</a>
                            para asignarlo a tus tenants.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($types->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $types->links() }}</div>
        @endif
    </div>

</div>
@endsection
