@extends('admin.layouts.app')

@section('title', 'Pedido ' . $order->order_number)

@section('breadcrumb')
    <a href="{{ route('admin.orders.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Pedidos</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $order->order_number }}</span>
@endsection

@section('content')
<div class="max-w-4xl space-y-5">

    <div class="flex items-start justify-between">
        <div>
            <h1 class="page-title">{{ $order->order_number }}</h1>
            <p class="page-subtitle">Creado {{ $order->created_at->diffForHumans() }}</p>
        </div>
        <span class="{{ $order->status->chip() }}">{{ $order->status->label() }}</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        {{-- Info cliente --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Cliente</h3>
            <p class="text-sm font-medium text-slate-900">{{ $order->customer_name }}</p>
            <p class="text-sm text-slate-600 mt-1">{{ $order->customer_email }}</p>
            <p class="text-sm text-slate-600">{{ $order->customer_phone }}</p>
        </div>

        {{-- Pickup --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Recolección</h3>
            <p class="text-sm font-medium text-slate-900">{{ $order->location->esTranslation?->name ?? $order->location->slug }}</p>
            <p class="text-sm text-slate-600 mt-1">{{ $order->location->address }}</p>
            <p class="text-sm text-slate-700 mt-2">
                <span class="font-medium">{{ $order->pickup_at->format('d/m/Y H:i') }}</span>
            </p>
            @if($order->pickup_code)
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <p class="text-xs text-slate-500 mb-1">Código de pickup</p>
                    <p class="text-lg font-mono font-bold text-violet-700">{{ $order->pickup_code }}</p>
                </div>
            @endif
        </div>

        {{-- Pago --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Pago</h3>
            <p class="text-2xl font-bold text-slate-900">${{ number_format($order->total_cents / 100, 2) }}</p>
            <p class="text-xs text-slate-500">{{ $order->currency }} (IVA incluido)</p>
            @if($order->paid_at)
                <p class="text-xs text-green-600 mt-2">✓ Pagado {{ $order->paid_at->diffForHumans() }}</p>
            @endif
            @if($order->payment_intent_id)
                <p class="text-xs text-slate-400 font-mono mt-1 truncate" title="{{ $order->payment_intent_id }}">{{ $order->payment_intent_id }}</p>
            @endif
        </div>
    </div>

    {{-- Items --}}
    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Producto</th>
                    <th class="data-table-th">Cantidad</th>
                    <th class="data-table-th">Precio unitario</th>
                    <th class="data-table-th text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td class="data-table-td">
                            <div class="font-medium text-slate-900">{{ $item->product_name_snapshot }}</div>
                            @if($item->product_id === null)
                                <div class="text-xs text-amber-600">Producto eliminado</div>
                            @endif
                        </td>
                        <td class="data-table-td text-slate-600">× {{ $item->quantity }}</td>
                        <td class="data-table-td text-slate-600">${{ number_format($item->unit_price_cents / 100, 2) }}</td>
                        <td class="data-table-td text-right font-medium">${{ number_format($item->line_total_cents / 100, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($order->notes)
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-sm text-amber-900">
            <strong>Notas del cliente:</strong> {{ $order->notes }}
        </div>
    @endif

    {{-- Acciones --}}
    @php $allowed = $order->status->allowedTransitionsFromAdmin(); @endphp
    @if(! empty($allowed))
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Acciones</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($allowed as $next)
                    <form method="POST" action="{{ route('admin.orders.transition', $order) }}">
                        @csrf
                        <input type="hidden" name="to" value="{{ $next->value }}">
                        <button type="submit" class="btn-secondary">Marcar como {{ $next->label() }}</button>
                    </form>
                @endforeach

                @can('refund', $order)
                    @if(in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Paid, \App\Enums\OrderStatus::Preparing, \App\Enums\OrderStatus::ReadyForPickup], true))
                        <details class="relative">
                            <summary class="btn-danger cursor-pointer list-none">Marcar como devuelto</summary>
                            <form method="POST" action="{{ route('admin.orders.refund', $order) }}"
                                  class="absolute right-0 top-full mt-2 z-10 bg-white border border-slate-200 rounded-lg shadow-xl p-4 w-80">
                                @csrf
                                <p class="text-xs text-slate-600 mb-2">Razón de la devolución (mínimo 10 caracteres):</p>
                                <textarea name="reason" rows="3" class="form-textarea" required minlength="10" maxlength="500"></textarea>
                                <p class="text-xs text-amber-700 my-2">⚠ El reembolso en Stripe debe procesarse manualmente.</p>
                                <button type="submit" class="btn-danger w-full mt-2">Confirmar devolución</button>
                            </form>
                        </details>
                    @endif
                @endcan
            </div>
        </div>
    @endif

    {{-- Historial --}}
    @if($order->statusHistory->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Historial</h3>
            <ol class="space-y-2 text-sm">
                @foreach($order->statusHistory as $h)
                    <li class="flex items-start gap-3 text-slate-600">
                        <span class="text-xs text-slate-400 whitespace-nowrap">{{ $h->created_at->format('d/m H:i') }}</span>
                        <div class="flex-1">
                            <span class="text-slate-900">
                                @if($h->from_status)
                                    {{ $h->from_status->label() }} → {{ $h->to_status->label() }}
                                @else
                                    {{ $h->to_status->label() }}
                                @endif
                            </span>
                            @if($h->user)
                                <span class="text-xs text-slate-500"> · {{ $h->user->name }}</span>
                            @else
                                <span class="text-xs text-slate-400"> · sistema</span>
                            @endif
                            @if($h->reason)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $h->reason }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</div>
@endsection
