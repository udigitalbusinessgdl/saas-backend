<?php

use App\Enums\ContentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_category_id')
                  ->nullable()
                  ->constrained('product_categories')
                  ->nullOnDelete();
            $table->string('slug', 160)->unique();
            $table->string('sku', 80)->nullable()->unique();
            $table->decimal('price', 10, 2)->nullable();
            $table->enum('status', ContentStatus::values())->default(ContentStatus::Draft->value);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->string('image_path', 500)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('product_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();
            $table->char('lang_code', 2);
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->text('ingredients')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_translations');
        Schema::dropIfExists('products');
    }
};
