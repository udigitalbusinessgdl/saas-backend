@extends('admin.layouts.app')

@section('title', 'Testimonios')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Portal</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Testimonios</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Testimonios</h1>
            <p class="page-subtitle">{{ $testimonials->total() }} testimonios en total</p>
        </div>
        @can('create', \App\Models\Testimonial::class)
            <a href="{{ route('admin.testimonials.create') }}" class="btn-tenant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nuevo testimonio
            </a>
        @endcan
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Cliente</th>
                    <th class="data-table-th">Calificación</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Orden</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($testimonials as $testimonial)
                    @php $deleted = $testimonial->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)<span class="chip chip--deleted">Eliminado</span>@endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">{{ $testimonial->customer_name }}</p>
                                        <x-admin.translation-chip :model="$testimonial" />
                                    </div>
                                    @if($testimonial->customer_title)
                                        <p class="text-xs text-slate-400">{{ $testimonial->customer_title }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="data-table-td whitespace-nowrap">
                            <span class="text-amber-500">{{ str_repeat('★', $testimonial->rating) }}</span><span class="text-slate-200">{{ str_repeat('★', 5 - $testimonial->rating) }}</span>
                        </td>
                        <td class="data-table-td">
                            @if(!$deleted) @include('admin.partials._status-badge', ['status' => $testimonial->status]) @endif
                        </td>
                        <td class="data-table-td text-slate-500">{{ $testimonial->sort_order }}</td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $testimonial)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'restore','label'=>'Restaurar',
                                            'action'=>route('admin.testimonials.restore', $testimonial->id),'variant'=>'info',
                                        ])
                                    @endcan
                                @else
                                    @if($testimonial->isDraft() || $testimonial->isArchived())
                                        @can('publish', $testimonial)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'publish','label'=>$testimonial->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'=>route('admin.testimonials.publish', $testimonial),'variant'=>'positive',
                                            ])
                                        @endcan
                                    @elseif($testimonial->isPublished())
                                        @can('archive', $testimonial)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'archive','label'=>'Archivar',
                                                'action'=>route('admin.testimonials.archive', $testimonial),'variant'=>'warn',
                                            ])
                                        @endcan
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'=>'edit','label'=>'Editar',
                                        'href'=>route('admin.testimonials.edit', $testimonial),'variant'=>'info',
                                    ])

                                    @can('delete', $testimonial)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'delete','label'=>'Eliminar',
                                            'action'=>route('admin.testimonials.destroy', $testimonial),'method'=>'DELETE',
                                            'variant'=>'danger','confirm'=>'¿Eliminar este testimonio?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="data-table-empty">No hay testimonios registrados.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if($testimonials->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $testimonials->links() }}</div>
        @endif
    </div>
</div>
@endsection
