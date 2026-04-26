@extends('admin.layouts.app')

@section('title', 'Editar colaborador')

@section('breadcrumb')
    <a href="{{ route('admin.collaborators.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Colaboradores</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $collaborator->full_name }}</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <h1 class="page-title">Editar colaborador</h1>
            <p class="page-subtitle">{{ $collaborator->full_name }} — {{ $collaborator->role_label }}</p>
        </div>
        <div class="shrink-0">
            @include('admin.partials._status-badge', ['status' => $collaborator->status])
        </div>
    </div>

    <form method="POST" action="{{ route('admin.collaborators.update', $collaborator) }}" class="form-card">
        @csrf
        @method('PUT')

        <div class="form-card-body space-y-5">
            @include('admin.collaborators._form', ['collaborator' => $collaborator])
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.collaborators.index') }}" class="btn-link">Cancelar</a>
            <button type="submit" class="btn-tenant">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
