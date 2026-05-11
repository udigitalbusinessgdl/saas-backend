@props([
    /** Modelo con trait HasTranslations. */
    'model' => null,
])

@php
    $tenant = app('tenant');
    if (! $tenant || ! $tenant->isMultilingual() || ! $model) {
        // Sin tenant bilingüe no tiene sentido mostrar el chip — el editor
        // nunca verá un "✗" porque nunca tuvo otra opción que el primario.
        return;
    }

    $missing = method_exists($model, 'missingLocales') ? $model->missingLocales() : [];
@endphp

@if (empty($missing))
    {{-- Todas las traducciones presentes — chip discreto verde. --}}
    <span class="inline-flex items-center gap-1 rounded-full bg-green-50 text-green-700
                 ring-1 ring-inset ring-green-200 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide"
          title="Todas las traducciones completas">
        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        i18n
    </span>
@else
    {{-- Falta(n) traducción(es) — chip ámbar con tooltip de qué falta. --}}
    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700
                 ring-1 ring-inset ring-amber-200 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide"
          title="Falta traducción: {{ collect($missing)->map(fn ($c) => \App\Support\Locale::labelFor($c))->join(', ') }}">
        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Falta {{ implode('/', array_map('strtoupper', $missing)) }}
    </span>
@endif
