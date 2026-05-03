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

    // Normaliza el teléfono para wa.me: solo dígitos. Si la cifra resultante
    // tiene 10 dígitos asumimos MX y prepondemos 52 (el sistema es MX-only por
    // ahora). Si trae país, se respeta tal cual.
    $phoneDigits = preg_replace('/\D+/', '', $appointment->phone ?? '');
    if (strlen($phoneDigits) === 10) {
        $phoneDigits = '52' . $phoneDigits;
    }
@endphp
<div class="max-w-4xl space-y-5">

    <div class="flex items-start justify-between">
        <div>
            <h1 class="page-title">{{ $appointment->name }}</h1>
            <p class="page-subtitle">Solicitada {{ $appointment->created_at->diffForHumans() }} · {{ $appointment->created_at->format('d/m/Y H:i') }}</p>
            @if($appointment->lead && tenant()?->hasModule('leads'))
                <p class="mt-1.5 inline-flex items-center gap-1.5 text-xs text-slate-500">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    Generada desde lead:
                    <a href="{{ route('admin.leads.show', $appointment->lead) }}"
                       class="font-medium text-violet-700 hover:text-violet-900 hover:underline">
                        {{ $appointment->lead->name }}
                    </a>
                </p>
            @endif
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
            <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener noreferrer"
               title="Abrir chat de WhatsApp"
               class="inline-flex items-center gap-1.5 text-sm text-green-700 hover:text-green-800 mt-0.5">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.626.712.226 1.36.194 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                {{ $appointment->phone }}
            </a>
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

    {{-- Atributos dinámicos según el appointment_type del tenant. --}}
    @include('admin.partials._attributes-card', [
        'attributes' => $appointment->attributes ?? [],
        'schema'     => $appointment->appointmentType?->attributes_schema ?? [],
        'title'      => 'Información adicional',
    ])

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
                          data-confirm="¿Archivar la cita de {{ $appointment->name }}? Podrás recuperarla desde la papelera."
                          data-confirm-title="Archivar cita"
                          data-confirm-action="Archivar"
                          data-confirm-variant="danger"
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
