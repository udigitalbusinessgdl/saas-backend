<?php

/**
 * Tabla raíz del modelo multi-tenant.
 *
 * `slug` es identificador estable del tenant — usado para:
 *   - header X-Tenant-Slug en API pública
 *   - paths futuros en R2 (tenants/{slug}/...)
 *   - subdominios futuros (fase 2)
 * Cambiarlo es breaking; tratar como inmutable post-creación.
 *
 * `status` enum manejado en aplicación: active|suspended|cancelled.
 * `logo_url` URL pública del logo del tenant. En MVP es texto libre. Futuro:
 * media picker que apunte a media_assets del tenant via FK dedicado.
 * `settings` json para flags por tenant (ej. feature toggles, copy customizations).
 *
 * Soft delete: los tenants nunca se borran físicamente en MVP. Política confirmada
 * por founder el 2026-04-25.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 200);
            $table->string('status', 20)->default('active');   // active|suspended|cancelled
            $table->char('primary_color', 7)->default('#111827');   // hex #RRGGBB
            $table->char('accent_color', 7)->default('#f59e0b');
            $table->string('logo_url', 500)->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'deleted_at'], 'tenants_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
