@extends('admin.layouts.app')

@section('title', 'Nueva entrada')

@section('breadcrumb')
    <a href="{{ route('admin.blog-posts.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Blog</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Nueva</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="mb-6">
        <h1 class="page-title">Nueva entrada de blog</h1>
        <p class="page-subtitle">Completa el contenido y guarda. Después podrás publicarla desde el listado.</p>
    </div>

    <form method="POST" action="{{ route('admin.blog-posts.store') }}" class="form-card">
        @csrf

        <div class="form-card-body space-y-5">
            @include('admin.blog-posts._form')
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.blog-posts.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Crear entrada</button>
        </div>
    </form>
</div>
@endsection
