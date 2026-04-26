<?php

namespace Tests\Feature\Api\Public;

use App\Enums\ContentStatus;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiImagesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->tenantUser('admin');
    }

    private function publishedProduct(string $slug = 'test-product'): Product
    {
        return Product::factory()
            ->published()
            ->withTranslation('Producto Test')
            ->create(['slug' => $slug, 'created_by' => $this->admin()->id]);
    }

    public function test_product_without_gallery_images_returns_empty_images_array(): void
    {
        $this->publishedProduct();

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.products.index'))
            ->assertOk();

        $product = $response->json('data.0');
        $this->assertArrayHasKey('images', $product);
        $this->assertIsArray($product['images']);
        $this->assertEmpty($product['images']);
    }

    public function test_product_without_gallery_images_has_null_featured_image_when_no_image_path(): void
    {
        $this->publishedProduct();

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.products.index'))
            ->assertOk();

        $product = $response->json('data.0');
        $this->assertArrayHasKey('featured_image', $product);
        $this->assertNull($product['featured_image']);
    }

    public function test_product_with_gallery_images_returns_correct_image_structure(): void
    {
        $admin   = $this->admin();
        $product = Product::factory()->published()->withTranslation()->create([
            'slug'       => 'product-with-images',
            'created_by' => $admin->id,
        ]);

        $asset = MediaAsset::factory()->withAltText('Foto torta')->create(['uploaded_by' => $admin->id]);

        \DB::table('mediables')->insert([
            'tenant_id'      => $this->tenant->id,
            'mediable_type'  => Product::class,
            'mediable_id'    => $product->id,
            'media_asset_id' => $asset->id,
            'collection'     => 'gallery',
            'sort_order'     => 0,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.products.index'))
            ->assertOk();

        $data = $response->json('data');
        $found = collect($data)->firstWhere('slug', 'product-with-images');

        $this->assertNotNull($found);
        $this->assertCount(1, $found['images']);
        $this->assertArrayHasKey('url', $found['images'][0]);
        $this->assertArrayHasKey('alt', $found['images'][0]);
        $this->assertArrayHasKey('sort_order', $found['images'][0]);
        $this->assertArrayHasKey('is_featured', $found['images'][0]);
        $this->assertTrue($found['images'][0]['is_featured']);
        $this->assertEquals('Foto torta', $found['images'][0]['alt']);
    }

    public function test_first_gallery_image_becomes_featured_image(): void
    {
        $admin   = $this->admin();
        $product = Product::factory()->published()->withTranslation()->create([
            'slug'       => 'product-featured',
            'created_by' => $admin->id,
        ]);

        $asset1 = MediaAsset::factory()->withAltText('Primera')->create(['uploaded_by' => $admin->id]);
        $asset2 = MediaAsset::factory()->withAltText('Segunda')->create(['uploaded_by' => $admin->id]);

        \DB::table('mediables')->insert([
            [
                'tenant_id'      => $this->tenant->id,
                'mediable_type'  => Product::class,
                'mediable_id'    => $product->id,
                'media_asset_id' => $asset1->id,
                'collection'     => 'gallery',
                'sort_order'     => 0,
                'created_at'     => now(),
                'updated_at'     => now(),
            ],
            [
                'tenant_id'      => $this->tenant->id,
                'mediable_type'  => Product::class,
                'mediable_id'    => $product->id,
                'media_asset_id' => $asset2->id,
                'collection'     => 'gallery',
                'sort_order'     => 1,
                'created_at'     => now(),
                'updated_at'     => now(),
            ],
        ]);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.products.index'))
            ->assertOk();

        $found = collect($response->json('data'))->firstWhere('slug', 'product-featured');
        $this->assertNotNull($found);
        $this->assertCount(2, $found['images']);
        $this->assertEquals('Primera', $found['featured_image']['alt']);
        $this->assertTrue($found['images'][0]['is_featured']);
        $this->assertFalse($found['images'][1]['is_featured']);
    }

    public function test_product_detail_endpoint_also_returns_images_array(): void
    {
        $admin   = $this->admin();
        $product = Product::factory()->published()->withTranslation()->create([
            'slug'       => 'detail-slug',
            'created_by' => $admin->id,
        ]);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.products.show', 'detail-slug'))
            ->assertOk();

        $data = $response->json('data');
        $this->assertArrayHasKey('images', $data);
        $this->assertIsArray($data['images']);
    }

    public function test_draft_products_are_excluded_from_api(): void
    {
        $admin = $this->admin();
        Product::factory()->withTranslation()->create([
            'slug'       => 'draft-product',
            'status'     => ContentStatus::Draft,
            'created_by' => $admin->id,
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.products.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_returns_meta_pagination(): void
    {
        $admin = $this->admin();
        Product::factory()->published()->withTranslation()->count(3)->create(['created_by' => $admin->id]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.products.index'))
             ->assertOk()
             ->assertJsonStructure(['data', 'meta' => ['total', 'page', 'per_page', 'last_page']]);
    }

    public function test_api_excludes_published_products_without_translation(): void
    {
        $admin = $this->admin();
        Product::factory()->published()->create([
            'slug'       => 'no-translation-product',
            'created_by' => $admin->id,
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.products.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_show_returns_404_for_product_without_translation(): void
    {
        $admin = $this->admin();
        Product::factory()->published()->create([
            'slug'       => 'no-trans-show',
            'created_by' => $admin->id,
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.products.show', 'no-trans-show'))
             ->assertNotFound();
    }

    public function test_api_name_is_never_null_for_returned_products(): void
    {
        $admin = $this->admin();
        Product::factory()->published()->withTranslation('Torta de Chocolate')->count(2)->create([
            'created_by' => $admin->id,
        ]);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.products.index'))
            ->assertOk();

        foreach ($response->json('data') as $product) {
            $this->assertNotNull($product['name'], "Product {$product['slug']} returned null name");
            $this->assertNotEmpty($product['name']);
        }
    }

    public function test_api_response_has_all_required_contract_keys(): void
    {
        $this->publishedProduct('contract-test');

        $this->withTenantHeader()
             ->getJson(route('api.v1.products.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'id', 'slug', 'sku', 'name', 'description', 'ingredients',
                         'image_path', 'featured_image', 'images', 'category',
                         'price', 'published_at',
                     ],
                 ],
             ]);
    }
}
