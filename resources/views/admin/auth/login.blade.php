@extends('admin.auth._layout')

@section('title', 'Iniciar sesión')
@section('heading', 'Iniciar sesión')
@section('subheading', 'Accede al panel de tu pastelería.')

@section('content')

    {{-- Errores generales (no-field-specific) --}}
    @if($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
        <div class="mb-5 flex items-start gap-2 bg-red-50 border border-red-200
                    text-red-700 text-sm px-4 py-3 rounded-lg" role="alert">
            <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                      d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                      clip-rule="evenodd"/>
            </svg>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.login.post') }}" novalidate
          data-auth-form>
        @csrf

        {{-- Email --}}
        <div class="mb-5">
            <label for="email" class="form-label">Correo electrónico</label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="email"
                   inputmode="email"
                   placeholder="tu@correo.com"
                   class="form-input
                          {{ $errors->has('email') ? '!border-red-400 focus:!ring-red-400/25 focus:!border-red-400' : '' }}">
            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Contraseña con toggle de visibilidad --}}
        <div class="mb-5">
            <label for="password" class="form-label">Contraseña</label>
            <div class="relative">
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       class="form-input pr-11
                              {{ $errors->has('password') ? '!border-red-400 focus:!ring-red-400/25 focus:!border-red-400' : '' }}"
                       data-password-input>
                <button type="button"
                        data-password-toggle
                        aria-label="Mostrar contraseña"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 flex items-center px-3
                               text-slate-400 hover:text-slate-600
                               focus:outline-none focus:text-slate-700
                               transition-colors">
                    {{-- Icono "ojo" (mostrar) --}}
                    <svg data-icon-show class="w-5 h-5" fill="none" stroke="currentColor"
                         stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    {{-- Icono "ojo tachado" (ocultar) — oculto por defecto --}}
                    <svg data-icon-hide class="w-5 h-5 hidden" fill="none" stroke="currentColor"
                         stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                    </svg>
                </button>
            </div>
            <p data-caps-warning
               class="form-help text-amber-600 hidden flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 1a1 1 0 01.832.445l7 10A1 1 0 0117 13h-3v5a1 1 0 01-1 1H7a1 1 0 01-1-1v-5H3a1 1 0 01-.832-1.555l7-10A1 1 0 0110 1z" clip-rule="evenodd"/>
                </svg>
                Bloq Mayús está activado.
            </p>
            @error('password')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Recordarme + olvidé contraseña --}}
        <div class="flex items-center justify-between mb-6">
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input id="remember"
                       type="checkbox"
                       name="remember"
                       {{ old('remember') ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-slate-300 text-violet-600
                              focus:ring-2 focus:ring-violet-500/40 cursor-pointer">
                <span class="text-sm text-slate-600">Recordarme</span>
            </label>
            <a href="{{ route('admin.password.request') }}"
               class="text-sm font-medium text-violet-600 hover:text-violet-700
                      focus:outline-none focus:underline transition-colors">
                ¿Olvidaste tu contraseña?
            </a>
        </div>

        <button type="submit" class="btn-primary w-full" data-submit-btn>
            <span data-btn-label>Entrar</span>
            <svg data-btn-spinner class="w-4 h-4 hidden animate-spin"
                 fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10"
                        stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </button>
    </form>

    {{-- Pequeñas mejoras UX en JS:
         1) Toggle de visibilidad de contraseña.
         2) Aviso de Caps Lock en el campo password.
         3) Loading state al hacer submit (previene doble submit).         --}}
    <script>
        (function () {
            // ── Toggle ver/ocultar contraseña ──────────────────────────────
            const toggle = document.querySelector('[data-password-toggle]');
            const input  = document.querySelector('[data-password-input]');
            const iconShow = toggle?.querySelector('[data-icon-show]');
            const iconHide = toggle?.querySelector('[data-icon-hide]');
            if (toggle && input) {
                toggle.addEventListener('click', () => {
                    const isPwd = input.type === 'password';
                    input.type = isPwd ? 'text' : 'password';
                    toggle.setAttribute('aria-pressed', String(isPwd));
                    toggle.setAttribute('aria-label',
                        isPwd ? 'Ocultar contraseña' : 'Mostrar contraseña');
                    iconShow?.classList.toggle('hidden', isPwd);
                    iconHide?.classList.toggle('hidden', !isPwd);
                });
            }

            // ── Aviso Caps Lock en password ────────────────────────────────
            const capsWarn = document.querySelector('[data-caps-warning]');
            if (input && capsWarn) {
                const update = (e) => {
                    const on = e.getModifierState && e.getModifierState('CapsLock');
                    capsWarn.classList.toggle('hidden', !on);
                };
                input.addEventListener('keydown', update);
                input.addEventListener('keyup',   update);
                input.addEventListener('blur',    () => capsWarn.classList.add('hidden'));
            }

            // ── Loading state al submit ───────────────────────────────────
            const form    = document.querySelector('[data-auth-form]');
            const btn     = document.querySelector('[data-submit-btn]');
            const label   = btn?.querySelector('[data-btn-label]');
            const spinner = btn?.querySelector('[data-btn-spinner]');
            if (form && btn && label && spinner) {
                form.addEventListener('submit', () => {
                    if (! form.checkValidity()) return;
                    btn.disabled = true;
                    label.textContent = 'Entrando…';
                    spinner.classList.remove('hidden');
                });
            }
        })();
    </script>

@endsection
