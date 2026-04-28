<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-900 flex items-center justify-center p-4">

<div class="w-full max-w-sm">

    <div class="text-center mb-8">
        <h1 class="text-white text-2xl font-bold tracking-tight">{{ config('app.name') }}</h1>
        <p class="text-slate-400 text-sm mt-1">Recuperar contraseña</p>
    </div>

    <div class="bg-white rounded-2xl shadow-xl p-8">

        @if(session('status'))
            <div class="mb-5 bg-green-50 border border-green-200 text-green-800 text-sm px-4 py-3 rounded-lg">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-lg">
                {{ $errors->first() }}
            </div>
        @endif

        <p class="text-sm text-slate-600 mb-5">
            Escribe el email de tu cuenta. Si está registrada, te enviaremos un enlace para
            establecer una nueva contraseña.
        </p>

        <form method="POST" action="{{ route('admin.password.email') }}" novalidate>
            @csrf

            <div class="mb-5">
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Correo electrónico
                </label>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       required autofocus autocomplete="email"
                       class="block w-full rounded-lg border px-3 py-2.5 text-sm text-slate-900
                              shadow-sm transition focus:outline-none focus:ring-2
                              {{ $errors->has('email')
                                  ? 'border-red-400 focus:ring-red-400'
                                  : 'border-slate-300 focus:ring-indigo-500 focus:border-indigo-500' }}">
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold
                           text-white shadow-sm hover:bg-indigo-700 focus:outline-none
                           focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors">
                Enviar enlace
            </button>
        </form>

        <p class="text-center mt-6 text-sm">
            <a href="{{ route('admin.login') }}"
               class="text-slate-500 hover:text-slate-700 transition-colors">← Volver al inicio de sesión</a>
        </p>
    </div>

</div>

</body>
</html>
