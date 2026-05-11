@props([
    /** Lista de locales actualmente soportados por el tenant (array<string>). */
    'supported' => [],
    /** Locale primario actual del tenant (string). */
    'default'   => null,
])

@php
    $catalog = \App\Support\Locale::supported();
    $defaultPrimary = $default ?? \App\Support\Locale::default();
    // Si supported viene vacío, asumir el primario como mínimo (UX coherente).
    $checkedLocales = ! empty($supported) ? $supported : [$defaultPrimary];
@endphp

<div class="rounded-lg border border-slate-200 bg-slate-50/40 p-4 space-y-4"
     data-locales-selector>

    <div>
        <h3 class="text-sm font-semibold text-slate-700">Idiomas del tenant</h3>
        <p class="text-xs text-slate-500 mt-0.5">
            Selecciona los idiomas que el tenant podrá ofrecer en su contenido y
            elige cuál es el primario (fallback de la API y del admin).
        </p>
    </div>

    {{-- Lista de locales con checkbox + radio para primary --}}
    <div class="space-y-2">
        @foreach ($catalog as $code => $info)
            @php
                $isChecked = old("supported_locales", $checkedLocales);
                $isChecked = is_array($isChecked) ? in_array($code, $isChecked, true) : false;
                $isPrimary = old('default_locale', $defaultPrimary) === $code;
            @endphp
            <label class="flex items-center gap-3 p-2.5 rounded-md border border-slate-200
                          bg-white hover:bg-slate-50 cursor-pointer transition-colors
                          has-[:checked:first-child]:border-violet-300
                          has-[:checked:first-child]:bg-violet-50/40">
                <input type="checkbox"
                       name="supported_locales[]"
                       value="{{ $code }}"
                       data-locale-checkbox="{{ $code }}"
                       {{ $isChecked ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-slate-300 text-violet-600
                              focus:ring-violet-500/40">

                <div class="flex-1 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-sm font-medium text-slate-800">{{ $info['label'] }}</span>
                        <span class="text-xs text-slate-400 font-mono ml-1.5">{{ $code }}</span>
                    </div>

                    <label class="flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer
                                  select-none">
                        <input type="radio"
                               name="default_locale"
                               value="{{ $code }}"
                               data-locale-radio="{{ $code }}"
                               {{ $isPrimary ? 'checked' : '' }}
                               class="h-3.5 w-3.5 border-slate-300 text-violet-600
                                      focus:ring-violet-500/40">
                        Primario
                    </label>
                </div>
            </label>
        @endforeach
    </div>

    @error('supported_locales')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('default_locale')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror

    <p class="text-xs text-slate-500">
        <strong>Nota:</strong> quitar un idioma <em>no</em> borra las traducciones
        ya guardadas. Si lo reactivas, los datos reaparecen intactos.
    </p>
</div>

<script>
    /*
     * UX guard:
     *  - Marcar un radio "primario" auto-checkea el checkbox del mismo locale
     *    (no tiene sentido un primary sin estar en supported).
     *  - Si el usuario destildaba el checkbox del primary, mover el primary
     *    al primer locale aún tildado (defensa lado-cliente; el server valida
     *    igual via withValidator).
     */
    (function () {
        document.querySelectorAll('[data-locales-selector]').forEach((root) => {
            if (root.dataset.init === '1') return;
            root.dataset.init = '1';

            const radios = root.querySelectorAll('[data-locale-radio]');
            const checks = root.querySelectorAll('[data-locale-checkbox]');

            radios.forEach((r) => r.addEventListener('change', () => {
                if (!r.checked) return;
                const code = r.dataset.localeRadio;
                const cb = root.querySelector(`[data-locale-checkbox="${code}"]`);
                if (cb && !cb.checked) cb.checked = true;
            }));

            checks.forEach((cb) => cb.addEventListener('change', () => {
                if (cb.checked) return;
                const code = cb.dataset.localeCheckbox;
                const r = root.querySelector(`[data-locale-radio="${code}"]`);
                if (r && r.checked) {
                    // Mover primary al primer checkbox aún marcado.
                    const first = Array.from(checks).find((c) => c.checked);
                    if (first) {
                        const next = root.querySelector(`[data-locale-radio="${first.dataset.localeCheckbox}"]`);
                        if (next) next.checked = true;
                    }
                }
            }));
        });
    })();
</script>
