<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Product;
use App\Models\ProductType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'slug'           => 'house',
            'label'          => 'Casa',
            'singular_label' => 'casa',
            'plural_label'   => 'casas',
            'description'    => 'Inmuebles residenciales.',
            'attributes_schema' => [
                [
                    'key'      => 'bedrooms',
                    'label'    => 'Recámaras',
                    'type'     => 'number',
                    'required' => '1',
                ],
                [
                    'key'      => 'has_garden',
                    'label'    => 'Tiene jardín',
                    'type'     => 'boolean',
                    'required' => '0',
                ],
            ],
        ], $overrides);
    }

    public function test_super_admin_can_create_a_product_type(): void
    {
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.product-types.store'), $this->basePayload())
            ->assertRedirect(route('super-admin.product-types.index'));

        $type = ProductType::where('slug', 'house')->first();
        $this->assertNotNull($type);
        $this->assertCount(2, $type->attributes_schema);
        $this->assertSame('bedrooms', $type->attributes_schema[0]['key']);
    }

    public function test_select_options_are_parsed_from_textarea(): void
    {
        $superAdmin = $this->superAdminUser();

        $payload = $this->basePayload([
            'slug' => 'shoe',
            'label' => 'Zapato',
            'singular_label' => 'zapato',
            'plural_label' => 'zapatos',
            'attributes_schema' => [
                [
                    'key'          => 'material',
                    'label'        => 'Material',
                    'type'         => 'select',
                    'required'     => '1',
                    'options_text' => "leather:Cuero\ncanvas:Tela",
                ],
            ],
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.product-types.store'), $payload)
            ->assertRedirect();

        $type = ProductType::where('slug', 'shoe')->first();
        $this->assertSame([
            ['value' => 'leather', 'label' => 'Cuero'],
            ['value' => 'canvas',  'label' => 'Tela'],
        ], $type->attributes_schema[0]['options']);
    }

    public function test_cannot_delete_type_assigned_to_a_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $type       = ProductType::create($this->basePayload());
        $tenant     = Tenant::factory()->create();
        $tenant->productTypes()->attach($type->id);

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.product-types.destroy', $type))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotNull($type->fresh()); // sigue existiendo
        $this->assertNull($type->fresh()->deleted_at);
    }

    public function test_cannot_unassign_type_from_tenant_with_products_of_that_type(): void
    {
        $superAdmin = $this->superAdminUser();
        $type       = ProductType::create($this->basePayload());

        // Tenant con tipo asignado y un producto de ese tipo.
        $tenant = Tenant::factory()->create();
        $tenant->productTypes()->attach($type->id);
        Product::factory()->create([
            'tenant_id'       => $tenant->id,
            'product_type_id' => $type->id,
        ]);

        // Intenta desasignar el tipo (product_type_ids vacío).
        $response = $this->actingAs($superAdmin)
            ->put(route('super-admin.tenants.update', $tenant), [
                'slug'             => $tenant->slug,
                'name'             => $tenant->name,
                'status'           => 'active',
                'primary_color'    => $tenant->primary_color,
                'accent_color'     => $tenant->accent_color,
                'default_currency' => 'MXN',
                'enabled_modules'  => ['products'],
                'product_type_ids' => [], // se intenta vaciar
            ]);

        $response->assertSessionHasErrors('product_type_ids');
        $this->assertTrue($tenant->productTypes()->where('product_types.id', $type->id)->exists());
    }
}
