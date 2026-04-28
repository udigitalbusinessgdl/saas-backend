<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSmtpCredentialsRequest;
use App\Models\Order;
use App\Models\TenantSmtpCredential;
use App\Services\Mail\TenantMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SmtpIntegrationController extends Controller
{
    public function __construct(private readonly TenantMailer $mailer) {}

    public function edit(): View
    {
        $this->authorize('manageIntegrations', Order::class);

        $creds = TenantSmtpCredential::query()->first();

        return view('admin.integrations.smtp', compact('creds'));
    }

    public function update(UpdateSmtpCredentialsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $existing = TenantSmtpCredential::query()->first();

        // Si dejaron password vacío y hay creds previas, mantener la actual.
        $password = $data['password'] ?? null;
        if (! $password && $existing) {
            $password = $existing->password;
        }
        if (! $password) {
            return back()
                ->withInput()
                ->withErrors(['password' => 'La contraseña SMTP es requerida la primera vez.']);
        }

        // Test SMTP handshake antes de guardar.
        try {
            $this->mailer->testConnection([
                'host'     => $data['host'],
                'port'     => $data['port'],
                'username' => $data['username'],
                'password' => $password,
            ]);
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['host' => $e->getMessage()]);
        }

        TenantSmtpCredential::updateOrCreate(
            ['tenant_id' => tenant()->id],
            [
                'host'              => $data['host'],
                'port'              => $data['port'],
                'encryption'        => $data['encryption'] === 'none' ? '' : $data['encryption'],
                'username'          => $data['username'],
                'password'          => $password,
                'from_address'      => $data['from_address'],
                'from_name'         => $data['from_name'] ?? null,
                'enabled'           => (bool) ($data['enabled'] ?? false),
                'last_validated_at' => now(),
                'updated_by'        => $request->user()->id,
            ]
        );

        return redirect()
            ->route('admin.integrations.index')
            ->with('success', 'Credenciales SMTP guardadas y validadas.');
    }
}
