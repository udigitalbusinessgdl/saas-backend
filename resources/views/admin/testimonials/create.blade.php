@extends('admin.layouts.app')

@section('title', 'Nuevo testimonio')

@section('breadcrumb')
    <a href="{{ route('admin.testimonials.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Testimonios</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">Nuevo</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="page-title">Nuevo testimonio</h1>
        <p class="page-subtitle">Después de guardar, podrás publicarlo desde el listado.</p>
    </div>

    <form method="POST" action="{{ route('admin.testimonials.store') }}" class="form-card">
        @csrf

        <div class="form-card-body space-y-5">
            @include('admin.testimonials._form')
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.testimonials.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Crear testimonio</button>
        </div>
    </form>
</div>
@endsection
