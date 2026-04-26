<?php

/**
 * Videos embebidos o propios.
 *
 * `provider` identifica el origen: 'youtube', 'vimeo', 'r2' (archivo propio).
 * `provider_id` es el ID del video en la plataforma o el path en R2.
 * `thumbnail_media_id` apunta a un media_asset como portada.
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
        Schema::create('videos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 160);
            $table->string('provider', 20)->default('youtube');   // youtube|vimeo|r2
            $table->string('provider_id', 300);
            $table->foreignId('thumbnail_media_id')->nullable()
                  ->constrained('media_assets')->nullOnDelete();
            $table->unsignedMediumInteger('duration_seconds')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'deleted_at', 'sort_order'], 'videos_listing_idx');
            $table->unique(['tenant_id', 'slug'], 'videos_tenant_slug_unique');
        });

        Schema::create('video_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['video_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_translations');
        Schema::dropIfExists('videos');
    }
};
