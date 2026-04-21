<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->char('currency_code', 3)->default('MXN');
            $table->boolean('is_current')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('set_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->timestamps();

            // Búsqueda rápida del precio actual por producto
            $table->index(['product_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_prices');
    }
};
