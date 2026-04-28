<?php

/**
 * Tabla estándar de Laravel para tokens de reset de contraseña.
 *
 * Schema canónico (Password broker espera esta forma exacta):
 *   - email: PK, hash bcrypt'd via Password::createToken
 *   - token: token hasheado
 *   - created_at: timestamp para validar expiración (config/auth.php expire=60)
 *
 * Política: token expira a 60 min, throttle de 60s entre solicitudes
 * (config/auth.php). Se usa para super-admin y tenant users.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Idempotente: en algunas DBs (instalaciones tempranas de Laravel) la
        // tabla ya existe — no era explícita en este repo pero quedó viva.
        // Saltamos si ya está; en migrate:fresh sí se crea limpia.
        if (Schema::hasTable('password_reset_tokens')) {
            return;
        }

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
