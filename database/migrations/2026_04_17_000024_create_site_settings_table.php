<?php

/**
 * Configuración global del sitio (key-value store).
 *
 * Almacena ajustes generales del sitio como nombre, redes sociales,
 * colores de marca, textos del footer, etc.
 *
 * `value` es JSON para soportar valores escalares, arrays y objetos.
 * No tiene soft delete — los settings siempre existen.
 * `group` agrupa settings relacionados (branding, social, seo, contact).
 * `is_public` indica si el setting puede exponerse en la API pública.
 *
 * Consulta típica en API: SELECT * FROM site_settings WHERE is_public = 1
 *
 * Estado MVP: tabla creada, módulo admin pendiente de implementar.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('key', 100);
            $table->string('group', 50)->default('general');  // branding|social|seo|contact|general
            $table->json('value')->nullable();
            $table->boolean('is_public')->default(false);     // ¿exponer en API pública?
            $table->string('description', 500)->nullable();   // ayuda para el admin
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['group', 'is_public'], 'site_settings_group_idx');
            $table->unique(['tenant_id', 'key'], 'site_settings_tenant_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
