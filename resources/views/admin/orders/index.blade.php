@extends('admin.layouts.app')

@section('title', 'Pedidos')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-700 font-medium">Pedidos</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Pedidos</h1>
            <p class="page-subtitle">{{ $orders->total() }} pedidos en total — {{ $counts['unattended'] }} sin atender</p>
        </div>
    </div>

    {{-- Filtros (reactivos: cualquier cambio re-envía el form) --}}
    <form method="GET" class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-wrap items-end gap-3">
        <div>
            <label class="form-label text-xs">Estado</label>
            <select name="status" class="form-select w-44" onchange="this.form.submit()">
                <option value="active" @selected($status === 'active')>Activos</option>
                <option value="all" @selected($status === 'all')>Todos</option>
                <option disabled>──────────</option>
                @foreach($statusOptions as $opt)
                    <option value="{{ $opt['value'] }}" @selected($status === $opt['value'])>{{ $opt['label'] }}</option>
                @endforeach
            </select>
        </div>
        @if($lockedLocation)
            <div>
                <label class="form-label text-xs">Sucursal</label>
                <div class="form-input w-48 bg-slate-50 text-slate-600 cursor-not-allowed">
                    {{ $lockedLocation->esTranslation?->name ?? $lockedLocation->slug }}
                </div>
            </div>
        @else
            <div>
                <label class="form-label text-xs">Sucursal</label>
                <select name="location_id" class="form-select w-48" onchange="this.form.submit()">
                    <option value="">— Todas —</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((int) request('location_id') === $loc->id)>{{ $loc->esTranslation?->name ?? $loc->slug }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label class="form-label text-xs">Pickup desde</label>
            <input type="date" name="from" value="{{ request('from') }}" class="form-input w-40" onchange="this.form.submit()">
        </div>
        <div>
            <label class="form-label text-xs">Pickup hasta</label>
            <input type="date" name="to" value="{{ request('to') }}" class="form-input w-40" onchange="this.form.submit()">
        </div>
        @if(request()->hasAny(['status','location_id','from','to']))
            <a href="{{ route('admin.orders.index') }}" class="btn-link">Limpiar</a>
        @endif
    </form>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Pedido</th>
                    <th class="data-table-th">Cliente</th>
                    <th class="data-table-th">Sucursal</th>
                    <th class="data-table-th">Pickup</th>
                    <th class="data-table-th">Total</th>
                    <th class="data-table-th">Estado</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="data-table-td">
                            <div class="font-medium text-slate-900">{{ $order->order_number }}</div>
                            @if($order->pickup_code)
                                <div class="text-xs text-slate-400 font-mono">{{ $order->pickup_code }}</div>
                            @endif
                        </td>
                        <td class="data-table-td">
                            <div class="text-slate-900">{{ $order->customer_name }}</div>
                            <div class="text-xs text-slate-400">{{ $order->customer_phone }}</div>
                        </td>
                        <td class="data-table-td text-slate-600">
                            {{ $order->location->esTranslation?->name ?? $order->location->slug }}
                        </td>
                        <td class="data-table-td text-slate-600 text-xs whitespace-nowrap">
                            {{ $order->pickup_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="data-table-td font-medium">
                            ${{ number_format($order->total_cents / 100, 2) }}
                        </td>
                        <td class="data-table-td">
                            <span class="{{ $order->status->chip() }}">{{ $order->status->label() }}</span>
                        </td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @include('admin.partials._row-action', [
                                    'icon'=>'view','label'=>'Ver detalle',
                                    'href'=>route('admin.orders.show', $order),'variant'=>'info',
                                ])
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="data-table-empty">No hay pedidos.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if($orders->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection
