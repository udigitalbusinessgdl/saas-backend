<?php

namespace App\Services\Tenant;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sube/borra el logo del tenant en R2.
 *
 * Path: `tenants/{slug}/branding/logo-{hash}.{ext}` en el disco `r2_root`
 * (sin R2_ROOT del primer tenant). URL pública se persiste en
 * `tenants.logo_url`. Al reemplazar logo, se borra el archivo previo SI
 * vivía en nuestro bucket — si fue cargado antes del MVP como URL externa
 * (ej. tenant pegó un link de Imgur), se respeta.
 *
 * SVG está permitido. El logo se renderiza solo via `<img src="...">` en
 * sidebar y header — el navegador no ejecuta scripts dentro del SVG en ese
 * contexto. Si en el futuro alguien hace `{!! $logo !!}` con SVG inline,
 * habría que sanitizar primero.
 */
class TenantBrandingService
{
    public const DISK = 'r2_root';

    public const MAX_BYTES = 2_097_152; // 2 MB

    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/svg+xml',
    ];

    /**
     * Sube el logo y devuelve la URL pública. Borra el logo anterior si
     * estaba alojado en nuestro bucket. Persiste `tenants.logo_url`.
     *
     * @throws RuntimeException Si validación falla o el upload no se puede.
     */
    public function uploadLogo(Tenant $tenant, UploadedFile $file): string
    {
        $mime = $file->getMimeType() ?? $file->getClientMimeType();

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new RuntimeException(
                'Formato de logo no soportado. Permitidos: JPG, PNG, WebP, SVG.'
            );
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw new RuntimeException('El logo excede el tamaño máximo de 2 MB.');
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $hash      = Str::random(10);
        $path      = sprintf('tenants/%s/branding/logo-%s.%s', $tenant->slug, $hash, $extension);

        try {
            Storage::disk(self::DISK)->putFileAs(
                dirname($path),
                $file,
                basename($path),
                'public'
            );
        } catch (\Throwable $e) {
            Log::error('TenantBrandingService: error subiendo logo', [
                'tenant_id' => $tenant->id,
                'path'      => $path,
                'error'     => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'No se pudo subir el logo. Verifica la configuración de R2 e intenta de nuevo.'
            );
        }

        $this->deletePreviousIfManaged($tenant);

        $url = $this->buildPublicUrl($path);
        $tenant->update(['logo_url' => $url]);

        return $url;
    }

    /**
     * Borra el logo (si era nuestro) y limpia `logo_url`.
     */
    public function removeLogo(Tenant $tenant): void
    {
        $this->deletePreviousIfManaged($tenant);
        $tenant->update(['logo_url' => null]);
    }

    private function deletePreviousIfManaged(Tenant $tenant): void
    {
        $previous = $tenant->logo_url;

        if (! $previous) {
            return;
        }

        $base = rtrim((string) config('filesystems.disks.'.self::DISK.'.url'), '/');

        // Si la URL anterior no apunta a nuestro bucket (R2_URL), la dejamos
        // intacta — fue cargada externamente y no nos toca borrarla.
        if ($base === '' || ! str_starts_with($previous, $base.'/')) {
            return;
        }

        $relativePath = ltrim(substr($previous, strlen($base) + 1), '/');

        try {
            Storage::disk(self::DISK)->delete($relativePath);
        } catch (\Throwable $e) {
            // No bloqueante: si no se puede borrar el viejo, queda huérfano
            // pero el tenant ya tiene logo nuevo. Loggear para limpieza manual.
            Log::warning('TenantBrandingService: no se pudo borrar logo previo', [
                'tenant_id' => $tenant->id,
                'path'      => $relativePath,
                'error'     => $e->getMessage(),
            ]);
        }
    }

    private function buildPublicUrl(string $path): string
    {
        $base = rtrim((string) config('filesystems.disks.'.self::DISK.'.url'), '/');

        return $base.'/'.ltrim($path, '/');
    }
}
