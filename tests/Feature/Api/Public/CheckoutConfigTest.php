<?php

namespace Tests\Feature\Api\Public;

use App\Models\TenantPaymentCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_publishable_key_when_stripe_enabled(): void
    {
        $this->setupTenant();
        TenantPaymentCredential::create([
            'provider'        => 'stripe',
            'enabled'         => true,
            'publishable_key' => 'pk_test_visible',
            'secret_key'      => 'sk_test_secret',
            'webhook_secret'  => 'whsec_secret',
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.checkout.config'))
             ->assertOk()
             ->assertJson(['data' => ['publishable_key' => 'pk_test_visible', 'currency' => 'MXN']])
             ->assertJsonMissing(['secret_key' => 'sk_test_secret'])
             ->assertJsonMissing(['webhook_secret' => 'whsec_secret']);
    }

    public function test_returns_503_when_stripe_disabled(): void
    {
        $this->setupTenant();
        TenantPaymentCredential::create([
            'provider'        => 'stripe',
            'enabled'         => false,
            'publishable_key' => 'pk_test_x',
            'secret_key'      => 'sk_test_x',
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.checkout.config'))
             ->assertStatus(503);
    }

    public function test_returns_503_when_tenant_has_no_stripe_creds(): void
    {
        $this->setupTenant();

        $this->withTenantHeader()
             ->getJson(route('api.v1.checkout.config'))
             ->assertStatus(503);
    }
}
