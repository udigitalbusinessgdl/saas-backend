<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Tenant\TenantExportService;
use Illuminate\Console\Command;

/**
 * Exporta la configuración de un tenant a un JSON portable v1.
 *
 * Dos modos:
 *   - Default: sólo configuración (tenant + tipos + settings + sucursales + locales).
 *     JSON ligero, import sub-segundo, sin descarga de imágenes.
 *   - `--with-products`: añade productos + categorías + blog + galerías +
 *     testimonios + colaboradores. El import descarga las imágenes (puede tardar).
 *
 * Casos de uso:
 *   - Mover config de staging a prod (flujo principal, default).
 *   - Clonar un tenant con contenido inicial sembrado (--with-products).
 *   - Snapshot reproducible para git/respaldo.
 *
 * Ejemplos:
 *   php artisan tenant:export hernandez-hernandez
 *   php artisan tenant:export hernandez-hernandez --with-products
 *   php artisan tenant:export hernandez-hernandez --output=storage/exports/hh.json
 */
class TenantExportCommand extends Command
{
    protected $signature = 'tenant:export
        {slug : Slug del tenant a exportar}
        {--with-products : Incluir productos, categorías, blog, galerías, testimonios y colaboradores (con imágenes)}
        {--output= : Ruta absoluta donde escribir el JSON. Si se omite, sale a stdout.}';

    protected $description = 'Exporta la configuración de un tenant a JSON v1 (portable entre entornos).';

    public function handle(TenantExportService $exporter): int
    {
        $slug = $this->argument('slug');

        $tenant = Tenant::where('slug', $slug)->first();

        if (! $tenant) {
            $this->error("Tenant '{$slug}' no encontrado.");

            return self::FAILURE;
        }

        $payload = $exporter->export($tenant, (bool) $this->option('with-products'));
        $json    = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            $this->error('No se pudo serializar el payload a JSON.');

            return self::FAILURE;
        }

        $output = $this->option('output');

        if ($output) {
            $dir = dirname($output);
            if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                $this->error("No se pudo crear el directorio destino: {$dir}");

                return self::FAILURE;
            }

            file_put_contents($output, $json);
            $this->info("Export escrito en: {$output}");
            $this->line(sprintf('Tamaño: %s bytes', number_format(strlen($json))));

            return self::SUCCESS;
        }

        $this->line($json);

        return self::SUCCESS;
    }
}
