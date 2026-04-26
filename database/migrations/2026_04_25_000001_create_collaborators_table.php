<?php

/**
 * Colaboradores / equipo del tenant.
 *
 * Sirve para mostrar en el sitio público la sección "Nuestro equipo" con
 * fotos, roles y bio breve. Pensado para 5-30 registros por tenant.
 *
 * social: JSON con keys arbitrarias (facebook, instagram, linkedin, etc.)
 * para no obligar a un schema rígido. Validado en aplicación.
 *
 * Estado MVP: tabla nueva del módulo Portal (sprint posterior al MVP-1).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collaborators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 160);
            $table->string('full_name', 200);
            $table->string('role_label', 120);
            $table->foreignId('photo_media_id')->nullable()
                  ->constrained('media_assets')->nullOnDelete();
            $table->string('email', 200)->nullable();
            $table->string('phone', 50)->nullable();
            $table->json('social')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'deleted_at', 'sort_order'], 'collaborators_listing_idx');
            $table->unique(['tenant_id', 'slug'], 'collaborators_tenant_slug_unique');
        });

        Schema::create('collaborator_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('collaborator_id')->constrained('collaborators')->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->text('bio')->nullable();
            $table->timestamps();

            $table->unique(['collaborator_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collaborator_translations');
        Schema::dropIfExists('collaborators');
    }
};
