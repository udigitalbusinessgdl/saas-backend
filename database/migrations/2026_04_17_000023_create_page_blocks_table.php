<?php

/**
 * Bloques de contenido para páginas (CMS liviano).
 *
 * Cada bloque tiene un `kind` que define su estructura visual:
 *   hero, cta, faq, gallery_embed, text, banner, features, etc.
 * `content` (json) almacena los datos no-textuales del bloque (IDs de media, config).
 * `page` identifica a qué página pertenece el bloque ('home', 'about', 'contact', etc.).
 *
 * Las traducciones almacenan en `content` (json) los fragmentos de texto traducibles
 * del bloque, cuya estructura depende del kind.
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
        Schema::create('page_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 160);
            $table->string('page', 100)->default('home');         // qué página lo usa
            $table->string('kind', 100);                          // tipo de bloque
            $table->json('content')->nullable();                  // config no-textual
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['page', 'status', 'deleted_at', 'sort_order'], 'page_blocks_listing_idx');
            $table->unique(['tenant_id', 'slug'], 'page_blocks_tenant_slug_unique');
        });

        Schema::create('page_block_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_block_id')->constrained('page_blocks')->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->json('content')->nullable();   // fragmentos de texto traducibles del bloque
            $table->timestamps();

            $table->unique(['page_block_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_block_translations');
        Schema::dropIfExists('page_blocks');
    }
};
