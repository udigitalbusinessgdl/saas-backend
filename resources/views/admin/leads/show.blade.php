@extends('admin.layouts.app')

@section('title', 'Lead — '.$lead->name)

@section('breadcrumb')
    <a href="{{ route('admin.leads.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Leads</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $lead->name }}</span>
@endsection

@section('content')
<div class="max-w-4xl space-y-5">

    <div class="flex items-start justify-between">
        <div>
            <h1 class="page-title">{{ $lead->name }}</h1>
            <p class="page-subtitle">Recibido {{ $lead->created_at->diffForHumans() }} · {{ $lead->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="{{ $lead->status->chip() }}">{{ $lead->status->label() }}</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        {{-- Cliente --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Cliente</h3>
            <p class="text-sm font-medium text-slate-900">{{ $lead->name }}</p>
            <a href="mailto:{{ $lead->email }}" class="block text-sm text-violet-700 hover:text-violet-800 mt-1 truncate">{{ $lead->email }}</a>
            <a href="tel:{{ $lead->phone }}" class="block text-sm text-slate-700 hover:text-slate-900 mt-0.5">{{ $lead->phone }}</a>
        </div>

        {{-- Producto solicitado --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Producto de interés</h3>
            @if($lead->product)
                <a href="{{ route('admin.products.edit', $lead->product) }}"
                   class="text-sm font-medium text-slate-900 hover:text-violet-700">
                    {{ $lead->product->esTranslation?->name ?? $lead->product->slug }}
                </a>
                <p class="text-xs text-slate-500 mt-1">Editar producto →</p>
            @elseif($lead->product_id)
                <p class="text-sm font-medium text-amber-700">Producto eliminado</p>
                <p class="text-xs text-slate-500 mt-1">El cliente solicitó un producto que ya no existe en el catálogo.</p>
            @else
                <p class="text-sm text-slate-400">Sin producto específico</p>
            @endif
        </div>

        {{-- Estado / contacto --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Estado</h3>
            <span class="{{ $lead->status->chip() }}">{{ $lead->status->label() }}</span>
            @if($lead->contacted_at)
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <p class="text-xs text-slate-500">Contactado</p>
                    <p class="text-sm text-slate-700 mt-0.5">{{ $lead->contacted_at->format('d/m/Y H:i') }}</p>
                    @if($lead->contactedBy)
                        <p class="text-xs text-slate-500 mt-0.5">por {{ $lead->contactedBy->name }}</p>
                    @endif
                </div>
            @else
                <p class="text-xs text-slate-400 mt-2">Aún no se ha registrado contacto.</p>
            @endif
        </div>
    </div>

    {{-- Mensaje del cliente (destacado) --}}
    @if($lead->message)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Mensaje del cliente</h3>
            <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $lead->message }}</p>
        </div>
    @endif

    {{-- Acciones de transición --}}
    @php $transitions = $lead->status->allowedTransitionsFromAdmin(); @endphp
    @if(! empty($transitions))
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Acciones</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($transitions as $next)
                    <form method="POST" action="{{ route('admin.leads.transition', $lead) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        <button type="submit" class="btn-secondary">Marcar como {{ $next->label() }}</button>
                    </form>
                @endforeach

                @can('delete', $lead)
                    <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}"
                          onsubmit="return confirm('¿Archivar este lead?');"
                          class="ml-auto">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-link text-red-600 hover:text-red-700">Archivar</button>
                    </form>
                @endcan
            </div>
        </div>
    @endif

</div>
@endsection
