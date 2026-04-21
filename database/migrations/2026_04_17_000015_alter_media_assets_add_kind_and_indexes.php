<?php

/**
 * Agrega campo `kind` a media_assets y añade índice compuesto para listados.
 *
 * `kind` categoriza el asset: 'image', 'video', 'document', 'audio', etc.
 * Permite filtrar la librería de media sin parsear mime_type.
 *
 * Índice (kind, deleted_at, created_at) soporta la query más común del admin:
 *   SELECT * FROM media_assets WHERE kind='image' AND deleted_at IS NULL ORDER BY created_at DESC
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->string('kind', 50)->default('image')->after('disk');
            $table->index(['kind', 'deleted_at', 'created_at'], 'media_assets_kind_idx');
        });
    }

    public function down(): void
    {
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->dropIndex('media_assets_kind_idx');
            $table->dropColumn('kind');
        });
    }
};
