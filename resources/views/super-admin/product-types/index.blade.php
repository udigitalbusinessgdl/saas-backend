@extends('super-admin.layouts.app')

@section('title', 'Tipos de producto')

@section('breadcrumb')
    <a href="{{ route('super-admin.dashboard') }}" class="text-slate-500 text-sm hover:text-slate-700">Dashboard</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Tipos de producto</span>
@endsection

@section('content')
<div class="max-w-5xl">

    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Tipos de producto</h1>
            <p class="page-subtitle">Catálogo global. Cada tipo define qué atributos extra tienen sus productos.</p>
        </div>
        <a href="{{ route('super-admin.product-types.create') }}" class="btn-primary">+ Nuevo tipo</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                <tr>
                    <th class="text-left px-4 py-3">Tipo</th>
                    <th class="text-left px-4 py-3">Slug</th>
                    <th class="text-right px-4 py-3">Atributos</th>
                    <th class="text-right px-4 py-3">Tenants</th>
                    <th class="text-right px-4 py-3">Productos</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($types as $t)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $t->label }}</div>
                            @if($t->singular_label || $t->plural_label)
                                <div class="text-xs text-slate-500">
                                    {{ $t->singular_label }} / {{ $t->plural_label }}
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $t->slug }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ count($t->attributes_schema ?? []) }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ $t->tenants_count }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ $t->products_count }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('super-admin.product-types.edit', $t) }}"
                               class="text-indigo-600 hover:text-indigo-700 text-xs font-medium">Editar</a>
                            @if($t->tenants_count === 0 && $t->products_count === 0)
                                <form method="POST" action="{{ route('super-admin.product-types.destroy', $t) }}"
                                      class="inline ml-3" onsubmit="return confirm('¿Borrar este tipo? No es reversible si confirmas.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-700 text-xs font-medium">
                                        Borrar
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-slate-500 text-sm">
                            Aún no hay tipos definidos. Crea el primero para asignarlo a tus tenants.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $types->links() }}
    </div>

</div>
@endsection
