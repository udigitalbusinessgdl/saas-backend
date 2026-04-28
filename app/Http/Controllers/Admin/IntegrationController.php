<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\TenantPaymentCredential;
use App\Models\TenantSmtpCredential;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function index(): View
    {
        $this->authorize('manageIntegrations', Order::class);

        $stripe = TenantPaymentCredential::where('provider', 'stripe')->first();
        $smtp   = TenantSmtpCredential::query()->first();

        return view('admin.integrations.index', compact('stripe', 'smtp'));
    }
}
