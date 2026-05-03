<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Lead;
use App\Models\LeadType;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'slug'           => 'real-estate-lead',
            'label'          => 'Lead inmobiliaria',
            'singular_label' => 'lead',
            'plural_label'   => 'leads',
            'description'    => 'Solicitud de info sobre inmuebles.',
            'attributes_schema' => [
                [
                    'key'      => 'budget',
                    'label'    => 'Presupuesto',
                    'type'     => 'number',
                    'required' => '0',
                ],
                [
                    'key'          => 'preferred_city',
                    'label'        => 'Ciudad de interés',
                    'type'         => 'select',
                    'required'     => '1',
                    'options_text' => "cdmx:Ciudad de México\ngdl:Guadalajara",
                ],
            ],
        ], $overrides);
    }

    public function test_super_admin_can_create_a_lead_type(): void
    {
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.lead-types.store'), $this->basePayload())
            ->assertRedirect(route('super-admin.lead-types.index'));

        $type = LeadType::where('slug', 'real-estate-lead')->first();
        $this->assertNotNull($type);
        $this->assertCount(2, $type->attributes_schema);
        $this->assertSame('budget', $type->attributes_schema[0]['key']);
        $this->assertSame([
            ['value' => 'cdmx', 'label' => 'Ciudad de México'],
            ['value' => 'gdl',  'label' => 'Guadalajara'],
        ], $type->attributes_schema[1]['options']);
    }

    public function test_empty_attributes_schema_is_allowed(): void
    {
        $superAdmin = $this->superAdminUser();

        $payload = $this->basePayload(['attributes_schema' => []]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.lead-types.store'), $payload)
            ->assertRedirect(route('super-admin.lead-types.index'));

        $type = LeadType::where('slug', 'real-estate-lead')->first();
        $this->assertNotNull($type);
        $this->assertSame([], $type->attributes_schema);
    }

    public function test_reserved_attribute_key_is_rejected(): void
    {
        $superAdmin = $this->superAdminUser();

        $payload = $this->basePayload([
            'attributes_schema' => [
                [
                    'key'      => 'email', // reservado
                    'label'    => 'Email del cliente',
                    'type'     => 'string',
                    'required' => '0',
                ],
            ],
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.lead-types.store'), $payload)
            ->assertSessionHasErrors('attributes_schema.0.key');

        // No se persistió el tipo nuevo (el lead-default del seeder cuenta aparte).
        $this->assertNull(LeadType::where('slug', 'real-estate-lead')->first());
    }

    public function test_cannot_delete_lead_type_assigned_to_a_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $type       = LeadType::create($this->basePayloadForModel());

        $tenant = Tenant::factory()->create();
        $tenant->leadTypes()->attach($type->id);

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.lead-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($type->fresh()->deleted_at);
    }

    public function test_cannot_delete_lead_type_with_leads(): void
    {
        $superAdmin = $this->superAdminUser();
        $type       = LeadType::create($this->basePayloadForModel());

        $tenant = Tenant::factory()->create();
        // BelongsToTenant rellena tenant_id desde el container; lo bind aquí.
        app()->instance('tenant', $tenant);

        $product = Product::factory()->create(['tenant_id' => $tenant->id]);
        Lead::factory()->create([
            'product_id'   => $product->id,
            'lead_type_id' => $type->id,
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.lead-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($type->fresh()->deleted_at);
    }

    public function test_cannot_unassign_lead_type_from_tenant_with_leads(): void
    {
        $superAdmin = $this->superAdminUser();
        $type       = LeadType::create($this->basePayloadForModel());

        $tenant = Tenant::factory()->create();
        $tenant->leadTypes()->attach($type->id);
        app()->instance('tenant', $tenant);

        $product = Product::factory()->create(['tenant_id' => $tenant->id]);
        Lead::factory()->create([
            'product_id'   => $product->id,
            'lead_type_id' => $type->id,
        ]);

        $response = $this->actingAs($superAdmin)
            ->put(route('super-admin.tenants.update', $tenant), [
                'slug'             => $tenant->slug,
                'name'             => $tenant->name,
                'status'           => 'active',
                'primary_color'    => $tenant->primary_color,
                'accent_color'     => $tenant->accent_color,
                'default_currency' => 'MXN',
                'enabled_modules'  => ['leads'],
                'lead_type_id'     => null, // intenta desasignar
            ]);

        $response->assertSessionHasErrors('lead_type_id');
        $this->assertTrue($tenant->leadTypes()->where('lead_types.id', $type->id)->exists());
    }

    /**
     * Payload directo para el modelo (sin parseo de options_text). Usado en
     * tests donde el setup necesita un tipo persistido sin pasar por el
     * controller.
     */
    private function basePayloadForModel(): array
    {
        return [
            'slug'           => 'real-estate-lead',
            'label'          => 'Lead inmobiliaria',
            'singular_label' => 'lead',
            'plural_label'   => 'leads',
            'description'    => null,
            'attributes_schema' => [],
        ];
    }
}
