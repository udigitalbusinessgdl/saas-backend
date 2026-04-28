<?php

/**
 * Credenciales SMTP por tenant. Cada tenant configura su propio servidor
 * (Hostinger, Workspace, Office365, etc.).
 *
 * Saúl/Udigital nunca envía emails desde su infraestructura. Esto evita
 * absorber costos variables y problemas de reputación cruzados entre
 * tenants. Ver ADR 0011.
 *
 * `password` cifrada con `encrypted` cast.
 * `from_address` debe estar en el dominio del tenant (Hostinger lo valida
 * automáticamente con SPF/DKIM ya configurados de su hosting).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_smtp_credentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();

            $table->string('host', 200);
            $table->unsignedSmallInteger('port')->default(587);
            $table->string('encryption', 10)->default('tls');   // tls | ssl | null

            $table->string('username', 200);
            $table->text('password');                            // encrypted

            $table->string('from_address', 200);
            $table->string('from_name', 200)->nullable();

            $table->boolean('enabled')->default(false);
            $table->timestamp('last_validated_at')->nullable();

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_smtp_credentials');
    }
};
