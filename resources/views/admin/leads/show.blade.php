@extends('admin.layouts.app')

@section('title', 'Lead — '.$lead->name)

@section('breadcrumb')
    <a href="{{ route('admin.leads.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Leads</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $lead->name }}</span>
@endsection

@section('content')
@php
    // Normaliza el teléfono para wa.me: solo dígitos. Si la cifra resultante
    // tiene 10 dígitos asumimos MX y prepondemos 52 (el sistema es MX-only por
    // ahora). Si trae país, se respeta tal cual.
    $phoneDigits = preg_replace('/\D+/', '', $lead->phone ?? '');
    if (strlen($phoneDigits) === 10) {
        $phoneDigits = '52' . $phoneDigits;
    }

    // Acción "Generar cita": disponible si el status lo permite, el módulo de
    // citas está activo en el tenant, no hay ya una cita asociada, y el usuario
    // puede update el lead. La política se evalúa en el LeadController también.
    $canSchedule = $lead->status->canScheduleAppointment()
        && (tenant()?->hasModule('appointments') ?? false)
        && $lead->appointment === null
        && auth()->user()->can('update', $lead);

    // Topic precargado: si el lead vino de un producto, lo usamos como sugerencia
    // (editable por el admin). Si no, vacío.
    $defaultTopic = old('topic', $lead->product
        ? 'Cita - '.($lead->product->esTranslation?->name ?? $lead->product->slug)
        : '');

    $minDateTime = now()->format('Y-m-d\TH:i');
@endphp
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
            <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener noreferrer"
               title="Abrir chat de WhatsApp"
               class="inline-flex items-center gap-1.5 text-sm text-green-700 hover:text-green-800 mt-0.5">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.626.712.226 1.36.194 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                {{ $lead->phone }}
            </a>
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

            @if($lead->appointment)
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <p class="text-xs text-slate-500">Cita agendada</p>
                    <p class="text-sm font-medium text-violet-700 mt-0.5">
                        {{ $lead->appointment->requested_at->format('d/m/Y H:i') }}
                    </p>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <span class="{{ $lead->appointment->status->chip() }}">{{ $lead->appointment->status->label() }}</span>
                    </p>
                    <a href="{{ route('admin.appointments.show', $lead->appointment) }}"
                       class="inline-block text-xs text-violet-700 hover:text-violet-900 hover:underline mt-1.5">
                        Ver cita →
                    </a>
                </div>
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

    {{-- Atributos dinámicos según el lead_type del tenant. Si no hay schema
         o no hay valores, el partial no renderiza nada. --}}
    @include('admin.partials._attributes-card', [
        'attributes' => $lead->attributes ?? [],
        'schema'     => $lead->leadType?->attributes_schema ?? [],
        'title'      => 'Información adicional',
    ])

    {{-- Acciones --}}
    @php $transitions = $lead->status->allowedTransitionsFromAdmin(); @endphp
    @if(! empty($transitions) || $canSchedule || auth()->user()->can('delete', $lead))
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-700 mb-3">Acciones</h3>
            <div class="flex flex-wrap gap-2">
                @if($canSchedule)
                    <button type="button" id="btn-schedule" class="btn-tenant">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Generar cita
                    </button>
                @endif

                @foreach($transitions as $next)
                    <form method="POST" action="{{ route('admin.leads.transition', $lead) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $next->value }}">
                        <button type="submit" class="btn-secondary">Marcar como {{ $next->label() }}</button>
                    </form>
                @endforeach

                @can('delete', $lead)
                    <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}"
                          data-confirm="¿Archivar el lead de {{ $lead->name }}? Podrás recuperarlo desde la papelera."
                          data-confirm-title="Archivar lead"
                          data-confirm-action="Archivar"
                          data-confirm-variant="danger"
                          class="ml-auto">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-link text-red-600 hover:text-red-700">Archivar</button>
                    </form>
                @endcan
            </div>

            @if($canSchedule)
                <p class="text-xs text-slate-500 mt-3">
                    Después de hablar por WhatsApp con el cliente y concretar día/hora,
                    presiona "Generar cita" para crear el registro y mover este lead a "Cita agendada".
                </p>
            @endif
        </div>
    @endif

    {{-- ── Modal: Generar cita ──────────────────────────────────────────────
         Inline en esta vista porque es un form (no un confirm genérico).
         Reutiliza los mismos estilos `.confirm-modal` para que el visual sea
         congruente con el modal global. --}}
    @if($canSchedule)
        <dialog id="schedule-modal" class="confirm-modal" aria-labelledby="schedule-modal-title">
            <form method="POST" action="{{ route('admin.leads.schedule-appointment', $lead) }}" class="confirm-modal-card">
                @csrf
                <div class="flex items-start gap-3">
                    <div class="confirm-modal-icon confirm-modal-icon--info">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 id="schedule-modal-title" class="text-base font-semibold text-slate-900">
                            Generar cita desde lead
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">
                            Se creará una cita para <strong>{{ $lead->name }}</strong> y este lead pasará a estado "Cita agendada".
                        </p>
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <label class="form-label">
                            Fecha y hora <span class="required-mark">*</span>
                        </label>
                        <input type="datetime-local" name="requested_at"
                               value="{{ old('requested_at') }}"
                               min="{{ $minDateTime }}"
                               required
                               class="form-input">
                        @error('requested_at') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">
                            Asunto
                            <span class="text-slate-400 font-normal text-xs ml-1">(opcional)</span>
                        </label>
                        <textarea name="topic" rows="2" maxlength="300" class="form-textarea"
                                  placeholder="Ej. Cotización pastel boda - 80 personas">{{ $defaultTopic }}</textarea>
                        @error('topic') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    @error('status') <p class="form-error">{{ $message }}</p> @enderror
                    @error('lead')   <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="mt-5 flex items-center justify-end gap-2">
                    <button type="button" onclick="this.closest('dialog').close()" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-tenant">Agendar cita</button>
                </div>
            </form>
        </dialog>

        <script>
            (function () {
                const modal = document.getElementById('schedule-modal');
                const btn   = document.getElementById('btn-schedule');
                if (!modal || !btn) return;

                btn.addEventListener('click', () => modal.showModal());

                // Click en backdrop cierra (mismo patrón que el confirm-modal global).
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) modal.close();
                });

                // Si al renderizar la página hay errores de validación del form
                // (e.g. fecha inválida), re-abre el modal automáticamente para que
                // el usuario los vea y corrija sin perder los valores ingresados.
                @if($errors->has('requested_at') || $errors->has('topic') || $errors->has('status') || $errors->has('lead'))
                    modal.showModal();
                @endif
            })();
        </script>
    @endif

</div>
@endsection
