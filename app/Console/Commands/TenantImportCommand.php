<?php

namespace App\Console\Commands;

use App\Services\Tenant\TenantImportService;
use Illuminate\Console\Command;

/**
 * Importa un payload de tenant-export v1 a este entorno.
 *
 * Idempotente: re-correr con el mismo JSON actualiza, no duplica.
 *
 * Si el tenant del JSON no existe en este entorno, requiere flags
 * `--admin-email` y `--admin-name` para crear el admin (destino-específico,
 * NO viaja en el JSON).
 *
 * Ejemplos:
 *   php artisan tenant:import storage/exports/hh.json
 *   php artisan tenant:import hh.json --admin-email=admin@hh.test --admin-name="Roberto H."
 */
class TenantImportCommand extends Command
{
    protected $signature = 'tenant:import
        {file : Ruta absoluta o relativa al JSON exportado}
        {--admin-email= : Email del admin (solo si el tenant no existe)}
        {--admin-name= : Nombre del admin (solo si el tenant no existe)}
        {--admin-password= : Password del admin (solo si el tenant no existe). Si se omite, se genera y se imprime.}';

    protected $description = 'Importa la configuración de un tenant desde un JSON v1.';

    public function handle(TenantImportService $importer): int
    {
        $path = $this->argument('file');

        if (! is_file($path)) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            $this->error("Archivo no encontrado: {$this->argument('file')}");

            return self::FAILURE;
        }

        $contents = file_get_contents($path);
        $payload  = json_decode($contents, true);

        if (! is_array($payload)) {
            $this->error('El archivo no contiene JSON válido.');

            return self::FAILURE;
        }

        $newTenantOptions = array_filter([
            'admin_email'    => $this->option('admin-email'),
            'admin_name'     => $this->option('admin-name'),
            'admin_password' => $this->option('admin-password'),
        ]);

        try {
            $result = $importer->import($payload, $newTenantOptions);
        } catch (\Throwable $e) {
            $this->error('Falló el import: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Tenant importado: {$result['tenant']->slug}");
        $this->newLine();
        $this->line('Resumen:');
        foreach ($result['summary'] as $key => $val) {
            $this->line(sprintf('  %-20s %d', $key, $val));
        }

        if (! empty($result['warnings'])) {
            $this->newLine();
            $this->warn('Avisos:');
            foreach ($result['warnings'] as $w) {
                $this->line('  - '.$w);
            }
        }

        if (! empty($result['missing_assets'])) {
            $this->newLine();
            $this->warn(sprintf(
                'Assets pendientes de subida manual: %d (ver missing_assets en el reporte).',
                count($result['missing_assets']),
            ));

            $reportPath = storage_path(sprintf(
                'app/private/tenant-imports/missing-assets-%s-%s.json',
                $result['tenant']->slug,
                now()->format('Ymd-His'),
            ));

            $dir = dirname($reportPath);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            file_put_contents($reportPath, json_encode($result['missing_assets'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->line('Reporte: '.$reportPath);
        }

        return self::SUCCESS;
    }
}
