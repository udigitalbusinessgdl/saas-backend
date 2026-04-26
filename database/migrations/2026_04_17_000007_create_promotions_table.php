<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();

            $table->string('slug', 160);
            $table->tinyInteger('priority')->unsigned()->default(0);
            $table->string('kind', 50)->nullable();

            $table->string('cta_url', 500)->nullable();
            $table->string('button_label', 100)->nullable();

            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();

            $table->foreignId('media_id')
                  ->nullable()
                  ->constrained('media_assets')
                  ->nullOnDelete();

            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->dateTime('published_at')->nullable();

            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'slug'], 'promotions_tenant_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
