<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\Product;

/**
 * Source of truth para límites de upload y attach de media.
 *
 * Cualquier FormRequest, controller o vista que necesite consultar tipos
 * permitidos, tamaños máximos, o caps de tenant/producto debe consumir
 * desde acá — no hardcodear en otro lado.
 *
 * Notas de seguridad:
 *   - SVG está EXCLUIDO de los MIME permitidos a propósito. Permite
 *     ejecución de JS embebido y es un vector clásico de XSS si el sitio
 *     React lo renderizara inline.
 *   - La validación de MIME se hace por tipo real del archivo
 *     (Validator::mimetypes), no por extensión, para evitar spoofing.
 */
class MediaConstraints
{
    /** Tope absoluto de media_assets activos (no soft-deleted) por tenant. */
    public const MAX_TENANT_MEDIA_ASSETS = 150;

    /** Tope de imágenes adjuntas a un producto (collection='gallery'). */
    public const MAX_PRODUCT_GALLERY_IMAGES = 8;

    /** Tamaño máximo en KB para archivos tipo imagen. */
    public const MAX_IMAGE_SIZE_KB = 10240;   // 10 MB

    /** Tamaño máximo en KB para archivos tipo video. */
    public const MAX_VIDEO_SIZE_KB = 51200;   // 50 MB

    public const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/avif',
    ];

    public const ALLOWED_VIDEO_MIMES = [
        'video/mp4',
        'video/webm',
        'video/quicktime',   // .mov
    ];

    /** @return list<string> */
    public static function allowedMimes(): array
    {
        return [...self::ALLOWED_IMAGE_MIMES, ...self::ALLOWED_VIDEO_MIMES];
    }

    /** Para el atributo HTML `accept` de inputs file. */
    public static function acceptAttribute(): string
    {
        return implode(',', self::allowedMimes());
    }

    /** Solo imágenes (algunos contextos como product gallery rechazan video). */
    public static function imagesOnlyAcceptAttribute(): string
    {
        return implode(',', self::ALLOWED_IMAGE_MIMES);
    }

    public static function isImage(string $mime): bool
    {
        return in_array($mime, self::ALLOWED_IMAGE_MIMES, true);
    }

    public static function isVideo(string $mime): bool
    {
        return in_array($mime, self::ALLOWED_VIDEO_MIMES, true);
    }

    /** Tamaño máximo en KB según el tipo del archivo. */
    public static function maxSizeForMime(string $mime): int
    {
        return self::isVideo($mime) ? self::MAX_VIDEO_SIZE_KB : self::MAX_IMAGE_SIZE_KB;
    }

    /** ── Tenant cap ──────────────────────────────────────────────────── */

    /**
     * Cuenta media_assets activos (no soft-deleted) del tenant actual.
     * El global scope BelongsToTenant filtra automáticamente.
     */
    public static function tenantMediaCount(): int
    {
        return MediaAsset::query()->count();
    }

    public static function tenantHasReachedCap(): bool
    {
        return self::tenantMediaCount() >= self::MAX_TENANT_MEDIA_ASSETS;
    }

    public static function tenantRemainingSlots(): int
    {
        return max(0, self::MAX_TENANT_MEDIA_ASSETS - self::tenantMediaCount());
    }

    /** ── Per-product cap ─────────────────────────────────────────────── */

    public static function productImagesCount(Product $product): int
    {
        return $product->media()->wherePivot('collection', 'gallery')->count();
    }

    public static function productHasReachedImageCap(Product $product): bool
    {
        return self::productImagesCount($product) >= self::MAX_PRODUCT_GALLERY_IMAGES;
    }

    public static function productRemainingImageSlots(Product $product): int
    {
        return max(0, self::MAX_PRODUCT_GALLERY_IMAGES - self::productImagesCount($product));
    }
}
