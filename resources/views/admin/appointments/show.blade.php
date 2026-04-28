@extends('admin.layouts.app')

@section('title', 'Cita — '.$appointment->name)

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.appointments.index') }}" class="text-slate-400 hover:text-slate-700">Citas</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">{{ $appointment->name }}</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">{{ $appointment->name }}</h1>
            <p class="page-subtitle">Solicitada el {{ $appointment->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="{{ $appointment->status->chip() }}">{{ $appointment->status->label() }}</span>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Email</p>
                <a href="mailto:{{ $appointment->email }}" class="text-slate-900 font-mono">{{ $appointment->email }}</a>
            </div>
            <div>
                <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Teléfono</p>
                <a href="tel:{{ $appointment->phone }}" class="text-slate-900 font-mono">{{ $appointment->phone }}</a>
            </div>
            <div class="col-span-2">
                <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Fecha tentativa</p>
                <p class="text-slate-900 font-medium">{{ $appointment->requested_at->format('d/m/Y H:i') }}</p>
            </div>
            @if($appointment->topic)
                <div class="col-span-2">
                    <p class="text-xs text-slate-500 uppercase tracking-wide mb-1">Asunto</p>
                    <p class="text-slate-700 whitespace-pre-line">{{ $appointment->topic }}</p>
                </div>
            @endif
            @if($appointment->decided_at)
                <div class="col-span-2 pt-3 border-t border-slate-100">
                    <p class="text-xs text-slate-500">
                        Decidida el {{ $appointment->decided_at->format('d/m/Y H:i') }}
                        @if($appointment->decidedBy) por {{ $appointment->decidedBy->name }} @endif
                    </p>
                    @if($appointment->decision_note)
                        <p class="text-sm text-slate-600 mt-2 whitespace-pre-line">{{ $appointment->decision_note }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Transición de estado --}}
    @php $transitions = $appointment->status->allowedTransitionsFromAdmin(); @endphp
    @if(! empty($transitions))
        <div class="bg-white border border-slate-200 rounded-xl p-6">
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Cambiar status</h3>
            <p class="text-xs text-slate-500 mb-3">
                En esta versión solo puedes marcar la cita como realizada o cancelada.
                La confirmación con notificación al cliente llega en una versión futura.
            </p>
            @foreach($transitions as $next)
                <form method="POST" action="{{ route('admin.appointments.transition', $appointment) }}"
                      class="inline-block mr-2 mb-2">
                    @csrf
                    <input type="hidden" name="status" value="{{ $next->value }}">
                    <button type="submit" class="px-3 py-1.5 rounded-md text-xs font-medium bg-slate-100 hover:bg-slate-200 text-slate-700">
                        Marcar como {{ $next->label() }}
                    </button>
                </form>
            @endforeach
        </div>
    @endif

    <div class="flex items-center justify-between pt-2">
        <a href="{{ route('admin.appointments.index') }}" class="text-sm text-slate-500 hover:text-slate-700">← Volver</a>
        @can('delete', $appointment)
            <form method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}"
                  onsubmit="return confirm('¿Archivar esta cita?');" class="inline">
                @csrf @method('DELETE')
                <button type="submit" class="text-xs text-red-600 hover:text-red-700 underline">Archivar</button>
            </form>
        @endcan
    </div>

</div>
@endsection
