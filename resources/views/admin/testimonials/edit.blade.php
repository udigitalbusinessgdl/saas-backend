@extends('admin.layouts.app')

@section('title', 'Editar testimonio')

@section('breadcrumb')
    <a href="{{ route('admin.testimonials.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Testimonios</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $testimonial->customer_name }}</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <h1 class="page-title">Editar testimonio</h1>
            <p class="page-subtitle">{{ $testimonial->customer_name }}</p>
        </div>
        <div class="shrink-0">
            @include('admin.partials._status-badge', ['status' => $testimonial->status])
        </div>
    </div>

    <form method="POST" action="{{ route('admin.testimonials.update', $testimonial) }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body space-y-5">
            @include('admin.testimonials._form', ['testimonial' => $testimonial])
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.testimonials.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
