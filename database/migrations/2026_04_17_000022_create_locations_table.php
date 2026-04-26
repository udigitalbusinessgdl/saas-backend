<?php

/**
 * Sucursales / Puntos de venta.
 *
 * lat/lng: coordenadas para Google Maps embed.
 * is_primary: marca la sucursal principal (garantía en servicio, no en DB).
 * country_code: ISO 3166-1 alpha-2, default 'MX'.
 *
 * Estado MVP: tablas creadas, módulo admin pendiente de implementar.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 160);
            $table->string('address', 500);
            $table->string('city', 100)->default('');
            $table->string('state', 100)->default('');
            $table->char('country_code', 2)->default('MX');
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 200)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'deleted_at', 'is_primary', 'sort_order'], 'locations_listing_idx');
            $table->unique(['tenant_id', 'slug'], 'locations_tenant_slug_unique');
        });

        Schema::create('location_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->text('hours_text')->nullable();   // "Lun-Vie 9am-8pm, Sáb 9am-6pm"
            $table->timestamps();

            $table->unique(['location_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_translations');
        Schema::dropIfExists('locations');
    }
};
