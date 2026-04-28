<?php

namespace Tests\Feature\Api;

use App\Enums\ContentStatus;
use App\Mail\AppointmentRequestedAdminMail;
use App\Mail\AppointmentRequestedClientMail;
use App\Mail\LeadCreatedAdminMail;
use App\Mail\LeadCreatedClientMail;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\Tenant;
use App\Models\TenantSmtpCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicCrmTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenant(array $modules = ['leads', 'appointments', 'products']): Tenant
    {
        $tenant = Tenant::factory()->withModules($modules)->create([
            'slug'   => 'demo',
            'status' => 'active',
        ]);

        TenantSmtpCredential::create([
            'tenant_id'    => $tenant->id,
            'host'         => 'smtp.example.test',
            'port'         => 587,
            'encryption'   => 'tls',
            'username'     => 'noreply@example.test',
            'password'     => 'secret',
            'from_address' => 'noreply@example.test',
            'from_name'    => 'Demo',
            'enabled'      => true,
        ]);

        return $tenant;
    }

    private function publishedProduct(Tenant $tenant): Product
    {
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'slug'      => 'demo-product',
            'status'    => ContentStatus::Published,
        ]);
        ProductTranslation::create([
            'product_id' => $product->id,
            'lang_code'  => 'es',
            'name'       => 'Demo Product',
        ]);

        return $product;
    }

    public function test_create_lead_persists_and_notifies(): void
    {
        Mail::fake();
        $tenant = $this->makeTenant();
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
                'phone'        => '5512345678',
                'message'      => 'Quiero más info.',
            ])->assertCreated();

        $this->assertSame(1, Lead::count());
        Mail::assertSent(LeadCreatedAdminMail::class);
        Mail::assertSent(LeadCreatedClientMail::class);
    }

    public function test_lead_returns_validation_error_when_phone_missing(): void
    {
        $tenant = $this->makeTenant();
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_lead_rejects_unpublished_or_foreign_product(): void
    {
        $tenant = $this->makeTenant();

        // Producto en draft.
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'slug'      => 'draft-product',
            'status'    => ContentStatus::Draft,
        ]);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'draft-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
                'phone'        => '5512345678',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['product_slug']);

        $this->assertSame(0, Lead::count());
    }

    public function test_lead_honeypot_triggers_silent_201_without_creating(): void
    {
        Mail::fake();
        $tenant = $this->makeTenant();
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Bot',
                'email'        => 'bot@example.test',
                'phone'        => '5500000000',
                'website'      => 'https://spam.test', // honeypot lleno
            ])->assertCreated();

        $this->assertSame(0, Lead::count());
        Mail::assertNothingSent();
    }

    public function test_lead_returns_404_when_module_not_enabled(): void
    {
        $tenant = $this->makeTenant(['products']); // sin 'leads'
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
                'phone'        => '5512345678',
            ])->assertNotFound();
    }

    public function test_create_appointment_persists_and_notifies(): void
    {
        Mail::fake();
        $tenant = $this->makeTenant();

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/appointments', [
                'name'         => 'Luis',
                'email'        => 'luis@example.test',
                'phone'        => '5512345678',
                'topic'        => 'Asesoría sobre crédito',
                'requested_at' => now()->addDays(3)->toIso8601String(),
            ])->assertCreated();

        $this->assertSame(1, Appointment::count());
        Mail::assertSent(AppointmentRequestedAdminMail::class);
        Mail::assertSent(AppointmentRequestedClientMail::class);
    }

    public function test_appointment_rejects_past_date(): void
    {
        $this->makeTenant();

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/appointments', [
                'name'         => 'Luis',
                'email'        => 'luis@example.test',
                'phone'        => '5512345678',
                'requested_at' => now()->subDay()->toIso8601String(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['requested_at']);
    }
}
