<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Tenant;
use App\Services\Tenant\TenantBrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantBrandingTest extends TestCase
{
    use RefreshDatabase;

    private const FAKE_R2_URL = 'https://cdn.example.test';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('r2_root');
        config()->set('filesystems.disks.r2_root.url', self::FAKE_R2_URL);
    }

    public function test_upload_logo_persists_url_and_writes_file_to_r2_root(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'test-bakery', 'logo_url' => null]);

        $url = app(TenantBrandingService::class)->uploadLogo(
            $tenant,
            UploadedFile::fake()->image('logo.png', 200, 200)
        );

        $this->assertStringStartsWith(self::FAKE_R2_URL.'/tenants/test-bakery/branding/', $url);
        $this->assertSame($url, $tenant->fresh()->logo_url);

        $relative = ltrim(substr($url, strlen(self::FAKE_R2_URL)), '/');
        Storage::disk('r2_root')->assertExists($relative);
    }

    public function test_replacing_logo_removes_previous_managed_file(): void
    {
        $tenant  = Tenant::factory()->create(['slug' => 'cake-shop']);
        $service = app(TenantBrandingService::class);

        $oldUrl  = $service->uploadLogo($tenant, UploadedFile::fake()->image('old.png'));
        $oldPath = ltrim(substr($oldUrl, strlen(self::FAKE_R2_URL)), '/');

        $service->uploadLogo($tenant->fresh(), UploadedFile::fake()->image('new.png'));

        Storage::disk('r2_root')->assertMissing($oldPath);
    }

    public function test_remove_logo_clears_url_and_deletes_file(): void
    {
        $tenant  = Tenant::factory()->create(['slug' => 'my-bakery']);
        $service = app(TenantBrandingService::class);

        $url  = $service->uploadLogo($tenant, UploadedFile::fake()->image('logo.png'));
        $path = ltrim(substr($url, strlen(self::FAKE_R2_URL)), '/');

        $service->removeLogo($tenant->fresh());

        Storage::disk('r2_root')->assertMissing($path);
        $this->assertNull($tenant->fresh()->logo_url);
    }
}
