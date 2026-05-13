<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\Collaborator;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Limpieza one-shot del contenido demo previo del tenant `hernandez-hernandez`.
 *
 * **Qué borra (soft delete)**:
 *   - 3 colaboradores demo originales: roberto-hernandez, maria-elena-hernandez,
 *     andres-flores (datos inventados que precedieron al snapshot real de
 *     hernandezrg.com/agents del 2026-05-13).
 *   - 3 blogs demo originales: invertir-en-bienes-raices-chapala-2026,
 *     guia-comprar-casa-extranjero-mexico, zonas-de-moda-jalisco-inversion
 *     (reemplazados por 2 posts basados en /about-the-area).
 *
 * **Qué NO toca**:
 *   - Cualquier registro con slug distinto a los listados.
 *   - Cualquier otro tenant.
 *   - Productos, leads, citas, testimonios, ubicaciones, galerías.
 *
 * **Idempotente**: si los registros no existen o ya están soft-deleted, no hace
 * nada. Es seguro correrlo varias veces.
 *
 * **Reversible**: los registros quedan en BD con `deleted_at`. Para restaurar:
 *   Collaborator::onlyTrashed()->where('slug', 'roberto-hernandez')->restore();
 *
 * **Cómo correrlo**:
 *   php artisan db:seed --class=Database\\Seeders\\HernandezDemoContentCleanupSeeder
 *
 * Recomendado: correr ANTES de re-seedear HernandezHernandezTenantSeeder, para
 * que la BD quede solo con los 12 colaboradores y 2 blogs reales.
 */
class HernandezDemoContentCleanupSeeder extends Seeder
{
    private const TENANT_SLUG = 'hernandez-hernandez';

    private const COLLABORATOR_SLUGS = [
        'roberto-hernandez',
        'maria-elena-hernandez',
        'andres-flores',
    ];

    private const BLOG_POST_SLUGS = [
        'invertir-en-bienes-raices-chapala-2026',
        'guia-comprar-casa-extranjero-mexico',
        'zonas-de-moda-jalisco-inversion',
    ];

    public function run(): void
    {
        $tenant = Tenant::where('slug', self::TENANT_SLUG)->first();

        if (! $tenant) {
            $this->command->warn("Tenant '".self::TENANT_SLUG."' no encontrado. Nada que limpiar.");
            return;
        }

        $deletedCollabs = Collaborator::where('tenant_id', $tenant->id)
            ->whereIn('slug', self::COLLABORATOR_SLUGS)
            ->get();

        foreach ($deletedCollabs as $collab) {
            $collab->delete(); // soft delete
        }

        $deletedPosts = BlogPost::where('tenant_id', $tenant->id)
            ->whereIn('slug', self::BLOG_POST_SLUGS)
            ->get();

        foreach ($deletedPosts as $post) {
            $post->delete(); // soft delete
        }

        $this->command->info(sprintf(
            "Hernández demo cleanup: %d colaboradores y %d blogs marcados como eliminados (soft delete).",
            $deletedCollabs->count(),
            $deletedPosts->count(),
        ));
    }
}
