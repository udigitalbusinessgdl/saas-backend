<?php

namespace Tests\Feature\Api;

use App\Enums\ContentStatus;
use App\Models\AppointmentType;
use App\Models\Lead;
use App\Models\LeadType;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\Tenant;
use App\Models\TenantSmtpCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicCrmDynamicAttributesTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenantWithLeadType(?LeadType $type = null, array $modules = ['leads', 'appointments', 'products', 'portal_settings']): Tenant
    {
        $tenant = Tenant::factory()
            ->withModules($modules)
            ->create(['slug' => 'demo', 'status' => 'active']);

        // BelongsToTenant rellena tenant_id desde el container.
        app()->instance('tenant', $tenant);

        TenantSmtpCredential::create([
            'host'         => 'smtp.example.test',
            'port'         => 587,
            'encryption'   => 'tls',
            'username'     => 'noreply@example.test',
            'password'     => 'secret',
            'from_address' => 'noreply@example.test',
            'from_name'    => 'Demo',
            'enabled'      => true,
        ]);

        if ($type) {
            $tenant->leadTypes()->attach($type->id);
        }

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
            'name'       => 'Demo',
        ]);

        return $product;
    }

    public function test_lead_persists_dynamic_attributes_against_active_type(): void
    {
        Mail::fake();

        $type = LeadType::create([
            'slug'              => 'real-estate',
            'label'             => 'Inmobiliaria',
            'singular_label'    => 'lead',
            'plural_label'      => 'leads',
            'attributes_schema' => [
                ['key' => 'budget',         'label' => 'Presupuesto',       'type' => 'number', 'required' => false],
                ['key' => 'preferred_city', 'label' => 'Ciudad de interés', 'type' => 'select', 'required' => true,
                 'options' => [['value' => 'cdmx', 'label' => 'CDMX'], ['value' => 'gdl', 'label' => 'GDL']]],
            ],
        ]);
        $tenant = $this->makeTenantWithLeadType($type);
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
                'phone'        => '5512345678',
                'attributes'   => [
                    'budget'         => 5000000,
                    'preferred_city' => 'cdmx',
                ],
            ])->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertSame($type->id, $lead->lead_type_id);
        $this->assertSame(5000000, (int) $lead->attributes['budget']);
        $this->assertSame('cdmx', $lead->attributes['preferred_city']);
    }

    public function test_lead_required_attribute_returns_422(): void
    {
        $type = LeadType::create([
            'slug'              => 'real-estate',
            'label'             => 'Inmobiliaria',
            'singular_label'    => 'lead',
            'plural_label'      => 'leads',
            'attributes_schema' => [
                ['key' => 'preferred_city', 'label' => 'Ciudad', 'type' => 'select', 'required' => true,
                 'options' => [['value' => 'cdmx', 'label' => 'CDMX']]],
            ],
        ]);
        $tenant = $this->makeTenantWithLeadType($type);
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
                'phone'        => '5512345678',
                // attributes.preferred_city ausente
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attributes.preferred_city']);

        $this->assertSame(0, Lead::count());
    }

    public function test_lead_unknown_attribute_keys_are_dropped_silently(): void
    {
        Mail::fake();

        $type = LeadType::create([
            'slug'              => 'real-estate',
            'label'             => 'Inmobiliaria',
            'singular_label'    => 'lead',
            'plural_label'      => 'leads',
            'attributes_schema' => [
                ['key' => 'budget', 'label' => 'Presupuesto', 'type' => 'number', 'required' => false],
            ],
        ]);
        $tenant = $this->makeTenantWithLeadType($type);
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
                'phone'        => '5512345678',
                'attributes'   => [
                    'budget'        => 100000,
                    'rogue_field'   => 'should be dropped',
                    'another_rogue' => 'and this too',
                ],
            ])->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertArrayHasKey('budget', $lead->attributes);
        $this->assertArrayNotHasKey('rogue_field', $lead->attributes);
        $this->assertArrayNotHasKey('another_rogue', $lead->attributes);
    }

    public function test_lead_with_no_active_type_accepts_only_common_fields(): void
    {
        Mail::fake();
        $tenant = $this->makeTenantWithLeadType(null); // sin tipo
        $this->publishedProduct($tenant);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/leads', [
                'product_slug' => 'demo-product',
                'name'         => 'Ana',
                'email'        => 'ana@example.test',
                'phone'        => '5512345678',
                'attributes'   => ['budget' => 100000], // se ignora
            ])->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertNull($lead->lead_type_id);
        $this->assertSame([], $lead->attributes ?? []);
    }

    public function test_site_settings_exposes_lead_form_schema_when_type_active(): void
    {
        $type = LeadType::create([
            'slug'              => 'real-estate',
            'label'             => 'Inmobiliaria',
            'singular_label'    => 'lead',
            'plural_label'      => 'leads',
            'attributes_schema' => [
                ['key' => 'budget', 'label' => 'Presupuesto', 'type' => 'number', 'required' => false, 'help' => 'En MXN'],
            ],
        ]);
        $this->makeTenantWithLeadType($type);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->getJson('/api/v1/site-settings')
            ->assertOk()
            ->assertJsonPath('data.lead_form_schema.0.key', 'budget')
            ->assertJsonPath('data.lead_form_schema.0.required', false)
            ->assertJsonPath('data.lead_form_schema.0.help', 'En MXN');
    }

    public function test_site_settings_returns_null_schema_when_module_disabled(): void
    {
        // Tenant con portal_settings (para que /site-settings responda) pero
        // sin `leads` ni `appointments` activos.
        $tenant = Tenant::factory()
            ->withModules(['products', 'portal_settings'])
            ->create(['slug' => 'demo', 'status' => 'active']);

        $type = LeadType::create([
            'slug'              => 'real-estate',
            'label'             => 'Inmobiliaria',
            'singular_label'    => 'lead',
            'plural_label'      => 'leads',
            'attributes_schema' => [
                ['key' => 'budget', 'label' => 'P', 'type' => 'number', 'required' => false],
            ],
        ]);
        $tenant->leadTypes()->attach($type->id);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->getJson('/api/v1/site-settings')
            ->assertOk()
            ->assertJsonPath('data.lead_form_schema', null)
            ->assertJsonPath('data.appointment_form_schema', null);
    }

    public function test_appointment_persists_dynamic_attributes(): void
    {
        Mail::fake();

        $type = AppointmentType::create([
            'slug'              => 'consult',
            'label'             => 'Asesoría',
            'singular_label'    => 'asesoría',
            'plural_label'      => 'asesorías',
            'attributes_schema' => [
                ['key' => 'modality', 'label' => 'Modalidad', 'type' => 'select', 'required' => true,
                 'options' => [['value' => 'video', 'label' => 'Video'], ['value' => 'in_person', 'label' => 'Presencial']]],
            ],
        ]);

        $tenant = Tenant::factory()
            ->withModules(['leads', 'appointments', 'products', 'portal_settings'])
            ->create(['slug' => 'demo', 'status' => 'active']);
        app()->instance('tenant', $tenant);
        TenantSmtpCredential::create([
            'host' => 'smtp.example.test', 'port' => 587,
            'encryption' => 'tls', 'username' => 'a@example.test', 'password' => 'x',
            'from_address' => 'a@example.test', 'from_name' => 'D', 'enabled' => true,
        ]);
        $tenant->appointmentTypes()->attach($type->id);

        $this->withHeaders(['X-Tenant-Slug' => 'demo', 'Accept' => 'application/json'])
            ->postJson('/api/v1/appointments', [
                'name'         => 'Luis',
                'email'        => 'luis@example.test',
                'phone'        => '5512345678',
                'requested_at' => now()->addDays(2)->toIso8601String(),
                'attributes'   => ['modality' => 'video'],
            ])->assertCreated();

        $appointment = \App\Models\Appointment::firstOrFail();
        $this->assertSame($type->id, $appointment->appointment_type_id);
        $this->assertSame('video', $appointment->attributes['modality']);
    }
}
