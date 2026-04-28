<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-900 flex items-center justify-center p-4">

    <div class="w-full max-w-sm">

        {{-- Logo / nombre --}}
        <div class="text-center mb-8">
            <h1 class="text-white text-2xl font-bold tracking-tight">{{ config('app.name') }}</h1>
            <p class="text-slate-400 text-sm mt-1">Panel de administración</p>
        </div>

        {{-- Card --}}
        <div class="bg-white rounded-2xl shadow-xl p-8">

            {{-- Errores generales --}}
            @if($errors->any())
                <div class="mb-5 flex items-start gap-2 bg-red-50 border border-red-200
                            text-red-700 text-sm px-4 py-3 rounded-lg">
                    <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                              d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                              clip-rule="evenodd"/>
                    </svg>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}" novalidate>
                @csrf

                {{-- Email --}}
                <div class="mb-5">
                    <label for="email"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Correo electrónico
                    </label>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="email"
                           class="block w-full rounded-lg border px-3 py-2.5 text-sm text-slate-900
                                  shadow-sm transition focus:outline-none focus:ring-2
                                  {{ $errors->has('email')
                                      ? 'border-red-400 focus:ring-red-400'
                                      : 'border-slate-300 focus:ring-indigo-500 focus:border-indigo-500' }}">
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Contraseña --}}
                <div class="mb-5">
                    <label for="password"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Contraseña
                    </label>
                    <input id="password"
                           type="password"
                           name="password"
                           required
                           autocomplete="current-password"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm
                                  text-slate-900 shadow-sm focus:outline-none focus:ring-2
                                  focus:ring-indigo-500 focus:border-indigo-500 transition">
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Recordarme + olvidé contraseña --}}
                <div class="flex items-center justify-between mb-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input id="remember"
                               type="checkbox"
                               name="remember"
                               {{ old('remember') ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-slate-300 text-indigo-600
                                      focus:ring-indigo-500 cursor-pointer">
                        <span class="text-sm text-slate-600 select-none">Recordarme</span>
                    </label>
                    <a href="{{ route('admin.password.request') }}"
                       class="text-sm text-indigo-600 hover:text-indigo-700 transition-colors">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>

                <button type="submit"
                        class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold
                               text-white shadow-sm hover:bg-indigo-700 focus:outline-none
                               focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors">
                    Entrar
                </button>
            </form>
        </div>

    </div>

</body>
</html>
