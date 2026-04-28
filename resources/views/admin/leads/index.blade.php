@extends('admin.layouts.app')

@section('title', 'Leads')

@section('breadcrumb')
    <span class="text-slate-700 text-sm font-medium">Leads</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Leads</h1>
            <p class="page-subtitle">{{ $leads->total() }} registros · {{ $counts['new'] }} sin contactar</p>
        </div>
    </div>

    {{-- Filtros (reactivos: cualquier cambio re-envía el form) --}}
    <form method="GET" class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-wrap items-end gap-3">
        <div>
            <label class="form-label text-xs">Status</label>
            <select name="status" class="form-select w-44" onchange="this.form.submit()">
                <option value="">Todos ({{ $counts['all'] }})</option>
                <option value="new"       @selected($statusFilter === 'new')>Nuevo ({{ $counts['new'] }})</option>
                <option value="contacted" @selected($statusFilter === 'contacted')>Contactado ({{ $counts['contacted'] }})</option>
                <option value="qualified" @selected($statusFilter === 'qualified')>Calificado ({{ $counts['qualified'] }})</option>
                <option value="won"       @selected($statusFilter === 'won')>Ganado ({{ $counts['won'] }})</option>
                <option value="lost"      @selected($statusFilter === 'lost')>Perdido ({{ $counts['lost'] }})</option>
            </select>
        </div>
        <div>
            <label class="form-label text-xs">Recibido desde</label>
            <input type="date" name="from" value="{{ $dateFrom }}" class="form-input w-40" onchange="this.form.submit()">
        </div>
        <div>
            <label class="form-label text-xs">Hasta</label>
            <input type="date" name="to" value="{{ $dateTo }}" class="form-input w-40" onchange="this.form.submit()">
        </div>
        <div>
            <label class="form-label text-xs">Buscar</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="nombre o email..." class="form-input w-56">
        </div>
        @if(request()->hasAny(['status', 'from', 'to', 'q']))
            <a href="{{ route('admin.leads.index') }}" class="btn-link">Limpiar</a>
        @endif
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
                            <div class="font-medium text-slate-900">{{ $lead->name }}</div>
                            <div class="text-xs text-slate-400">{{ $lead->email }} · {{ $lead->phone }}</div>
                        </td>
                        <td class="data-table-td text-slate-600">
                            @if($lead->product)
                                {{ $lead->product->esTranslation?->name ?? $lead->product->slug }}
                            @elseif($lead->product_id)
                                <span class="text-amber-600 text-xs">Producto eliminado</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="data-table-td">
                            <span class="{{ $lead->status->chip() }}">{{ $lead->status->label() }}</span>
                        </td>
                        <td class="data-table-td text-slate-500 text-xs whitespace-nowrap">
                            {{ $lead->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @include('admin.partials._row-action', [
                                    'icon'    => 'view',
                                    'label'   => 'Ver detalle',
                                    'href'    => route('admin.leads.show', $lead),
                                    'variant' => 'info',
                                ])
                                @can('delete', $lead)
                                    @include('admin.partials._row-action', [
                                        'icon'    => 'archive',
                                        'label'   => 'Archivar',
                                        'action'  => route('admin.leads.destroy', $lead),
                                        'method'  => 'DELETE',
                                        'variant' => 'danger',
                                        'confirm' => '¿Archivar el lead de '.$lead->name.'?',
                                    ])
                                @endcan
                            </div>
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
