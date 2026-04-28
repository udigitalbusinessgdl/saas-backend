<?php

namespace Tests\Feature\Api;

use App\Enums\ContentStatus;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTypeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_returns_attributes_and_type(): void
    {
        $type = ProductType::create([
            'slug'              => 'cake',
            'label'             => 'Pastel',
            'singular_label'    => 'pastel',
            'plural_label'      => 'pasteles',
            'attributes_schema' => [
                ['key' => 'ingredients', 'label' => 'Ingredientes', 'type' => 'text'],
            ],
        ]);

        $tenant = Tenant::factory()->withModules(['products'])->create(['slug' => 'demo-cake']);
        $tenant->productTypes()->attach($type->id);

        $product = Product::factory()->create([
            'tenant_id'       => $tenant->id,
            'product_type_id' => $type->id,
            'attributes'      => ['ingredients' => 'harina, huevo, leche'],
            'status'          => ContentStatus::Published,
            'published_at'    => now(),
        ]);

        ProductTranslation::create([
            'product_id' => $product->id,
            'lang_code'  => 'es',
            'name'       => 'Pastel de prueba',
        ]);

        $this->withHeaders(['X-Tenant-Slug' => 'demo-cake', 'Accept' => 'application/json'])
            ->get('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.0.type.slug', 'cake')
            ->assertJsonPath('data.0.type.label', 'Pastel')
            ->assertJsonPath('data.0.attributes.ingredients', 'harina, huevo, leche');
    }
}
