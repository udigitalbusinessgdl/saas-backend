@extends('admin.layouts.app')

@section('title', 'Credenciales generadas')

@section('breadcrumb')
    <a href="{{ route('admin.users.index') }}" class="text-slate-500 text-sm hover:text-slate-700">Usuarios</a>
    <span class="text-slate-400 text-sm mx-2">/</span>
    <span class="text-slate-700 text-sm font-medium">{{ $user->name }} — credenciales</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-5">

    <div class="bg-amber-50 border border-amber-300 rounded-xl p-5 flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
        </svg>
        <div>
            <h2 class="text-base font-semibold text-amber-900 mb-1">
                Esta password NO se volverá a mostrar
            </h2>
            <p class="text-sm text-amber-900">
                Cópiala ahora y compártela con <strong>{{ $user->name }}</strong> por un canal seguro
                (WhatsApp, email, etc.). Sugiérele que la actualice apenas inicie sesión.
            </p>
        </div>
    </div>

    <div class="form-card">
        <div class="form-card-header">
            <h1 class="text-lg font-semibold text-slate-900">
                @if(($creds['mode'] ?? null) === 'reset')
                    Password reseteada
                @else
                    Usuario creado
                @endif
            </h1>
        </div>

        <div class="form-card-body">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Email</label>
                <div class="flex items-center gap-2">
                    <input type="text" id="cred-email" value="{{ $creds['email'] }}" readonly
                           class="form-input-readonly">
                    <button type="button" onclick="copyToClipboard('cred-email', this)" class="btn-secondary shrink-0">
                        Copiar
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Password</label>
                <div class="flex items-center gap-2">
                    <input type="text" id="cred-password" value="{{ $creds['password'] }}" readonly
                           class="form-input-readonly">
                    <button type="button" onclick="copyToClipboard('cred-password', this)" class="btn-secondary shrink-0">
                        Copiar
                    </button>
                </div>
            </div>
        </div>

        <div class="form-card-footer">
            <a href="{{ route('admin.users.index') }}" class="btn-tenant">Continuar al listado</a>
        </div>
    </div>
</div>

<script>
function copyToClipboard(inputId, btn) {
    const el = document.getElementById(inputId);
    el.select();
    el.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(el.value).then(() => {
        const original = btn.textContent;
        btn.textContent = '✓ Copiado';
        setTimeout(() => btn.textContent = original, 1500);
    });
}
</script>
@endsection
