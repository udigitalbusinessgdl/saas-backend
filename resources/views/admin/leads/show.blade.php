@extends('admin.layouts.app')

@section('title', 'Lead — '.$lead->name)

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.leads.index') }}" class="text-slate-400 hover:text-slate-700">Leads</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">{{ $lead->name }}</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">{{ $lead->name }}</h1>
            <p class="page-subtitle">Lead recibido el {{ $lead->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="{{ $lead->status->chip() }}">{{ $lead->status->label() }}</span>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Email</p>
                <a href="mailto:{{ $lead->email }}" class="text-slate-900 font-mono">{{ $lead->email }}</a>
            </div>
            <div>
                <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Teléfono</p>
                <a href="tel:{{ $lead->phone }}" class="text-slate-900 font-mono">{{ $lead->phone }}</a>
            </div>
            <div class="col-span-2">
                <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Producto</p>
                @if($lead->product)
                    <a href="{{ route('admin.products.edit', $lead->product) }}" class="text-indigo-600 hover:underline">
                        {{ $lead->product->esTranslation?->name ?? $lead->product->slug }}
                    </a>
                @else
                    <span class="text-slate-400 italic">producto eliminado</span>
                @endif
            </div>
            @if($lead->message)
                <div class="col-span-2">
                    <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Mensaje</p>
                    <p class="text-slate-700 whitespace-pre-line">{{ $lead->message }}</p>
                </div>
            @endif
            @if($lead->contacted_at)
                <div class="col-span-2 pt-3 border-t border-slate-100">
                    <p class="text-xs text-slate-500">
                        Contactado el {{ $lead->contacted_at->format('d/m/Y H:i') }}
                        @if($lead->contactedBy) por {{ $lead->contactedBy->name }} @endif
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- Transición de estado --}}
    @php $transitions = $lead->status->allowedTransitionsFromAdmin(); @endphp
    @if(! empty($transitions))
        <div class="bg-white border border-slate-200 rounded-xl p-6">
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Cambiar status</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($transitions as $next)
                    <form method="POST" action="{{ route('admin.leads.transition', $lead) }}" class="inline">
                        @csrf
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        <button type="submit" class="px-3 py-1.5 rounded-md text-xs font-medium bg-slate-100 hover:bg-slate-200 text-slate-700">
                            Marcar como {{ $next->label() }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    <div class="flex items-center justify-between pt-2">
        <a href="{{ route('admin.leads.index') }}" class="text-sm text-slate-500 hover:text-slate-700">← Volver</a>
        @can('delete', $lead)
            <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}"
                  onsubmit="return confirm('¿Archivar este lead?');" class="inline">
                @csrf @method('DELETE')
                <button type="submit" class="text-xs text-red-600 hover:text-red-700 underline">Archivar</button>
            </form>
        @endcan
    </div>

</div>
@endsection
