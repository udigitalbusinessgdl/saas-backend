@extends('admin.layouts.app')

@section('title', 'Leads')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Leads</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div>
        <h1 class="page-title">Leads</h1>
        <p class="page-subtitle">{{ $leads->total() }} registros · {{ $counts['new'] }} sin contactar</p>
    </div>

    {{-- Filtros --}}
    <form method="GET" class="bg-white border border-slate-200 rounded-xl p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="form-select text-sm">
                <option value="">Todos ({{ $counts['all'] }})</option>
                <option value="new"       @selected($statusFilter === 'new')>Nuevo ({{ $counts['new'] }})</option>
                <option value="contacted" @selected($statusFilter === 'contacted')>Contactado ({{ $counts['contacted'] }})</option>
                <option value="qualified" @selected($statusFilter === 'qualified')>Calificado ({{ $counts['qualified'] }})</option>
                <option value="won"       @selected($statusFilter === 'won')>Ganado ({{ $counts['won'] }})</option>
                <option value="lost"      @selected($statusFilter === 'lost')>Perdido ({{ $counts['lost'] }})</option>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Desde</label>
            <input type="date" name="from" value="{{ $dateFrom }}" class="form-input text-sm">
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Hasta</label>
            <input type="date" name="to" value="{{ $dateTo }}" class="form-input text-sm">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Buscar (nombre o email)</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="..." class="form-input text-sm">
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary text-xs">Filtrar</button>
            <a href="{{ route('admin.leads.index') }}" class="btn-link text-xs">Limpiar</a>
        </div>
    </form>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Cliente</th>
                    <th class="data-table-th">Producto</th>
                    <th class="data-table-th">Status</th>
                    <th class="data-table-th">Recibido</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($leads as $lead)
                    <tr>
                        <td class="data-table-td">
                            <p class="font-medium text-slate-900">{{ $lead->name }}</p>
                            <p class="text-xs text-slate-500">{{ $lead->email }} · {{ $lead->phone }}</p>
                        </td>
                        <td class="data-table-td text-slate-600">
                            {{ $lead->product?->esTranslation?->name ?? ($lead->product_id ? '—' : 'producto eliminado') }}
                        </td>
                        <td class="data-table-td">
                            <span class="{{ $lead->status->chip() }}">{{ $lead->status->label() }}</span>
                        </td>
                        <td class="data-table-td text-slate-400 text-xs">
                            {{ $lead->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="data-table-td text-right whitespace-nowrap">
                            <a href="{{ route('admin.leads.show', $lead) }}"
                               class="text-indigo-600 hover:text-indigo-700 text-xs font-medium">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="data-table-empty">No hay leads que coincidan con el filtro.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($leads->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $leads->links() }}</div>
        @endif
    </div>

</div>
@endsection
