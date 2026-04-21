<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table): void {
            $table->json('phones')->nullable()->after('email');
            $table->string('maps_url', 500)->nullable()->after('lng');
            $table->string('whatsapp_url', 500)->nullable()->after('maps_url');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table): void {
            $table->dropColumn(['phones', 'maps_url', 'whatsapp_url']);
        });
    }
};
