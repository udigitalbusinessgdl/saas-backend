@extends('admin.layouts.app')

@section('title', 'Citas')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Citas</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div>
        <h1 class="page-title">Citas</h1>
        <p class="page-subtitle">{{ $appointments->total() }} registros · {{ $counts['pending'] }} pendientes</p>
    </div>

    {{-- Filtros --}}
    <form method="GET" class="bg-white border border-slate-200 rounded-xl p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="form-select text-sm">
                <option value="">Todos ({{ $counts['all'] }})</option>
                <option value="pending"   @selected($statusFilter === 'pending')>Pendiente ({{ $counts['pending'] }})</option>
                <option value="completed" @selected($statusFilter === 'completed')>Realizada ({{ $counts['completed'] }})</option>
                <option value="cancelled" @selected($statusFilter === 'cancelled')>Cancelada ({{ $counts['cancelled'] }})</option>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Desde (fecha cita)</label>
            <input type="date" name="from" value="{{ $dateFrom }}" class="form-input text-sm">
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Hasta</label>
            <input type="date" name="to" value="{{ $dateTo }}" class="form-input text-sm">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Buscar</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="nombre o email..." class="form-input text-sm">
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary text-xs">Filtrar</button>
            <a href="{{ route('admin.appointments.index') }}" class="btn-link text-xs">Limpiar</a>
        </div>
    </form>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Cliente</th>
                    <th class="data-table-th">Asunto</th>
                    <th class="data-table-th">Fecha solicitada</th>
                    <th class="data-table-th">Status</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $apt)
                    <tr>
                        <td class="data-table-td">
                            <p class="font-medium text-slate-900">{{ $apt->name }}</p>
                            <p class="text-xs text-slate-500">{{ $apt->email }} · {{ $apt->phone }}</p>
                        </td>
                        <td class="data-table-td text-slate-600">
                            {{ $apt->topic ? \Illuminate\Support\Str::limit($apt->topic, 60) : '—' }}
                        </td>
                        <td class="data-table-td text-slate-700">
                            {{ $apt->requested_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="data-table-td">
                            <span class="{{ $apt->status->chip() }}">{{ $apt->status->label() }}</span>
                        </td>
                        <td class="data-table-td text-right whitespace-nowrap">
                            <a href="{{ route('admin.appointments.show', $apt) }}"
                               class="text-indigo-600 hover:text-indigo-700 text-xs font-medium">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="data-table-empty">No hay citas que coincidan con el filtro.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($appointments->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $appointments->links() }}</div>
        @endif
    </div>

</div>
@endsection
