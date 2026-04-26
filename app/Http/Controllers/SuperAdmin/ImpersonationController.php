<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Gestiona impersonación: super-admin elige un tenant para operar dentro de
 * /admin/* como si fuera tenant-admin.
 *
 * El tenant elegido queda en session('impersonating_tenant_id') y el middleware
 * IdentifyTenantFromSession lo bindea al request.
 *
 * Auditoría: pendiente. TODO sprint 4 — registrar en audit_logs cuando un
 * super-admin entra/sale de impersonación, con meta.impersonating=true.
 */
class ImpersonationController extends Controller
{
    public function enter(Request $request, Tenant $tenant): RedirectResponse
    {
        if (! $tenant->isActive()) {
            return back()->with('error', "El tenant '{$tenant->name}' no está activo.");
        }

        $request->session()->put('impersonating_tenant_id', $tenant->id);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', "Operando como tenant '{$tenant->name}'.");
    }

    public function exit(Request $request): RedirectResponse
    {
        $request->session()->forget('impersonating_tenant_id');

        return redirect()
            ->route('super-admin.tenants.index')
            ->with('success', 'Saliste de la impersonación.');
    }
}
