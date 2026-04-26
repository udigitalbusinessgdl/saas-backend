<?php

/**
 * Testimonios de clientes.
 *
 * rating: 1-5 estrellas. Validado en aplicación, no por CHECK (MySQL 8 los soporta
 * pero preferimos validación en servicio por consistencia con el resto del proyecto).
 * avatar_media_id: foto del cliente (opcional).
 * body en traducción: texto libre del testimonio.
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
        Schema::create('testimonials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('customer_name', 200);
            $table->string('customer_title', 200)->nullable();   // ej. "Novia feliz 2024"
            $table->unsignedTinyInteger('rating')->default(5);   // 1-5, validado en app
            $table->foreignId('avatar_media_id')->nullable()
                  ->constrained('media_assets')->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'deleted_at', 'sort_order'], 'testimonials_listing_idx');
        });

        Schema::create('testimonial_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('testimonial_id')->constrained('testimonials')->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->text('body');
            $table->timestamps();

            $table->unique(['testimonial_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonial_translations');
        Schema::dropIfExists('testimonials');
    }
};
