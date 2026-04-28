<?php

namespace Tests\Feature\Admin;

use App\Models\TenantPaymentCredential;
use App\Models\TenantSmtpCredential;
use App\Models\User;
use App\Services\Mail\TenantMailer;
use App\Services\Payment\StripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class IntegrationsTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTenant(User $user): self
    {
        return $this->session(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    public function test_admin_can_save_stripe_credentials(): void
    {
        $admin = $this->tenantUser('admin');

        $stripeMock = Mockery::mock(StripeService::class);
        $stripeMock->shouldReceive('validateSecretKey')->andReturn('acct_test_123');
        $this->app->instance(StripeService::class, $stripeMock);

        $this->actingAsTenant($admin)
             ->put(route('admin.integrations.stripe.update'), [
                 'publishable_key' => 'pk_test_xxx',
                 'secret_key'      => 'sk_test_xxx',
                 'webhook_secret'  => 'whsec_xxx',
                 'enabled'         => '1',
             ])
             ->assertRedirect(route('admin.integrations.index'));

        $creds = TenantPaymentCredential::first();
        $this->assertEquals('pk_test_xxx', $creds->publishable_key);
        $this->assertEquals('sk_test_xxx', $creds->secret_key);
        $this->assertEquals('acct_test_123', $creds->account_id);
        $this->assertTrue($creds->enabled);
    }

    public function test_admin_can_save_smtp_credentials(): void
    {
        $admin = $this->tenantUser('admin');

        $mailerMock = Mockery::mock(TenantMailer::class);
        $mailerMock->shouldReceive('testConnection')->andReturn(null);
        $this->app->instance(TenantMailer::class, $mailerMock);

        $this->actingAsTenant($admin)
             ->put(route('admin.integrations.smtp.update'), [
                 'host'         => 'smtp.hostinger.com',
                 'port'         => 587,
                 'encryption'   => 'tls',
                 'username'     => 'pedidos@example.mx',
                 'password'     => 'super-secret',
                 'from_address' => 'pedidos@example.mx',
                 'from_name'    => 'Pastelería Test',
                 'enabled'      => '1',
             ])
             ->assertRedirect(route('admin.integrations.index'));

        $creds = TenantSmtpCredential::first();
        $this->assertEquals('smtp.hostinger.com', $creds->host);
        $this->assertEquals('super-secret', $creds->password);   // decrypted via cast
        $this->assertTrue($creds->enabled);
    }

    public function test_editor_cannot_access_integrations(): void
    {
        $editor = $this->tenantUser('editor');

        $this->actingAsTenant($editor)
             ->get(route('admin.integrations.index'))
             ->assertForbidden();
    }
}
