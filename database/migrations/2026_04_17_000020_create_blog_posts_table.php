<?php

/**
 * Blog / Noticias.
 *
 * featured_media_id: imagen destacada del post (portada).
 * author_id: usuario redactor (puede diferir de created_by).
 * body en traducción es longtext para soportar HTML rico o Markdown.
 * meta_title / meta_description para SEO por idioma.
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
        Schema::create('blog_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 200);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->foreignId('featured_media_id')->nullable()
                  ->constrained('media_assets')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'deleted_at', 'published_at'], 'blog_posts_listing_idx');
            $table->unique(['tenant_id', 'slug'], 'blog_posts_tenant_slug_unique');
        });

        Schema::create('blog_post_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blog_post_id')->constrained('blog_posts')->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->string('title', 200);
            $table->string('subtitle', 300)->nullable();
            $table->longText('body')->nullable();
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamps();

            $table->unique(['blog_post_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_post_translations');
        Schema::dropIfExists('blog_posts');
    }
};
