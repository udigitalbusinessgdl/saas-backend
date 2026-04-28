<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAttributesTest extends TestCase
{
    use RefreshDatabase;

    /** Crea un tipo y se lo asigna al tenant del test. Devuelve el tipo. */
    private function makeTypeForTenant(Tenant $tenant, array $schema): ProductType
    {
        $type = ProductType::create([
            'slug'              => 'test-type',
            'label'             => 'Test',
            'singular_label'    => 'item',
            'plural_label'      => 'items',
            'attributes_schema' => $schema,
        ]);
        $tenant->productTypes()->attach($type->id);

        return $type;
    }

    public function test_required_attribute_is_validated(): void
    {
        $tenant = Tenant::factory()->withModules(['products'])->create();
        $type   = $this->makeTypeForTenant($tenant, [
            [
                'key'      => 'color',
                'label'    => 'Color',
                'type'     => 'string',
                'required' => true,
            ],
        ]);

        $this->actingAsTenantUser('admin', $tenant);

        $this->post(route('admin.products.store'), [
            'name'             => 'Producto sin color',
            'product_type_id'  => $type->id,
            'attributes'       => [], // color faltante
        ])->assertSessionHasErrors('attributes.color');
    }

    public function test_select_attribute_rejects_unknown_value(): void
    {
        $tenant = Tenant::factory()->withModules(['products'])->create();
        $type   = $this->makeTypeForTenant($tenant, [
            [
                'key'      => 'size',
                'label'    => 'Talla',
                'type'     => 'select',
                'required' => true,
                'options'  => [
                    ['value' => 'S', 'label' => 'Chica'],
                    ['value' => 'M', 'label' => 'Mediana'],
                ],
            ],
        ]);

        $this->actingAsTenantUser('admin', $tenant);

        $this->post(route('admin.products.store'), [
            'name'            => 'Producto talla rara',
            'product_type_id' => $type->id,
            'attributes'      => ['size' => 'XXL'], // no está en options
        ])->assertSessionHasErrors('attributes.size');
    }

    public function test_product_persists_attributes_when_valid(): void
    {
        $tenant = Tenant::factory()->withModules(['products'])->create();
        $type   = $this->makeTypeForTenant($tenant, [
            ['key' => 'bedrooms', 'label' => 'Recámaras', 'type' => 'number', 'required' => true],
            ['key' => 'has_garden', 'label' => 'Jardín',  'type' => 'boolean', 'required' => false],
        ]);

        $this->actingAsTenantUser('admin', $tenant);

        $this->post(route('admin.products.store'), [
            'name'            => 'Casa de prueba',
            'product_type_id' => $type->id,
            'attributes'      => [
                'bedrooms'   => 3,
                'has_garden' => '1',
            ],
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($product);
        $this->assertSame($type->id, $product->product_type_id);
        $this->assertSame(3, (int) $product->attr('bedrooms'));
        $this->assertTrue((bool) $product->attr('has_garden'));
    }

    public function test_cannot_create_product_with_type_not_assigned_to_tenant(): void
    {
        $tenant      = Tenant::factory()->withModules(['products'])->create();
        $foreignType = ProductType::create([
            'slug'              => 'foreign',
            'label'             => 'Foreign',
            'singular_label'    => 'foreign',
            'plural_label'      => 'foreigns',
            'attributes_schema' => [],
        ]);

        $this->actingAsTenantUser('admin', $tenant);

        $this->post(route('admin.products.store'), [
            'name'            => 'Forbidden product',
            'product_type_id' => $foreignType->id, // tipo NO asignado al tenant
            'attributes'      => [],
        ])->assertSessionHasErrors('product_type_id');

        $this->assertSame(0, Product::where('tenant_id', $tenant->id)->count());
    }
}
