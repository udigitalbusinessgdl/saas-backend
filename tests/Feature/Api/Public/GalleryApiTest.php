<?php

namespace Tests\Feature\Api\Public;

use App\Enums\ContentStatus;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->tenantUser('admin');
    }

    private function makeGallery(array $overrides = []): Gallery
    {
        $admin   = $this->admin();
        $gallery = Gallery::create(array_merge([
            'slug'         => 'gallery-' . uniqid(),
            'status'       => ContentStatus::Published,
            'sort_order'   => 0,
            'published_at' => now(),
            'created_by'   => $admin->id,
            'updated_by'   => $admin->id,
        ], $overrides));

        $gallery->translations()->create([
            'lang_code'   => 'es',
            'name'        => $overrides['name'] ?? 'Galería Test',
            'description' => $overrides['description'] ?? null,
        ]);

        return $gallery;
    }

    private function addItem(Gallery $gallery, ?string $caption = null, int $sort = 0): GalleryItem
    {
        $admin = $this->admin();
        $asset = MediaAsset::factory()->withAltText('Foto')->create(['uploaded_by' => $admin->id]);

        return GalleryItem::create([
            'gallery_id'     => $gallery->id,
            'media_asset_id' => $asset->id,
            'caption'        => $caption,
            'sort_order'     => $sort,
        ]);
    }

    public function test_api_returns_published_galleries(): void
    {
        $this->makeGallery();

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data');
    }

    public function test_api_excludes_draft_galleries(): void
    {
        $this->makeGallery(['status' => ContentStatus::Draft]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_archived_galleries(): void
    {
        $this->makeGallery(['status' => ContentStatus::Archived]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_soft_deleted_galleries(): void
    {
        $gallery = $this->makeGallery();
        $gallery->delete();

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_gallery_without_items_returns_empty_items_array(): void
    {
        $gallery = $this->makeGallery(['slug' => 'empty-gallery']);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.galleries.index'))
            ->assertOk();

        $data = collect($response->json('data'))->firstWhere('slug', 'empty-gallery');
        $this->assertNotNull($data);
        $this->assertIsArray($data['items']);
        $this->assertEmpty($data['items']);
    }

    public function test_gallery_with_items_returns_them_with_correct_structure(): void
    {
        $gallery = $this->makeGallery(['slug' => 'gallery-with-items']);
        $this->addItem($gallery, 'Pie de foto', 0);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.galleries.index'))
            ->assertOk();

        $data = collect($response->json('data'))->firstWhere('slug', 'gallery-with-items');
        $this->assertNotNull($data);
        $this->assertCount(1, $data['items']);

        $item = $data['items'][0];
        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('full_url', $item);
        $this->assertArrayHasKey('thumb_url', $item);
        $this->assertArrayHasKey('alt', $item);
        $this->assertArrayHasKey('caption', $item);
        $this->assertArrayHasKey('sort_order', $item);
        $this->assertArrayHasKey('mime_type', $item);
        $this->assertEquals('Pie de foto', $item['caption']);
    }

    public function test_gallery_items_are_ordered_by_sort_order(): void
    {
        $gallery = $this->makeGallery(['slug' => 'gallery-sorted']);
        $admin   = $this->admin();

        $asset1 = MediaAsset::factory()->withAltText('Tercero')->create(['uploaded_by' => $admin->id]);
        $asset2 = MediaAsset::factory()->withAltText('Primero')->create(['uploaded_by' => $admin->id]);
        $asset3 = MediaAsset::factory()->withAltText('Segundo')->create(['uploaded_by' => $admin->id]);

        GalleryItem::create(['gallery_id' => $gallery->id, 'media_asset_id' => $asset1->id, 'sort_order' => 2]);
        GalleryItem::create(['gallery_id' => $gallery->id, 'media_asset_id' => $asset2->id, 'sort_order' => 0]);
        GalleryItem::create(['gallery_id' => $gallery->id, 'media_asset_id' => $asset3->id, 'sort_order' => 1]);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.galleries.index'))
            ->assertOk();

        $found = collect($response->json('data'))->firstWhere('slug', 'gallery-sorted');
        $items = $found['items'];
        $this->assertEquals(0, $items[0]['sort_order']);
        $this->assertEquals(1, $items[1]['sort_order']);
        $this->assertEquals(2, $items[2]['sort_order']);
    }

    public function test_show_returns_single_gallery_by_slug(): void
    {
        $gallery = $this->makeGallery(['slug' => 'mi-galeria', 'name' => 'Mi Galería']);

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.show', 'mi-galeria'))
             ->assertOk()
             ->assertJsonPath('data.slug', 'mi-galeria')
             ->assertJsonPath('data.name', 'Mi Galería');
    }

    public function test_show_returns_404_for_unknown_slug(): void
    {
        $this->setupTenant();

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.show', 'no-existe'))
             ->assertNotFound();
    }

    public function test_show_returns_404_for_draft_gallery(): void
    {
        $this->makeGallery(['slug' => 'draft-show', 'status' => ContentStatus::Draft]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.show', 'draft-show'))
             ->assertNotFound();
    }

    public function test_show_returns_404_for_deleted_gallery(): void
    {
        $gallery = $this->makeGallery(['slug' => 'deleted-show']);
        $gallery->delete();

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.show', 'deleted-show'))
             ->assertNotFound();
    }

    public function test_index_response_has_expected_structure(): void
    {
        $this->makeGallery(['slug' => 'gallery-structure', 'name' => 'Estructura']);

        $this->withTenantHeader()
             ->getJson(route('api.v1.galleries.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'id', 'slug', 'name', 'description',
                         'sort_order', 'published_at', 'items',
                     ],
                 ],
             ]);
    }
}
