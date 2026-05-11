@props([
    /**
     * Definición de los campos traducibles.
     * @var array<int, array{name: string, label: string, type?: string, required?: bool, rows?: int, help?: string, placeholder?: string, maxlength?: int}>
     */
    'fields' => [],

    /**
     * Modelo padre que tiene `translations()` (para precargar valores en edit).
     * En `create` puede ser null.
     */
    'model' => null,
])

@php
    $tenant       = app('tenant');
    $locales      = $tenant->supportedLocalesList();
    $primary      = $tenant->default_locale ?: 'es';
    $multilingual = count($locales) > 1;

    // Indexar traducciones existentes por lang_code para lookup O(1).
    $existing = collect();
    if ($model && method_exists($model, 'translations')) {
        $existing = collect($model->translations ?? [])->keyBy('lang_code');
    }
@endphp

<div class="space-y-4" data-translatable-tabs>

    @if ($multilingual)
        {{-- Barra de tabs (un botón por locale) --}}
        <div class="flex items-end gap-1 border-b border-slate-200" role="tablist"
             aria-label="Traducciones">
            @foreach ($locales as $code)
                @php
                    $isPrimary = $code === $primary;
                    $isActive  = $code === $primary;     // Por defecto abre en el primario
                    $isMissing = $model && ! $isPrimary && ! $model->hasTranslation($code);
                @endphp
                <button type="button"
                        role="tab"
                        data-tab="{{ $code }}"
                        aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        class="relative px-4 py-2 -mb-px text-sm font-medium border-b-2
                               transition-colors focus:outline-none
                               {{ $isActive
                                   ? 'border-violet-600 text-violet-700'
                                   : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                    {{ \App\Support\Locale::labelFor($code) }}
                    @if ($isPrimary)
                        <span class="ml-1 text-[10px] uppercase tracking-wider text-slate-400">
                            principal
                        </span>
                    @endif
                    @if ($isMissing)
                        <span class="ml-1 inline-block w-1.5 h-1.5 rounded-full bg-amber-500"
                              title="Esta traducción está vacía"></span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    {{-- Paneles (uno por locale). Mono-idioma: muestra solo el primario sin chrome de tabs. --}}
    @foreach ($locales as $code)
        @php $isActive = $code === $primary; @endphp

        <div data-tab-panel="{{ $code }}"
             role="tabpanel"
             class="space-y-5 {{ $multilingual && ! $isActive ? 'hidden' : '' }}">

            @foreach ($fields as $field)
                @php
                    $type        = $field['type'] ?? 'text';
                    $rows        = $field['rows'] ?? 4;
                    $help        = $field['help'] ?? null;
                    $maxlength   = $field['maxlength'] ?? null;
                    $placeholder = $field['placeholder'] ?? null;

                    // Required solo aplica al primario; los secundarios son opcionales
                    // (publicación parcial con fallback — ADR 0017 §2).
                    $required = ! empty($field['required']) && $code === $primary;

                    $inputName  = "translations[{$code}][{$field['name']}]";
                    $inputId    = "translations_{$code}_{$field['name']}";
                    $errorKey   = "translations.{$code}.{$field['name']}";
                    $value      = old($errorKey, $existing->get($code)?->{$field['name']});
                    $hasError   = $errors->has($errorKey);
                @endphp

                <div>
                    <label for="{{ $inputId }}"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        {{ $field['label'] }}
                        @if ($required)
                            <span class="text-red-500 ml-0.5">*</span>
                        @endif
                        @if ($multilingual && ! $required && $code !== $primary)
                            <span class="ml-1 text-xs font-normal text-slate-400">
                                (opcional — si vacío usa {{ \App\Support\Locale::labelFor($primary) }})
                            </span>
                        @endif
                    </label>

                    @if ($type === 'textarea')
                        <textarea id="{{ $inputId }}"
                                  name="{{ $inputName }}"
                                  rows="{{ $rows }}"
                                  {{ $required ? 'required' : '' }}
                                  @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                                  @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                                  class="block w-full rounded-lg border px-3 py-2 text-sm text-slate-900
                                         placeholder-slate-400 shadow-sm transition
                                         {{ $hasError
                                             ? 'border-red-400 focus:ring-red-400 focus:border-red-400'
                                             : 'border-slate-300 focus:ring-violet-500 focus:border-violet-500' }}
                                         focus:outline-none focus:ring-2">{{ $value }}</textarea>
                    @else
                        <input id="{{ $inputId }}"
                               type="{{ $type }}"
                               name="{{ $inputName }}"
                               value="{{ $value }}"
                               {{ $required ? 'required' : '' }}
                               @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                               @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                               class="block w-full rounded-lg border px-3 py-2 text-sm text-slate-900
                                      placeholder-slate-400 shadow-sm transition
                                      {{ $hasError
                                          ? 'border-red-400 focus:ring-red-400 focus:border-red-400'
                                          : 'border-slate-300 focus:ring-violet-500 focus:border-violet-500' }}
                                      focus:outline-none focus:ring-2">
                    @endif

                    @if ($hasError)
                        <p class="mt-1.5 text-xs text-red-600 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                            {{ $errors->first($errorKey) }}
                        </p>
                    @endif

                    @if ($help)
                        <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach

</div>

@if ($multilingual)
    {{-- Vanilla switching, sin Alpine. Acotado al contenedor más cercano `[data-translatable-tabs]`. --}}
    <script>
        (function () {
            // Soporta varias instancias del componente en la misma página.
            document.querySelectorAll('[data-translatable-tabs]').forEach((root) => {
                if (root.dataset.tabsInit === '1') return;
                root.dataset.tabsInit = '1';

                const tabs   = root.querySelectorAll('[data-tab]');
                const panels = root.querySelectorAll('[data-tab-panel]');

                tabs.forEach((tab) => {
                    tab.addEventListener('click', () => {
                        const target = tab.dataset.tab;

                        tabs.forEach((t) => {
                            const active = t === tab;
                            t.setAttribute('aria-selected', active ? 'true' : 'false');
                            t.classList.toggle('border-violet-600', active);
                            t.classList.toggle('text-violet-700', active);
                            t.classList.toggle('border-transparent', !active);
                            t.classList.toggle('text-slate-500', !active);
                        });

                        panels.forEach((p) => {
                            p.classList.toggle('hidden', p.dataset.tabPanel !== target);
                        });
                    });
                });

                // Si hay un error de validación en un locale no-primario, abrir
                // ese tab automáticamente para que el editor lo vea.
                const erroredPanel = root.querySelector('[data-tab-panel] .text-red-600');
                if (erroredPanel) {
                    const panel = erroredPanel.closest('[data-tab-panel]');
                    if (panel) {
                        const tab = root.querySelector(`[data-tab="${panel.dataset.tabPanel}"]`);
                        tab?.click();
                    }
                }
            });
        })();
    </script>
@endif
