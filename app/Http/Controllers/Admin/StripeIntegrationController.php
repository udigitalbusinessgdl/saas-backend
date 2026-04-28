<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStripeCredentialsRequest;
use App\Models\Order;
use App\Models\TenantPaymentCredential;
use App\Services\Payment\StripeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StripeIntegrationController extends Controller
{
    public function __construct(private readonly StripeService $stripe) {}

    public function edit(): View
    {
        $this->authorize('manageIntegrations', Order::class);

        $creds = TenantPaymentCredential::where('provider', 'stripe')->first();

        return view('admin.integrations.stripe', compact('creds'));
    }

    public function update(UpdateStripeCredentialsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Validar contra Stripe API antes de guardar.
        try {
            $accountId = $this->stripe->validateSecretKey($data['secret_key']);
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['secret_key' => $e->getMessage()]);
        }

        TenantPaymentCredential::updateOrCreate(
            ['provider' => 'stripe', 'tenant_id' => tenant()->id],
            [
                'publishable_key'   => $data['publishable_key'],
                'secret_key'        => $data['secret_key'],
                'webhook_secret'    => $data['webhook_secret'] ?? null,
                'enabled'           => (bool) ($data['enabled'] ?? false),
                'last_validated_at' => now(),
                'account_id'        => $accountId,
                'updated_by'        => $request->user()->id,
            ]
        );

        return redirect()
            ->route('admin.integrations.index')
            ->with('success', 'Credenciales de Stripe guardadas y validadas.');
    }
}
