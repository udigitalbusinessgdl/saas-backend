@extends('admin.auth._layout')

@section('title', 'Recuperar contraseña')
@section('heading', 'Recuperar contraseña')
@section('subheading', 'Te enviaremos un enlace para crear una nueva.')

@section('content')

    @if(session('status'))
        <div class="mb-5 flex items-start gap-2 bg-green-50 border border-green-200
                    text-green-800 text-sm px-4 py-3 rounded-lg" role="status">
            <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                      d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                      clip-rule="evenodd"/>
            </svg>
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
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

    <form method="POST" action="{{ route('admin.password.email') }}" novalidate
          data-auth-form>
        @csrf

        <div class="mb-6">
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
            <p class="form-help">
                Si tu cuenta existe, recibirás un enlace para restablecer la contraseña.
            </p>
        </div>

        <button type="submit" class="btn-primary w-full" data-submit-btn>
            <span data-btn-label>Enviar enlace</span>
            <svg data-btn-spinner class="w-4 h-4 hidden animate-spin"
                 fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10"
                        stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </button>
    </form>

    <p class="text-center mt-6 text-sm">
        <a href="{{ route('admin.login') }}"
           class="inline-flex items-center gap-1 text-slate-500 hover:text-slate-700
                  focus:outline-none focus:underline transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                 stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M15 19l-7-7 7-7"/>
            </svg>
            Volver al inicio de sesión
        </a>
    </p>

    <script>
        (function () {
            const form    = document.querySelector('[data-auth-form]');
            const btn     = document.querySelector('[data-submit-btn]');
            const label   = btn?.querySelector('[data-btn-label]');
            const spinner = btn?.querySelector('[data-btn-spinner]');
            if (form && btn && label && spinner) {
                form.addEventListener('submit', () => {
                    if (! form.checkValidity()) return;
                    btn.disabled = true;
                    label.textContent = 'Enviando…';
                    spinner.classList.remove('hidden');
                });
            }
        })();
    </script>

@endsection
