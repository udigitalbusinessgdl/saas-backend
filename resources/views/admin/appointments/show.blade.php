@extends('admin.layouts.app')

@section('title', 'Cita — '.$appointment->name)

@section('breadcrumb')
    <a href="{{ route('admin.appointments.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Citas</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $appointment->name }}</span>
@endsection

@section('content')
@php
    $isOverdue = $appointment->status === \App\Enums\AppointmentStatus::Pending
        && $appointment->requested_at->isPast();
@endphp
<div class="max-w-4xl space-y-5">

    <div class="flex items-start justify-between">
        <div>
            <h1 class="page-title">{{ $appointment->name }}</h1>
            <p class="page-subtitle">Solicitada {{ $appointment->created_at->diffForHumans() }} · {{ $appointment->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="{{ $appointment->status->chip() }}">{{ $appointment->status->label() }}</span>
    </div>

    {{-- Banner: cita pendiente con fecha vencida --}}
    @if($isOverdue)
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 flex items-start gap-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="text-sm text-amber-900">
                <strong>La fecha tentativa ya pasó.</strong>
                Esta cita sigue marcada como pendiente — confírmala como realizada o cancélala.
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        {{-- Cliente --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Cliente</h3>
            <p class="text-sm font-medium text-slate-900">{{ $appointment->name }}</p>
            <a href="mailto:{{ $appointment->email }}" class="block text-sm text-violet-700 hover:text-violet-800 mt-1 truncate">{{ $appointment->email }}</a>
            <a href="tel:{{ $appointment->phone }}" class="block text-sm text-slate-700 hover:text-slate-900 mt-0.5">{{ $appointment->phone }}</a>
        </div>

        {{-- Fecha tentativa --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Fecha tentativa</h3>
            <p class="text-lg font-semibold {{ $isOverdue ? 'text-amber-700' : 'text-slate-900' }}">
                {{ $appointment->requested_at->format('d/m/Y') }}
            </p>
            <p class="text-sm text-slate-600 mt-0.5">{{ $appointment->requested_at->format('H:i') }} hrs</p>
            <p class="text-xs text-slate-500 mt-1">{{ $appointment->requested_at->diffForHumans() }}</p>
        </div>

        {{-- Estado / decisión --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Estado</h3>
            <span class="{{ $appointment->status->chip() }}">{{ $appointment->status->label() }}</span>
            @if($appointment->decided_at)
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <p class="text-xs text-slate-500">Decidida</p>
                    <p class="text-sm text-slate-700 mt-0.5">{{ $appointment->decided_at->format('d/m/Y H:i') }}</p>
                    @if($appointment->decidedBy)
                        <p class="text-xs text-slate-500 mt-0.5">por {{ $appointment->decidedBy->name }}</p>
                    @endif
                </div>
            @else
                <p class="text-xs text-slate-400 mt-2">Aún no se ha tomado una decisión.</p>
            @endif
        </div>
    </div>

    {{-- Asunto --}}
    @if($appointment->topic)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Asunto</h3>
            <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $appointment->topic }}</p>
        </div>
    @endif

    {{-- Nota de la decisión (si existe) --}}
    @if($appointment->decision_note)
        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 text-sm">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Nota de la decisión</p>
            <p class="text-slate-700 whitespace-pre-line">{{ $appointment->decision_note }}</p>
        </div>
    @endif

    {{-- Acciones de transición --}}
    @php $transitions = $appointment->status->allowedTransitionsFromAdmin(); @endphp
    @if(! empty($transitions))
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Acciones</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($transitions as $next)
                    <form method="POST" action="{{ route('admin.appointments.transition', $appointment) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        <button type="submit" class="btn-secondary">Marcar como {{ $next->label() }}</button>
                    </form>
                @endforeach

                @can('delete', $appointment)
                    <form method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}"
                          onsubmit="return confirm('¿Archivar esta cita?');"
                          class="ml-auto">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-link text-red-600 hover:text-red-700">Archivar</button>
                    </form>
                @endcan
            </div>
            <p class="form-help mt-3">
                En esta versión solo puedes marcar la cita como realizada o cancelada.
                La confirmación con notificación al cliente llega en una versión futura.
            </p>
        </div>
    @endif

</div>
@endsection
