@extends('admin.layouts.app')

@section('title', 'Citas')

@section('breadcrumb')
    <span class="text-slate-700 text-sm font-medium">Citas</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Citas</h1>
            <p class="page-subtitle">{{ $appointments->total() }} registros · {{ $counts['pending'] }} pendientes</p>
        </div>
    </div>

    {{-- Filtros (reactivos: cualquier cambio re-envía el form) --}}
    <form method="GET" class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-wrap items-end gap-3">
        <div>
            <label class="form-label text-xs">Status</label>
            <select name="status" class="form-select w-44" onchange="this.form.submit()">
                <option value="">Todos ({{ $counts['all'] }})</option>
                <option value="pending"   @selected($statusFilter === 'pending')>Pendiente ({{ $counts['pending'] }})</option>
                <option value="completed" @selected($statusFilter === 'completed')>Realizada ({{ $counts['completed'] }})</option>
                <option value="cancelled" @selected($statusFilter === 'cancelled')>Cancelada ({{ $counts['cancelled'] }})</option>
            </select>
        </div>
        <div>
            <label class="form-label text-xs">Fecha desde</label>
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
            <a href="{{ route('admin.appointments.index') }}" class="btn-link">Limpiar</a>
        @endif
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
                    @php $isOverdue = $apt->status === \App\Enums\AppointmentStatus::Pending && $apt->requested_at->isPast(); @endphp
                    <tr>
                        <td class="data-table-td">
                            <div class="font-medium text-slate-900">{{ $apt->name }}</div>
                            <div class="text-xs text-slate-400">{{ $apt->email }} · {{ $apt->phone }}</div>
                        </td>
                        <td class="data-table-td text-slate-600">
                            {{ $apt->topic ? \Illuminate\Support\Str::limit($apt->topic, 60) : '—' }}
                        </td>
                        <td class="data-table-td text-xs whitespace-nowrap">
                            <span class="{{ $isOverdue ? 'text-amber-700 font-medium' : 'text-slate-700' }}">
                                {{ $apt->requested_at->format('d/m/Y H:i') }}
                            </span>
                            @if($isOverdue)
                                <span class="block text-[11px] text-amber-600">⚠ Vencida</span>
                            @endif
                        </td>
                        <td class="data-table-td">
                            <span class="{{ $apt->status->chip() }}">{{ $apt->status->label() }}</span>
                        </td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @include('admin.partials._row-action', [
                                    'icon'    => 'view',
                                    'label'   => 'Ver detalle',
                                    'href'    => route('admin.appointments.show', $apt),
                                    'variant' => 'info',
                                ])
                                @can('delete', $apt)
                                    @include('admin.partials._row-action', [
                                        'icon'    => 'archive',
                                        'label'   => 'Archivar',
                                        'action'  => route('admin.appointments.destroy', $apt),
                                        'method'  => 'DELETE',
                                        'variant' => 'danger',
                                        'confirm' => '¿Archivar la cita de '.$apt->name.'?',
                                    ])
                                @endcan
                            </div>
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
