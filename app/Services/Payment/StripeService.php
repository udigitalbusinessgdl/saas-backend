<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Tenant;
use App\Models\TenantPaymentCredential;
use RuntimeException;
use Stripe\Account;
use Stripe\Exception\AuthenticationException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

/**
 * Wrapper sobre Stripe SDK que carga las credenciales del tenant cada vez.
 *
 * No cachea el StripeClient: cada operación crea una instancia con el secret
 * key del tenant correspondiente. Esto evita leaks cross-tenant y permite que
 * el tenant rote sus keys sin reiniciar el server.
 */
class StripeService
{
    public function client(Tenant $tenant): StripeClient
    {
        $creds = $this->credsFor($tenant);

        if (! $creds || ! $creds->enabled || ! $creds->secret_key) {
            throw new RuntimeException("Tenant {$tenant->slug} no tiene Stripe configurado.");
        }

        return new StripeClient($creds->secret_key);
    }

    public function createPaymentIntent(Tenant $tenant, Order $order): PaymentIntent
    {
        return $this->client($tenant)->paymentIntents->create([
            'amount'             => $order->total_cents,
            'currency'           => strtolower($order->currency),
            'metadata'           => [
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
                'tenant_id'    => $tenant->id,
                'tenant_slug'  => $tenant->slug,
            ],
            'automatic_payment_methods' => ['enabled' => true],
            'description' => "Pedido {$order->order_number}",
            'receipt_email' => $order->customer_email,
        ]);
    }

    /**
     * Valida secret_key haciendo una llamada inocua. Retorna account_id si OK.
     * Throws AuthenticationException si la key es inválida.
     */
    public function validateSecretKey(string $secretKey): string
    {
        $client = new StripeClient($secretKey);
        try {
            $account = $client->accounts->retrieve();
            return $account->id;
        } catch (AuthenticationException $e) {
            throw new RuntimeException('Secret key inválida: '.$e->getMessage());
        }
    }

    private function credsFor(Tenant $tenant): ?TenantPaymentCredential
    {
        return TenantPaymentCredential::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('provider', 'stripe')
            ->first();
    }
}
