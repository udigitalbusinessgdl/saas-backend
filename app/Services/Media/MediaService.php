<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MediaService
{
    public const DEFAULT_DISK = 'r2_root';

    /**
     * Sube un archivo al disco configurado y persiste sus metadatos.
     *
     * Path: `tenants/{slug}/media/YYYY/MM/uuid.ext` en el disco `r2_root`
     * (sin `R2_ROOT` prefijado). El slug se resuelve desde `tenant()` —
     * que durante impersonación devuelve el tenant impersonado, no el
     * super-admin (binding lo hace `IdentifyTenantFromSession`).
     *
     * @throws RuntimeException Si no hay tenant en contexto o el archivo
     *                          no puede escribirse en storage.
     */
    public function upload(UploadedFile $file, User $user, string $disk = self::DEFAULT_DISK): MediaAsset
    {
        $tenant = app()->bound('tenant') ? app('tenant') : null;

        if (! $tenant) {
            throw new RuntimeException(
                'No hay tenant en contexto. Un upload de media requiere tenant activo (super-admin debe impersonar antes de subir archivos).'
            );
        }

        $extension = $file->getClientOriginalExtension();
        $path      = sprintf(
            'tenants/%s/media/%s/%s/%s.%s',
            $tenant->slug,
            now()->format('Y'),
            now()->format('m'),
            Str::uuid(),
            $extension
        );

        try {
            Storage::disk($disk)->putFileAs(
                dirname($path),
                $file,
                basename($path),
                'public'
            );
        } catch (\Throwable $e) {
            Log::error('MediaService: fallo al subir archivo a storage', [
                'disk'      => $disk,
                'path'      => $path,
                'tenant_id' => $tenant->id,
                'user_id'   => $user->id,
                'filename'  => $file->getClientOriginalName(),
                'error'     => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'No se pudo subir el archivo. Verifica la configuración de almacenamiento e intenta de nuevo.'
            );
        }

        return MediaAsset::create([
            'disk'        => $disk,
            'path'        => $path,
            'filename'    => $file->getClientOriginalName(),
            'mime_type'   => $file->getMimeType() ?? $file->getClientMimeType(),
            'size'        => $file->getSize(),
            'uploaded_by' => $user->id,
        ]);
    }

    /**
     * Soft-delete de un media asset.
     * El archivo físico permanece en storage para permitir restore genuino.
     *
     * @throws RuntimeException Si el asset está vinculado a uno o más mediables.
     */
    public function delete(MediaAsset $asset): void
    {
        if ($asset->usageCount() > 0) {
            throw new RuntimeException(
                'No se puede eliminar: el archivo está vinculado a uno o más recursos.'
            );
        }

        $asset->delete();
    }

    /**
     * Asocia un media asset a un modelo mediable.
     * No duplica si la combinación (asset, mediable, collection) ya existe.
     *
     * `tenant_id` se incluye explícitamente en el pivot porque
     * `belongsToMany::syncWithoutDetaching` usa un INSERT raw vía Query Builder
     * que no dispara el observer de BelongsToTenant. El `tenant_id` se toma del
     * mediable (que ya está scopeado), garantizando consistencia.
     */
    public function attach(
        MediaAsset $asset,
        Model      $mediable,
        string     $collection = 'default',
        int        $sortOrder  = 0
    ): void {
        $mediable->media()->syncWithoutDetaching([
            $asset->id => [
                'tenant_id'  => $mediable->tenant_id,
                'collection' => $collection,
                'sort_order' => $sortOrder,
            ],
        ]);
    }

    /**
     * Desasocia un media asset de un modelo mediable en una colección dada.
     */
    public function detach(
        MediaAsset $asset,
        Model      $mediable,
        string     $collection = 'default'
    ): void {
        $mediable->media()
                 ->wherePivot('collection', $collection)
                 ->detach($asset->id);
    }
}
