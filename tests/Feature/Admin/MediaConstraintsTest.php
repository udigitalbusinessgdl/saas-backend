<?php

namespace Tests\Feature\Admin;

use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\User;
use App\Services\Media\MediaConstraints;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaConstraintsTest extends TestCase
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

    // ─── Whitelist de tipos ──────────────────────────────────────────────────

    public function test_upload_rejects_svg_due_to_xss_risk(): void
    {
        $user = $this->tenantUser('admin');
        $svg  = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $svg])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_upload_rejects_pdf(): void
    {
        $user = $this->tenantUser('admin');
        $pdf  = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $pdf])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_upload_accepts_webp_image(): void
    {
        $user = $this->tenantUser('admin');
        $webp = UploadedFile::fake()->image('photo.webp')->size(500);

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $webp])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('media_assets', 1);
    }

    public function test_upload_accepts_mp4_video(): void
    {
        $user = $this->tenantUser('admin');
        // create() sin segundo arg en MB; el tercer arg es MIME forzado.
        $video = UploadedFile::fake()->create('promo.mp4', 5_000, 'video/mp4');   // 5 MB

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $video])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('media_assets', 1);
    }

    // ─── Tamaños diferenciados ───────────────────────────────────────────────

    public function test_image_over_10mb_is_rejected(): void
    {
        $user  = $this->tenantUser('admin');
        $image = UploadedFile::fake()->image('big.jpg')->size(10_241);   // 10 MB + 1 KB

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $image])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_video_over_50mb_is_rejected(): void
    {
        $user  = $this->tenantUser('admin');
        $video = UploadedFile::fake()->create('huge.mp4', 51_201, 'video/mp4');   // 50 MB + 1 KB

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $video])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media_assets', 0);
    }

    public function test_video_under_50mb_is_accepted(): void
    {
        $user  = $this->tenantUser('admin');
        $video = UploadedFile::fake()->create('clip.mp4', 49_000, 'video/mp4');   // ~49 MB

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $video])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('media_assets', 1);
    }

    // ─── Tenant cap (150 media_assets) ───────────────────────────────────────

    public function test_upload_blocked_when_tenant_at_cap(): void
    {
        $user = $this->tenantUser('admin');

        // Pre-llenar hasta el cap.
        MediaAsset::factory()->count(MediaConstraints::MAX_TENANT_MEDIA_ASSETS)
            ->create(['uploaded_by' => $user->id]);

        $file = UploadedFile::fake()->image('one-more.jpg')->size(100);

        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media_assets', MediaConstraints::MAX_TENANT_MEDIA_ASSETS);
    }

    public function test_upload_form_renders_disabled_when_at_cap(): void
    {
        $user = $this->tenantUser('admin');
        MediaAsset::factory()->count(MediaConstraints::MAX_TENANT_MEDIA_ASSETS)
            ->create(['uploaded_by' => $user->id]);

        $this->actingAsTenant($user)
            ->get(route('admin.media.create'))
            ->assertOk()
            ->assertSee('Tu librería llegó al máximo');
    }

    public function test_soft_deleted_media_assets_do_not_count_toward_cap(): void
    {
        $user = $this->tenantUser('admin');

        // 150 assets pero todos soft-deleted.
        $assets = MediaAsset::factory()->count(MediaConstraints::MAX_TENANT_MEDIA_ASSETS)
            ->create(['uploaded_by' => $user->id]);
        foreach ($assets as $asset) {
            $asset->delete();
        }

        // El cap solo cuenta activos: debería poder subir uno nuevo.
        $file = UploadedFile::fake()->image('new.jpg')->size(100);
        $this->actingAsTenant($user)
            ->post(route('admin.media.store'), ['file' => $file])
            ->assertSessionHasNoErrors();
    }

    // ─── Cross-tenant: cap es por tenant ─────────────────────────────────────

    public function test_tenant_cap_does_not_leak_across_tenants(): void
    {
        $userA = $this->tenantUser('admin');
        MediaAsset::factory()->count(MediaConstraints::MAX_TENANT_MEDIA_ASSETS)
            ->create(['uploaded_by' => $userA->id]);

        // Tenant B nuevo y vacío puede subir sin problema.
        $tenantB = \App\Models\Tenant::factory()->create(['slug' => 'tenant-b-cap']);
        $userB   = $this->tenantUser('admin', $tenantB);
        $this->bindTenant($tenantB);

        $file = UploadedFile::fake()->image('b.jpg')->size(100);
        $this->withSession(['tenant_id' => $tenantB->id])
            ->actingAs($userB)
            ->post(route('admin.media.store'), ['file' => $file])
            ->assertSessionHasNoErrors();
    }

    // ─── Per-product cap (8 imágenes) ────────────────────────────────────────

    public function test_attaching_9th_image_to_product_is_blocked(): void
    {
        $user    = $this->tenantUser('admin');
        $product = Product::factory()->create();

        // Adjuntar 8 imágenes vía pivot directo (más rápido que el endpoint).
        for ($i = 0; $i < MediaConstraints::MAX_PRODUCT_GALLERY_IMAGES; $i++) {
            $asset = MediaAsset::factory()->create();
            $product->media()->attach($asset->id, [
                'tenant_id'  => $this->tenant->id,
                'collection' => 'gallery',
                'sort_order' => $i,
            ]);
        }

        // La 9a debe rechazarse.
        $extra = MediaAsset::factory()->create();
        $this->actingAsTenant($user)
            ->post(route('admin.products.media.attach', [$product, $extra]),
                ['collection' => 'gallery'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertEquals(
            MediaConstraints::MAX_PRODUCT_GALLERY_IMAGES,
            $product->media()->count()
        );
    }

    public function test_attaching_video_to_product_gallery_is_blocked(): void
    {
        $user    = $this->tenantUser('admin');
        $product = Product::factory()->create();
        $video   = MediaAsset::factory()->video()->create();

        $this->actingAsTenant($user)
            ->post(route('admin.products.media.attach', [$product, $video]),
                ['collection' => 'gallery'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertEquals(0, $product->media()->count());
    }

    public function test_product_create_with_more_than_8_images_is_rejected(): void
    {
        $user = $this->tenantUser('admin');

        $files = [];
        for ($i = 0; $i < 9; $i++) {
            $files[] = UploadedFile::fake()->image("img-{$i}.jpg")->size(100);
        }

        $this->actingAsTenant($user)
            ->post(route('admin.products.store'), [
                'name'        => 'Pastel con muchas fotos',
                'media_files' => $files,
            ])
            ->assertSessionHasErrors('media_files');
    }
}
