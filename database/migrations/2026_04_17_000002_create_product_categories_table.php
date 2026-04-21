<?php

use App\Enums\ContentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->enum('status', ContentStatus::values())->default(ContentStatus::Draft->value);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('product_category_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_category_id')
                  ->constrained('product_categories')
                  ->cascadeOnDelete();
            $table->char('lang_code', 2);
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['product_category_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_category_translations');
        Schema::dropIfExists('product_categories');
    }
};
