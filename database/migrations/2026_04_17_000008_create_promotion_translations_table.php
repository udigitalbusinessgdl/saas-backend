<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_translations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('promotion_id')
                  ->constrained('promotions')
                  ->cascadeOnDelete();

            $table->char('lang_code', 2);

            $table->string('title', 200);
            $table->string('subtitle', 300)->nullable();
            $table->text('description')->nullable();

            $table->timestamps();

            $table->unique(['promotion_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_translations');
    }
};
