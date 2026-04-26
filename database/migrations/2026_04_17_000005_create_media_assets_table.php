<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('disk', 20)->default('r2');
            $table->string('path');                             // path within disk
            $table->string('filename');                         // original filename
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');                 // bytes
            $table->string('alt_text')->nullable();
            $table->foreignId('uploaded_by')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
