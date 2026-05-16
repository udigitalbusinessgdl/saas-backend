<?php

namespace Tests\Feature\Admin;

use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('r2_root');
    }

    private function actingAsTenant(User $user): self
    {
        return $this->withSession(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    public function test_index_returns_200_for_authenticated_user(): void
    {
        $user = $this->tenantUser('admin');

        $this->actingAsTenant($user)
             ->get(route('admin.media.index'))
             ->assertOk();
    }

    public function test_guest_is_redirected_from_index(): void
    {
        $this->get(route('admin.media.index'))
             ->assertRedirect(route('admin.login'));
    }

    public function test_index_shows_empty_state(): void
    {
        $user = $this->tenantUser('admin');

        $this->actingAsTenant($user)
             ->get(route('admin.media.index'))
             ->assertSee('No hay archivos subidos');
    }

    public function test_index_lists_existing_assets(): void
    {
        $user  = $this->tenantUser('admin');
        $asset = MediaAsset::factory()->create(['filename' => 'foto-pastel.jpg']);

        $this->actingAsTenant($user)
             ->get(route('admin.media.index'))
             ->assertSee('foto-pastel.jpg');
    }

    public function test_create_returns_200(): void
    {
        $user = $this->tenantUser('admin');

        $this->actingAsTenant($user)
             ->get(route('admin.media.create'))
             ->assertOk()
             ->assertSee('Subir archivo');
    }

    public function test_valid_image_upload_stores_file_and_metadata(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('pastel.jpg', 800, 600)->size(500);

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), ['file' => $file])
             ->assertRedirect();

        $asset = MediaAsset::first();
        $this->assertNotNull($asset);
        $this->assertEquals('pastel.jpg', $asset->filename);
        $this->assertEquals('r2_root', $asset->disk);
        $this->assertEquals($user->id, $asset->uploaded_by);
        $this->assertStringStartsWith("tenants/{$this->tenant->slug}/media/", $asset->path);

        Storage::disk('r2_root')->assertExists($asset->path);
    }

    public function test_upload_with_png(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('logo.png')->size(200);

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), ['file' => $file])
             ->assertRedirect();

        $this->assertDatabaseCount('media_assets', 1);
    }

    public function test_upload_stores_alt_text(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('img.jpg')->size(100);

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), [
                 'file'     => $file,
                 'alt_text' => 'Tarta de chocolate',
             ]);

        $this->assertDatabaseHas('media_assets', ['alt_text' => 'Tarta de chocolate']);
    }

    public function test_upload_sets_uploaded_by(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('x.jpg')->size(50);

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), ['file' => $file]);

        $this->assertDatabaseHas('media_assets', ['uploaded_by' => $user->id]);
    }

    public function test_upload_redirects_to_show_on_success(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('x.jpg')->size(50);

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), ['file' => $file])
             ->assertRedirect(route('admin.media.show', MediaAsset::first()));
    }

    public function test_guest_cannot_upload(): void
    {
        $file = UploadedFile::fake()->image('x.jpg')->size(50);

        $this->post(route('admin.media.store'), ['file' => $file])
             ->assertRedirect(route('admin.login'));
    }

    public function test_upload_requires_file(): void
    {
        $user = $this->tenantUser('admin');

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), [])
             ->assertSessionHasErrors('file');
    }

    public function test_upload_rejects_non_image_mime(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), ['file' => $file])
             ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_upload_rejects_file_over_10mb(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('huge.jpg')->size(10_241);

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), ['file' => $file])
             ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_upload_rejects_alt_text_over_255_chars(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('x.jpg')->size(50);

        $this->actingAsTenant($user)
             ->post(route('admin.media.store'), [
                 'file'     => $file,
                 'alt_text' => str_repeat('a', 256),
             ])
             ->assertSessionHasErrors('alt_text');
    }

    public function test_show_returns_200(): void
    {
        $user  = $this->tenantUser('admin');
        $asset = MediaAsset::factory()->create();

        $this->actingAsTenant($user)
             ->get(route('admin.media.show', $asset))
             ->assertOk()
             ->assertSee($asset->filename);
    }

    public function test_show_displays_metadata(): void
    {
        $user  = $this->tenantUser('admin');
        $asset = MediaAsset::factory()->create(['mime_type' => 'image/png']);

        $this->actingAsTenant($user)
             ->get(route('admin.media.show', $asset))
             ->assertSee('image/png');
    }

    public function test_admin_can_delete_unlinked_asset(): void
    {
        $user = $this->tenantUser('admin');
        $file = UploadedFile::fake()->image('del.jpg')->size(50);

        $this->actingAsTenant($user)->post(route('admin.media.store'), ['file' => $file]);
        $asset = MediaAsset::first();

        $this->actingAsTenant($user)
             ->delete(route('admin.media.destroy', $asset))
             ->assertRedirect(route('admin.media.index'));

        $this->assertSoftDeleted('media_assets', ['id' => $asset->id]);
        // Soft delete preserva el archivo físico (ver MediaService::delete docblock).
        Storage::disk('r2_root')->assertExists($asset->path);
    }

    public function test_cannot_delete_linked_asset(): void
    {
        $user    = $this->tenantUser('admin');
        $asset   = MediaAsset::factory()->create(['uploaded_by' => $user->id]);
        $product = Product::factory()->create();

        // tenant_id se incluye porque syncWithoutDetaching/attach pasa por
        // un INSERT raw que no dispara el observer de BelongsToTenant.
        $product->media()->attach($asset->id, [
            'tenant_id'  => $this->tenant->id,
            'collection' => 'gallery',
            'sort_order' => 0,
        ]);

        $this->actingAsTenant($user)
             ->delete(route('admin.media.destroy', $asset))
             ->assertRedirect()
             ->assertSessionHas('error');

        $this->assertNotSoftDeleted('media_assets', ['id' => $asset->id]);
    }

    public function test_editor_cannot_delete_asset(): void
    {
        $editor = $this->tenantUser('editor');
        $asset  = MediaAsset::factory()->create();

        $this->actingAsTenant($editor)
             ->delete(route('admin.media.destroy', $asset))
             ->assertForbidden();
    }

    public function test_product_media_index_returns_200(): void
    {
        $user    = $this->tenantUser('admin');
        $product = Product::factory()->create();

        $this->actingAsTenant($user)
             ->get(route('admin.products.media.index', $product))
             ->assertOk();
    }

    public function test_can_attach_media_to_product(): void
    {
        $user    = $this->tenantUser('admin');
        $asset   = MediaAsset::factory()->create();
        $product = Product::factory()->create();

        $this->actingAsTenant($user)
             ->post(route('admin.products.media.attach', [$product, $asset]), [
                 'collection' => 'gallery',
             ])
             ->assertRedirect();

        $this->assertDatabaseHas('mediables', [
            'media_asset_id' => $asset->id,
            'mediable_id'    => $product->id,
            'mediable_type'  => Product::class,
            'collection'     => 'gallery',
        ]);
    }

    public function test_attaching_same_asset_twice_does_not_duplicate(): void
    {
        $user    = $this->tenantUser('admin');
        $asset   = MediaAsset::factory()->create();
        $product = Product::factory()->create();

        $this->actingAsTenant($user)->post(route('admin.products.media.attach', [$product, $asset]),
            ['collection' => 'gallery']);
        $this->actingAsTenant($user)->post(route('admin.products.media.attach', [$product, $asset]),
            ['collection' => 'gallery']);

        $this->assertDatabaseCount('mediables', 1);
    }

    public function test_can_detach_media_from_product(): void
    {
        $user    = $this->tenantUser('admin');
        $asset   = MediaAsset::factory()->create();
        $product = Product::factory()->create();

        $product->media()->attach($asset->id, [
            'tenant_id'  => $this->tenant->id,
            'collection' => 'gallery',
            'sort_order' => 0,
        ]);

        $this->actingAsTenant($user)
             ->delete(route('admin.products.media.detach', [$product, $asset]), [
                 'collection' => 'gallery',
             ])
             ->assertRedirect();

        $this->assertDatabaseMissing('mediables', [
            'media_asset_id' => $asset->id,
            'mediable_id'    => $product->id,
        ]);
    }

    public function test_guest_cannot_access_product_media(): void
    {
        $this->setupTenant();
        $product = Product::factory()->create();

        $this->get(route('admin.products.media.index', $product))
             ->assertRedirect(route('admin.login'));
    }
}
