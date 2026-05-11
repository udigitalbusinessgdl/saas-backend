@extends('admin.layouts.app')

@section('title', 'Blog')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Portal</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Blog</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Blog</h1>
            <p class="page-subtitle">{{ $posts->total() }} entradas en total</p>
        </div>
        @can('create', \App\Models\BlogPost::class)
            <a href="{{ route('admin.blog-posts.create') }}" class="btn-tenant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva entrada
            </a>
        @endcan
    </div>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Título</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th">Publicado</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                    @php $deleted = $post->trashed(); @endphp
                    <tr class="{{ $deleted ? 'data-table-row-deleted' : '' }}">
                        <td class="data-table-td">
                            <div class="flex items-center gap-2">
                                @if($deleted)<span class="chip chip--deleted">Eliminada</span>@endif
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-slate-900 {{ $deleted ? 'line-through' : '' }}">
                                            {{ $post->esTranslation?->title ?? '— sin título —' }}
                                        </p>
                                        <x-admin.translation-chip :model="$post" />
                                    </div>
                                    <p class="text-xs text-slate-400 font-mono">{{ $post->slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="data-table-td">
                            @if(!$deleted) @include('admin.partials._status-badge', ['status' => $post->status]) @endif
                        </td>
                        <td class="data-table-td text-slate-400 text-xs">
                            {{ $post->published_at?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @if($deleted)
                                    @can('restore', $post)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'restore','label'=>'Restaurar',
                                            'action'=>route('admin.blog-posts.restore', $post->id),'variant'=>'info',
                                        ])
                                    @endcan
                                @else
                                    @if($post->isDraft() || $post->isArchived())
                                        @can('publish', $post)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'publish','label'=>$post->isArchived() ? 'Reactivar' : 'Publicar',
                                                'action'=>route('admin.blog-posts.publish', $post),'variant'=>'positive',
                                            ])
                                        @endcan
                                    @elseif($post->isPublished())
                                        @can('archive', $post)
                                            @include('admin.partials._row-action', [
                                                'icon'=>'archive','label'=>'Archivar',
                                                'action'=>route('admin.blog-posts.archive', $post),'variant'=>'warn',
                                            ])
                                        @endcan
                                    @endif

                                    @include('admin.partials._row-action', [
                                        'icon'=>'edit','label'=>'Editar',
                                        'href'=>route('admin.blog-posts.edit', $post),'variant'=>'info',
                                    ])

                                    @can('delete', $post)
                                        @include('admin.partials._row-action', [
                                            'icon'=>'delete','label'=>'Eliminar',
                                            'action'=>route('admin.blog-posts.destroy', $post),'method'=>'DELETE',
                                            'variant'=>'danger','confirm'=>'¿Eliminar esta entrada?',
                                        ])
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="data-table-empty">No hay entradas de blog.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if($posts->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $posts->links() }}</div>
        @endif
    </div>
</div>
@endsection
