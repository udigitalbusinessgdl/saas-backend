<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ImportTenantRequest;
use App\Models\Tenant;
use App\Services\Tenant\TenantExportService;
use App\Services\Tenant\TenantImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Export/Import de configuración de tenants. Pareja para los comandos
 * artisan `tenant:export` y `tenant:import` — misma lógica de servicio,
 * UI para super-admins que prefieren el navegador.
 *
 * El flujo principal: configurar el tenant en staging, descargar el JSON
 * con `export()`, luego subirlo en prod con `importForm/importStore`.
 */
class TenantTransferController extends Controller
{
    public function __construct(
        private readonly TenantExportService $exporter,
        private readonly TenantImportService $importer,
    ) {}

    public function export(Request $request, Tenant $tenant): Response
    {
        $includeProducts = $request->boolean('with_products');

        $payload = $this->exporter->export($tenant, $includeProducts);
        $json    = json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        $filename = sprintf(
            'tenant-%s-%s%s.json',
            $tenant->slug,
            now()->format('Ymd-His'),
            $includeProducts ? '-with-products' : '',
        );

        return response($json, 200, [
            'Content-Type'        => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function importForm(): View
    {
        return view('super-admin.tenants.import');
    }

    public function importStore(ImportTenantRequest $request): View|RedirectResponse
    {
        $contents = $request->file('payload')->get();
        $payload  = json_decode($contents, true);

        if (! is_array($payload)) {
            return back()->withErrors(['payload' => 'El archivo no contiene un JSON válido.']);
        }

        $newTenantOptions = array_filter([
            'admin_email'    => $request->input('admin_email'),
            'admin_name'     => $request->input('admin_name'),
            'admin_password' => $request->input('admin_password'),
        ]);

        try {
            $result = $this->importer->import($payload, $newTenantOptions);
        } catch (\Throwable $e) {
            Log::error('TenantTransferController: import falló', [
                'error' => $e->getMessage(),
                'user'  => $request->user()?->id,
            ]);

            return back()
                ->withInput($request->only(['admin_email', 'admin_name']))
                ->withErrors(['payload' => 'Error al importar: '.$e->getMessage()]);
        }

        // Persiste el reporte de assets faltantes en sesión flash para
        // mostrarlo en la pantalla de resultado. No lo dejamos en sesión
        // permanente: cuando el admin navegue, ya no aplica.
        return view('super-admin.tenants.import-result', [
            'tenant'         => $result['tenant'],
            'summary'        => $result['summary'],
            'warnings'       => $result['warnings'],
            'missingAssets'  => $result['missing_assets'],
        ]);
    }
}
