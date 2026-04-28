@extends('admin.layouts.app')

@section('title', 'Integraciones')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-700 font-medium">Integraciones</span>
    </nav>
@endsection

@section('content')
<div class="space-y-5">

    <div>
        <h1 class="page-title">Integraciones</h1>
        <p class="page-subtitle">Configura las herramientas externas que usa tu negocio.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

        {{-- Stripe --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Stripe</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pasarela de pago para recibir pagos online.</p>
                </div>
                @if($stripe && $stripe->enabled)
                    <span class="chip chip--published">Activo</span>
                @elseif($stripe)
                    <span class="chip chip--neutral">Configurado</span>
                @else
                    <span class="chip chip--draft">No configurado</span>
                @endif
            </div>

            @if($stripe && $stripe->account_id)
                <p class="text-xs text-slate-500 font-mono mb-3 truncate" title="{{ $stripe->account_id }}">
                    Cuenta: {{ $stripe->account_id }}
                </p>
            @endif

            <a href="{{ route('admin.integrations.stripe.edit') }}" class="btn-secondary mt-auto w-fit">
                {{ $stripe ? 'Editar credenciales' : 'Configurar' }}
            </a>
        </div>

        {{-- SMTP --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">SMTP (correo transaccional)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Para enviar confirmaciones y notificaciones.</p>
                </div>
                @if($smtp && $smtp->enabled)
                    <span class="chip chip--published">Activo</span>
                @elseif($smtp)
                    <span class="chip chip--neutral">Configurado</span>
                @else
                    <span class="chip chip--draft">No configurado</span>
                @endif
            </div>

            @if($smtp)
                <p class="text-xs text-slate-500 mb-3 truncate" title="{{ $smtp->from_address }}">
                    Desde: {{ $smtp->from_address }}
                </p>
            @endif

            <a href="{{ route('admin.integrations.smtp.edit') }}" class="btn-secondary mt-auto w-fit">
                {{ $smtp ? 'Editar credenciales' : 'Configurar' }}
            </a>
        </div>

    </div>

    <div class="bg-blue-50 border border-blue-200 text-blue-900 text-sm p-4 rounded-lg">
        <strong>Próximas integraciones:</strong> Google Calendar, DocuSign, Mercado Pago, PayPal.
        Si necesitas alguna en particular, escríbenos.
    </div>
</div>
@endsection
