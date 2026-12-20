<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Credenciales de API por instalación (Paso 11, entrega 7). Cada una es de
 * una sola instalación; el secreto se guarda cifrado con APP_KEY porque hace
 * falta para comprobar las firmas, y no se vuelve a mostrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            // Parte pública: identifica a quien llama, no autoriza nada.
            $table->string('key_id', 40)->unique();
            $table->text('secret');
            $table->json('abilities');
            $table->json('allowed_ips')->nullable();
            $table->dateTime('expires_at')->index();
            $table->dateTime('last_used_at')->nullable();
            $table->string('last_used_ip', 45)->nullable();
            $table->string('reported_version', 30)->nullable();
            $table->unsignedBigInteger('requests_count')->default(0);
            $table->foreignId('replaced_by_id')->nullable()->constrained('api_credentials')->nullOnDelete();
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Solicitudes ya atendidas: la misma no se acepta dos veces.
        Schema::create('api_request_nonces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_credential_id')->constrained()->cascadeOnDelete();
            $table->string('nonce', 64);
            $table->timestamp('created_at')->useCurrent()->index();
            $table->unique(['api_credential_id', 'nonce']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_nonces');
        Schema::dropIfExists('api_credentials');
    }
};
