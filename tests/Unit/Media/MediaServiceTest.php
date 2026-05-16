<?php

namespace Tests\Unit\Media;

use App\Models\MediaAsset;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Media\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Cobertura del path multi-tenant en R2.
 *
 * El bug original: todos los uploads caían en `clients/pasteleria-america/`
 * porque `R2_ROOT` era estático. El fix usa disco `r2_root` (sin prefijo)
 * y compone el path con `tenants/{slug}/media/...`, resolviendo el slug
 * desde `app('tenant')` — lo mismo que `BelongsToTenant`.
 */
class MediaServiceTest extends TestCase
{
    use RefreshDatabase;

    private MediaService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('r2_root');
        $this->service = new MediaService();
    }

    public function test_upload_paths_include_tenant_slug(): void
    {
        $tenant = $this->setupTenant(['slug' => 'cliente-foo']);
        $user   = $this->tenantUser('admin', $tenant);
        $file   = UploadedFile::fake()->image('x.jpg')->size(100);

        $asset = $this->service->upload($file, $user);

        $this->assertStringStartsWith('tenants/cliente-foo/media/', $asset->path);
        $this->assertSame('r2_root', $asset->disk);
        Storage::disk('r2_root')->assertExists($asset->path);
    }

    public function test_upload_uses_impersonated_tenant_not_user_tenant(): void
    {
        // Caso: super-admin impersonando. El binding de `app('tenant')` apunta
        // al tenant impersonado, NO al user. El path debe seguir al binding.
        $impersonated = Tenant::factory()->create(['slug' => 'tenant-impersonado']);
        $superAdmin   = $this->superAdminUser();

        $this->bindTenant($impersonated);

        $file  = UploadedFile::fake()->image('x.jpg')->size(100);
        $asset = $this->service->upload($file, $superAdmin);

        $this->assertStringStartsWith('tenants/tenant-impersonado/media/', $asset->path);
        $this->assertSame($superAdmin->id, $asset->uploaded_by);
    }

    public function test_two_tenants_get_separated_paths(): void
    {
        $tenantA = $this->setupTenant(['slug' => 'tenant-a']);
        $userA   = $this->tenantUser('admin', $tenantA);

        $fileA  = UploadedFile::fake()->image('a.jpg')->size(100);
        $assetA = $this->service->upload($fileA, $userA);

        $tenantB = Tenant::factory()->create(['slug' => 'tenant-b']);
        $userB   = $this->tenantUser('admin', $tenantB);
        $this->bindTenant($tenantB);

        $fileB  = UploadedFile::fake()->image('b.jpg')->size(100);
        $assetB = $this->service->upload($fileB, $userB);

        $this->assertStringStartsWith('tenants/tenant-a/media/', $assetA->path);
        $this->assertStringStartsWith('tenants/tenant-b/media/', $assetB->path);
    }

    public function test_upload_without_tenant_context_throws(): void
    {
        // No bindeamos tenant: simula que el upload fue invocado fuera del
        // middleware de tenant (super-admin sin impersonación, comando CLI sin
        // contexto, etc.). Debe fallar duro en lugar de mandar el archivo a
        // un path huérfano.
        if (app()->bound('tenant')) {
            app()->forgetInstance('tenant');
        }
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('x.jpg')->size(100);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No hay tenant en contexto');

        $this->service->upload($file, $user);
    }

    // ─── publicUrl() ─────────────────────────────────────────────────────────

    public function test_public_url_for_r2_root_disk_uses_path_as_is(): void
    {
        config()->set('filesystems.disks.r2_root.url', 'https://cdn.example.test');

        $asset = new MediaAsset([
            'disk'      => 'r2_root',
            'path'      => 'tenants/foo/media/2026/05/abc.png',
            'filename'  => 'abc.png',
            'mime_type' => 'image/png',
            'size'      => 100,
        ]);

        $this->assertSame(
            'https://cdn.example.test/tenants/foo/media/2026/05/abc.png',
            $asset->publicUrl()
        );
    }

    public function test_public_url_for_legacy_r2_disk_keeps_root_prefix(): void
    {
        // Asset histórico de Pastelería América: subido cuando todo iba a
        // `clients/pasteleria-america/`. publicUrl() debe reconstruir la URL
        // con ese prefijo (vía R2_ROOT o R2_PUBLIC_PREFIX), no romper.
        config()->set('filesystems.disks.r2.url', 'https://cdn.example.test');
        config()->set('filesystems.disks.r2.root', 'clients/pasteleria-america');
        config()->set('filesystems.disks.r2.public_prefix', '');

        $asset = new MediaAsset([
            'disk'      => 'r2',
            'path'      => 'media/2026/04/legacy.jpg',
            'filename'  => 'legacy.jpg',
            'mime_type' => 'image/jpeg',
            'size'      => 100,
        ]);

        $this->assertSame(
            'https://cdn.example.test/clients/pasteleria-america/media/2026/04/legacy.jpg',
            $asset->publicUrl()
        );
    }

    public function test_public_url_for_external_disk_returns_path_unchanged(): void
    {
        $asset = new MediaAsset([
            'disk'      => 'external',
            'path'      => 'https://imgur.com/foo.jpg',
            'filename'  => 'foo.jpg',
            'mime_type' => 'image/jpeg',
            'size'      => 100,
        ]);

        $this->assertSame('https://imgur.com/foo.jpg', $asset->publicUrl());
    }
}
