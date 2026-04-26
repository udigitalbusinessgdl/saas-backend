@extends('admin.layouts.app')

@section('title', 'Editar entrada')

@section('breadcrumb')
    <a href="{{ route('admin.blog-posts.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Blog</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $post->esTranslation?->title ?? 'Editar' }}</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <h1 class="page-title">Editar entrada</h1>
            <p class="page-subtitle">{{ $post->esTranslation?->title ?? $post->slug }}</p>
        </div>
        <div class="shrink-0">
            @include('admin.partials._status-badge', ['status' => $post->status])
        </div>
    </div>

    <form method="POST" action="{{ route('admin.blog-posts.update', $post) }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body space-y-5">
            @include('admin.blog-posts._form', ['post' => $post])
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.blog-posts.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
